<?php
declare(strict_types=1);
final class QuizService extends BaseModel {
    public function hasAccess(int $quiz,int $user): bool {
        return $this->fetchOne("SELECT q.id FROM quizzes q JOIN users u ON u.id=? WHERE q.id=? AND (u.role='admin' OR (u.role='student' AND EXISTS (SELECT 1 FROM course_enrollments e WHERE e.course_id=q.course_id AND e.student_id=u.id)))",[$user,$quiz])!==null;
    }
    public function processQuizAttempt(int $quiz,int $user,array $answers): array {
        $this->pdo->beginTransaction();
        try {
            $q=$this->fetchOne('SELECT id,course_id FROM quizzes WHERE id=? FOR UPDATE',[$quiz]);
            if (!$q) throw new DomainException('Тест не найден.');
            $u=$this->fetchOne('SELECT id,role FROM users WHERE id=? FOR UPDATE',[$user]);
            if (!$u || !in_array($u['role'],['admin','student'],true)) throw new DomainException('Нет доступа.');
            $preview=$u['role']==='admin';
            if (!$preview) {
                if (!$this->fetchOne('SELECT id FROM course_enrollments WHERE course_id=? AND student_id=? FOR UPDATE',[(int)$q['course_id'],$user])) throw new DomainException('Вы не зачислены на курс.');
                $previous=$this->fetchOne('SELECT id,score FROM quiz_attempts WHERE quiz_id=? AND student_id=? FOR UPDATE',[$quiz,$user]);
                if ($previous) {
                    $this->pdo->commit();
                    return ['attempt_id'=>(int)$previous['id'],'score'=>(int)$previous['score'],'already_attempted'=>true,'preview'=>false];
                }
            }
            $questions=$this->fetchAll('SELECT * FROM questions WHERE quiz_id=? ORDER BY id FOR UPDATE',[$quiz]);
            if (!$questions) throw new DomainException('В тесте нет вопросов.');
            $known=array_column($questions,null,'id');
            foreach ($answers as $id=>$answer) {
                if (!isset($known[$id]) || !is_string($answer) || !in_array($answer,['a','b','c','d'],true) || trim((string)$known[$id]['option_'.$answer])==='') throw new InvalidArgumentException('Некорректный ответ.');
            }
            $score=0; $max=0; $details=[];
            foreach ($questions as $question) {
                $id=(int)$question['id'];
                $points=(int)$question['points'];
                if ($points<1 || $points>10) throw new DomainException('Некорректные баллы вопроса.');
                $selected=$answers[$id]??null;
                $correct=$selected!==null && $selected===$question['correct_answer'];
                $max+=$points;
                if ($correct) $score+=$points;
                $details[]=['question_id'=>$id,'selected_answer'=>$selected,'is_correct'=>$correct];
            }
            $attempt=null;
            if (!$preview) {
                $this->execute('INSERT INTO quiz_attempts(quiz_id,student_id,score) VALUES (?,?,?)',[$quiz,$user,$score]);
                $attempt=(int)$this->pdo->lastInsertId();
                foreach ($details as $answer) {
                    if ($answer['selected_answer']===null) continue;
                    $this->execute('INSERT INTO student_answers(attempt_id,question_id,selected_answer,is_correct) VALUES (?,?,?,?)',[$attempt,$answer['question_id'],$answer['selected_answer'],(int)$answer['is_correct']]);
                }
                $this->execute('UPDATE users SET total_points=COALESCE(total_points,0)+? WHERE id=?',[$score,$user]);
            }
            $this->pdo->commit();
            return ['attempt_id'=>$attempt,'score'=>$score,'max_score'=>$max,'answers'=>$details,'already_attempted'=>false,'preview'=>$preview];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }
}
