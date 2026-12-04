-- Phase 3.1 (Academic Foundation verification): retire the legacy course-level
-- enrollment unique key now that the class-based academic foundation model is live.
--
-- The legacy schema limited a student to a single enrollment per
-- (school_id, student_id, course_id). The Phase 3 model introduced class-scoped
-- enrollments with per (school_id, student_id, class_id, academic_year_id)
-- uniqueness (uq_enrollment_student_class_year), which is the correct unit for
-- the academic year / class / section model. The legacy index is therefore retired
-- in favour of the class-based uniqueness constraint.

ALTER TABLE enrollments DROP INDEX uq_enrollment;
