<?php
declare(strict_types=1);
final class MessageHandler {
    public static function set(string $message, string $type = 'info'): void {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
    public static function setSuccess(string $message): void { self::set($message, 'success'); }
    public static function setError(string $message): void { self::set($message, 'danger'); }
    public static function getAndClear(): array {
        $message = $_SESSION['flash'] ?? ['message' => null, 'type' => 'info'];
        unset($_SESSION['flash']);
        return $message;
    }
}
