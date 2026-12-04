<?php
/**
 * Academic Foundation Integrity Tests (Phase 3 + Phase 3.1 alignment).
 *
 * Covers: academic year lifecycle, terms, classes, teacher assignments,
 * class-based enrollments, transfers, withdrawals, promotions and validation.
 */
class AcademicTest {
    private $pdo;
    private $schoolId = 1;
    private $teacherId = 0;
    private $studentId = 0;
    private $courseId = 0;
    private $yearId = 0;
    private $termId = 0;
    private $classId = 0;
    private $classId2 = 0;
    private $classId3 = 0;
    private $yearId2 = 0;
    private $enrollmentId = 0;
    private $reEnrollmentId = 0;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function run() {
        $results = [];

        // Resolve fixture references (teacher, student, course) inside the test school.
        $tStmt = $this->pdo->prepare("SELECT id FROM users WHERE school_id = ? AND role = 'teacher' AND is_active = 1 ORDER BY id ASC LIMIT 1");
        $tStmt->execute([$this->schoolId]);
        $this->teacherId = (int)$tStmt->fetchColumn();
        if ($this->teacherId <= 0) { $this->teacherId = 2; }

        $sStmt = $this->pdo->prepare("SELECT id FROM students WHERE school_id = ? ORDER BY id ASC LIMIT 1");
        $sStmt->execute([$this->schoolId]);
        $this->studentId = (int)$sStmt->fetchColumn();
        if ($this->studentId <= 0) { throw new RuntimeException('No student fixture available in test school.'); }

        $cStmt = $this->pdo->prepare("SELECT id FROM courses WHERE school_id = ? AND status != 'Archived' ORDER BY id ASC LIMIT 1");
        $cStmt->execute([$this->schoolId]);
        $this->courseId = (int)$cStmt->fetchColumn();
        if ($this->courseId <= 0) { throw new RuntimeException('No course fixture available in test school.'); }

        // ---- Academic year lifecycle ----
        $yearId = (int)academic_create_year($this->pdo, $this->schoolId, '2030-2031', '2030-09-01', '2031-06-30');
        $results[] = [
            'name' => 'Academic year can be created with valid label and dates',
            'pass' => $yearId > 0,
        ];

        $yearId2 = (int)academic_create_year($this->pdo, $this->schoolId, '2031-2032', '2031-09-01', '2032-06-30');
        $results[] = [
            'name' => 'Second academic year can be created (single-active enforcement)',
            'pass' => $yearId2 > 0,
        ];

        $yStmt = $this->pdo->prepare("SELECT is_active, status FROM academic_years WHERE id = ? AND school_id = ?");
        $yStmt->execute([$yearId, $this->schoolId]);
        $yearRow = $yStmt->fetch(PDO::FETCH_ASSOC);
        $results[] = [
            'name' => 'Single active academic year enforced per school on create',
            'pass' => (bool)$yearRow && (int)$yearRow['is_active'] === 0 && (string)$yearRow['status'] === 'archived',
        ];

        $archiveOk = true;
        try {
            academic_archive_year($this->pdo, $yearId2, $this->schoolId);
            $upd = $this->pdo->prepare("UPDATE academic_years SET is_active = 0, status = 'archived' WHERE id = ? AND school_id = ?");
            $upd->execute([$yearId2, $this->schoolId]);
        } catch (Throwable $e) {
            $archiveOk = false;
        }
        $yStmt->execute([$yearId2, $this->schoolId]);
        $yearRow = $yStmt->fetch(PDO::FETCH_ASSOC);
        $results[] = [
            'name' => 'Academic year can be archived',
            'pass' => $archiveOk && (int)$yearRow['is_active'] === 0 && (string)$yearRow['status'] === 'archived',
        ];

        $invalidYearThrows = false;
        try {
            academic_create_year($this->pdo, $this->schoolId, '2099-2100', '2099-09-01', '2098-06-30');
        } catch (RuntimeException $e) {
            $invalidYearThrows = true;
        }
        $results[] = [
            'name' => 'Academic year rejects end date before start date',
            'pass' => $invalidYearThrows,
        ];

        // ---- Academic term ----
        $termId = (int)academic_create_term($this->pdo, $yearId2, $this->schoolId, 'Fall 2031', '2031-09-01', '2031-12-15', true, 1);
        $results[] = [
            'name' => 'Academic term can be created with valid dates',
            'pass' => $termId > 0,
        ];

        $termInvalidThrows = false;
        try {
            academic_create_term($this->pdo, $yearId2, $this->schoolId, 'Bad Term', '2031-09-01', '2031-08-15', false, 2);
        } catch (RuntimeException $e) {
            $termInvalidThrows = true;
        }
        $results[] = [
            'name' => 'Academic term rejects end date before start date',
            'pass' => $termInvalidThrows,
        ];

        // ---- Classes & sections ----
        $classId = (int)academic_create_class($this->pdo, $this->schoolId, $yearId2, 5, 'A', 30);
        $classId2 = (int)academic_create_class($this->pdo, $this->schoolId, $yearId2, 6, 'B', 25);
        $classId3 = (int)academic_create_class($this->pdo, $this->schoolId, $yearId, 10, 'A', 25);
        $results[] = [
            'name' => 'Academic classes can be created with grade, section and capacity',
            'pass' => $classId > 0 && $classId2 > 0 && $classId3 > 0,
        ];

        $classInvalidThrows = false;
        try {
            academic_create_class($this->pdo, $this->schoolId, $yearId2, 13, 'Z', 30);
        } catch (RuntimeException $e) {
            $classInvalidThrows = true;
        }
        $results[] = [
            'name' => 'Academic class rejects grade level outside 1-12',
            'pass' => $classInvalidThrows,
        ];

        // ---- Teacher assignment ----
        $teacherAssignmentId = 0;
        $teacherOk = true;
        try {
            $teacherAssignmentId = (int)academic_assign_teacher($this->pdo, $this->schoolId, $this->teacherId, $classId, $this->courseId, '2030-09-01', '2031-06-30', 'active');
        } catch (RuntimeException $e) {
            $teacherOk = false;
        }
        $results[] = [
            'name' => 'Teacher can be assigned to academic class with subject course',
            'pass' => $teacherOk && $teacherAssignmentId > 0,
        ];

        $teacherInvalidOk = false;
        try {
            academic_assign_teacher($this->pdo, $this->schoolId, 999999, $classId, $this->courseId, '2030-09-01', '2031-06-30', 'active');
        } catch (RuntimeException $e) {
            $teacherInvalidOk = true;
        }
        $results[] = [
            'name' => 'Teacher assignment rejects unknown teacher',
            'pass' => $teacherInvalidOk,
        ];

        // ---- Class-based enrollment ----
        $enrollmentId = 0;
        $enrollOk = true;
        try {
            $enrollmentId = (int)academic_enroll_student($this->pdo, $this->schoolId, $this->studentId, $classId, $yearId2, $this->courseId, 'Enrolled');
        } catch (RuntimeException $e) {
            $enrollOk = false;
        }
        $results[] = [
            'name' => 'Student can be enrolled in academic class for academic year',
            'pass' => $enrollOk && $enrollmentId > 0,
        ];

        $duplicateEnrollRejected = false;
        try {
            academic_enroll_student($this->pdo, $this->schoolId, $this->studentId, $classId, $yearId2, $this->courseId, 'Enrolled');
        } catch (RuntimeException $e) {
            $duplicateEnrollRejected = true;
        }
        $results[] = [
            'name' => 'Duplicate class-based enrollment is prevented',
            'pass' => $duplicateEnrollRejected,
        ];

        // ---- Transfer ----
        $transferOk = false;
        $transferredEnrollmentId = 0;
        if ($enrollmentId > 0) {
            $transferOk = (bool)academic_transfer_enrollment($this->pdo, $this->schoolId, $enrollmentId, $classId2, $yearId2, 'transferred');
        }
        $eStmt = $this->pdo->prepare("SELECT class_id, academic_year_id, status, transferred_from_class_id FROM enrollments WHERE id = ? AND school_id = ?");
        $eStmt->execute([$enrollmentId, $this->schoolId]);
        $sourceAfterTransfer = $eStmt->fetch(PDO::FETCH_ASSOC);
        $targetStmt = $this->pdo->prepare(
            "SELECT id, class_id, academic_year_id, status, transferred_from_class_id
             FROM enrollments WHERE student_id = ? AND school_id = ? AND class_id = ? AND academic_year_id = ?"
        );
        $targetStmt->execute([$this->studentId, $this->schoolId, $classId2, $yearId2]);
        $targetAfterTransfer = $targetStmt->fetch(PDO::FETCH_ASSOC);
        $transferredEnrollmentId = (int)($targetAfterTransfer['id'] ?? 0);
        $results[] = [
            'name' => 'Transfer preserves source enrollment and creates an active destination enrollment',
            'pass' => $transferOk
                && (int)$sourceAfterTransfer['class_id'] === (int)$classId
                && (int)$sourceAfterTransfer['academic_year_id'] === (int)$yearId2
                && (string)$sourceAfterTransfer['status'] === 'transferred'
                && $transferredEnrollmentId > 0
                && (int)$targetAfterTransfer['class_id'] === (int)$classId2
                && (int)$targetAfterTransfer['academic_year_id'] === (int)$yearId2
                && (string)$targetAfterTransfer['status'] === 'Enrolled'
                && (int)$targetAfterTransfer['transferred_from_class_id'] === (int)$classId,
        ];

        // ---- Withdrawal ----
        $withdrawOk = (bool)academic_withdraw_student($this->pdo, $this->schoolId, $transferredEnrollmentId, 'Withdrawn');
        $eStmt->execute([$transferredEnrollmentId, $this->schoolId]);
        $enrRow = $eStmt->fetch(PDO::FETCH_ASSOC);
        $results[] = [
            'name' => 'Enrollment withdrawal updates status',
            'pass' => $withdrawOk && (string)$enrRow['status'] === 'Withdrawn',
        ];

        // ---- Bulk promotion skips withdrawn students and preserves history ----
        $movedWithdrawn = (int)academic_promote_students($this->pdo, $this->schoolId, $yearId2, $classId2, $yearId, $classId3, [$this->studentId]);
        $results[] = [
            'name' => 'Bulk promotion does not move withdrawn students',
            'pass' => $movedWithdrawn === 0,
        ];

        $promotionSourceClassId = (int)academic_create_class($this->pdo, $this->schoolId, $yearId2, 7, 'C', 30);
        $reEnrollmentId = (int)academic_enroll_student($this->pdo, $this->schoolId, $this->studentId, $promotionSourceClassId, $yearId2, $this->courseId, 'Enrolled');
        $moved = (int)academic_promote_students($this->pdo, $this->schoolId, $yearId2, $promotionSourceClassId, $yearId, $classId3, [$this->studentId]);

        $sourcePromotionStmt = $this->pdo->prepare("SELECT status, class_id, academic_year_id FROM enrollments WHERE id = ? AND school_id = ?");
        $sourcePromotionStmt->execute([$reEnrollmentId, $this->schoolId]);
        $sourcePromotionRow = $sourcePromotionStmt->fetch(PDO::FETCH_ASSOC);
        $targetPromotionStmt = $this->pdo->prepare(
            "SELECT id, status, class_id, academic_year_id, transferred_from_class_id
             FROM enrollments WHERE student_id = ? AND school_id = ? AND class_id = ? AND academic_year_id = ?"
        );
        $targetPromotionStmt->execute([$this->studentId, $this->schoolId, $classId3, $yearId]);
        $promotedRow = $targetPromotionStmt->fetch(PDO::FETCH_ASSOC);
        $promotedEnrollmentId = (int)($promotedRow['id'] ?? 0);
        $results[] = [
            'name' => 'Bulk promotion preserves source history and creates an Enrolled destination row',
            'pass' => $moved === 1
                && (string)$sourcePromotionRow['status'] === 'transferred'
                && (int)$sourcePromotionRow['class_id'] === (int)$promotionSourceClassId
                && (int)$sourcePromotionRow['academic_year_id'] === (int)$yearId2
                && $promotedEnrollmentId > 0
                && (string)$promotedRow['status'] === 'Enrolled'
                && (int)$promotedRow['class_id'] === (int)$classId3
                && (int)$promotedRow['academic_year_id'] === (int)$yearId
                && (int)$promotedRow['transferred_from_class_id'] === (int)$promotionSourceClassId,
        ];

        // ---- Cleanup (test-only academic rows) ----
        foreach ([$enrollmentId, $transferredEnrollmentId, $reEnrollmentId, $promotedEnrollmentId] as $eid) {
            if ($eid > 0) {
                $this->pdo->prepare("DELETE FROM enrollments WHERE id = ?")->execute([$eid]);
            }
        }
        foreach ([$classId, $classId2, $classId3, $promotionSourceClassId] as $cid) {
            if ($cid > 0) {
                $this->pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$cid]);
            }
        }
        if ($termId > 0) {
            $this->pdo->prepare("DELETE FROM academic_terms WHERE id = ?")->execute([$termId]);
        }
        if ($yearId2 > 0) {
            $this->pdo->prepare("DELETE FROM academic_years WHERE id = ?")->execute([$yearId2]);
        }
        if ($yearId > 0) {
            $this->pdo->prepare("DELETE FROM academic_years WHERE id = ?")->execute([$yearId]);
        }
        if ($teacherAssignmentId > 0) {
            $this->pdo->prepare("DELETE FROM teacher_assignments WHERE id = ?")->execute([$teacherAssignmentId]);
        }

        return $results;
    }
}
