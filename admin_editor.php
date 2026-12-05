<?php
require __DIR__.'/config.php';
if (!isAdmin()) { http_response_code(403); exit('Нет доступа.'); }
$type=(string)($_GET['type']??'course'); $id=(int)($_GET['id']??0);
$c=new Course($pdo); $q=new Quiz($pdo); $s=new Slide($pdo);
if ($type==='slide') {
    $item=$s->getById($id);
    if (!$item) { http_response_code(404); exit; }
    redirect('admin_editor.php?type=course&id='.$item['course_id']);
}
$item=$type==='course'?$c->getById($id):($type==='quiz'?$q->getById($id):null);
if (!$item) { http_response_code(404); exit('Объект не найден.'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    Security::requirePost();
    try {
        $action=$_POST['action']??''; $title=(string)($_POST['title']??''); $description=(string)($_POST['description']??'');
        if ($type==='course') {
            switch ($action) {
                case 'upload_cover': (new CourseCover($pdo))->upload($id,$_FILES['cover']??[]); break;
                case 'remove_cover': (new CourseCover($pdo))->remove($id); break;
                case 'update': $c->updateCourse($id,$title,$description); break;
                case 'add_quiz': $q->createQuiz($id,$title,$description,(int)$_SESSION['user_id']); break;
                case 'add_slide': $s->createSlide($id,$title,(string)($_POST['content']??'')); break;
                case 'update_slide': $s->updateSlide($id,(int)$_POST['slide_id'],$title,(string)($_POST['content']??'')); break;
                case 'delete_slide': $s->deleteSlide($id,(int)$_POST['slide_id']); break;
                case 'reorder': $s->reorderSlides($id,array_map('intval',(array)($_POST['order']??[]))); break;
                case 'enroll': $c->enrollStudent($id,(int)$_POST['student_id']); break;
                default: throw new InvalidArgumentException('Неизвестное действие.');
            }
        } else {
            switch ($action) {
                case 'update': $q->updateQuiz($id,$title,$description); break;
                case 'delete_quiz': (new DeleteService($pdo))->remove('quiz',$id,(int)$_SESSION['user_id']); redirect('admin_editor.php?type=course&id='.$item['course_id']); break;
                case 'add_question': $q->addQuestion($id,$_POST); break;
                case 'update_question': $q->updateQuestion($id,(int)$_POST['question_id'],$_POST); break;
                case 'delete_question': $q->deleteQuestion($id,(int)$_POST['question_id']); break;
                default: throw new InvalidArgumentException('Неизвестное действие.');
            }
        }
        MessageHandler::setSuccess('Сохранено.');
    } catch (DomainException|InvalidArgumentException $e) { MessageHandler::setError($e->getMessage()); }
    catch (PDOException $e) { error_log('Editor SQL error: '.$e->getCode()); MessageHandler::setError('Ошибка базы данных.'); }
    redirect('admin_editor.php?type='.$type.'&id='.$id);
}
includeTemplate('pages/admin_editor.php',compact('type','id','item')+['hasCover'=>$type==='course'&&in_array($id,(new CourseCover($pdo))->ids(),true),'slides'=>$type==='course'?$s->getByCourse($id):[],'quizzes'=>$type==='course'?$q->getByCourse($id):[],'students'=>$type==='course'?(new User($pdo))->getStudents():[],'questions'=>$type==='quiz'?$q->getQuestions($id,true):[],'flash'=>MessageHandler::getAndClear()]);
