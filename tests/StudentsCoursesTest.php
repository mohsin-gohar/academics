<?php
/**
 * Students, Courses, and Enrollments Integrity Tests
 */
class StudentsCoursesTest {
    private $pdo;
    private $schoolId = 1;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function run() {
        $results = [];

        // Ensure test school exists
        $this->ensureTestSchool();

        // 1. Unique Student Number Generation
        $num1 = generateStudentNumber($this->pdo, $this->schoolId);
        $results[] = [
            'name' => 'generateStudentNumber returns standard STU-YYYY-XXXX format',
            'pass' => (bool)preg_match('/^STU-\d{4}-\d{4}$/', $num1)
        ];

        // Create temporary users for student testing
        $insUser = $this->pdo->prepare("INSERT INTO users (school_id, full_name, email, password, role) VALUES (?, 'Test Student User', ?, 'hash', 'student')");
        $insUser->execute([$this->schoolId, 'testuser_' . uniqid() . '@edusphere.com']);
        $testUserId = (int)$this->pdo->lastInsertId();

        $insUser->execute([$this->schoolId, 'testdupuser_' . uniqid() . '@edusphere.com']);
        $dupUserId = (int)$this->pdo->lastInsertId();

        // 2. Student CRUD & Unique Constraints
        $testEmail = 'student_test_' . uniqid() . '@edusphere.com';
        $testNum = 'STU-TEST-' . rand(10000, 99999);
        $ins = $this->pdo->prepare("INSERT INTO students (school_id, user_id, student_number, full_name, email, enrollment_date, status) VALUES (?, ?, ?, 'Test Student', ?, CURDATE(), 'Active')");
        $ins->execute([$this->schoolId, $testUserId, $testNum, $testEmail]);
        $stuId = (int)$this->pdo->lastInsertId();

        $results[] = [
            'name' => 'Student record can be created successfully',
            'pass' => ($stuId > 0)
        ];

        // Unique student email constraint check (school-scoped)
        $dupCaught = false;
        try {
            $insDup = $this->pdo->prepare("INSERT INTO students (school_id, user_id, student_number, full_name, email, enrollment_date, status) VALUES (?, ?, 'STU-DIFF', 'Dup Student', ?, CURDATE(), 'Active')");
            $insDup->execute([$this->schoolId, $dupUserId, $testEmail]);
        } catch (PDOException $e) {
            $dupCaught = $this->isDuplicateKeyViolation($e);
            if (!$dupCaught) throw $e;
        }
        $results[] = [
            'name' => 'Database enforces UNIQUE constraint on student email (school-scoped)',
            'pass' => $dupCaught
        ];

        // 3. Course CRUD & Unique Code Constraint (school-scoped)
        $testCode = 'TC' . strtoupper(bin2hex(random_bytes(3)));
        $insCourse = $this->pdo->prepare("INSERT INTO courses (school_id, course_code, course_name, credits, status, created_by) VALUES (?, ?, 'Test Course Engineering', 3, 'Active', 1)");
        $insCourse->execute([$this->schoolId, $testCode]);
        $courseId = (int)$this->pdo->lastInsertId();

        $results[] = [
            'name' => 'Course record created with code, credits, and creator',
            'pass' => ($courseId > 0)
        ];

        $dupCourseCodeCaught = false;
        try {
            $insCourseDup = $this->pdo->prepare("INSERT INTO courses (school_id, course_code, course_name, credits, status, created_by) VALUES (?, ?, 'Duplicate Course', 3, 'Active', 1)");
            $insCourseDup->execute([$this->schoolId, $testCode]);
        } catch (PDOException $e) {
            $dupCourseCodeCaught = $this->isDuplicateKeyViolation($e);
            if (!$dupCourseCodeCaught) throw $e;
        }
        $results[] = [
            'name' => 'Database enforces UNIQUE constraint on course code (school-scoped)',
            'pass' => $dupCourseCodeCaught
        ];

        // 4. Enrollment Many-to-Many Relationship
        $insEnr = $this->pdo->prepare("INSERT INTO enrollments (school_id, student_id, course_id, enrollment_date, status) VALUES (?, ?, ?, CURDATE(), 'Enrolled')");
        $insEnr->execute([$this->schoolId, $stuId, $courseId]);
        $enrId = (int)$this->pdo->lastInsertId();

        $results[] = [
            'name' => 'Student successfully enrolled into course',
            'pass' => ($enrId > 0)
        ];

        // Phase 3 design: enrollment uniqueness is enforced per
        // (school_id, student_id, class_id, academic_year_id) via
        // uq_enrollment_student_class_year (migration 0016/0017 retired the
        // legacy course-level key).
        $acyYearId = (int)academic_create_year($this->pdo, $this->schoolId, '2032-2033', '2032-09-01', '2033-06-30');
        $acyClassId = (int)academic_create_class($this->pdo, $this->schoolId, $acyYearId, 4, 'S', 25);
        $acyEnrId = (int)academic_enroll_student($this->pdo, $this->schoolId, $stuId, $acyClassId, $acyYearId, $courseId, 'Enrolled');
        $results[] = [
            'name' => 'Student successfully enrolled via academic class foundation',
            'pass' => $acyEnrId > 0,
        ];

        // Duplicate enrollment prevention (same student / class / academic year)
        $dupEnrollCaught = false;
        try {
            academic_enroll_student($this->pdo, $this->schoolId, $stuId, $acyClassId, $acyYearId, $courseId, 'Enrolled');
        } catch (RuntimeException $e) {
            $dupEnrollCaught = true;
        }
        $results[] = [
            'name' => 'Database prevents duplicate enrollment of same student in same class and academic year',
            'pass' => $dupEnrollCaught
        ];

        // Cleanup test student, users, and course
        $this->pdo->prepare("DELETE FROM enrollments WHERE id = ?")->execute([$enrId]);
        if ($acyEnrId > 0) { $this->pdo->prepare("DELETE FROM enrollments WHERE id = ?")->execute([$acyEnrId]); }
        if ($acyClassId > 0) { $this->pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$acyClassId]); }
        if ($acyYearId > 0) { $this->pdo->prepare("DELETE FROM academic_years WHERE id = ?")->execute([$acyYearId]); }
        $this->pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$stuId]);
        $this->pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$courseId]);
        $this->pdo->prepare("DELETE FROM users WHERE id IN (?, ?)")->execute([$testUserId, $dupUserId]);

        return $results;
    }

    private function isDuplicateKeyViolation(PDOException $exception): bool {
        $errorInfo = $exception->errorInfo ?? [];
        $sqlState = (string)($errorInfo[0] ?? $exception->getCode());
        $driverCode = (int)($errorInfo[1] ?? 0);

        // MySQL/MariaDB duplicate-entry error. Other integrity, connection,
        // syntax, and schema failures must fail the test instead of passing.
        return $sqlState === '23000' && $driverCode === 1062;
    }

    private function ensureTestSchool(): void {
        $stmt = $this->pdo->prepare("SELECT id FROM schools WHERE id = ?");
        $stmt->execute([$this->schoolId]);
        if (!$stmt->fetch()) {
            $this->pdo->prepare("INSERT INTO schools (id, school_name, school_code, school_email, owner_name, status, plan, is_active) VALUES (?, 'Test School', 'TEST001', 'test@school.com', 'Test Admin', 'active', 'pro', 1)")
                ->execute([$this->schoolId]);
        }
    }
}
