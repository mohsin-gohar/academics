-- 0016: Enforce unique course enrollment per student within a school
DELETE e1 FROM `enrollments` e1
INNER JOIN `enrollments` e2
WHERE e1.id > e2.id
  AND e1.school_id = e2.school_id
  AND e1.student_id = e2.student_id
  AND e1.course_id = e2.course_id
  AND e1.course_id IS NOT NULL;

SET @academics_idx_exists = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enrollments' AND INDEX_NAME = 'uq_enrollment_student_course'
);

SET @academics_sql = IF(
    @academics_idx_exists = 0,
    'ALTER TABLE `enrollments` ADD UNIQUE KEY `uq_enrollment_student_course` (`school_id`, `student_id`, `course_id`)',
    'SELECT 1'
);

PREPARE stmt FROM @academics_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
