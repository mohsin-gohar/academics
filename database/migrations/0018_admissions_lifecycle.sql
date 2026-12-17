-- Phase 4: Admissions and complete student lifecycle.
--
-- Adds the admissions application workflow, secure document metadata, and a
-- student lifecycle timeline. Existing student and enrollment tables are
-- extended rather than duplicated so historical records stay in place.

-- Students receive a school-scoped admission number once an application is
-- accepted. The legacy student_number remains the login/academic identifier.
SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'admission_number') = 0,
    'ALTER TABLE students ADD COLUMN admission_number VARCHAR(40) NULL AFTER student_number',
    'SELECT 1'));
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND INDEX_NAME = 'uq_students_admission_school') = 0,
    'ALTER TABLE students ADD UNIQUE KEY uq_students_admission_school (school_id, admission_number)',
    'SELECT 1'));
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Class-based enrollments do not require a legacy course. The course_id column
-- stays for historical course-based rows, but new admissions enrollments are
-- linked to the academic class/year instead.
ALTER TABLE enrollments MODIFY COLUMN course_id INT NULL;

CREATE TABLE IF NOT EXISTS admissions (
    id INT NOT NULL AUTO_INCREMENT,
    school_id INT NOT NULL,
    reference_number VARCHAR(40) NOT NULL,
    admission_number VARCHAR(40) NULL,
    applicant_name VARCHAR(150) NOT NULL,
    applicant_email VARCHAR(150) NOT NULL,
    applicant_phone VARCHAR(30) NULL,
    date_of_birth DATE NULL,
    gender VARCHAR(20) NULL,
    nationality VARCHAR(80) NULL,
    address TEXT NULL,
    current_school VARCHAR(150) NULL,
    current_grade VARCHAR(30) NULL,
    previous_school_year VARCHAR(20) NULL,
    guardian_name VARCHAR(150) NOT NULL,
    guardian_email VARCHAR(150) NULL,
    guardian_phone VARCHAR(30) NULL,
    guardian_relationship VARCHAR(50) NOT NULL DEFAULT 'Parent',
    academic_year_id INT NULL,
    class_id INT NULL,
    section VARCHAR(30) NULL,
    status ENUM('draft','submitted','under_review','accepted','waitlisted','rejected','withdrawn')
        NOT NULL DEFAULT 'draft',
    submitted_at DATETIME NULL,
    reviewed_at DATETIME NULL,
    reviewed_by INT NULL,
    remarks TEXT NULL,
    rejection_reason VARCHAR(255) NULL,
    accepted_at DATETIME NULL,
    accepted_by INT NULL,
    student_id INT NULL,
    created_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admissions_reference (school_id, reference_number),
    UNIQUE KEY uq_admissions_number (school_id, admission_number),
    KEY idx_admissions_school_status (school_id, status, created_at),
    KEY idx_admissions_school_year (school_id, academic_year_id),
    KEY idx_admissions_email (school_id, applicant_email),
    KEY idx_admissions_student (student_id),
    CONSTRAINT fk_admissions_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    CONSTRAINT fk_admissions_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL,
    CONSTRAINT fk_admissions_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    CONSTRAINT fk_admissions_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL,
    CONSTRAINT fk_admissions_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_admissions_acceptor FOREIGN KEY (accepted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admission_documents (
    id INT NOT NULL AUTO_INCREMENT,
    school_id INT NOT NULL,
    admission_id INT NOT NULL,
    document_type VARCHAR(40) NOT NULL DEFAULT 'supporting',
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    uploaded_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admission_document_stored (school_id, stored_name),
    KEY idx_admission_documents_application (school_id, admission_id),
    CONSTRAINT fk_admission_documents_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    CONSTRAINT fk_admission_documents_admission FOREIGN KEY (admission_id) REFERENCES admissions(id) ON DELETE CASCADE,
    CONSTRAINT fk_admission_documents_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_lifecycle_events (
    id INT NOT NULL AUTO_INCREMENT,
    school_id INT NOT NULL,
    student_id INT NOT NULL,
    admission_id INT NULL,
    event_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    metadata JSON NULL,
    actor_user_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_lifecycle_student (school_id, student_id, created_at),
    KEY idx_lifecycle_event (school_id, event_type, created_at),
    CONSTRAINT fk_lifecycle_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    CONSTRAINT fk_lifecycle_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_lifecycle_admission FOREIGN KEY (admission_id) REFERENCES admissions(id) ON DELETE SET NULL,
    CONSTRAINT fk_lifecycle_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
