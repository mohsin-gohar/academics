<?php
/**
 * Admissions & Student Lifecycle Integrity Tests (Phase 4).
 *
 * Covers application creation/submission/review, acceptance and student
 * conversion, duplicate protection, admission-number uniqueness, guardian
 * association, capacity enforcement, waitlist/rejection, document security,
 * cross-school isolation, transfer/withdrawal/re-admission and cleanup.
 */

require_once __DIR__ . '/../includes/admissions.php';

class AdmissionsTest
{
    private PDO $pdo;
    private int $schoolId = 1;
    private int $school2Id = 2;
    private int $actorId = 4;
    private string $suffix;
    private array $admissionIds = [];
    private array $studentIds = [];
    private array $userIds = [];
    private array $yearIds = [];
    private array $classIds = [];
    private array $documentFiles = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->suffix = substr(bin2hex(random_bytes(5)), 0, 8);
    }

    private function result(array &$results, string $name, bool $pass): void
    {
        $results[] = ['name' => $name, 'pass' => $pass];
    }

    private function createYear(int $schoolId, string $suffix): int
    {
        $start = random_int(2060, 2085);
        $id = (int)academic_create_year(
            $this->pdo,
            $schoolId,
            $start . '-' . ($start + 1),
            $start . '-09-01',
            ($start + 1) . '-06-30'
        );
        $this->yearIds[] = $id;
        return $id;
    }

    private function createClass(int $schoolId, int $yearId, int $grade, string $section, int $capacity): int
    {
        $id = (int)academic_create_class($this->pdo, $schoolId, $yearId, $grade, $section, $capacity);
        $this->classIds[] = $id;
        return $id;
    }

    private function application(int $schoolId, string $email, int $yearId, int $classId, string $guardianEmail, string $status = 'submitted'): int
    {
        $id = admission_create_application($this->pdo, $schoolId, [
            'applicant_name' => 'Admissions Test Applicant ' . $this->suffix,
            'applicant_email' => $email,
            'applicant_phone' => '+15550001111',
            'date_of_birth' => '2012-04-15',
            'gender' => 'Female',
            'nationality' => 'Testland',
            'address' => '1 Test Street',
            'current_school' => 'Previous Test School',
            'current_grade' => '5',
            'previous_school_year' => '2025-2026',
            'guardian_name' => 'Admissions Test Guardian ' . $this->suffix,
            'guardian_email' => $guardianEmail,
            'guardian_phone' => '+15550002222',
            'guardian_relationship' => 'Mother',
            'academic_year_id' => $yearId,
            'class_id' => $classId,
            'remarks' => 'Automated admissions test',
            'status' => $status,
        ], $this->actorId);
        $this->admissionIds[] = $id;
        return $id;
    }

    public function run(): array
    {
        $results = [];
        $emailBase = 'admissions.' . $this->suffix;

        $schoolStmt = $this->pdo->prepare("SELECT id FROM schools WHERE id IN (?, ?)");
        $schoolStmt->execute([$this->schoolId, $this->school2Id]);
        $availableSchools = array_map('intval', $schoolStmt->fetchAll(PDO::FETCH_COLUMN));
        if (!in_array($this->schoolId, $availableSchools, true) || !in_array($this->school2Id, $availableSchools, true)) {
            throw new RuntimeException('Admissions tests require schools 1 and 2 fixtures.');
        }

        try {
            $yearId = $this->createYear($this->schoolId, $this->suffix);
            $classA = $this->createClass($this->schoolId, $yearId, 6, 'A', 2);
            $classB = $this->createClass($this->schoolId, $yearId, 7, 'B', 10);
            $year2Id = $this->createYear($this->school2Id, $this->suffix);
            $classSchool2 = $this->createClass($this->school2Id, $year2Id, 6, 'Z', 20);

            // ---- Creation and validation ----
            $draftApp = $this->application($this->schoolId, $emailBase . '.draft@example.com', $yearId, $classA, $emailBase . '.guardian0@example.com', 'draft');
            $draftBlocked = false;
            try {
                admission_mark_under_review($this->pdo, $this->schoolId, $draftApp, $this->actorId);
            } catch (RuntimeException $e) {
                $draftBlocked = true;
            }
            $this->result($results, 'Invalid status transition (draft → under review) is blocked', $draftBlocked);

            $app1 = $this->application($this->schoolId, $emailBase . '.one@example.com', $yearId, $classA, $emailBase . '.guardian1@example.com');
            $row = admission_get($this->pdo, $this->schoolId, $app1);
            $this->result(
                $results,
                'Application can be created and submitted with scoped reference and admission numbers',
                $row !== null && $row['status'] === 'submitted' && $row['submitted_at'] !== null
                    && str_starts_with((string)$row['reference_number'], 'APP-')
                    && str_starts_with((string)$row['admission_number'], 'ADM-')
            );

            $duplicateBlocked = false;
            try {
                $this->application($this->schoolId, $emailBase . '.one@example.com', $yearId, $classA, $emailBase . '.guardian1@example.com');
            } catch (InvalidArgumentException $e) {
                $duplicateBlocked = true;
            }
            $this->result($results, 'Duplicate active application for the same email and year is rejected', $duplicateBlocked);

            $invalidClassBlocked = false;
            try {
                admission_create_application($this->pdo, $this->schoolId, [
                    'applicant_name' => 'Cross Class Applicant',
                    'applicant_email' => $emailBase . '.crossclass@example.com',
                    'guardian_name' => 'Cross Class Guardian',
                    'academic_year_id' => $yearId,
                    'class_id' => $classSchool2,
                    'status' => 'submitted',
                ], $this->actorId);
            } catch (InvalidArgumentException $e) {
                $invalidClassBlocked = true;
            }
            $this->result($results, 'Application rejects a class belonging to another school', $invalidClassBlocked);

            // ---- Review and acceptance ----
            admission_mark_under_review($this->pdo, $this->schoolId, $app1, $this->actorId, 'Documents look complete.');
            $row = admission_get($this->pdo, $this->schoolId, $app1);
            $this->result(
                $results,
                'Submitted application can move to under review with reviewer metadata',
                (string)$row['status'] === 'under_review' && (int)$row['reviewed_by'] === $this->actorId && $row['reviewed_at'] !== null
            );

            $studentsBefore = (int)$this->pdo->query("SELECT COUNT(*) FROM students WHERE school_id = " . $this->schoolId)->fetchColumn();
            $accept = admission_accept_application($this->pdo, $this->schoolId, $app1, $this->actorId, 'Accepted after review.');
            $this->studentIds[] = $accept['student_id'];
            $this->userIds[] = (int)$this->pdo->query("SELECT user_id FROM students WHERE id = " . (int)$accept['student_id'])->fetchColumn();
            $row = admission_get($this->pdo, $this->schoolId, $app1);
            $studentsAfter = (int)$this->pdo->query("SELECT COUNT(*) FROM students WHERE school_id = " . $this->schoolId)->fetchColumn();
            $this->result(
                $results,
                'Acceptance creates exactly one student, one enrollment and links the application',
                $accept['created'] === true && $studentsAfter === $studentsBefore + 1
                    && (string)$row['status'] === 'accepted' && (int)$row['student_id'] === $accept['student_id']
                    && $accept['enrollment_id'] > 0
            );

            $student = $this->pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ?");
            $student->execute([$accept['student_id'], $this->schoolId]);
            $studentRow = $student->fetch(PDO::FETCH_ASSOC);
            $this->result(
                $results,
                'Accepted student receives the application admission number and an active account',
                $studentRow !== false && (string)$studentRow['admission_number'] === (string)$row['admission_number']
                    && (int)$studentRow['user_id'] > 0 && (string)$studentRow['status'] === 'Active'
            );

            $guardianStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM parent_student ps
                 JOIN users u ON u.id = ps.parent_id AND u.school_id = ps.school_id
                 WHERE ps.school_id = ? AND ps.student_id = ? AND ps.is_primary = 1 AND u.email = ?"
            );
            $guardianStmt->execute([$this->schoolId, $accept['student_id'], $emailBase . '.guardian1@example.com']);
            $this->userIds[] = (int)$this->pdo->query("SELECT parent_id FROM parent_student WHERE student_id = " . (int)$accept['student_id'] . " LIMIT 1")->fetchColumn();
            $this->result($results, 'Acceptance creates and links the primary guardian account', (int)$guardianStmt->fetchColumn() === 1);

            $repeat = admission_accept_application($this->pdo, $this->schoolId, $app1, $this->actorId);
            $studentCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM students WHERE school_id = ? AND email = ?");
            $studentCountStmt->execute([$this->schoolId, $emailBase . '.one@example.com']);
            $duplicateCount = (int)$studentCountStmt->fetchColumn();
            $enrollmentCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE school_id = ? AND student_id = ?");
            $enrollmentCountStmt->execute([$this->schoolId, $accept['student_id']]);
            $this->result(
                $results,
                'Repeated acceptance is idempotent and creates no duplicate student or enrollment',
                $repeat['created'] === false && (int)$repeat['student_id'] === (int)$accept['student_id']
                    && $duplicateCount === 1 && (int)$enrollmentCountStmt->fetchColumn() === 1
            );

            // ---- Admission number uniqueness / capacity ----
            $app2 = $this->application($this->schoolId, $emailBase . '.two@example.com', $yearId, $classA, $emailBase . '.guardian2@example.com');
            $row2 = admission_get($this->pdo, $this->schoolId, $app2);
            $this->result(
                $results,
                'Admission numbers are unique within the school',
                (string)$row2['admission_number'] !== (string)$row['admission_number']
            );

            $accept2 = admission_accept_application($this->pdo, $this->schoolId, $app2, $this->actorId);
            $this->studentIds[] = $accept2['student_id'];
            $this->userIds[] = (int)$this->pdo->query("SELECT user_id FROM students WHERE id = " . (int)$accept2['student_id'])->fetchColumn();
            $capacityStmt = $this->pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'");
            $capacityStmt->execute([$this->schoolId, $classA, $yearId]);
            $this->result($results, 'Second acceptance fills the configured class capacity', (int)$capacityStmt->fetchColumn() === 2);

            $app3 = $this->application($this->schoolId, $emailBase . '.three@example.com', $yearId, $classA, $emailBase . '.guardian3@example.com');
            $capacityBlocked = false;
            $studentsBeforeFailure = (int)$this->pdo->query("SELECT COUNT(*) FROM students WHERE school_id = " . $this->schoolId)->fetchColumn();
            try {
                admission_accept_application($this->pdo, $this->schoolId, $app3, $this->actorId);
            } catch (RuntimeException $e) {
                $capacityBlocked = true;
            }
            $studentsAfterFailure = (int)$this->pdo->query("SELECT COUNT(*) FROM students WHERE school_id = " . $this->schoolId)->fetchColumn();
            $row3 = admission_get($this->pdo, $this->schoolId, $app3);
            $this->result(
                $results,
                'Acceptance beyond capacity is blocked and rolled back without orphan students',
                $capacityBlocked && $studentsAfterFailure === $studentsBeforeFailure
                    && (string)$row3['status'] === 'submitted' && $row3['student_id'] === null
            );

            admission_waitlist($this->pdo, $this->schoolId, $app3, $this->actorId, 'Class full.');
            $row3 = admission_get($this->pdo, $this->schoolId, $app3);
            $this->result($results, 'Application can be waitlisted when capacity is exhausted', (string)$row3['status'] === 'waitlisted');

            admission_reject($this->pdo, $this->schoolId, $app3, $this->actorId, 'No seat available after waitlist review.');
            $row3 = admission_get($this->pdo, $this->schoolId, $app3);
            $this->result(
                $results,
                'Waitlisted application can be rejected with a recorded reason',
                (string)$row3['status'] === 'rejected' && (string)$row3['rejection_reason'] === 'No seat available after waitlist review.'
            );

            $acceptedTransitionBlocked = false;
            try {
                admission_transition($this->pdo, $this->schoolId, $app3, 'submitted', $this->actorId);
            } catch (RuntimeException $e) {
                $acceptedTransitionBlocked = true;
            }
            $this->result($results, 'Terminal rejected application cannot be transitioned again', $acceptedTransitionBlocked);

            // ---- Lifecycle: transfer, withdraw, re-admit ----
            $transferEnrollment = student_transfer($this->pdo, $this->schoolId, $accept['student_id'], $classB, $yearId, $this->actorId, 'Promoted section change.');
            $current = student_current_enrollment($this->pdo, $this->schoolId, $accept['student_id']);
            $oldEnrollmentStmt = $this->pdo->prepare("SELECT status FROM enrollments WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ? LIMIT 1");
            $oldEnrollmentStmt->execute([$this->schoolId, $accept['student_id'], $classA, $yearId]);
            $this->result(
                $results,
                'Student transfer preserves the origin enrollment and creates the new class enrollment',
                $transferEnrollment > 0 && (int)$current['class_id'] === $classB
                    && (string)$oldEnrollmentStmt->fetchColumn() === 'transferred'
            );

            student_withdraw($this->pdo, $this->schoolId, $accept['student_id'], $this->actorId, 'Family relocation.');
            $student->execute([$accept['student_id'], $this->schoolId]);
            $withdrawnRow = $student->fetch(PDO::FETCH_ASSOC);
            $activeCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE school_id = ? AND student_id = ? AND status = 'Enrolled'");
            $activeCountStmt->execute([$this->schoolId, $accept['student_id']]);
            $oldEnrollmentStmt->execute([$this->schoolId, $accept['student_id'], $classA, $yearId]);
            $this->result(
                $results,
                'Student withdrawal closes active enrollments and preserves history',
                (string)$withdrawnRow['status'] === 'Withdrawn' && (int)$activeCountStmt->fetchColumn() === 0
                    && (string)$oldEnrollmentStmt->fetchColumn() === 'transferred'
            );

            $readmitEnrollment = student_readmit($this->pdo, $this->schoolId, $accept['student_id'], $classB, $yearId, $this->actorId, 'Family returned.');
            $student->execute([$accept['student_id'], $this->schoolId]);
            $readmittedRow = $student->fetch(PDO::FETCH_ASSOC);
            $enrollmentHistory = student_enrollments($this->pdo, $this->schoolId, $accept['student_id']);
            $this->result(
                $results,
                'Re-admission restores active status while retaining prior enrollment rows and lifecycle events',
                $readmitEnrollment > 0 && (string)$readmittedRow['status'] === 'Active'
                    && count($enrollmentHistory) >= 2
                    && count(student_lifecycle_events($this->pdo, $this->schoolId, $accept['student_id'])) >= 4
            );

            // ---- Documents ----
            $tmpDir = sys_get_temp_dir();
            $pdfPath = $tmpDir . DIRECTORY_SEPARATOR . 'adm-' . $this->suffix . '.pdf';
            file_put_contents($pdfPath, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n");
            $documentId = admission_attach_document($this->pdo, $this->schoolId, $app1, [
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($pdfPath),
                'tmp_name' => $pdfPath,
                'name' => 'birth-certificate.pdf',
            ], $this->actorId, 'birth_certificate');
            $document = admission_document($this->pdo, $this->schoolId, $app1, $documentId);
            $documentPath = $document ? admission_document_path($document) : null;
            if ($documentPath) {
                $this->documentFiles[] = $documentPath;
            }
            $this->result(
                $results,
                'Valid PDF document is stored privately with metadata and readable by the owning school',
                $document !== null && $documentPath !== null && is_file($documentPath)
            );

            $crossDocument = $document ? admission_document($this->pdo, $this->school2Id, $app1, $documentId) : null;
            $this->result($results, 'Document metadata is not accessible across schools', $crossDocument === null);

            $phpPath = $tmpDir . DIRECTORY_SEPARATOR . 'adm-' . $this->suffix . '.php';
            file_put_contents($phpPath, '<?php echo "pwned";');
            $phpRejected = false;
            try {
                admission_attach_document($this->pdo, $this->schoolId, $app1, [
                    'error' => UPLOAD_ERR_OK,
                    'size' => filesize($phpPath),
                    'tmp_name' => $phpPath,
                    'name' => 'evil.php',
                ], $this->actorId);
            } catch (InvalidArgumentException $e) {
                $phpRejected = true;
            }
            @unlink($phpPath);
            $this->result($results, 'Executable uploads are rejected by extension/content validation', $phpRejected);

            $spoofPath = $tmpDir . DIRECTORY_SEPARATOR . 'adm-' . $this->suffix . '.png';
            file_put_contents($spoofPath, 'not really an image');
            $spoofRejected = false;
            try {
                admission_attach_document($this->pdo, $this->schoolId, $app1, [
                    'error' => UPLOAD_ERR_OK,
                    'size' => filesize($spoofPath),
                    'tmp_name' => $spoofPath,
                    'name' => 'spoofed.png',
                ], $this->actorId);
            } catch (InvalidArgumentException $e) {
                $spoofRejected = true;
            }
            @unlink($spoofPath);
            $this->result($results, 'MIME/extension spoofing is rejected', $spoofRejected);

            // ---- Cross-school isolation and duplicate-user safety ----
            $crossGet = admission_get($this->pdo, $this->schoolId, (function () use ($year2Id, $classSchool2, $emailBase) {
                return $this->application($this->school2Id, $emailBase . '.one@example.com', $year2Id, $classSchool2, $emailBase . '.guardian2s@example.com');
            })());
            $appSchool2 = end($this->admissionIds);
            $crossAcceptBlocked = false;
            try {
                admission_accept_application($this->pdo, $this->schoolId, (int)$appSchool2, $this->actorId);
            } catch (InvalidArgumentException $e) {
                $crossAcceptBlocked = true;
            }
            $this->result(
                $results,
                'Applications cannot be read or accepted using another school context',
                $crossGet === null && $crossAcceptBlocked
            );

            $acceptSchool2 = admission_accept_application($this->pdo, $this->school2Id, (int)$appSchool2, 8);
            $this->studentIds[] = $acceptSchool2['student_id'];
            $crossStudent = $this->pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ?");
            $crossStudent->execute([$acceptSchool2['student_id'], $this->school2Id]);
            $crossStudentRow = $crossStudent->fetch(PDO::FETCH_ASSOC);
            $this->userIds[] = (int)$crossStudentRow['user_id'];
            $this->result(
                $results,
                'Cross-school acceptance creates a separate account and student without reusing the other tenant record',
                $crossStudentRow !== false && (int)$crossStudentRow['id'] !== (int)$accept['student_id']
                    && (int)$crossStudentRow['user_id'] !== (int)$studentRow['user_id']
                    && (string)$crossStudentRow['email'] !== (string)$studentRow['email']
            );

            $crossTransferBlocked = false;
            try {
                student_transfer($this->pdo, $this->schoolId, $accept['student_id'], $classSchool2, $year2Id, $this->actorId);
            } catch (InvalidArgumentException $e) {
                $crossTransferBlocked = true;
            }
            $this->result($results, 'Student transfer rejects a target class belonging to another school', $crossTransferBlocked);

            // ---- Audit trail ----
            $audit = admission_audit_trail($this->pdo, $this->schoolId, $app1);
            $this->result($results, 'Admission workflow writes a school-scoped audit trail', count($audit) >= 4);

            $stats = admission_statistics($this->pdo, $this->schoolId, $yearId);
            $this->result(
                $results,
                'Admissions statistics count accepted, pending and capacity values consistently',
                (int)$stats['by_status']['accepted'] >= 2 && (int)$stats['capacity']['enrolled'] >= 1
            );

            return $results;
        } finally {
            $this->cleanup();
        }
    }

    private function cleanup(): void
    {
        foreach ($this->documentFiles as $file) {
            if ($file && is_file($file)) {
                @unlink($file);
            }
        }
        if ($this->admissionIds) {
            $ids = implode(',', array_map('intval', $this->admissionIds));
            $this->pdo->exec("DELETE FROM admission_documents WHERE admission_id IN ($ids)");
            $this->pdo->exec("DELETE FROM student_lifecycle_events WHERE admission_id IN ($ids)");
            $this->pdo->exec("DELETE FROM activity_logs WHERE entity_type = 'admission' AND entity_id IN ($ids)");
            $this->pdo->exec("DELETE FROM admissions WHERE id IN ($ids)");
        }
        if ($this->studentIds) {
            $ids = implode(',', array_map('intval', $this->studentIds));
            $this->pdo->exec("DELETE FROM parent_student WHERE student_id IN ($ids)");
            $this->pdo->exec("DELETE FROM student_lifecycle_events WHERE student_id IN ($ids)");
            $this->pdo->exec("DELETE FROM enrollments WHERE student_id IN ($ids)");
            $this->pdo->exec("DELETE FROM students WHERE id IN ($ids)");
        }
        if ($this->userIds) {
            $ids = implode(',', array_filter(array_map('intval', $this->userIds)));
            if ($ids !== '') {
                $this->pdo->exec("DELETE FROM parent_student WHERE parent_id IN ($ids)");
                $this->pdo->exec("DELETE FROM activity_logs WHERE user_id IN ($ids)");
                $this->pdo->exec("DELETE FROM users WHERE id IN ($ids)");
            }
        }
        if ($this->classIds) {
            $ids = implode(',', array_map('intval', $this->classIds));
            $this->pdo->exec("DELETE FROM classes WHERE id IN ($ids)");
        }
        if ($this->yearIds) {
            $ids = implode(',', array_map('intval', $this->yearIds));
            $this->pdo->exec("DELETE FROM academic_years WHERE id IN ($ids)");
        }
    }
}
