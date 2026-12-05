CREATE TABLE IF NOT EXISTS slide_completions (
 slide_id INT NOT NULL,
 student_id INT NOT NULL,
 completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(slide_id,student_id),
 KEY student_progress(student_id),
 FOREIGN KEY(slide_id) REFERENCES slides(id) ON DELETE CASCADE,
 FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
