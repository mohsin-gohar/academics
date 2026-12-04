-- Phase 5.2: exam duration and invigilator scheduling.
-- Uses guarded DDL so fresh installs and previously migrated databases converge.

SET @end_column_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'assessments'
      AND COLUMN_NAME = 'exam_end_time'
);
SET @end_column_sql := IF(
    @end_column_exists = 0,
    'ALTER TABLE assessments ADD COLUMN exam_end_time TIME NULL AFTER exam_time',
    'SELECT 1'
);
PREPARE end_column_stmt FROM @end_column_sql;
EXECUTE end_column_stmt;
DEALLOCATE PREPARE end_column_stmt;

SET @invigilator_column_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'assessments'
      AND COLUMN_NAME = 'invigilator_user_id'
);
SET @invigilator_column_sql := IF(
    @invigilator_column_exists = 0,
    'ALTER TABLE assessments ADD COLUMN invigilator_user_id INT NULL AFTER room',
    'SELECT 1'
);
PREPARE invigilator_column_stmt FROM @invigilator_column_sql;
EXECUTE invigilator_column_stmt;
DEALLOCATE PREPARE invigilator_column_stmt;

SET @invigilator_index_exists := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'assessments'
      AND INDEX_NAME = 'idx_assessments_invigilator_schedule'
);
SET @invigilator_index_sql := IF(
    @invigilator_index_exists = 0,
    'CREATE INDEX idx_assessments_invigilator_schedule ON assessments (school_id, invigilator_user_id, exam_date, exam_time)',
    'SELECT 1'
);
PREPARE invigilator_index_stmt FROM @invigilator_index_sql;
EXECUTE invigilator_index_stmt;
DEALLOCATE PREPARE invigilator_index_stmt;

SET @invigilator_fk_exists := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'assessments'
      AND CONSTRAINT_NAME = 'fk_assessments_invigilator_user'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @invigilator_fk_sql := IF(
    @invigilator_fk_exists = 0,
    'ALTER TABLE assessments ADD CONSTRAINT fk_assessments_invigilator_user FOREIGN KEY (invigilator_user_id) REFERENCES users(id) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE invigilator_fk_stmt FROM @invigilator_fk_sql;
EXECUTE invigilator_fk_stmt;
DEALLOCATE PREPARE invigilator_fk_stmt;
