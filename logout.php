<?php
require __DIR__.'/config.php';
Security::requirePost();
(new AuthService($pdo))->logout();
redirect('login.php');
