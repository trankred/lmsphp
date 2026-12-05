<?php
require __DIR__.'/../utils/RichText.php';
require __DIR__.'/../utils/Security.php';
function check(bool $ok): void { if(!$ok) throw new RuntimeException('Test failed'); }
check(RichText::render('<b>text</b>')==='<b>text</b>');
check(!str_contains(RichText::render('<img src=x onerror=alert(1)>'),'<img'));
check(!str_contains(RichText::render('<b onclick=x>test</b>'),'<b onclick'));
check(Security::escape('<script>')==='&lt;script&gt;');
$_SESSION=[]; $token=Security::csrfToken(); check(Security::verifyCsrf($token)); check(!Security::verifyCsrf('wrong'));
echo "Smoke tests passed\n";
