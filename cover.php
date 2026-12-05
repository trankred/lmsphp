<?php
require __DIR__.'/config.php';
if(!isLoggedIn()){http_response_code(403);exit;}
$cover=(new CourseCover($pdo))->get((int)($_GET['id']??0));
if(!$cover||!in_array($cover['mime'],['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
header('Content-Type: '.$cover['mime']);
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, no-store');
echo $cover['image_data'];
