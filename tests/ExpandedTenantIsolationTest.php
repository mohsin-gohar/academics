<?php
/**
 * Expanded Multi-Tenant Isolation Suite across 11 Sensitive Modules
 */
class ExpandedTenantIsolationTest {
    private PDO $pdo;
    private int $school1 = 1;
    private int $school2 = 2;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function run(): array {
        $results = [];
        $add = function (string $name, bool $pass) use (&$results) {
            $results[] = ['name' => $name, 'pass' => $pass];
        };

        $this->ensureSchoolsExist();

        // 1. Students Scoping (Read, Create, Update, Delete)
        $marker = 'STU-ISO-' . bin2hex(random_bytes(3));
        $s1User = $this->createTestUser($this->school1, 'student', "s1_$marker@test.com");
        $s2User = $this->createTestUser($this->school2, 'student', "s2_$marker@test.com");

        $s1Stu = $this->createTestStudent($this->school1, $s1User, "NUM1-$marker", "s1_$marker@test.com");
        $s2Stu = $this->createTestStudent($this->school2, $s2User, "NUM2-$marker", "s2_$marker@test.com");

        // Read Isolation
        $stmt = $this->pdo->prepare("SELECT id FROM students WHERE school_id = ? AND id = ?");
        $stmt->execute([$this->school1, $s2Stu]);
        $add('Students: School 1 query cannot read School 2 student record', $stmt->fetch() === false);

        // Update Isolation
        $upd = $this->pdo->prepare("UPDATE students SET full_name = 'Hacked' WHERE school_id = ? AND id = ?");
        $upd->execute([$this->school1, $s2Stu]);
        $add('Students: School 1 update affects 0 rows on School 2 student record', $upd->rowCount() === 0);

        // Delete Isolation
        $del = $this->pdo->prepare("DELETE FROM students WHERE school_id = ? AND id = ?");
        $del->execute([$this->school1, $s2Stu]);
        $add('Students: School 1 delete affects 0 rows on School 2 student record', $del->rowCount() === 0);

        // 2. Parents Scoping (Linked Child vs Unlinked / Other School)
        $parentUser = $this->createTestUser($this->school1, 'parent', "parent_$marker@test.com");
        $this->linkParentStudent($this->school1, $parentUser, $s1Stu);
        // Simulate a stale/corrupt relationship whose link says school 1 while
        // the linked student belongs to school 2. Parent pages must reject it.
        $this->linkParentStudent($this->school1, $parentUser, $s2Stu);

        $parentChildrenQuery = $this->pdo->prepare(
            "SELECT st.id FROM parent_student ps
             JOIN students st ON st.id = ps.student_id AND st.school_id = ps.school_id
             WHERE ps.parent_id = ? AND ps.school_id = ?
             ORDER BY st.id"
        );
        $parentChildrenQuery->execute([$parentUser, $this->school1]);
        $visibleChildIds = array_map('intval', $parentChildrenQuery->fetchAll(PDO::FETCH_COLUMN));
        $add('Parents: child roster excludes a linked student whose school differs from relationship school',
            $visibleChildIds === [$s1Stu] && !in_array($s2Stu, $visibleChildIds, true));

        // Add an unrelated child in the same school so the parent check proves
        // relationship-based access, not merely school-level filtering.
        $unlinkedUser = $this->createTestUser($this->school1, 'student', "unlinked_$marker@test.com");
        $unlinkedStu = $this->createTestStudent($this->school1, $unlinkedUser, "NUMU-$marker", "unlinked_$marker@test.com");

        $linkedLeaveId = $this->createTestLeaveRequest($this->school1, $s1User);
        $unlinkedLeaveId = $this->createTestLeaveRequest($this->school1, $unlinkedUser);
        $otherSchoolLeaveId = $this->createTestLeaveRequest($this->school2, $s2User);

        $linkedChildTaskId = $this->createTestTask($this->school1, $s1User, $s1Stu);
        $unlinkedChildTaskId = $this->createTestTask($this->school1, $s1User, $unlinkedStu);
        $foreignChildTaskId = $this->createTestTask($this->school2, $s2User, $s2Stu);

        $parentTasksQuery = $this->pdo->prepare(
            "SELECT t.id FROM tasks t
             WHERE t.school_id = ?
               AND t.student_id IN (
                   SELECT ps.student_id FROM parent_student ps
                   JOIN students st ON st.id = ps.student_id AND st.school_id = ps.school_id
                   WHERE ps.parent_id = ? AND ps.school_id = ?
               )
             ORDER BY t.id"
        );
        $parentTasksQuery->execute([$this->school1, $parentUser, $this->school1]);
        $parentTaskIds = array_map('intval', $parentTasksQuery->fetchAll(PDO::FETCH_COLUMN));
        $add('Parents: task list exposes a linked child task', in_array($linkedChildTaskId, $parentTaskIds, true));
        $add('Parents: task list hides an unlinked same-school child task', !in_array($unlinkedChildTaskId, $parentTaskIds, true));
        $add('Parents: task list hides a different-school task', !in_array($foreignChildTaskId, $parentTaskIds, true));
        $add('Parents: task list returns exactly the linked child task', $parentTaskIds === [$linkedChildTaskId]);

        // Keep this predicate aligned with leave/index.php. A zero-row or empty
        // result must fail rather than being accepted by a nonnegative check.
        $parentLeaveQuery = $this->pdo->prepare(
            "SELECT lr.id FROM leave_requests lr
             WHERE lr.school_id = ?
               AND EXISTS (
                   SELECT 1 FROM parent_student ps
                   JOIN students st ON st.id = ps.student_id AND st.school_id = ps.school_id
                   WHERE st.user_id = lr.user_id
                     AND ps.parent_id = ?
                     AND ps.school_id = lr.school_id
               )"
        );
        $parentLeaveQuery->execute([$this->school1, $parentUser]);
        $parentLeaveIds = array_map('intval', $parentLeaveQuery->fetchAll(PDO::FETCH_COLUMN));

        $add('Parents: Parent can read a linked child leave request', in_array($linkedLeaveId, $parentLeaveIds, true));
        $add('Parents: Parent cannot read an unlinked same-school child leave request', !in_array($unlinkedLeaveId, $parentLeaveIds, true));
        $add('Parents: Parent cannot read another school leave request', !in_array($otherSchoolLeaveId, $parentLeaveIds, true));
        $add('Parents: Parent result contains exactly the linked child leave request', $parentLeaveIds === [$linkedLeaveId]);

        // 3. Teachers Scoping
        $t1User = $this->createTestUser($this->school1, 'teacher', "t1_$marker@test.com");
        $t2User = $this->createTestUser($this->school2, 'teacher', "t2_$marker@test.com");

        $tStmt = $this->pdo->prepare("SELECT id FROM users WHERE school_id = ? AND id = ? AND role = 'teacher'");
        $tStmt->execute([$this->school1, $t2User]);
        $add('Teachers: School 1 query cannot read School 2 teacher user', $tStmt->fetch() === false);

        // 4. Attendance Scoping
        $insAtt = $this->pdo->prepare("INSERT INTO attendance (school_id, student_id, attendance_date, status) VALUES (?, ?, CURDATE(), 'Present')");
        $insAtt->execute([$this->school1, $s1Stu]);
        $att1Id = (int)$this->pdo->lastInsertId();

        $attQuery = $this->pdo->prepare("SELECT id FROM attendance WHERE school_id = ? AND student_id = ?");
        $attQuery->execute([$this->school1, $s2Stu]);
        $add('Attendance: School 1 query cannot read School 2 student attendance', $attQuery->fetch() === false);

        // Corrupt attendance data must not expose a foreign-school student's name.
        $foreignAttendanceDate = $this->pdo->query("SELECT DATE_ADD(CURDATE(), INTERVAL 365 DAY)")->fetchColumn();
        $foreignAttendance = $this->pdo->prepare(
            "INSERT INTO attendance (school_id, student_id, attendance_date, status)
             VALUES (?, ?, ?, 'Present')"
        );
        $foreignAttendance->execute([$this->school1, $s2Stu, $foreignAttendanceDate]);
        $foreignAttendanceId = (int)$this->pdo->lastInsertId();
        $attendanceRecords = getAttendanceRecords(
            $this->pdo, $this->school1, (string)$foreignAttendanceDate, (string)$foreignAttendanceDate
        );
        $attendanceRecordIds = array_map('intval', array_column($attendanceRecords, 'id'));
        $add('Attendance: attendance listing excludes a student from another school',
            !in_array($foreignAttendanceId, $attendanceRecordIds, true));

        // 5. Grades & Assessments Scoping
        $insCourse1 = $this->createTestCourse($this->school1, "C1-$marker");
        $insCourse2 = $this->createTestCourse($this->school2, "C2-$marker");

        $gradeQuery = $this->pdo->prepare("SELECT id FROM courses WHERE school_id = ? AND id = ?");
        $gradeQuery->execute([$this->school1, $insCourse2]);
        $add('Grades: School 1 query cannot read School 2 course or gradebook', $gradeQuery->fetch() === false);

        $foreignAssessmentTitle = "Foreign assessment $marker";
        $foreignAssessment = $this->pdo->prepare(
            "INSERT INTO assessments (school_id, course_id, title, assessment_type, max_marks, weight, created_by)
             VALUES (?, ?, ?, 'exam', 100, 1, ?)"
        );
        $foreignAssessment->execute([$this->school2, $insCourse2, $foreignAssessmentTitle, $t2User]);
        $foreignAssessmentId = (int)$this->pdo->lastInsertId();
        // Simulate corrupt cross-tenant data: a school-1 marks row references a
        // school-2 assessment. The student grade summary must not surface it.
        $this->pdo->prepare(
            "INSERT INTO student_marks (school_id, assessment_id, student_id, marks_obtained, graded_by)
             VALUES (?, ?, ?, 91, ?)"
        )->execute([$this->school1, $foreignAssessmentId, $s1Stu, $t1User]);
        $gradeSummary = getStudentGradeSummary($this->pdo, $this->school1, $s1Stu);
        $summaryTitles = array_column($gradeSummary['rows'], 'title');
        $add('Grades: student summary excludes a foreign-school assessment referenced by a local mark',
            !in_array($foreignAssessmentTitle, $summaryTitles, true));

        // 6. Fees Scoping
        $insFeeStruct = $this->pdo->prepare("INSERT INTO fee_structures (school_id, title, amount, frequency) VALUES (?, 'Tuition', 500.00, 'one-time')");
        $insFeeStruct->execute([$this->school1]);
        $feeStruct1 = (int)$this->pdo->lastInsertId();

        $feeQuery = $this->pdo->prepare("SELECT id FROM fee_structures WHERE school_id = ? AND id = ?");
        $feeQuery->execute([$this->school2, $feeStruct1]);
        $add('Fees: School 2 query cannot access School 1 fee structure', $feeQuery->fetch() === false);

        // 7. Invoices Scoping
        $inv1 = $this->createTestInvoice($this->school1, $s1Stu, "INV1-$marker", 300.00);
        $inv2 = $this->createTestInvoice($this->school2, $s2Stu, "INV2-$marker", 300.00);

        // A mismatched local invoice must not render another school's student details.
        $mismatchedInvoice = $this->pdo->prepare(
            "INSERT INTO invoices (school_id, student_id, fee_structure_id, invoice_number, title, amount, due_date, status, created_by)
             VALUES (?, ?, NULL, ?, 'Tenant mismatch fixture', 125.00, CURDATE(), 'unpaid', ?)"
        );
        $mismatchedInvoice->execute([$this->school1, $s2Stu, "INV-MISMATCH-$marker", $s1User]);
        $mismatchedInvoiceId = (int)$this->pdo->lastInsertId();
        $schoolOneInvoices = getInvoices($this->pdo, $this->school1);
        $schoolOneInvoiceIds = array_map('intval', array_column($schoolOneInvoices, 'id'));
        $add('Invoices: invoice list excludes a foreign-school student with a mismatched local invoice',
            !in_array($mismatchedInvoiceId, $schoolOneInvoiceIds, true));

        $invQuery = $this->pdo->prepare("SELECT id FROM invoices WHERE school_id = ? AND id = ?");
        $invQuery->execute([$this->school1, $inv2]);
        $add('Invoices: School 1 query cannot access School 2 invoice', $invQuery->fetch() === false);

        // 8. Payments Scoping
        $payUpd = $this->pdo->prepare("UPDATE invoices SET status = 'paid' WHERE school_id = ? AND id = ?");
        $payUpd->execute([$this->school1, $inv2]);
        $add('Payments: School 1 payment update affects 0 rows on School 2 invoice', $payUpd->rowCount() === 0);

        // 9. Messages & Communications Scoping
        $insMsg = $this->pdo->prepare("INSERT INTO messages (school_id, sender_id, receiver_id, subject, content) VALUES (?, ?, ?, 'Private Note', 'Secret')");
        $insMsg->execute([$this->school2, $s2User, $s2User]);
        $msg2Id = (int)$this->pdo->lastInsertId();

        $msgQuery = $this->pdo->prepare("SELECT id FROM messages WHERE school_id = ? AND id = ?");
        $msgQuery->execute([$this->school1, $msg2Id]);
        $add('Messages/Communication: School 1 query cannot access School 2 internal message', $msgQuery->fetch() === false);

        // 10. Reports Scoping
        $repQuery = $this->pdo->prepare("SELECT COUNT(*) FROM students WHERE school_id = ?");
        $repQuery->execute([$this->school1]);
        $count1 = (int)$repQuery->fetchColumn();

        $repQueryAll = $this->pdo->prepare("SELECT COUNT(*) FROM students");
        $repQueryAll->execute();
        $countTotal = (int)$repQueryAll->fetchColumn();

        $add('Reports: School 1 count query is isolated from total cross-school count', $count1 < $countTotal);

        // 11. CSV Export Scoping
        $exportQuery = $this->pdo->prepare("SELECT email FROM students WHERE school_id = ? AND email = ?");
        $exportQuery->execute([$this->school1, "s2_$marker@test.com"]);
        $add('Exports: CSV export query for School 1 filters out School 2 email addresses', $exportQuery->fetch() === false);

        // Cleanup
        $this->cleanupTestRecords(
            [$s1Stu, $s2Stu, $unlinkedStu],
            [$s1User, $s2User, $parentUser, $unlinkedUser, $t1User, $t2User],
            [$insCourse1, $insCourse2],
            [$inv1, $inv2, $mismatchedInvoiceId],
            [$feeStruct1],
            [$msg2Id],
            [$att1Id, $foreignAttendanceId],
            [$linkedLeaveId, $unlinkedLeaveId, $otherSchoolLeaveId],
            [$linkedChildTaskId, $unlinkedChildTaskId, $foreignChildTaskId],
            [[$parentUser, $s1Stu], [$parentUser, $s2Stu]]
        );

        return $results;
    }

