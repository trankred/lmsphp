<?php
declare(strict_types=1);
final class DeleteService extends BaseModel {
    public function remove(string $type,int $id,int $actor): void {
        $table=['user'=>'users','course'=>'courses','quiz'=>'quizzes'][$type]??null;
        if (!$table || $id<1 || ($type==='user' && $id===$actor)) throw new DomainException('Удаление запрещено.');
        $this->pdo->beginTransaction();
        try {
            $item=$this->fetchOne("SELECT * FROM $table WHERE id=? FOR UPDATE",[$id]);
            if (!$item) throw new DomainException('Объект не найден.');
            if ($type==='user') {
                if ((new Badge($this->pdo))->available() && $this->fetchOne('SELECT badge_id FROM student_badges WHERE student_id=? LIMIT 1',[$id])) throw new DomainException('Нельзя удалить пользователя с наградами.');
                if ($item['role']==='admin' || (int)$item['total_points']!==0 || (int)$item['score']!==0) throw new DomainException('Нельзя удалить администратора или пользователя с баллами.');
                $history=$this->fetchOne('SELECT id FROM quiz_attempts WHERE student_id=? LIMIT 1 FOR UPDATE',[$id]);
            } elseif ($type==='quiz') {
                $history=$this->fetchOne('SELECT id FROM quiz_attempts WHERE quiz_id=? LIMIT 1 FOR UPDATE',[$id]);
            } else {
                $this->fetchAll('SELECT id FROM quizzes WHERE course_id=? FOR UPDATE',[$id]);
                $history=$this->fetchOne('SELECT a.id FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id WHERE q.course_id=? LIMIT 1 FOR UPDATE',[$id]);
            }
            if ($history) throw new DomainException('Удаление запрещено: имеются результаты обучения.');
            $this->execute("DELETE FROM $table WHERE id=?",[$id]);
            $this->pdo->commit();
        } catch(Throwable $e) { if($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
}
