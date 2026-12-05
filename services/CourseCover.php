<?php
declare(strict_types=1);
final class CourseCover extends BaseModel {
    public function available(): bool {
        return $this->fetchOne("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='course_covers'")!==null;
    }
    public function ids(): array {
        return $this->available()?array_map('intval',array_column($this->fetchAll('SELECT course_id FROM course_covers'),'course_id')):[];
    }
    public function get(int $course): ?array {
        return $this->available()?$this->fetchOne('SELECT mime,image_data FROM course_covers WHERE course_id=?',[$course]):null;
    }
    public function upload(int $course,array $file): void {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new InvalidArgumentException('Не удалось загрузить файл. Проверьте лимиты PHP.');
        $tmp=$file['tmp_name']??'';
        if(!is_string($tmp)||!is_uploaded_file($tmp)) throw new InvalidArgumentException('Некорректная загрузка.');
        $size=filesize($tmp);
        if($size===false||$size<1||$size>2*1024*1024) throw new InvalidArgumentException('Размер изображения: не более 2 МБ.');
        $info=@getimagesize($tmp);
        if(!$info||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)||$info[0]>4096||$info[1]>4096) throw new InvalidArgumentException('Допустимы JPEG, PNG, WebP до 4096 × 4096 пикселей.');
        $data=file_get_contents($tmp);
        if($data===false) throw new InvalidArgumentException('Не удалось прочитать изображение.');
        if(!$this->available()) $this->pdo->exec("CREATE TABLE IF NOT EXISTS course_covers (\n course_id INT NOT NULL PRIMARY KEY,\n mime VARCHAR(32) NOT NULL,\n image_data MEDIUMBLOB NOT NULL,\n updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $this->execute('INSERT INTO course_covers(course_id,mime,image_data) VALUES (?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),image_data=VALUES(image_data)',[$course,$info['mime'],$data]);
    }
    public function remove(int $course): void {
        if($this->available()) $this->execute('DELETE FROM course_covers WHERE course_id=?',[$course]);
    }
}
