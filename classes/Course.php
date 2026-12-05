<?php
declare(strict_types=1);
final class Course extends BaseModel {
    public function getById(int $id): ?array { return $this->fetchOne('SELECT * FROM courses WHERE id=?',[$id]); }
    public function getAllCourses(): array {
        return $this->fetchAll('SELECT c.*, (SELECT COUNT(*) FROM course_enrollments e WHERE e.course_id=c.id) AS student_count,(SELECT COUNT(*) FROM quizzes q WHERE q.course_id=c.id) AS quiz_count FROM courses c ORDER BY c.title,c.id');
    }
    public function getCatalogForStudent(int $student): array {
        return $this->fetchAll('SELECT c.*, (SELECT COUNT(*) FROM course_enrollments e WHERE e.course_id=c.id) AS student_count, (SELECT COUNT(*) FROM quizzes q WHERE q.course_id=c.id) AS quiz_count, (SELECT COUNT(*) FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id WHERE q.course_id=c.id AND a.student_id=?) AS completed_quizzes FROM courses c ORDER BY c.title,c.id',[$student]);
    }
    public function getUserCourses(int $student): array {
        return $this->fetchAll('SELECT c.* FROM courses c JOIN course_enrollments e ON e.course_id=c.id WHERE e.student_id=? ORDER BY c.title,c.id',[$student]);
    }
    public function isEnrolled(int $course,int $student): bool {
        return $this->fetchOne('SELECT id FROM course_enrollments WHERE course_id=? AND student_id=?',[$course,$student])!==null;
    }
    public function enrollStudent(int $course,int $student): void {
        $this->execute("INSERT INTO course_enrollments(course_id,student_id) SELECT c.id,u.id FROM courses c JOIN users u ON u.id=? AND u.role='student' WHERE c.id=? ON DUPLICATE KEY UPDATE enrolled_at=course_enrollments.enrolled_at",[$student,$course]);
        if (!$this->isEnrolled($course,$student)) throw new DomainException('Зачисление невозможно.');
    }
    private function title(string $title): string {
        $title=trim($title);
        if ($title==='' || mb_strlen($title)>255) throw new InvalidArgumentException('Некорректное название курса.');
        return $title;
    }
    public function createCourse(string $title,string $description,int $creator): int {
        $this->execute('INSERT INTO courses(title,description,created_by) VALUES (?,?,?)',[$this->title($title),$description,$creator]);
        return (int)$this->pdo->lastInsertId();
    }
    public function updateCourse(int $id,string $title,string $description): void {
        $this->execute('UPDATE courses SET title=?,description=? WHERE id=?',[$this->title($title),$description,$id]);
    }
    public function getStudents(int $course,string $sort='name',string $direction='asc'): array {
        $order=['name'=>'u.last_name','score'=>'course_points','progress'=>'completed_quizzes','username'=>'u.username'][$sort]??'u.last_name';
        $dir=$direction==='desc'?'DESC':'ASC';
        return $this->fetchAll("SELECT u.id,u.username,u.first_name,u.last_name,e.enrolled_at,COALESCE(SUM(a.score),0) AS course_points,COUNT(a.id) AS completed_quizzes FROM course_enrollments e JOIN users u ON u.id=e.student_id LEFT JOIN quizzes q ON q.course_id=e.course_id LEFT JOIN quiz_attempts a ON a.quiz_id=q.id AND a.student_id=u.id WHERE e.course_id=? GROUP BY u.id,u.username,u.first_name,u.last_name,e.enrolled_at ORDER BY $order $dir,u.first_name,u.id",[$course]);
    }
    public function getGradebook(int $course): array {
        return $this->fetchAll('SELECT a.student_id,a.quiz_id,a.score,a.attempted_at FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id JOIN course_enrollments e ON e.course_id=q.course_id AND e.student_id=a.student_id WHERE q.course_id=?',[$course]);
    }
    public function getCoursesCount(): int { return (int)$this->fetchOne('SELECT COUNT(*) AS n FROM courses')['n']; }
}