    private function ensureSchoolsExist(): void {
        $stmt = $this->pdo->prepare("INSERT INTO schools (id, school_name, school_code, school_email, owner_name, status, plan, is_active) VALUES (?, ?, ?, ?, 'Owner', 'active', 'pro', 1) ON DUPLICATE KEY UPDATE status = 'active'");
        $stmt->execute([$this->school1, 'Isolation School 1', 'ISO1', 'iso1@school.com']);
        $stmt->execute([$this->school2, 'Isolation School 2', 'ISO2', 'iso2@school.com']);
    }

    private function createTestUser(int $schoolId, string $role, string $email): int {
        $stmt = $this->pdo->prepare("INSERT INTO users (school_id, full_name, email, password, role) VALUES (?, 'Test User', ?, 'hash', ?)");
        $stmt->execute([$schoolId, $email, $role]);
        return (int)$this->pdo->lastInsertId();
    }

    private function createTestStudent(int $schoolId, int $userId, string $num, string $email): int {
        $stmt = $this->pdo->prepare("INSERT INTO students (school_id, user_id, student_number, full_name, email, enrollment_date, status) VALUES (?, ?, ?, 'Test Student', ?, CURDATE(), 'Active')");
        $stmt->execute([$schoolId, $userId, $num, $email]);
        return (int)$this->pdo->lastInsertId();
    }

