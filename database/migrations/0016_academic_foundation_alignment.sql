-- Phase 3.1 (Academic Foundation verification): align legacy enrollments table
-- with the Phase 3 class-based academic foundation model.
--
-- The Phase 3 model introduced class-scoped enrollments (academic_year_id +
-- class_id + transfer tracking). The pre-existing `enrollments` table used a
-- course-based shape (course_id + enrollment_date + status), so the Phase 3
-- migration's CREATE TABLE IF NOT EXISTS did not apply to existing databases.
--
-- This forward migration adds the Phase 3 columns on top of the existing table
-- so both the legacy course-based history and the new class-based workflow can
-- coexist safely (legacy columns left untouched for history preservation).

ALTER TABLE enrollments ADD COLUMN class_id INT NULL AFTER course_id;
ALTER TABLE enrollments ADD COLUMN academic_year_id INT NULL AFTER class_id;
ALTER TABLE enrollments ADD COLUMN transferred_from_class_id INT NULL AFTER academic_year_id;

-- Extend the enrollment status enum with Phase 3 lifecycle values while
-- keeping the legacy values (Enrolled/Completed/Dropped/Withdrawn) intact.
ALTER TABLE enrollments MODIFY COLUMN status ENUM('Enrolled','Completed','Dropped','Withdrawn','transferred','graduated') NOT NULL DEFAULT 'Enrolled';

-- Duplicate prevention per school/student/class/year for class-based enrollments.
ALTER TABLE enrollments ADD UNIQUE KEY uq_enrollment_student_class_year (school_id, student_id, class_id, academic_year_id);

-- Phase 3 foreign keys for the class-based enrollment link.
ALTER TABLE enrollments ADD CONSTRAINT fk_enrollments_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE;
ALTER TABLE enrollments ADD CONSTRAINT fk_enrollments_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE;
ALTER TABLE enrollments ADD CONSTRAINT fk_enrollments_from_class FOREIGN KEY (transferred_from_class_id) REFERENCES classes(id) ON DELETE SET NULL;
