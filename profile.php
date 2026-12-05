<?php
require __DIR__.'/config.php';
if (!isLoggedIn()) redirect('login.php');
$uid=(int)$_SESSION['user_id'];
$user=(new User($pdo))->getById($uid);
if (!$user) { http_response_code(403); exit('Нет доступа.'); }
includeTemplate('pages/profile.php',['user'=>$user,'badges'=>(new Badge($pdo))->forStudent($uid),'results'=>(new Quiz($pdo))->getStudentResults($uid)]);
