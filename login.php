<?php
require __DIR__.'/config.php';
if (isLoggedIn()) redirect('index.php');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    Security::requirePost();
    if ((new AuthService($pdo))->login((string)($_POST['username']??''),(string)($_POST['password']??''))) redirect('index.php');
    MessageHandler::setError('Неверный логин или пароль.');
    redirect('login.php');
}
includeTemplate('pages/login.php',['flash'=>MessageHandler::getAndClear()]);
