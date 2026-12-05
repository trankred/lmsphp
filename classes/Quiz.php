<?php
declare(strict_types=1);
final class Quiz extends BaseModel {
    public function getById(int $id): ?array { return $this->fetchOne('SELECT * FROM quizzes WHERE id=?',[$id]); }
    public function getByCourse(int $course): array {
        return $this->fetchAll('SELECT q.*, (SELECT COUNT(*) FROM questions WHERE quiz_id=q.id) AS question_count,(SELECT COALESCE(SUM(points),0) FROM questions WHERE quiz_id=q.id) AS max_score FROM quizzes q WHERE q.course_id=? ORDER BY q.id',[$course]);
    }
    public function getQuestions(int $quiz,bool $includeCorrect=false): array {
        $fields='id,quiz_id,question_text,option_a,option_b,option_c,option_d,points';
        if ($includeCorrect) $fields.=',correct_answer';
        return $this->fetchAll("SELECT $fields FROM questions WHERE quiz_id=? ORDER BY id",[$quiz]);
    }
    public function getPreviousAttempt(int $quiz,int $student): ?array {
        return $this->fetchOne('SELECT * FROM quiz_attempts WHERE quiz_id=? AND student_id=?',[$quiz,$student]);
    }
    public function hasAttempted(int $quiz,int $student): bool { return $this->getPreviousAttempt($quiz,$student)!==null; }
    public function getMaxScore(int $quiz): int {
        return (int)$this->fetchOne('SELECT COALESCE(SUM(points),0) AS n FROM questions WHERE quiz_id=?',[$quiz])['n'];
    }
    public function getQuestionCount(int $quiz): int {
        return (int)$this->fetchOne('SELECT COUNT(*) AS n FROM questions WHERE quiz_id=?',[$quiz])['n'];
    }
    private function title(string $title): string {
        $title=trim($title);
        if ($title==='' || mb_strlen($title)>255) throw new InvalidArgumentException('Некорректное название теста.');
        return $title;
    }
    public function createQuiz(int $course,string $title,string $description,int $creator): int {
        $this->execute('INSERT INTO quizzes(course_id,title,description,created_by) VALUES (?,?,?,?)',[$course,$this->title($title),$description,$creator]);
        return (int)$this->pdo->lastInsertId();
    }
    public function updateQuiz(int $id,string $title,string $description): void {
        $this->execute('UPDATE quizzes SET title=?,description=? WHERE id=?',[$this->title($title),$description,$id]);
    }
    private function questionData(array $d): array {
        $text=trim((string)($d['question_text']??''));
        if ($text==='' || strlen($text)>60000) throw new InvalidArgumentException('Некорректный текст вопроса.');
        $options=[];
        foreach (['a','b','c','d'] as $key) {
            $v=trim((string)($d['option_'.$key]??''));
            if (mb_strlen($v)>255 || ($v==='' && in_array($key,['a','b'],true))) throw new InvalidArgumentException('Заполните варианты A и B; максимум 255 символов.');
            $options[$key]=$v===''?null:$v;
        }
        $correct=$d['correct_answer']??'';
        if (!is_string($correct) || !isset($options[$correct])) throw new InvalidArgumentException('Выберите существующий правильный ответ.');
        $points=filter_var($d['points']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10]]);
        if ($points===false) throw new InvalidArgumentException('Баллы: от 1 до 10.');
        return [$text,...array_values($options),$correct,$points];
    }
    private function editQuestions(int $quiz,callable $fn): mixed {
        $this->pdo->beginTransaction();
        try {
            if (!$this->fetchOne('SELECT id FROM quizzes WHERE id=? FOR UPDATE',[$quiz])) throw new DomainException('Тест не найден.');
            if ($this->fetchOne('SELECT id FROM quiz_attempts WHERE quiz_id=? LIMIT 1',[$quiz])) throw new DomainException('Нельзя изменять вопросы теста после первой попытки.');
            $result=$fn();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
    public function addQuestion(int $quiz,array $d): int {
        $v=$this->questionData($d);
        return $this->editQuestions($quiz,function() use($quiz,$v): int {
            $this->execute('INSERT INTO questions(quiz_id,question_text,option_a,option_b,option_c,option_d,correct_answer,points) VALUES (?,?,?,?,?,?,?,?)',[$quiz,...$v]);
            return (int)$this->pdo->lastInsertId();
        });
    }
    public function updateQuestion(int $quiz,int $id,array $d): void {
        $v=$this->questionData($d);
        $this->editQuestions($quiz,function() use($quiz,$id,$v): void {
            if (!$this->fetchOne('SELECT id FROM questions WHERE id=? AND quiz_id=?',[$id,$quiz])) throw new DomainException('Вопрос не найден.');
            $this->execute('UPDATE questions SET question_text=?,option_a=?,option_b=?,option_c=?,option_d=?,correct_answer=?,points=? WHERE id=? AND quiz_id=?',[...$v,$id,$quiz]);
        });
    }
    public function deleteQuestion(int $quiz,int $id): void {
        $this->editQuestions($quiz,function() use($quiz,$id): void {
            $this->execute('DELETE FROM questions WHERE id=? AND quiz_id=?',[$id,$quiz]);
        });
    }
    public function getQuizStats(int $quiz): array {
        return $this->fetchOne('SELECT COUNT(*) AS attempts,COALESCE(AVG(score),0) AS average_score,COALESCE(MAX(score),0) AS best_score FROM quiz_attempts WHERE quiz_id=?',[$quiz]);
    }
    public function getStudentResults(int $student): array {
        return $this->fetchAll('SELECT a.*,q.title AS quiz_title,c.id AS course_id,c.title AS course_title,(SELECT COALESCE(SUM(points),0) FROM questions WHERE quiz_id=q.id) AS max_score FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id JOIN courses c ON c.id=q.course_id WHERE a.student_id=? ORDER BY a.attempted_at DESC,a.id DESC',[$student]);
    }
}
