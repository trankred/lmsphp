<?php
declare(strict_types=1);
final class SlideProgress extends BaseModel {
    public function available(): bool {
        return $this->fetchOne("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='slide_completions'")!==null;
    }
    public function completed(int $course,int $student): array {
        if(!$this->available()) return [];
        return array_map('intval',array_column($this->fetchAll('SELECT p.slide_id FROM slide_completions p JOIN slides s ON s.id=p.slide_id WHERE s.course_id=? AND p.student_id=?',[$course,$student]),'slide_id'));
    }
    public function catalog(int $student): array {
        $completed=$this->available()?'(SELECT COUNT(*) FROM slide_completions p WHERE p.slide_id=s.id AND p.student_id=?)':'0';
        $rows=$this->fetchAll("SELECT s.course_id,COUNT(*) AS total,SUM($completed) AS done FROM slides s GROUP BY s.course_id",$completed==='0'?[]:[$student]);
        return array_column($rows,null,'course_id');
    }
    public function mark(int $course,int $slide,int $student): void {
        $sql="SELECT s.id FROM slides s JOIN course_enrollments e ON e.course_id=s.course_id JOIN users u ON u.id=e.student_id AND u.role='student' WHERE s.course_id=? AND s.id=? AND e.student_id=?";
        if(!$this->fetchOne($sql,[$course,$slide,$student])) throw new DomainException('Нет доступа к материалу.');
        if(!$this->available()) $this->pdo->exec("CREATE TABLE IF NOT EXISTS slide_completions (\n slide_id INT NOT NULL,\n student_id INT NOT NULL,\n completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,\n PRIMARY KEY(slide_id,student_id),\n KEY student_progress(student_id),\n FOREIGN KEY(slide_id) REFERENCES slides(id) ON DELETE CASCADE,\n FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $this->execute("INSERT INTO slide_completions(slide_id,student_id) SELECT s.id,u.id FROM slides s JOIN course_enrollments e ON e.course_id=s.course_id JOIN users u ON u.id=e.student_id AND u.role='student' WHERE s.course_id=? AND s.id=? AND u.id=? ON DUPLICATE KEY UPDATE completed_at=slide_completions.completed_at",[$course,$slide,$student]);
    }
}
