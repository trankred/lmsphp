<?php
declare(strict_types=1);

final class AuthService extends BaseModel {
    public function login(string $username, string $password): bool {
        $user = $this->fetchOne('SELECT id, username, password, first_name, last_name, role FROM users WHERE username = ?', [trim($username)]);
        if (!$user || !password_verify($password, $user['password'])) return false;
        if (!in_array($user['role'], ['admin', 'student'], true)) return false;
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->execute('UPDATE users SET password = ? WHERE id = ? AND password = ?', [password_hash($password, PASSWORD_DEFAULT), (int)$user['id'], $user['password']]);
        }
        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => (int)$user['id'], 'username' => $user['username'],
            'first_name' => $user['first_name'], 'last_name' => $user['last_name'],
            'role' => $user['role'],
        ];
        return true;
    }
    public function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $params['path'],
                'domain' => $params['domain'], 'secure' => $params['secure'],
                'httponly' => $params['httponly'], 'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
