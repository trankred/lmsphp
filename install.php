<?php
declare(strict_types=1);
require __DIR__.'/config.php';
if(PHP_SAPI!=='cli'){
    header('Cache-Control: no-store');
    $secret=$config['install_token']??'';
    if(!is_string($secret)||strlen($secret)<24){http_response_code(403);exit('Укажите install_token (не менее 24 символов) в config.local.php.');}
    $error='';
    $lock='lms_install_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
    $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if(in_array('users',$tables,true)&&(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()>0){http_response_code(403);exit('Установка закрыта: пользователи уже существуют.');}
    if($_SERVER['REQUEST_METHOD']==='POST'){
        Security::requirePost();
        $token=$_POST['install_token']??'';
        if(!is_string($token)||!hash_equals($secret,$token)){http_response_code(403);exit('Неверный ключ установки.');}
        $username=trim((string)($_POST['username']??''));
        $password=(string)($_POST['password']??'');
        if($username===''||mb_strlen($username)>50||strlen($password)<8||strlen($password)>72||str_contains($password,chr(0))) $error='Проверьте логин и пароль (8–72 байта).';
        else {
            $stmt=$pdo->prepare('SELECT GET_LOCK(?,10)');$stmt->execute([$lock]);
            if((int)$stmt->fetchColumn()!==1){http_response_code(503);exit('Установка занята. Повторите позже.');}
            try{
                $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                if(!$tables){
                    foreach(explode(';',file_get_contents(__DIR__.'/database/schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
                }else{
                    $required=['users','courses','course_enrollments','quizzes','questions','quiz_attempts','slides','student_answers'];
                    if(array_diff($required,$tables)) throw new DomainException('Схема базы неполная. Проверьте импорт SQL.');
                }
                if((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()>0) throw new DomainException('Установка закрыта: пользователи уже существуют.');
                (new User($pdo))->createUser(['username'=>$username,'password'=>$password,'first_name'=>'Администратор','last_name'=>'LMS','role'=>'admin']);
                MessageHandler::setSuccess('Администратор создан. Удалите install_token из config.local.php.');
                redirect('login.php');
            }catch(DomainException|InvalidArgumentException $ex){$error=$ex->getMessage();}
            catch(Throwable $ex){error_log('LMS install failed: '.$ex->getCode());$error='Ошибка установки. Проверьте схему базы и журнал PHP.';}
            finally{$stmt=$pdo->prepare('SELECT RELEASE_LOCK(?)');$stmt->execute([$lock]);}
        }
    }
    ?><!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Установка LMS</title><style>body{font:16px system-ui;max-width:440px;margin:50px auto;padding:20px}label{display:block;margin:16px 0}input{box-sizing:border-box;width:100%;padding:10px}button{padding:12px 20px}</style><h1>Создание администратора LMS</h1><p>Введите ключ установки из config.local.php и придумайте логин и пароль.</p><?php if($error!==''):?><p><?=e($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(generateCSRFToken())?>"><label>Ключ установки<input type="password" name="install_token" required autocomplete="off"></label><label>Логин<input name="username" required maxlength="50" autocomplete="username"></label><label>Пароль<input type="password" name="password" required minlength="8" autocomplete="new-password"></label><button>Создать администратора</button></form></html><?php
    exit;
}
if(!extension_loaded('mbstring')) exit("Required: mbstring\n");
if($pdo->query('SHOW TABLES')->fetchColumn()!==false) exit("Database is not empty. Installation refused.\n");
echo "Login: "; $username=trim(fgets(STDIN));
echo "Password (input visible): "; $password=rtrim(fgets(STDIN),"\r\n");
if ($username==='' || mb_strlen($username)>50 || strlen($password)<8 || strlen($password)>72 || str_contains($password,chr(0))) { fwrite(STDERR,"Invalid credentials\n"); exit(1); }
foreach(explode(';',file_get_contents(__DIR__.'/database/schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
(new User($pdo))->createUser(['username'=>$username,'password'=>$password,'first_name'=>'Администратор','last_name'=>'LMS','role'=>'admin']);
echo "Installed.\n";
