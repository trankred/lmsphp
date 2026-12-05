<?php
require __DIR__.'/config.php';
if (!isLoggedIn()) redirect('login.php');
$model=new Course($pdo);
includeTemplate('pages/index.php',['courses'=>$model->getAllCourses(),'enrolled'=>array_column($model->getUserCourses((int)$_SESSION['user_id']),'id'),'flash'=>MessageHandler::getAndClear()]);
