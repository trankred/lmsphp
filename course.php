<?php
require __DIR__.'/config.php';
if (!isLoggedIn()) redirect('login.php');
$id=(int)($_GET['id']??0);
$m=new Course($pdo); $uid=(int)$_SESSION['user_id'];
$course=$m->getById($id);
if (!$course) { http_response_code(404); exit('Курс не найден.'); }
$progress=new SlideProgress($pdo);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    Security::requirePost();
    if (!isAdmin() && ($_POST['action']??'')==='enroll') $m->enrollStudent($id,$uid);
    if (($_POST['action']??'')==='complete_slide') {
        if(isAdmin()||!$m->isEnrolled($id,$uid)){http_response_code(403);exit('Нет доступа.');}
        try{$progress->mark($id,(int)($_POST['slide_id']??0),$uid);MessageHandler::setSuccess('Материал отмечен как изученный.');}
        catch(DomainException|InvalidArgumentException $ex){MessageHandler::setError($ex->getMessage());}
        catch(PDOException $ex){error_log('Slide progress: '.$ex->getCode());MessageHandler::setError('Не удалось сохранить прогресс. Проверьте миграцию базы.');}
        redirect('course.php?id='.$id.'&slide='.max(0,(int)($_POST['slide_index']??0)));
    }
    redirect('course.php?id='.$id);
}
$access=isAdmin()||$m->isEnrolled($id,$uid);
$q=new Quiz($pdo);
$slides=$access?(new Slide($pdo))->getByCourse($id):[];
$quizzes=$access?$q->getByCourse($id):[];
$attempts=[];
foreach ($quizzes as $quiz) $attempts[$quiz['id']]=$q->getPreviousAttempt((int)$quiz['id'],$uid);
includeTemplate('pages/course.php',compact('course','access','slides','quizzes','attempts')+['completedSlides'=>$access&&!isAdmin()?$progress->completed($id,$uid):[],'flash'=>MessageHandler::getAndClear()]+['students'=>$access?$m->getStudents($id,(string)($_GET['sort']??'name'),(string)($_GET['direction']??'asc')):[],'grades'=>$access?$m->getGradebook($id):[],'slide'=>max(0,min(count($slides)-1,(int)($_GET['slide']??0)))]);
