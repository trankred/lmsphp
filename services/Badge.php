<?php
declare(strict_types=1);
final class Badge extends BaseModel {
    public const ICONS=['star'=>'★','trophy'=>'🏆','medal'=>'🏅','book'=>'📚','rocket'=>'🚀','spark'=>'✦'];
    public function available(): bool {
        return (int)$this->fetchOne("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('badges','student_badges')")['n']===2;
    }
    public function install(): void {
        if($this->available()) return;
        $sql=file_get_contents(__DIR__.'/../database/upgrade-badges.sql');
        if($sql===false) throw new DomainException('Не найден файл миграции наград.');
        foreach(explode(';',$sql) as $statement) if(trim($statement)!=='') $this->pdo->exec($statement);
    }
    private function fields(array $data): array {
        $title=trim((string)($data['title']??''));
        $description=trim((string)($data['description']??''));
        $icon=(string)($data['icon']??'star');
        if($title===''||mb_strlen($title)>100||mb_strlen($description)>500||!isset(self::ICONS[$icon])) throw new InvalidArgumentException('Проверьте название, описание и иконку награды.');
        return [$title,$description,$icon];
    }
    public function create(array $data): int {
        $fields=$this->fields($data);$this->install();
        $this->execute('INSERT INTO badges(title,description,icon) VALUES(?,?,?)',$fields);
        return (int)$this->pdo->lastInsertId();
    }
    public function update(int $id,array $data): void {
        $fields=$this->fields($data);
        if(!$this->available()||!$this->fetchOne('SELECT id FROM badges WHERE id=?',[$id])) throw new DomainException('Награда не найдена.');
        $fields[]=$id;$this->execute('UPDATE badges SET title=?,description=?,icon=? WHERE id=?',$fields);
    }
    public function all(): array {
        return $this->available()?$this->fetchAll('SELECT b.*, (SELECT COUNT(*) FROM student_badges a WHERE a.badge_id=b.id) AS award_count FROM badges b ORDER BY b.title,b.id'):[];
    }
    public function award(int $badge,int $student,int $actor,string $reason=''): void {
        $reason=trim($reason);
        if(mb_strlen($reason)>500) throw new InvalidArgumentException('Причина: максимум 500 символов.');
        if(!$this->available()) throw new DomainException('Сначала создайте награду.');
        $this->pdo->beginTransaction();
        try {
            if(!$this->fetchOne("SELECT id FROM users WHERE id=? AND role='admin' FOR UPDATE",[$actor])) throw new DomainException('Выдавать награды может только администратор.');
            if(!$this->fetchOne("SELECT id FROM users WHERE id=? AND role='student' FOR UPDATE",[$student])) throw new DomainException('Учащийся не найден.');
            if(!$this->fetchOne('SELECT id FROM badges WHERE id=? FOR UPDATE',[$badge])) throw new DomainException('Награда не найдена.');
            if($this->fetchOne('SELECT badge_id FROM student_badges WHERE badge_id=? AND student_id=?',[$badge,$student])) throw new DomainException('Эта награда уже выдана учащемуся.');
            $this->execute('INSERT INTO student_badges(badge_id,student_id,awarded_by,reason) VALUES(?,?,?,?)',[$badge,$student,$actor,$reason]);
            $this->pdo->commit();
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    public function forStudent(int $student): array {
        return $this->available()?$this->fetchAll('SELECT b.*,a.awarded_at,a.reason FROM student_badges a JOIN badges b ON b.id=a.badge_id WHERE a.student_id=? ORDER BY a.awarded_at DESC,b.id',[$student]):[];
    }
    public function history(): array {
        return $this->available()?$this->fetchAll("SELECT b.title,u.username,u.first_name,u.last_name,a.awarded_at,a.reason,v.username AS actor FROM student_badges a JOIN badges b ON b.id=a.badge_id JOIN users u ON u.id=a.student_id LEFT JOIN users v ON v.id=a.awarded_by ORDER BY a.awarded_at DESC,a.student_id,a.badge_id LIMIT 200"):[];
    }
}
