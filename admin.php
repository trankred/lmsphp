<?php
require __DIR__.'/config.php';
if (!isAdmin()) { http_response_code(403); exit('Нет доступа.'); }
$u=new User($pdo); $c=new Course($pdo); $badgeModel=new Badge($pdo);
$tab=(string)($_GET['tab']??'create');
if (!in_array($tab,['create','users','courses','badges'],true)) $tab='create';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    Security::requirePost();
    try {
        switch ($_POST['action']??'') {
            case 'create_badge': $badgeModel->create($_POST); break;
            case 'update_badge': $badgeModel->update((int)($_POST['badge_id']??0),$_POST); break;
            case 'award_badge': $badgeModel->award((int)($_POST['badge_id']??0),(int)($_POST['student_id']??0),(int)$_SESSION['user_id'],(string)($_POST['reason']??'')); break;
            case 'delete_user': (new DeleteService($pdo))->remove('user',(int)$_POST['id'],(int)$_SESSION['user_id']); break;
            case 'delete_course': (new DeleteService($pdo))->remove('course',(int)$_POST['id'],(int)$_SESSION['user_id']); break;
            case 'create_user': $u->createUser($_POST); break;
            case 'update_user': $u->updateUser((int)$_POST['id'],$_POST); break;
            case 'create_course': $c->createCourse((string)$_POST['title'],(string)($_POST['description']??''),(int)$_SESSION['user_id']); break;
            default: throw new InvalidArgumentException('Неизвестное действие.');
        }
        MessageHandler::setSuccess('Сохранено.');
    } catch (PDOException $e) {
        error_log('Admin SQL error: '.$e->getCode());
        MessageHandler::setError($e->getCode()==='23000'?'Логин или email уже используется либо нарушена связь данных.':'Ошибка базы данных.');
    } catch (DomainException|InvalidArgumentException $e) { MessageHandler::setError($e->getMessage()); }
    redirect('admin.php?tab='.$tab);
}
includeTemplate('pages/admin.php',['tab'=>$tab,'users'=>$u->getAllUsers(),'courses'=>$c->getAllCourses(),'badges'=>$tab==='badges'?$badgeModel->all():[],'awardHistory'=>$tab==='badges'?$badgeModel->history():[],'flash'=>MessageHandler::getAndClear()]);
