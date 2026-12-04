<?php
/**
 * Admissions and student lifecycle business logic (Phase 4).
 *
 * All helpers are school-scoped. Callers must resolve the current school and
 * enforce RBAC before invoking them. Database writes that span several tables
 * run inside transactions and record an audit trail.
 */

require_once __DIR__ . '/functions.php';

const ADMISSION_MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

function admission_statuses(): array
{
    return ['draft', 'submitted', 'under_review', 'accepted', 'waitlisted', 'rejected', 'withdrawn'];
}

function admission_status_label(string $status): string
{
    return [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'accepted' => 'Accepted',
        'waitlisted' => 'Waitlisted',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function admission_status_badge(string $status): string
{
    return [
        'draft' => 'secondary',
        'submitted' => 'primary',
        'under_review' => 'info',
        'accepted' => 'success',
        'waitlisted' => 'warning',
        'rejected' => 'danger',
        'withdrawn' => 'dark',
    ][$status] ?? 'secondary';
}

function admission_status_transitions(): array
{
    return [
        'draft' => ['submitted', 'withdrawn'],
        'submitted' => ['under_review', 'waitlisted', 'rejected', 'withdrawn', 'accepted'],
        'under_review' => ['waitlisted', 'rejected', 'withdrawn', 'accepted'],
        'waitlisted' => ['under_review', 'rejected', 'withdrawn', 'accepted'],
        'accepted' => [],
        'rejected' => [],
        'withdrawn' => [],
    ];
}

function admission_is_editable(string $status): bool
{
    return $status === 'draft';
}

function admission_storage_dir(): string
{
    return dirname(__DIR__) . '/storage/admissions';
}

function admission_normalize_email(?string $email): string
{
    return strtolower(trim((string)$email));
}

function admission_normalize_gender(?string $gender): ?string
{
    $value = strtolower(trim((string)$gender));
    return [
        'male' => 'Male',
        'female' => 'Female',
        'other' => 'Other',
        'prefer not to say' => 'Prefer not to say',
    ][$value] ?? null;
}

function admission_clean_text(?string $value): string
{
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$value) ?? '');
}

/**
 * Normalize and validate application input for a school.
 *
 * @return array{data: array, errors: array<int,string>}
 */
function admission_normalize_application(PDO $pdo, int $schoolId, array $input): array
{
    $data = [
        'applicant_name' => admission_clean_text($input['applicant_name'] ?? ''),
        'applicant_email' => admission_normalize_email($input['applicant_email'] ?? ''),
        'applicant_phone' => admission_clean_text($input['applicant_phone'] ?? ''),
        'date_of_birth' => trim((string)($input['date_of_birth'] ?? '')),
        'gender' => admission_normalize_gender($input['gender'] ?? ''),
        'nationality' => admission_clean_text($input['nationality'] ?? ''),
        'address' => admission_clean_text($input['address'] ?? ''),
        'current_school' => admission_clean_text($input['current_school'] ?? ''),
        'current_grade' => admission_clean_text($input['current_grade'] ?? ''),
        'previous_school_year' => admission_clean_text($input['previous_school_year'] ?? ''),
        'guardian_name' => admission_clean_text($input['guardian_name'] ?? ''),
        'guardian_email' => admission_normalize_email($input['guardian_email'] ?? ''),
        'guardian_phone' => admission_clean_text($input['guardian_phone'] ?? ''),
        'guardian_relationship' => admission_clean_text($input['guardian_relationship'] ?? 'Parent') ?: 'Parent',
        'academic_year_id' => (int)($input['academic_year_id'] ?? 0),
        'class_id' => (int)($input['class_id'] ?? 0),
        'remarks' => admission_clean_text($input['remarks'] ?? ''),
    ];

    $errors = [];
    if ($data['applicant_name'] === '') {
        $errors[] = 'Applicant name is required.';
    }
    if (!isValidEmail($data['applicant_email'])) {
        $errors[] = 'A valid applicant email is required.';
    }
    if ($data['guardian_name'] === '') {
        $errors[] = 'Guardian name is required.';
    }
    if ($data['guardian_email'] !== '' && !isValidEmail($data['guardian_email'])) {
        $errors[] = 'Guardian email is invalid.';
    }
    if ($data['date_of_birth'] !== '') {
        $dob = DateTimeImmutable::createFromFormat('Y-m-d', $data['date_of_birth']);
        if (!$dob || $dob->format('Y-m-d') !== $data['date_of_birth']) {
            $errors[] = 'Date of birth must be a valid date.';
        }
    }
    if ($data['academic_year_id'] <= 0) {
        $errors[] = 'Academic year is required.';
    }
    if ($data['class_id'] <= 0) {
        $errors[] = 'Class is required.';
    }

    if ($data['class_id'] > 0) {
        $stmt = $pdo->prepare(
            "SELECT c.id, c.academic_year_id, c.section
             FROM classes c
             JOIN academic_years y ON y.id = c.academic_year_id AND y.school_id = c.school_id
             WHERE c.id = ? AND c.school_id = ? LIMIT 1"
        );
        $stmt->execute([$data['class_id'], $schoolId]);
        $class = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$class) {
            $errors[] = 'The selected class does not belong to this school.';
        } elseif ($data['academic_year_id'] > 0 && (int)$class['academic_year_id'] !== $data['academic_year_id']) {
            $errors[] = 'The selected class does not belong to the selected academic year.';
        } elseif ($data['academic_year_id'] > 0) {
            $data['section'] = (string)$class['section'];
        }
    }

    return ['data' => $data, 'errors' => $errors];
}

/**
 * Reject duplicate active applications for the same applicant email and year.
 */
function admission_assert_no_duplicate(PDO $pdo, int $schoolId, string $email, int $yearId, int $ignoreId = 0): void
{
    $stmt = $pdo->prepare(
        "SELECT id FROM admissions
         WHERE school_id = ? AND LOWER(applicant_email) = ? AND academic_year_id = ?
           AND status NOT IN ('rejected','withdrawn') AND id <> ?
         LIMIT 1"
    );
    $stmt->execute([$schoolId, strtolower($email), $yearId, $ignoreId]);
    if ($stmt->fetchColumn()) {
        throw new InvalidArgumentException('An active application already exists for this email address and academic year.');
    }
}

