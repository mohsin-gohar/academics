-- Phase 5: exam scheduling metadata and grading-scale uniqueness.

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'assessments' AND column_name = 'exam_date'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE assessments ADD COLUMN exam_date DATE NULL AFTER due_date, ADD COLUMN exam_time TIME NULL AFTER exam_date, ADD COLUMN room VARCHAR(100) NULL AFTER exam_time, ADD COLUMN class_id INT NULL AFTER course_id',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'assessments' AND index_name = 'idx_assessments_class'
);
SET @sql := IF(@idx_exists = 0,
    'ALTER TABLE assessments ADD INDEX idx_assessments_class (class_id)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
