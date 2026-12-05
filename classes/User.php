<?php
declare(strict_types=1);
final class User extends BaseModel {
    private const FIELDS = 'id, username, email, first_name, last_name, role, total_points, created_at, updated_at';
    public function getById(int $id): ?array {
        return $this->fetchOne('SELECT '.self::FIELDS.' FROM users WHERE id=?', [$id]);
    }
    public function getAllUsers(): array {
        return $this->fetchAll('SELECT '.self::FIELDS.', (SELECT COALESCE(SUM(a.score),0) FROM quiz_attempts a WHERE a.student_id=users.id AND a.attempted_at>=CURRENT_DATE AND a.attempted_at<CURRENT_DATE+INTERVAL 1 DAY) AS today_points FROM users ORDER BY last_name,first_name,id');
    }
    public function getStudents(): array {
        return $this->fetchAll('SELECT '.self::FIELDS." FROM users WHERE role='student' ORDER BY last_name,first_name,id");
    }
    private function validate(array $d): array {
        $username=trim((string)($d['username']??''));
        $first=trim((string)($d['first_name']??''));
        $last=trim((string)($d['last_name']??''));
        $email=trim((string)($d['email']??''));
        $role=$d['role']??'student';
        foreach ([$username,$first,$last] as $v) {
            if ($v==='' || mb_strlen($v)>50) throw new InvalidArgumentException('Заполните логин, имя и фамилию (до 50 символов).');
        }
        if ($email!=='' && (strlen($email)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL))) throw new InvalidArgumentException('Некорректный email.');
        if (!in_array($role,['student','admin'],true)) throw new InvalidArgumentException('Некорректная роль.');
        return [$username,$email===''?null:$email,$first,$last,$role];
    }
    private function hash(string $password): string {
        if (strlen($password)<8 || strlen($password)>72 || str_contains($password,chr(0))) throw new InvalidArgumentException('Пароль: от 8 до 72 байт.');
        return password_hash($password,PASSWORD_DEFAULT);
    }
    public function createUser(array $d): int {
        $v=$this->validate($d);
        $v[]=$this->hash((string)($d['password']??''));
        $this->execute('INSERT INTO users (username,email,first_name,last_name,role,password) VALUES (?,?,?,?,?,?)',$v);
        return (int)$this->pdo->lastInsertId();
    }
    public function updateUser(int $id,array $d): void {
        $this->pdo->beginTransaction();
        try {
            $old=$this->fetchOne('SELECT role FROM users WHERE id=? FOR UPDATE',[$id]);
            if (!$old) throw new DomainException('Пользователь не найден.');
            $v=$this->validate($d);
            if ($old['role']!==$v[4]) throw new DomainException('Изменение роли существующего пользователя пока запрещено.');
            $sql='UPDATE users SET username=?,email=?,first_name=?,last_name=?,role=?';
            if (($d['password']??'')!=='') { $sql.=',password=?'; $v[]=$this->hash((string)$d['password']); }
            $v[]=$id;
            $this->execute($sql.' WHERE id=?',$v);
            $this->pdo->commit();
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }
    public function getTopStudents(int $limit=10): array {
        return $this->fetchAll('SELECT '.self::FIELDS." FROM users WHERE role='student' ORDER BY total_points DESC,id LIMIT ?",[max(1,min(100,$limit))]);
    }
    public function getUsersCount(): int {
        return (int)$this->fetchOne('SELECT COUNT(*) AS n FROM users')['n'];
    }
}
