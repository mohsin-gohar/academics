-- 0005_reconcile_more_drift.sql
-- Make legacy NOT NULL columns that the application does not populate nullable.

SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'body') > 0,
    'ALTER TABLE messages MODIFY COLUMN body TEXT NULL',
    'SELECT 1'));
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;