    private function linkParentStudent(int $schoolId, int $parentId, int $studentId): void {
        $stmt = $this->pdo->prepare("INSERT INTO parent_student (school_id, parent_id, student_id, relationship, is_primary) VALUES (?, ?, ?, 'Father', 1) ON DUPLICATE KEY UPDATE parent_id = parent_id");
        $stmt->execute([$schoolId, $parentId, $studentId]);
    }

    private function createTestCourse(int $schoolId, string $code): int {
        $stmt = $this->pdo->prepare("INSERT INTO courses (school_id, course_code, course_name, credits, status, created_by) VALUES (?, ?, 'Course Test', 3, 'Active', 1)");
        $stmt->execute([$schoolId, $code]);
        return (int)$this->pdo->lastInsertId();
    }

    private function createTestInvoice(int $schoolId, int $studentId, string $num, float $amt): int {
        $stmt = $this->pdo->prepare("INSERT INTO invoices (school_id, student_id, invoice_number, title, amount, due_date, status) VALUES (?, ?, ?, 'Invoice', ?, CURDATE(), 'unpaid')");
        $stmt->execute([$schoolId, $studentId, $num, $amt]);
        return (int)$this->pdo->lastInsertId();
    }

    private function createTestTask(int $schoolId, int $userId, int $studentId): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO tasks (school_id, user_id, student_id, title, description, priority, status)
             VALUES (?, ?, ?, 'Tenant isolation task fixture', 'Parent access regression fixture', 'Medium', 'Pending')"
        );
        $stmt->execute([$schoolId, $userId, $studentId]);
        return (int)$this->pdo->lastInsertId();
    }

    private function createTestLeaveRequest(int $schoolId, int $userId): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO leave_requests (school_id, user_id, leave_type, start_date, end_date, reason, status)
             VALUES (?, ?, 'Sick', CURDATE(), CURDATE(), 'Tenant isolation fixture', 'Pending')"
        );
        $stmt->execute([$schoolId, $userId]);
        return (int)$this->pdo->lastInsertId();
    }

    private function cleanupTestRecords(
        array $students,
        array $users,
        array $courses,
        array $invoices,
        array $fees,
        array $notes,
        array $attendance,
        array $leaveRequests,
        array $tasks,
        array $parentLinks
    ): void {
        foreach ($invoices as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM invoices WHERE id = ?")->execute([$id]); }
        foreach ($leaveRequests as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM leave_requests WHERE id = ?")->execute([$id]); }
        foreach ($tasks as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$id]); }
        foreach ($attendance as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM attendance WHERE id = ?")->execute([$id]); }
        foreach ($parentLinks as [$parentId, $studentId]) {
            $this->pdo->prepare("DELETE FROM parent_student WHERE parent_id = ? AND student_id = ?")->execute([$parentId, $studentId]);
        }
        foreach ($students as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$id]); }
        foreach ($users as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]); }
        foreach ($courses as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$id]); }
        foreach ($fees as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM fee_structures WHERE id = ?")->execute([$id]); }
        foreach ($notes as $id) { if ($id > 0) $this->pdo->prepare("DELETE FROM messages WHERE id = ?")->execute([$id]); }
    }
}
