-- Additive migration; existing course and student records remain untouched.
CREATE TABLE IF NOT EXISTS course_covers (
 course_id INT NOT NULL PRIMARY KEY,
 mime VARCHAR(32) NOT NULL,
 image_data MEDIUMBLOB NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
