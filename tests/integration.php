<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../config.php';
function verify(bool $ok,string $message): void { if(!$ok) throw new RuntimeException($message); }
if(getenv('LMS_TEST_DATABASE')!=='YES' || $pdo->query('SHOW TABLES')->fetchColumn()!==false) throw new RuntimeException('Use an empty disposable database and LMS_TEST_DATABASE=YES.');
foreach(explode(';',file_get_contents(__DIR__.'/../database/schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
$u=new User($pdo);$c=new Course($pdo);$q=new Quiz($pdo);$s=new QuizService($pdo);$d=new DeleteService($pdo);
$make=fn($name,$role)=>$u->createUser(['username'=>$name,'first_name'=>'Test','last_name'=>'User','password'=>'test-password-123','role'=>$role]);
$admin=$make('admin','admin');$student=$make('student','student');$other=$make('other','student');
$course=$c->createCourse('Course','',$admin);$quiz=$q->createQuiz($course,'Quiz','',$admin);
$question=$q->addQuestion($quiz,['question_text'=>'Question','option_a'=>'Yes','option_b'=>'No','correct_answer'=>'a']);
verify(!$s->hasAccess($quiz,$student),'Unenrolled access');
$c->enrollStudent($course,$student);$c->enrollStudent($course,$student);
verify($s->hasAccess($quiz,$student),'Enrollment access');
verify($s->processQuizAttempt($quiz,$admin,[$question=>'a'])['preview'],'Admin preview');
verify(!$q->hasAttempted($quiz,$admin),'Preview persisted');
verify($s->processQuizAttempt($quiz,$student,[$question=>'a'])['score']===1,'Score');
verify($s->processQuizAttempt($quiz,$student,[$question=>'b'])['already_attempted'],'Repeat attempt');
verify((int)$u->getById($student)['total_points']===1,'Duplicate points');
foreach([['quiz',$quiz],['course',$course],['user',$student]] as [$type,$id]){
    $blocked=false;try{$d->remove($type,$id,$admin);}catch(DomainException $e){$blocked=true;}
    verify($blocked,'Protected deletion '.$type);
}
$d->remove('user',$other,$admin);verify(!$u->getById($other),'Delete unused user');
$slide=new Slide($pdo);$a=$slide->createSlide($course,'A','A');$b=$slide->createSlide($course,'B','B');$slide->reorderSlides($course,[$b,$a]);
verify((int)$slide->getByCourse($course)[0]['id']===$b,'Slide order');
echo "Integration tests passed\n";
