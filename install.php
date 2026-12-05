<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/config.php';
if(!extension_loaded('mbstring')) exit("Required: mbstring\n");
if($pdo->query('SHOW TABLES')->fetchColumn()!==false) exit("Database is not empty. Installation refused.\n");
foreach(explode(';',file_get_contents(__DIR__.'/database/schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
echo "Login: "; $username=trim(fgets(STDIN));
echo "Password (input visible): "; $password=rtrim(fgets(STDIN),"\r\n");
(new User($pdo))->createUser(['username'=>$username,'password'=>$password,'first_name'=>'Администратор','last_name'=>'LMS','role'=>'admin']);
echo "Installed.\n";
