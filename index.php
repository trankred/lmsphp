<?php
require __DIR__.'/config.php';
if (!isLoggedIn()) redirect('login.php');
$model=new Course($pdo);
includeTemplate('pages/index.php',['slideProgress'=>(new SlideProgress($pdo))->catalog((int)$_SESSION['user_id']),'coverIds'=>(new CourseCover($pdo))->ids(),'courses'=>$model->getCatalogForStudent((int)$_SESSION['user_id']),'enrolled'=>array_column($model->getUserCourses((int)$_SESSION['user_id']),'id'),'flash'=>MessageHandler::getAndClear()]);
