-- Phase 5: Examination & Gradebook enhancements.
-- Adds result publication controls and a simple per-school grading scale.

SET @col_exists := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'assessments'
      AND column_name = 'is_published'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE assessments ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 1 AFTER description, ADD COLUMN published_at DATETIME NULL AFTER is_published',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS grade_scales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    min_percent DECIMAL(5,2) NOT NULL,
    max_percent DECIMAL(5,2) NOT NULL,
    letter_grade VARCHAR(10) NOT NULL,
    grade_point DECIMAL(4,2) NULL,
    remark VARCHAR(100) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_grade_scales_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    INDEX idx_grade_scales_school (school_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
