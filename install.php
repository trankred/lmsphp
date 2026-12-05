<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/config.php';
if(!extension_loaded('mbstring')) exit("Required: mbstring\n");
if($pdo->query('SHOW TABLES')->fetchColumn()!==false) exit("Database is not empty. Installation refused.\n");
echo "Login: "; $username=trim(fgets(STDIN));
echo "Password (input visible): "; $password=rtrim(fgets(STDIN),"\r\n");
if ($username==='' || mb_strlen($username)>50 || strlen($password)<8 || strlen($password)>72 || str_contains($password,chr(0))) { fwrite(STDERR,"Invalid credentials\n"); exit(1); }
foreach(explode(';',file_get_contents(__DIR__.'/database/schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
(new User($pdo))->createUser(['username'=>$username,'password'=>$password,'first_name'=>'Администратор','last_name'=>'LMS','role'=>'admin']);
echo "Installed.\n";
