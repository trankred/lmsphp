<?php
declare(strict_types=1);

final class Security {
    public static function escape(?string $value): string {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    public static function csrfToken(): string {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }
    public static function verifyCsrf(mixed $token): bool {
        return is_string($token) && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
    public static function requirePost(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405); exit;
        }
        if (!self::verifyCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(403); exit('Недействительный запрос.');
        }
    }
}