function admission_next_reference(PDO $pdo, int $schoolId): string
{
    $prefix = 'APP-' . date('Y') . '-';
    $stmt = $pdo->prepare("SELECT reference_number FROM admissions WHERE school_id = ? AND reference_number LIKE ?");
    $stmt->execute([$schoolId, $prefix . '%']);
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $reference) {
        $suffix = substr((string)$reference, strlen($prefix));
        if (ctype_digit($suffix)) {
            $max = max($max, (int)$suffix);
        }
    }
    return $prefix . str_pad((string)($max + 1), 4, '0', STR_PAD_LEFT);
}

function admission_next_number(PDO $pdo, int $schoolId): string
{
    $prefix = 'ADM-';
    $stmt = $pdo->prepare("SELECT admission_number FROM admissions WHERE school_id = ? AND admission_number LIKE ?");
    $stmt->execute([$schoolId, $prefix . '%']);
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $number) {
        $suffix = substr((string)$number, strlen($prefix));
        if (ctype_digit($suffix)) {
            $max = max($max, (int)$suffix);
        }
    }
    return $prefix . str_pad((string)($max + 1), 5, '0', STR_PAD_LEFT);
}

/**
 * Create a draft or submitted application.
 */
function admission_create_application(PDO $pdo, int $schoolId, array $input, ?int $actorId = null): int
{
    if ($schoolId <= 0) {
        throw new InvalidArgumentException('A school context is required.');
    }
    $normalized = admission_normalize_application($pdo, $schoolId, $input);
    if ($normalized['errors']) {
        throw new InvalidArgumentException(implode(' ', $normalized['errors']));
    }
    $data = $normalized['data'];
    $status = (($input['status'] ?? 'draft') === 'submitted') ? 'submitted' : 'draft';

    admission_assert_no_duplicate($pdo, $schoolId, $data['applicant_email'], $data['academic_year_id']);

    $pdo->beginTransaction();
    try {
        // Serialize number generation per school so concurrent submissions cannot
        // receive the same reference or admission number.
        $lock = $pdo->prepare("SELECT id FROM schools WHERE id = ? FOR UPDATE");
        $lock->execute([$schoolId]);
        if (!$lock->fetchColumn()) {
            throw new InvalidArgumentException('School not found.');
        }

        $reference = admission_next_reference($pdo, $schoolId);
        $admissionNumber = admission_next_number($pdo, $schoolId);

        $stmt = $pdo->prepare(
            "INSERT INTO admissions
                (school_id, reference_number, admission_number, applicant_name, applicant_email,
                 applicant_phone, date_of_birth, gender, nationality, address, current_school,
                 current_grade, previous_school_year, guardian_name, guardian_email, guardian_phone,
                 guardian_relationship, academic_year_id, class_id, section, status, submitted_at,
                 remarks, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $schoolId,
            $reference,
            $admissionNumber,
            $data['applicant_name'],
            $data['applicant_email'],
            $data['applicant_phone'] ?: null,
            $data['date_of_birth'] ?: null,
            $data['gender'],
            $data['nationality'] ?: null,
            $data['address'] ?: null,
            $data['current_school'] ?: null,
            $data['current_grade'] ?: null,
            $data['previous_school_year'] ?: null,
            $data['guardian_name'],
            $data['guardian_email'] ?: null,
            $data['guardian_phone'] ?: null,
            $data['guardian_relationship'],
            $data['academic_year_id'],
            $data['class_id'],
            $data['section'] ?? null,
            $status,
            $status === 'submitted' ? date('Y-m-d H:i:s') : null,
            $data['remarks'] ?: null,
            $actorId ?: null,
        ]);
        $id = (int)$pdo->lastInsertId();

        admission_audit($pdo, $schoolId, $actorId, $status === 'submitted' ? 'admission_submitted' : 'admission_created', $id, 'Application ' . $reference . ' ' . ($status === 'submitted' ? 'submitted' : 'created as draft') . ' for ' . $data['applicant_name']);
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function admission_update_draft(PDO $pdo, int $schoolId, int $id, array $input, ?int $actorId = null): void
{
    $application = admission_get($pdo, $schoolId, $id);
    if (!$application) {
        throw new InvalidArgumentException('Application not found.');
    }
    if (!admission_is_editable((string)$application['status'])) {
        throw new RuntimeException('Only draft applications can be edited.');
    }
    $normalized = admission_normalize_application($pdo, $schoolId, $input);
    if ($normalized['errors']) {
        throw new InvalidArgumentException(implode(' ', $normalized['errors']));
    }
    $data = $normalized['data'];
    admission_assert_no_duplicate($pdo, $schoolId, $data['applicant_email'], $data['academic_year_id'], $id);

    $stmt = $pdo->prepare(
        "UPDATE admissions SET
            applicant_name = ?, applicant_email = ?, applicant_phone = ?, date_of_birth = ?,
            gender = ?, nationality = ?, address = ?, current_school = ?, current_grade = ?,
            previous_school_year = ?, guardian_name = ?, guardian_email = ?, guardian_phone = ?,
            guardian_relationship = ?, academic_year_id = ?, class_id = ?, section = ?, remarks = ?
         WHERE id = ? AND school_id = ? AND status = 'draft'"
    );
    $stmt->execute([
        $data['applicant_name'], $data['applicant_email'], $data['applicant_phone'] ?: null,
        $data['date_of_birth'] ?: null, $data['gender'], $data['nationality'] ?: null,
        $data['address'] ?: null, $data['current_school'] ?: null, $data['current_grade'] ?: null,
        $data['previous_school_year'] ?: null, $data['guardian_name'],
        $data['guardian_email'] ?: null, $data['guardian_phone'] ?: null,
        $data['guardian_relationship'], $data['academic_year_id'], $data['class_id'],
        $data['section'] ?? null, $data['remarks'] ?: null, $id, $schoolId,
    ]);
    admission_audit($pdo, $schoolId, $actorId, 'admission_updated', $id, 'Draft application updated');

    if (($input['status'] ?? '') === 'submitted') {
        admission_submit($pdo, $schoolId, $id, $actorId);
    }
}

function admission_get(PDO $pdo, int $schoolId, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT a.*, y.year_label, c.grade_level, c.section AS class_section, c.capacity,
                s.student_number, s.full_name AS student_name, s.status AS student_status,
                u.full_name AS created_by_name
         FROM admissions a
         LEFT JOIN academic_years y ON y.id = a.academic_year_id AND y.school_id = a.school_id
         LEFT JOIN classes c ON c.id = a.class_id AND c.school_id = a.school_id
         LEFT JOIN students s ON s.id = a.student_id AND s.school_id = a.school_id
         LEFT JOIN users u ON u.id = a.created_by
         WHERE a.id = ? AND a.school_id = ? LIMIT 1"
    );
    $stmt->execute([$id, $schoolId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Build the school-scoped WHERE clause shared by list/count/export.
 */
function admission_filter_sql(int $schoolId, array $filters, array &$params): string
{
    $where = ['a.school_id = ?'];
    $params[] = $schoolId;

    $status = (string)($filters['status'] ?? '');
    if ($status !== '' && in_array($status, admission_statuses(), true)) {
        $where[] = 'a.status = ?';
        $params[] = $status;
    }
    $yearId = (int)($filters['year_id'] ?? 0);
    if ($yearId > 0) {
        $where[] = 'a.academic_year_id = ?';
        $params[] = $yearId;
    }
    $classId = (int)($filters['class_id'] ?? 0);
    if ($classId > 0) {
        $where[] = 'a.class_id = ?';
        $params[] = $classId;
    }
    $search = trim((string)($filters['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(a.reference_number LIKE ? OR a.applicant_name LIKE ? OR a.applicant_email LIKE ? OR a.guardian_name LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }
    foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
        $date = (string)($filters[$key] ?? '');
        if ($date !== '') {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
            if ($parsed && $parsed->format('Y-m-d') === $date) {
                $where[] = 'DATE(a.created_at) ' . $operator . ' ?';
                $params[] = $date;
            }
        }
    }
    return implode(' AND ', $where);
}

function admission_list(PDO $pdo, int $schoolId, array $filters = [], int $limit = 20, int $offset = 0): array
{
    $params = [];
    $where = admission_filter_sql($schoolId, $filters, $params);
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    $stmt = $pdo->prepare(
        "SELECT a.*, y.year_label, c.grade_level, c.section AS class_section,
                (SELECT COUNT(*) FROM admission_documents d WHERE d.admission_id = a.id AND d.school_id = a.school_id) AS document_count
         FROM admissions a
         LEFT JOIN academic_years y ON y.id = a.academic_year_id AND y.school_id = a.school_id
         LEFT JOIN classes c ON c.id = a.class_id AND c.school_id = a.school_id
         WHERE $where
         ORDER BY a.created_at DESC, a.id DESC
         LIMIT $limit OFFSET $offset"
    );
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function admission_count(PDO $pdo, int $schoolId, array $filters = []): int
{
    $params = [];
    $where = admission_filter_sql($schoolId, $filters, $params);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admissions a WHERE $where");
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function admission_statistics(PDO $pdo, int $schoolId, ?int $yearId = null): array
{
    $params = [$schoolId];
    $yearSql = '';
    if ($yearId !== null && $yearId > 0) {
        $yearSql = ' AND academic_year_id = ?';
        $params[] = $yearId;
    }
    $stmt = $pdo->prepare("SELECT status, COUNT(*) AS total FROM admissions WHERE school_id = ?$yearSql GROUP BY status");
    $stmt->execute($params);
    $byStatus = array_fill_keys(admission_statuses(), 0);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $byStatus[(string)$row['status']] = (int)$row['total'];
    }
    $total = array_sum($byStatus);
    $pending = $byStatus['submitted'] + $byStatus['under_review'] + $byStatus['waitlisted'];

    $monthStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM admissions
         WHERE school_id = ? AND status = 'accepted'
           AND accepted_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')$yearSql"
    );
    $monthStmt->execute($params);
    $acceptedThisMonth = (int)$monthStmt->fetchColumn();

    $capacity = ['capacity' => 0, 'enrolled' => 0, 'available' => 0];
    if ($yearId !== null && $yearId > 0) {
        $capStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(c.capacity), 0) AS capacity,
                    (SELECT COUNT(*) FROM enrollments e
                     WHERE e.school_id = ? AND e.academic_year_id = ? AND e.status = 'Enrolled') AS enrolled
             FROM classes c WHERE c.school_id = ? AND c.academic_year_id = ? AND c.is_active = 1"
        );
        $capStmt->execute([$schoolId, $yearId, $schoolId, $yearId]);
        $capacity = $capStmt->fetch(PDO::FETCH_ASSOC) ?: $capacity;
        $capacity['capacity'] = (int)$capacity['capacity'];
        $capacity['enrolled'] = (int)$capacity['enrolled'];
        $capacity['available'] = max(0, $capacity['capacity'] - $capacity['enrolled']);
    }

    return [
        'total' => $total,
        'by_status' => $byStatus,
        'pending' => $pending,
        'accepted_this_month' => $acceptedThisMonth,
        'capacity' => $capacity,
    ];
}

function admission_years(PDO $pdo, int $schoolId): array
{
    $stmt = $pdo->prepare("SELECT id, year_label, is_active, status FROM academic_years WHERE school_id = ? ORDER BY year_label DESC");
    $stmt->execute([$schoolId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function admission_classes(PDO $pdo, int $schoolId): array
{
    $stmt = $pdo->prepare(
        "SELECT c.id, c.academic_year_id, c.grade_level, c.section, c.capacity,
                (SELECT COUNT(*) FROM enrollments e
                 WHERE e.school_id = c.school_id AND e.class_id = c.id
                   AND e.academic_year_id = c.academic_year_id AND e.status = 'Enrolled') AS enrolled
         FROM classes c
         WHERE c.school_id = ? AND c.is_active = 1
         ORDER BY c.academic_year_id DESC, c.grade_level ASC, c.section ASC"
    );
    $stmt->execute([$schoolId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function admission_class_capacity(PDO $pdo, int $schoolId, int $classId, int $yearId): array
{
    $stmt = $pdo->prepare(
        "SELECT c.id, c.capacity,
                (SELECT COUNT(*) FROM enrollments e
                 WHERE e.school_id = c.school_id AND e.class_id = c.id
                   AND e.academic_year_id = c.academic_year_id AND e.status = 'Enrolled') AS enrolled
         FROM classes c
         WHERE c.id = ? AND c.school_id = ? AND c.academic_year_id = ? LIMIT 1"
    );
    $stmt->execute([$classId, $schoolId, $yearId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['capacity' => 0, 'enrolled' => 0, 'available' => 0, 'exists' => false];
    }
    $capacity = (int)$row['capacity'];
    $enrolled = (int)$row['enrolled'];
    return [
        'capacity' => $capacity,
        'enrolled' => $enrolled,
        'available' => $capacity > 0 ? max(0, $capacity - $enrolled) : null,
        'exists' => true,
    ];
}

/**
 * Apply a status transition that does not create a student.
 */
function admission_transition(PDO $pdo, int $schoolId, int $id, string $target, ?int $actorId, ?string $remarks = null, ?string $reason = null): void
{
    if (!in_array($target, admission_statuses(), true)) {
        throw new InvalidArgumentException('Unknown admission status.');
    }
    if ($target === 'accepted') {
        throw new InvalidArgumentException('Use admission_accept_application() to accept an application.');
    }
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM admissions WHERE id = ? AND school_id = ? FOR UPDATE");
        $stmt->execute([$id, $schoolId]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$application) {
            throw new InvalidArgumentException('Application not found.');
        }
        $current = (string)$application['status'];
        if ($current === $target) {
            $pdo->commit();
            return;
        }
        $allowed = admission_status_transitions()[$current] ?? [];
        if (!in_array($target, $allowed, true)) {
            throw new RuntimeException('Invalid status transition from ' . admission_status_label($current) . ' to ' . admission_status_label($target) . '.');
        }

        $sets = ['status = ?'];
        $params = [$target];
        if ($target === 'submitted' && empty($application['submitted_at'])) {
            $sets[] = 'submitted_at = NOW()';
        }
        if (in_array($target, ['under_review', 'waitlisted', 'rejected', 'withdrawn'], true)) {
            $sets[] = 'reviewed_at = COALESCE(reviewed_at, NOW())';
            $sets[] = 'reviewed_by = ?';
            $params[] = $actorId ?: null;
        }
        if ($target === 'rejected') {
            $sets[] = 'rejection_reason = ?';
            $params[] = $reason ?: null;
        }
        if ($remarks !== null && trim($remarks) !== '') {
            $sets[] = 'remarks = ?';
            $params[] = admission_clean_text($remarks);
        }
        $params[] = $id;
        $params[] = $schoolId;
        $pdo->prepare("UPDATE admissions SET " . implode(', ', $sets) . " WHERE id = ? AND school_id = ?")->execute($params);

        admission_audit(
            $pdo,
            $schoolId,
            $actorId,
            'admission_' . $target,
            $id,
            'Application ' . $application['reference_number'] . ' moved to ' . admission_status_label($target)
                . ($reason ? ' — ' . $reason : '')
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function admission_submit(PDO $pdo, int $schoolId, int $id, ?int $actorId = null): void
{
    admission_transition($pdo, $schoolId, $id, 'submitted', $actorId);
}

function admission_mark_under_review(PDO $pdo, int $schoolId, int $id, ?int $actorId = null, ?string $remarks = null): void
{
    admission_transition($pdo, $schoolId, $id, 'under_review', $actorId, $remarks);
}

function admission_waitlist(PDO $pdo, int $schoolId, int $id, ?int $actorId = null, ?string $remarks = null): void
{
    admission_transition($pdo, $schoolId, $id, 'waitlisted', $actorId, $remarks);
}

function admission_reject(PDO $pdo, int $schoolId, int $id, ?int $actorId = null, ?string $reason = null): void
{
    admission_transition($pdo, $schoolId, $id, 'rejected', $actorId, null, $reason);
}

function admission_withdraw(PDO $pdo, int $schoolId, int $id, ?int $actorId = null, ?string $remarks = null): void
{
    admission_transition($pdo, $schoolId, $id, 'withdrawn', $actorId, $remarks);
}

/**
 * Convert an accepted-style application into exactly one student/enrollment.
 *
 * Idempotent: calling again for an already converted application returns the
 * existing student instead of creating a duplicate. Runs as one transaction.
 *
 * @return array{student_id:int, created:bool, enrollment_id:int}
 */
function admission_accept_application(PDO $pdo, int $schoolId, int $id, ?int $actorId = null, ?string $remarks = null): array
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM admissions WHERE id = ? AND school_id = ? FOR UPDATE");
        $stmt->execute([$id, $schoolId]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$application) {
            throw new InvalidArgumentException('Application not found.');
        }
        if ((string)$application['status'] === 'accepted' && (int)$application['student_id'] > 0) {
            $pdo->commit();
            return ['student_id' => (int)$application['student_id'], 'created' => false, 'enrollment_id' => 0];
        }
        $status = (string)$application['status'];
        if (!in_array($status, ['submitted', 'under_review', 'waitlisted', 'accepted'], true)) {
            throw new RuntimeException('Application cannot be accepted from status ' . admission_status_label($status) . '.');
        }

        $classId = (int)$application['class_id'];
        $yearId = (int)$application['academic_year_id'];
        $classStmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND school_id = ? AND academic_year_id = ? FOR UPDATE");
        $classStmt->execute([$classId, $schoolId, $yearId]);
        $class = $classStmt->fetch(PDO::FETCH_ASSOC);
        if (!$class) {
            throw new RuntimeException('The selected class is no longer available for this school and academic year.');
        }
        $capacity = (int)$class['capacity'];
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM enrollments
             WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'"
        );
        $countStmt->execute([$schoolId, $classId, $yearId]);
        $enrolled = (int)$countStmt->fetchColumn();
        if ($capacity > 0 && $enrolled >= $capacity) {
            throw new RuntimeException('The selected class is at full capacity (' . $capacity . ' students).');
        }

        $applicantEmail = admission_normalize_email((string)$application['applicant_email']);
        $userEmail = $applicantEmail;
        $userStmt = $pdo->prepare("SELECT id, role, school_id FROM users WHERE email = ? LIMIT 1");
        $userStmt->execute([$userEmail]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        $reuseStudent = null;
        $studentStmt = $pdo->prepare(
            "SELECT * FROM students WHERE school_id = ? AND (email = ? OR (admission_number IS NOT NULL AND admission_number = ?))
             ORDER BY id ASC LIMIT 1"
        );
        $studentStmt->execute([$schoolId, $applicantEmail, (string)$application['admission_number']]);
        $reuseStudent = $studentStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $studentEmailCollision = $pdo->prepare("SELECT id FROM students WHERE email = ? AND school_id <> ? LIMIT 1");
        $studentEmailCollision->execute([$applicantEmail, $schoolId]);
        $emailUsedElsewhere = (bool)$studentEmailCollision->fetchColumn();

        $reuseUser = $user && (int)$user['school_id'] === $schoolId && (string)$user['role'] === 'student' && !$emailUsedElsewhere;
        if ($user && !$reuseUser) {
            $userEmail = admission_unique_email($pdo, $applicantEmail);
            $user = null;
        }
        if ($reuseStudent && !$reuseUser) {
            // An existing student already owns this person's school record; reuse
            // the student and its existing account rather than creating a second one.
            $studentUserId = (int)$reuseStudent['user_id'];
            $uStmt = $pdo->prepare("SELECT id, role, school_id FROM users WHERE id = ?");
            $uStmt->execute([$studentUserId]);
            $existingUser = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($existingUser && (int)$existingUser['school_id'] === $schoolId) {
                $user = $existingUser;
                $userEmail = (string)$reuseStudent['email'];
            }
        }

        $createdStudent = false;
        if (!$reuseStudent) {
            if (!$user) {
                $insertUser = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password, role, school_id, is_active, must_change_password)
                     VALUES (?, ?, ?, 'student', ?, 1, 1)"
                );
                $insertUser->execute([
                    $application['applicant_name'],
                    $userEmail,
                    hashUnusablePassword(),
                    $schoolId,
                ]);
                $userId = (int)$pdo->lastInsertId();
            } else {
                $userId = (int)$user['id'];
            }

            // Guard against a student record that exists under a different email
            // but the same user account (for example an earlier manual import).
            $byUser = $pdo->prepare("SELECT * FROM students WHERE user_id = ? AND school_id = ? LIMIT 1");
            $byUser->execute([$userId, $schoolId]);
            $reuseStudent = $byUser->fetch(PDO::FETCH_ASSOC) ?: null;

            if (!$reuseStudent) {
                $studentNumber = generateStudentNumber($pdo, $schoolId);
                $insertStudent = $pdo->prepare(
                    "INSERT INTO students
                        (school_id, user_id, student_number, admission_number, full_name, email, phone,
                         date_of_birth, gender, address, enrollment_date, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), 'Active')"
                );
                $insertStudent->execute([
                    $schoolId,
                    $userId,
                    $studentNumber,
                    $application['admission_number'] ?: null,
                    $application['applicant_name'],
                    $userEmail,
                    $application['applicant_phone'] ?: null,
                    $application['date_of_birth'] ?: null,
                    admission_normalize_gender($application['gender'] ?? null),
                    $application['address'] ?: null,
                ]);
                $reuseStudent = $pdo->prepare("SELECT * FROM students WHERE id = ?");
                $reuseStudent->execute([(int)$pdo->lastInsertId()]);
                $reuseStudent = $reuseStudent->fetch(PDO::FETCH_ASSOC);
                $createdStudent = true;
            }
        }
        $studentId = (int)$reuseStudent['id'];

        $enrollmentStmt = $pdo->prepare(
            "SELECT id, status FROM enrollments
             WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ? LIMIT 1 FOR UPDATE"
        );
        $enrollmentStmt->execute([$schoolId, $studentId, $classId, $yearId]);
        $enrollment = $enrollmentStmt->fetch(PDO::FETCH_ASSOC);
        if ($enrollment) {
            if ((string)$enrollment['status'] !== 'Enrolled') {
                $pdo->prepare("UPDATE enrollments SET status = 'Enrolled', updated_at = NOW() WHERE id = ? AND school_id = ?")
                    ->execute([(int)$enrollment['id'], $schoolId]);
            }
            $enrollmentId = (int)$enrollment['id'];
        } else {
            $pdo->prepare(
                "INSERT INTO enrollments
                    (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status)
                 VALUES (?, ?, NULL, ?, ?, CURDATE(), 'Enrolled')"
            )->execute([$schoolId, $studentId, $classId, $yearId]);
            $enrollmentId = (int)$pdo->lastInsertId();
        }

        if (!$reuseStudent['admission_number']) {
            $pdo->prepare("UPDATE students SET admission_number = ? WHERE id = ? AND school_id = ?")
                ->execute([$application['admission_number'], $studentId, $schoolId]);
        }

        $pdo->prepare(
            "UPDATE admissions
             SET status = 'accepted', student_id = ?, accepted_at = NOW(), accepted_by = ?,
                 reviewed_at = COALESCE(reviewed_at, NOW()), reviewed_by = COALESCE(reviewed_by, ?),
                 remarks = COALESCE(NULLIF(?, ''), remarks)
             WHERE id = ? AND school_id = ?"
        )->execute([
            $studentId,
            $actorId ?: null,
            $actorId ?: null,
            admission_clean_text((string)$remarks),
            $id,
            $schoolId,
        ]);

        admission_link_guardian($pdo, $schoolId, $studentId, $application, $actorId);
        student_record_event(
            $pdo,
            $schoolId,
            $studentId,
            $createdStudent ? 'admitted' : 're_admitted',
            $createdStudent
                ? 'Admitted from application ' . $application['reference_number']
                : 'Re-admitted from application ' . $application['reference_number'],
            (int)$id,
            $actorId,
            ['class_id' => $classId, 'academic_year_id' => $yearId, 'enrollment_id' => $enrollmentId]
        );
        admission_audit(
            $pdo,
            $schoolId,
            $actorId,
            'admission_accepted',
            $id,
            'Application ' . $application['reference_number'] . ' accepted; student #' . $studentId . ' linked'
        );

        $pdo->commit();
        return ['student_id' => $studentId, 'created' => $createdStudent, 'enrollment_id' => $enrollmentId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Find an available email variant when the original address is owned by a user
 * or student in another school. Never reuses another tenant's account.
 */
function admission_unique_email(PDO $pdo, string $email): string
{
    $parts = explode('@', $email, 2);
    $local = $parts[0] ?: 'student';
    $domain = $parts[1] ?? 'example.invalid';
    for ($i = 1; $i <= 500; $i++) {
        $candidate = $local . '+' . $i . '@' . $domain;
        $u = $pdo->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");
        $u->execute([$candidate]);
        if ($u->fetchColumn()) {
            continue;
        }
        $s = $pdo->prepare("SELECT 1 FROM students WHERE email = ? LIMIT 1");
        $s->execute([$candidate]);
        if (!$s->fetchColumn()) {
            return $candidate;
        }
    }
    return $local . '+' . bin2hex(random_bytes(4)) . '@' . $domain;
}

/**
 * Create or reuse a parent account and link it to the student.
 */
function admission_link_guardian(PDO $pdo, int $schoolId, int $studentId, array $application, ?int $actorId = null): ?int
{
    $email = admission_normalize_email($application['guardian_email'] ?? '');
    $name = admission_clean_text($application['guardian_name'] ?? '');
    if ($email === '' || !isValidEmail($email) || $name === '') {
        return null;
    }

    $stmt = $pdo->prepare("SELECT id, role, school_id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if ((int)$user['school_id'] !== $schoolId || (string)$user['role'] !== 'parent') {
            // Never attach an account from another school or another role.
            return null;
        }
        $parentId = (int)$user['id'];
    } else {
        $insert = $pdo->prepare(
            "INSERT INTO users (full_name, email, password, role, school_id, is_active, must_change_password)
             VALUES (?, ?, ?, 'parent', ?, 1, 1)"
        );
        $insert->execute([$name, $email, hashUnusablePassword(), $schoolId]);
        $parentId = (int)$pdo->lastInsertId();
    }

    $relationship = admission_clean_text($application['guardian_relationship'] ?? 'Parent') ?: 'Parent';
    $pdo->prepare(
        "INSERT INTO parent_student (school_id, parent_id, student_id, relationship, is_primary)
         VALUES (?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE relationship = VALUES(relationship), is_primary = 1"
    )->execute([$schoolId, $parentId, $studentId, $relationship]);
    $pdo->prepare("UPDATE parent_student SET is_primary = 0 WHERE school_id = ? AND student_id = ? AND parent_id <> ?")
        ->execute([$schoolId, $studentId, $parentId]);

    student_record_event(
        $pdo,
        $schoolId,
        $studentId,
        'guardian_linked',
        'Guardian ' . $name . ' linked to student',
        isset($application['id']) ? (int)$application['id'] : null,
        $actorId,
        ['parent_user_id' => $parentId, 'relationship' => $relationship]
    );
    return $parentId;
}

function admission_audit(PDO $pdo, int $schoolId, ?int $actorId, string $action, int $entityId, string $description): void
{
    try {
        $pdo->prepare(
            "INSERT INTO activity_logs
                (school_id, user_id, action, entity_type, entity_id, description, ip_address, user_agent)
             VALUES (?, ?, ?, 'admission', ?, ?, ?, ?)"
        )->execute([
            $schoolId,
            $actorId ?: null,
            $action,
            $entityId,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'cli',
            substr($_SERVER['HTTP_USER_AGENT'] ?? 'cli', 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log('Admission audit failed: ' . $e->getMessage());
    }
}

function admission_audit_trail(PDO $pdo, int $schoolId, int $admissionId, int $limit = 50): array
{
    $stmt = $pdo->prepare(
        "SELECT l.*, u.full_name AS actor_name
         FROM activity_logs l
         LEFT JOIN users u ON u.id = l.user_id
         WHERE l.school_id = ? AND l.entity_type = 'admission' AND l.entity_id = ?
         ORDER BY l.created_at DESC, l.id DESC LIMIT $limit"
    );
    $stmt->execute([$schoolId, $admissionId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validate and store a document. Returns the new metadata row id.
 */
function admission_attach_document(PDO $pdo, int $schoolId, int $admissionId, array $file, ?int $actorId = null, string $type = 'supporting'): int
{
    $application = admission_get($pdo, $schoolId, $admissionId);
    if (!$application) {
        throw new InvalidArgumentException('Application not found.');
    }

    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Upload failed (error ' . $error . ').');
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > ADMISSION_MAX_UPLOAD_BYTES) {
        throw new InvalidArgumentException('Documents must be between 1 byte and 5 MB.');
    }
    $original = trim((string)($file['original_name'] ?? $file['name'] ?? ''));
    $original = preg_replace('/[^\pL\pN._ -]+/u', '_', $original) ?? 'document';
    $original = substr($original, 0, 255);
    $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    $allowed = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'doc' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];
    if (!isset($allowed[$extension])) {
        throw new InvalidArgumentException('Only PDF, JPG, PNG, DOC and DOCX documents are accepted.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if (PHP_SAPI !== 'cli' && !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Invalid upload source.');
    }
    if (!is_file($tmp)) {
        throw new InvalidArgumentException('Uploaded file could not be read.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmp);
    if (!in_array($mime, $allowed[$extension], true)) {
        throw new InvalidArgumentException('The uploaded file content does not match its extension (' . $mime . ').');
    }

    $stored = bin2hex(random_bytes(16)) . '.' . $extension;
    $directory = admission_storage_dir() . DIRECTORY_SEPARATOR . $schoolId;
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the admissions storage directory.');
    }
    admission_protect_storage($directory);
    $destination = $directory . DIRECTORY_SEPARATOR . $stored;
    $moved = PHP_SAPI === 'cli' ? @rename($tmp, $destination) : @move_uploaded_file($tmp, $destination);
    if (!$moved) {
        throw new RuntimeException('Unable to store the uploaded document.');
    }

    try {
        $pdo->prepare(
            "INSERT INTO admission_documents
                (school_id, admission_id, document_type, original_name, stored_name, mime_type, file_size, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([$schoolId, $admissionId, $type, $original, $stored, $mime, $size, $actorId ?: null]);
        $documentId = (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        @unlink($destination);
        throw $e;
    }

    admission_audit($pdo, $schoolId, $actorId, 'admission_document_uploaded', $admissionId, 'Document uploaded: ' . $original);
    return $documentId;
}

function admission_protect_storage(string $directory): void
{
    $htaccess = dirname($directory) . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents(
            $htaccess,
            "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n"
        );
    }
    $index = dirname($directory) . DIRECTORY_SEPARATOR . 'index.html';
    if (!is_file($index)) {
        @file_put_contents($index, '');
    }
}

function admission_documents(PDO $pdo, int $schoolId, int $admissionId): array
{
    $stmt = $pdo->prepare(
        "SELECT d.*, u.full_name AS uploaded_by_name
         FROM admission_documents d
         LEFT JOIN users u ON u.id = d.uploaded_by
         WHERE d.school_id = ? AND d.admission_id = ?
         ORDER BY d.created_at DESC, d.id DESC"
    );
    $stmt->execute([$schoolId, $admissionId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function admission_document(PDO $pdo, int $schoolId, int $admissionId, int $documentId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT d.* FROM admission_documents d
         JOIN admissions a ON a.id = d.admission_id AND a.school_id = d.school_id
         WHERE d.id = ? AND d.admission_id = ? AND d.school_id = ? LIMIT 1"
    );
    $stmt->execute([$documentId, $admissionId, $schoolId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function admission_document_path(array $document): ?string
{
    $stored = basename((string)$document['stored_name']);
    $path = admission_storage_dir() . DIRECTORY_SEPARATOR . (int)$document['school_id'] . DIRECTORY_SEPARATOR . $stored;
    return is_file($path) ? $path : null;
}

/* -------------------------------------------------------------------------
 * Student lifecycle
 * ---------------------------------------------------------------------- */

function student_record_event(PDO $pdo, int $schoolId, int $studentId, string $type, string $description, ?int $admissionId = null, ?int $actorId = null, array $metadata = []): int
{
    $json = $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null;
    $stmt = $pdo->prepare(
        "INSERT INTO student_lifecycle_events
            (school_id, student_id, admission_id, event_type, description, metadata, actor_user_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$schoolId, $studentId, $admissionId ?: null, $type, $description, $json, $actorId ?: null]);
    return (int)$pdo->lastInsertId();
}

function student_lifecycle_events(PDO $pdo, int $schoolId, int $studentId, int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    $stmt = $pdo->prepare(
        "SELECT e.*, u.full_name AS actor_name
         FROM student_lifecycle_events e
         LEFT JOIN users u ON u.id = e.actor_user_id
         WHERE e.school_id = ? AND e.student_id = ?
         ORDER BY e.created_at DESC, e.id DESC LIMIT $limit"
    );
    $stmt->execute([$schoolId, $studentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function student_current_enrollment(PDO $pdo, int $schoolId, int $studentId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT e.*, c.grade_level, c.section, c.capacity, y.year_label
         FROM enrollments e
         JOIN classes c ON c.id = e.class_id AND c.school_id = e.school_id
         JOIN academic_years y ON y.id = e.academic_year_id AND y.school_id = e.school_id
         WHERE e.school_id = ? AND e.student_id = ? AND e.status = 'Enrolled'
         ORDER BY e.id DESC LIMIT 1"
    );
    $stmt->execute([$schoolId, $studentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function student_enrollments(PDO $pdo, int $schoolId, int $studentId): array
{
    $stmt = $pdo->prepare(
        "SELECT e.*, c.grade_level, c.section, y.year_label
         FROM enrollments e
         LEFT JOIN classes c ON c.id = e.class_id AND c.school_id = e.school_id
         LEFT JOIN academic_years y ON y.id = e.academic_year_id AND y.school_id = e.school_id
         WHERE e.school_id = ? AND e.student_id = ?
         ORDER BY e.enrollment_date DESC, e.id DESC"
    );
    $stmt->execute([$schoolId, $studentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function student_guardians(PDO $pdo, int $schoolId, int $studentId): array
{
    $stmt = $pdo->prepare(
        "SELECT ps.*, u.full_name, u.email, u.is_active
         FROM parent_student ps
         JOIN users u ON u.id = ps.parent_id AND u.school_id = ps.school_id
         WHERE ps.school_id = ? AND ps.student_id = ?
         ORDER BY ps.is_primary DESC, ps.id ASC"
    );
    $stmt->execute([$schoolId, $studentId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function student_update_profile(PDO $pdo, int $schoolId, int $studentId, array $input, ?int $actorId = null): void
{
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$studentId, $schoolId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        throw new InvalidArgumentException('Student not found.');
    }
    $name = admission_clean_text($input['full_name'] ?? $student['full_name']);
    if ($name === '') {
        throw new InvalidArgumentException('Student name is required.');
    }
    $phone = admission_clean_text($input['phone'] ?? $student['phone']);
    $address = admission_clean_text($input['address'] ?? $student['address']);
    $gender = admission_normalize_gender($input['gender'] ?? $student['gender']);
    $dob = trim((string)($input['date_of_birth'] ?? $student['date_of_birth']));
    if ($dob !== '') {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
        if (!$parsed || $parsed->format('Y-m-d') !== $dob) {
            throw new InvalidArgumentException('Date of birth must be a valid date.');
        }
    }

    $pdo->prepare(
        "UPDATE students SET full_name = ?, phone = ?, address = ?, gender = ?, date_of_birth = ?, updated_at = NOW()
         WHERE id = ? AND school_id = ?"
    )->execute([$name, $phone ?: null, $address ?: null, $gender, $dob ?: null, $studentId, $schoolId]);
    $pdo->prepare("UPDATE users SET full_name = ?, updated_at = NOW() WHERE id = ? AND school_id = ?")
        ->execute([$name, (int)$student['user_id'], $schoolId]);

    student_record_event($pdo, $schoolId, $studentId, 'profile_updated', 'Student profile updated', null, $actorId);
    admission_audit($pdo, $schoolId, $actorId, 'student_profile_updated', $studentId, 'Student profile updated: ' . $name);
}

function student_change_guardian(PDO $pdo, int $schoolId, int $studentId, array $guardian, ?int $actorId = null): ?int
{
    $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$studentId, $schoolId]);
    if (!$stmt->fetchColumn()) {
        throw new InvalidArgumentException('Student not found.');
    }
    $email = admission_normalize_email($guardian['guardian_email'] ?? $guardian['email'] ?? '');
    if (!isValidEmail($email)) {
        throw new InvalidArgumentException('A valid guardian email is required.');
    }
    $payload = [
        'id' => 0,
        'guardian_name' => admission_clean_text($guardian['guardian_name'] ?? $guardian['full_name'] ?? ''),
        'guardian_email' => $email,
        'guardian_phone' => admission_clean_text($guardian['guardian_phone'] ?? $guardian['phone'] ?? ''),
        'guardian_relationship' => admission_clean_text($guardian['relationship'] ?? 'Parent') ?: 'Parent',
    ];
    if ($payload['guardian_name'] === '') {
        throw new InvalidArgumentException('Guardian name is required.');
    }
    $parentId = admission_link_guardian($pdo, $schoolId, $studentId, $payload, $actorId);
    if (!$parentId) {
        throw new RuntimeException('That guardian email belongs to another account or school.');
    }
    admission_audit($pdo, $schoolId, $actorId, 'student_guardian_updated', $studentId, 'Guardian updated: ' . $payload['guardian_name']);
    return $parentId;
}

function student_transfer(PDO $pdo, int $schoolId, int $studentId, int $newClassId, int $newYearId, ?int $actorId = null, ?string $remarks = null): int
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? FOR UPDATE");
        $stmt->execute([$studentId, $schoolId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            throw new InvalidArgumentException('Student not found.');
        }
        $classStmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND school_id = ? AND academic_year_id = ? FOR UPDATE");
        $classStmt->execute([$newClassId, $schoolId, $newYearId]);
        $class = $classStmt->fetch(PDO::FETCH_ASSOC);
        if (!$class) {
            throw new InvalidArgumentException('Target class does not belong to this school and academic year.');
        }
        $current = student_current_enrollment($pdo, $schoolId, $studentId);
        if (!$current) {
            throw new RuntimeException('Student has no active enrollment to transfer.');
        }
        if ((int)$current['class_id'] === $newClassId && (int)$current['academic_year_id'] === $newYearId) {
            throw new RuntimeException('Student is already enrolled in the selected class.');
        }
        if ((int)$class['capacity'] > 0) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'");
            $countStmt->execute([$schoolId, $newClassId, $newYearId]);
            if ((int)$countStmt->fetchColumn() >= (int)$class['capacity']) {
                throw new RuntimeException('The target class is at full capacity.');
            }
        }

        $pdo->prepare("UPDATE enrollments SET status = 'transferred', updated_at = NOW() WHERE id = ? AND school_id = ?")
            ->execute([(int)$current['id'], $schoolId]);

        $existing = $pdo->prepare("SELECT id FROM enrollments WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ? LIMIT 1");
        $existing->execute([$schoolId, $studentId, $newClassId, $newYearId]);
        $existingId = (int)$existing->fetchColumn();
        if ($existingId > 0) {
            $pdo->prepare(
                "UPDATE enrollments SET status = 'Enrolled', transferred_from_class_id = ?, enrollment_date = CURDATE(), updated_at = NOW()
                 WHERE id = ? AND school_id = ?"
            )->execute([(int)$current['class_id'], $existingId, $schoolId]);
            $newEnrollmentId = $existingId;
        } else {
            $pdo->prepare(
                "INSERT INTO enrollments
                    (school_id, student_id, course_id, class_id, academic_year_id, transferred_from_class_id, enrollment_date, status)
                 VALUES (?, ?, NULL, ?, ?, ?, CURDATE(), 'Enrolled')"
            )->execute([$schoolId, $studentId, $newClassId, $newYearId, (int)$current['class_id']]);
            $newEnrollmentId = (int)$pdo->lastInsertId();
        }
        $pdo->prepare("UPDATE students SET status = 'Active', updated_at = NOW() WHERE id = ? AND school_id = ?")
            ->execute([$studentId, $schoolId]);

        student_record_event(
            $pdo, $schoolId, $studentId, 'transferred',
            'Transferred from grade ' . $current['grade_level'] . '-' . $current['section']
                . ' (' . $current['year_label'] . ') to grade ' . $class['grade_level'] . '-' . $class['section']
                . ($remarks ? '. ' . admission_clean_text($remarks) : ''),
            null, $actorId,
            ['from_class_id' => (int)$current['class_id'], 'to_class_id' => $newClassId, 'to_year_id' => $newYearId]
        );
        admission_audit($pdo, $schoolId, $actorId, 'student_transferred', $studentId, 'Student #' . $studentId . ' transferred to class #' . $newClassId);
        $pdo->commit();
        return $newEnrollmentId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function student_withdraw(PDO $pdo, int $schoolId, int $studentId, ?int $actorId = null, ?string $reason = null): void
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ? FOR UPDATE");
        $stmt->execute([$studentId, $schoolId]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Student not found.');
        }
        $pdo->prepare("UPDATE enrollments SET status = 'Withdrawn', updated_at = NOW() WHERE school_id = ? AND student_id = ? AND status = 'Enrolled'")
            ->execute([$schoolId, $studentId]);
        $pdo->prepare("UPDATE students SET status = 'Withdrawn', updated_at = NOW() WHERE id = ? AND school_id = ?")
            ->execute([$studentId, $schoolId]);
        student_record_event(
            $pdo, $schoolId, $studentId, 'withdrawn',
            'Student withdrawn from school' . ($reason ? ': ' . admission_clean_text($reason) : ''),
            null, $actorId
        );
        admission_audit($pdo, $schoolId, $actorId, 'student_withdrawn', $studentId, 'Student #' . $studentId . ' withdrawn');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function student_readmit(PDO $pdo, int $schoolId, int $studentId, int $classId, int $yearId, ?int $actorId = null, ?string $remarks = null): int
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? AND school_id = ? FOR UPDATE");
        $stmt->execute([$studentId, $schoolId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            throw new InvalidArgumentException('Student not found.');
        }
        $classStmt = $pdo->prepare("SELECT * FROM classes WHERE id = ? AND school_id = ? AND academic_year_id = ? FOR UPDATE");
        $classStmt->execute([$classId, $schoolId, $yearId]);
        $class = $classStmt->fetch(PDO::FETCH_ASSOC);
        if (!$class) {
            throw new InvalidArgumentException('Class does not belong to this school and academic year.');
        }
        if ((int)$class['capacity'] > 0) {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'");
            $countStmt->execute([$schoolId, $classId, $yearId]);
            if ((int)$countStmt->fetchColumn() >= (int)$class['capacity']) {
                throw new RuntimeException('The selected class is at full capacity.');
            }
        }
        $existing = $pdo->prepare("SELECT id FROM enrollments WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ? LIMIT 1");
        $existing->execute([$schoolId, $studentId, $classId, $yearId]);
        $existingId = (int)$existing->fetchColumn();
        if ($existingId > 0) {
            $pdo->prepare("UPDATE enrollments SET status = 'Enrolled', enrollment_date = CURDATE(), updated_at = NOW() WHERE id = ? AND school_id = ?")
                ->execute([$existingId, $schoolId]);
            $enrollmentId = $existingId;
        } else {
            $pdo->prepare(
                "INSERT INTO enrollments
                    (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status)
                 VALUES (?, ?, NULL, ?, ?, CURDATE(), 'Enrolled')"
            )->execute([$schoolId, $studentId, $classId, $yearId]);
            $enrollmentId = (int)$pdo->lastInsertId();
        }
        $pdo->prepare("UPDATE students SET status = 'Active', updated_at = NOW() WHERE id = ? AND school_id = ?")
            ->execute([$studentId, $schoolId]);
        student_record_event(
            $pdo, $schoolId, $studentId, 'readmitted',
            'Student re-admitted to grade ' . $class['grade_level'] . '-' . $class['section'] . ($remarks ? '. ' . admission_clean_text($remarks) : ''),
            null, $actorId,
            ['class_id' => $classId, 'academic_year_id' => $yearId]
        );
        admission_audit($pdo, $schoolId, $actorId, 'student_readmitted', $studentId, 'Student #' . $studentId . ' re-admitted');
        $pdo->commit();
        return $enrollmentId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
