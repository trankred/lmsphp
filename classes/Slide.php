<?php
declare(strict_types=1);
final class Slide extends BaseModel {
    public function getById(int $id): ?array { return $this->fetchOne('SELECT * FROM slides WHERE id=?',[$id]); }
    public function getByCourse(int $course): array { return $this->fetchAll('SELECT * FROM slides WHERE course_id=? ORDER BY slide_order,id',[$course]); }
    private function title(string $title): string {
        $title=trim($title);
        if ($title==='' || mb_strlen($title)>255) throw new InvalidArgumentException('Некорректное название слайда.');
        return $title;
    }
    private function edit(int $course,callable $fn): mixed {
        $this->pdo->beginTransaction();
        try {
            if (!$this->fetchOne('SELECT id FROM courses WHERE id=? FOR UPDATE',[$course])) throw new DomainException('Курс не найден.');
            $result=$fn();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
    public function createSlide(int $course,string $title,string $content): int {
        return $this->edit($course,function() use($course,$title,$content): int {
            $order=(int)$this->fetchOne('SELECT COALESCE(MAX(slide_order),0) AS n FROM slides WHERE course_id=?',[$course])['n']+1;
            $this->execute('INSERT INTO slides(course_id,title,content,slide_order) VALUES (?,?,?,?)',[$course,$this->title($title),$content,$order]);
            return (int)$this->pdo->lastInsertId();
        });
    }
    public function updateSlide(int $course,int $id,string $title,string $content): void {
        $this->edit($course,function() use($course,$id,$title,$content): void {
            $this->execute('UPDATE slides SET title=?,content=? WHERE id=? AND course_id=?',[$this->title($title),$content,$id,$course]);
        });
    }
    private function writeOrder(int $course,array $ids): void {
        foreach ($ids as $i=>$id) $this->execute('UPDATE slides SET slide_order=? WHERE id=? AND course_id=?',[$i+1,$id,$course]);
    }
    public function reorderSlides(int $course,array $ids): void {
        $this->edit($course,function() use($course,$ids): void {
            $ids=array_values($ids);
            foreach ($ids as $id) if (!is_int($id) || $id<1) throw new InvalidArgumentException('Некорректный ID слайда.');
            $existing=array_map('intval',array_column($this->getByCourse($course),'id'));
            $sorted=$ids; sort($sorted); sort($existing);
            if ($sorted!==$existing) throw new InvalidArgumentException('Передайте все слайды данного курса без повторений.');
            $this->writeOrder($course,$ids);
        });
    }
    public function deleteSlide(int $course,int $id): void {
        $this->edit($course,function() use($course,$id): void {
            $this->execute('DELETE FROM slides WHERE id=? AND course_id=?',[$id,$course]);
            $this->writeOrder($course,array_map('intval',array_column($this->getByCourse($course),'id')));
        });
    }
}
