<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $class)) return;
    foreach (['classes', 'services', 'utils'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
$local = __DIR__ . '/config.local.php';
if (!is_file($local)) {
    http_response_code(503);
    exit('Создайте config.local.php на основе config.example.php.');
}
$config = require $local;
ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
define('BASE_URL', rtrim((string)($config['base_url'] ?? ''), '/'));
define('SITE_URL', BASE_URL);
define('SITE_NAME', 'LMS Platform');
if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path' => BASE_URL === '' ? '/' : BASE_URL . '/',
    ]);
    session_start();
}
try {
    $pdo = new PDO($config['dsn'], $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $ex) {
    error_log('LMS database connection failed: ' . $ex->getCode());
    http_response_code(503); exit('База данных недоступна.');
}
if (isset($_SESSION['user_id'])) {
    $current=(new User($pdo))->getById((int)$_SESSION['user_id']);
    if (!$current || !in_array($current['role'],['admin','student'],true)) $_SESSION=[];
    else foreach (['role','username','first_name','last_name'] as $key) $_SESSION[$key]=$current[$key];
}
function e(mixed $value): string { return Security::escape((string)($value ?? '')); }
function escape(mixed $value): string { return e($value); }
function isLoggedIn(): bool { return isset($_SESSION['user_id']); }
function isAdmin(): bool { return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin'; }
function generateCSRFToken(): string { return Security::csrfToken(); }
function verifyCSRFToken(mixed $token): bool { return Security::verifyCsrf($token); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void {
    if (!preg_match('~^[a-zA-Z0-9_/-]+\\.php(?:\\?[^\\r\\n]*)?$~D', $path) || str_starts_with($path, '/') || str_contains($path, '..')) {
        throw new InvalidArgumentException('Invalid redirect');
    }
    header('Location: ' . url($path), true, 303); exit;
}
function includeTemplate(string $template, array $data = []): void {
    if (!preg_match('~^[a-zA-Z0-9_/-]+\\.php$~D', $template)) throw new InvalidArgumentException('Invalid template');
    $file = __DIR__ . '/templates/main/' . $template;
    if (!is_file($file)) $file = __DIR__ . '/templates/admin/' . $template;
    if (!is_file($file)) throw new RuntimeException('Template not found: ' . $template);
    extract($data, EXTR_SKIP);
    require $file;
}
