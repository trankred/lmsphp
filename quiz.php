<?php
require __DIR__.'/config.php';
if (!isLoggedIn()) redirect('login.php');
$id=(int)($_GET['id']??0); $uid=(int)$_SESSION['user_id'];
$m=new Quiz($pdo); $service=new QuizService($pdo);
$quiz=$m->getById($id);
if (!$quiz) { http_response_code(404); exit('Тест не найден.'); }
if (!$service->hasAccess($id,$uid)) { http_response_code(403); exit('Нет доступа.'); }
$result=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    Security::requirePost();
    try {
        $result=$service->processQuizAttempt($id,$uid,(array)($_POST['answers']??[]));
        if (!isAdmin()) redirect('quiz.php?id='.$id);
    } catch (DomainException|InvalidArgumentException $ex) {
        MessageHandler::setError($ex->getMessage()); redirect('quiz.php?id='.$id);
    }
}
includeTemplate('pages/quiz.php',['quiz'=>$quiz,'questions'=>$m->getQuestions($id),'previous'=>isAdmin()?null:$m->getPreviousAttempt($id,$uid),'result'=>$result,'max'=>$m->getMaxScore($id),'flash'=>MessageHandler::getAndClear()]);
