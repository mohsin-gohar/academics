<?php
/**
 * Academic Foundation helpers (Phase 3).
 * Academic years, terms, classes, enrollments, teacher assignments.
 * All operations are school-scoped and transaction-safe where bulk applies.
 */

function academic_get_years(PDO $pdo, ?int $schoolId = null): array
{
    if ($schoolId === null) {
        $stmt = $pdo->prepare("SELECT * FROM academic_years ORDER BY school_id ASC, year_label DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $stmt = $pdo->prepare("SELECT * FROM academic_years WHERE school_id = ? ORDER BY year_label DESC");
    $stmt->execute([(int)$schoolId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function academic_get_year(PDO $pdo, int $id, ?int $schoolId = null): ?array
{
    $sql = 'SELECT * FROM academic_years WHERE id = ?';
    $params = [(int)$id];
    if ($schoolId !== null) {
        $sql .= ' AND school_id = ?';
        $params[] = (int)$schoolId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function academic_create_year(PDO $pdo, int $schoolId, string $yearLabel, string $startDate, string $endDate): int
{
    if ($yearLabel === '' || !preg_match('/^\d{4}(-\d{4})?$/', $yearLabel)) {
        throw new RuntimeException('Invalid academic year label.');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        throw new RuntimeException('Academic year dates must be YYYY-MM-DD.');
    }
    if (strtotime($endDate) < strtotime($startDate)) {
        throw new RuntimeException('Academic year end date must be after start date.');
    }
    $stmt = $pdo->prepare(
        "INSERT INTO academic_years (school_id, year_label, start_date, end_date, is_active, status)
         VALUES (?, ?, ?, ?, 0, 'active')"
    );
    $stmt->execute([(int)$schoolId, $yearLabel, $startDate, $endDate]);
    $id = (int)$pdo->lastInsertId();

    // Enforce single-active-year policy within the school.
    $upd = $pdo->prepare("UPDATE academic_years SET is_active = 0 WHERE school_id = ? AND is_active = 1");
    $upd->execute([(int)$schoolId]);
    $act = $pdo->prepare("UPDATE academic_years SET is_active = 1 WHERE id = ? AND school_id = ?");
    $act->execute([$id, (int)$schoolId]);

    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'academic_year', $id, 'Created academic year ' . $yearLabel);
    return $id;
}

function academic_update_year(PDO $pdo, int $id, int $schoolId, string $yearLabel, string $startDate, string $endDate): void
{
    $upd = $pdo->prepare("UPDATE academic_years SET year_label = ?, start_date = ?, end_date = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
    $upd->execute([$yearLabel, $startDate, $endDate, $id, $schoolId]);
}

function academic_set_active_year(PDO $pdo, int $yearId, int $schoolId): void
{
    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare("UPDATE academic_years SET is_active = 0 WHERE school_id = ? AND is_active = 1");
        $upd->execute([(int)$schoolId]);
        $act = $pdo->prepare("UPDATE academic_years SET is_active = 1 WHERE id = ? AND school_id = ?");
        $act->execute([$yearId, (int)$schoolId]);
        $pdo->commit();
        logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'academic_year', $yearId, 'Activated academic year ' . $yearId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function academic_archive_year(PDO $pdo, int $yearId, int $schoolId): void
{
    $upd = $pdo->prepare("UPDATE academic_years SET is_active = 0, status = 'archived' WHERE id = ? AND school_id = ?");
    $upd->execute([$yearId, (int)$schoolId]);
}

function academic_get_terms(PDO $pdo, int $academicYearId, ?int $schoolId = null): array
{
    $sql = 'SELECT * FROM academic_terms WHERE academic_year_id = ? ORDER BY sort_order ASC, id ASC';
    $params = [(int)$academicYearId];
    if ($schoolId !== null) {
        $sql .= ' AND academic_year_id IN (SELECT id FROM academic_years WHERE id = ? AND school_id = ?)';
        $params[] = (int)$academicYearId;
        $params[] = (int)$schoolId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function academic_create_term(PDO $pdo, int $academicYearId, int $schoolId, string $name, string $startDate, string $endDate, bool $isActive, int $sortOrder = 0): int
{
    if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        throw new RuntimeException('Term dates must be YYYY-MM-DD.');
    }
    if (strtotime($endDate) < strtotime($startDate)) {
        throw new RuntimeException('Term end date must be after start date.');
    }
    $stmt = $pdo->prepare(
        "INSERT INTO academic_terms (academic_year_id, name, start_date, end_date, is_active, sort_order)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$academicYearId, $name, $startDate, $endDate, $isActive ? 1 : 0, $sortOrder]);
    $id = (int)$pdo->lastInsertId();
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'academic_term', $id, 'Created term ' . $name);
    return $id;
}

function academic_create_class(PDO $pdo, int $schoolId, int $academicYearId, int $gradeLevel, string $section, ?int $capacity): int
{
    if ($academicYearId <= 0 || $gradeLevel <= 0 || trim($section) === '') {
        throw new RuntimeException('Invalid class data.');
    }
    $year = academic_get_year($pdo, $academicYearId, $schoolId);
    if (!$year) {
        throw new RuntimeException('Academic year not found in this school.');
    }
    if ($capacity !== null && $capacity < 1) {
        throw new RuntimeException('Class capacity must be at least 1.');
    }
    $stmt = $pdo->prepare(
        "INSERT INTO classes (school_id, academic_year_id, grade_level, section, capacity, is_active)
         VALUES (?, ?, ?, ?, ?, 1)"
    );
    $stmt->execute([$schoolId, $academicYearId, $gradeLevel, $section, $capacity]);
    $id = (int)$pdo->lastInsertId();
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'class', $id, 'Created class grade=' . $gradeLevel . ' section=' . $section);
    return $id;
}

function academic_get_classes_by_year(PDO $pdo, int $academicYearId, int $schoolId): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM classes WHERE school_id = ? AND academic_year_id = ? ORDER BY grade_level ASC, section ASC"
    );
    $stmt->execute([$schoolId, $academicYearId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function academic_get_teacher_candidates(PDO $pdo, int $schoolId): array
{
    $stmt = $pdo->prepare(
        "SELECT u.id, u.full_name, u.role FROM users u
         WHERE u.school_id = ? AND u.role = 'teacher' AND u.is_active = 1
         ORDER BY u.full_name ASC LIMIT 200"
    );
    $stmt->execute([$schoolId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function academic_assign_teacher(PDO $pdo, int $schoolId, int $teacherUserId, int $classId, ?int $subjectId, ?string $validFrom, ?string $validTo, string $status = 'active'): int
{
    if ($teacherUserId <= 0 || $classId <= 0) {
        throw new RuntimeException('Invalid teacher assignment data.');
    }
    $stmt = $pdo->prepare(
        "INSERT INTO teacher_assignments (school_id, teacher_user_id, class_id, subject_id, valid_from, valid_to, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$schoolId, $teacherUserId, $classId, $subjectId, $validFrom, $validTo, $status]);
    $id = (int)$pdo->lastInsertId();
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'teacher_assignment', $id, 'Assigned teacher to class');
    return $id;
}

function academic_enroll_student(PDO $pdo, int $schoolId, int $studentId, int $classId, int $academicYearId, string $status = 'enrolled'): int
{
    if ($studentId <= 0 || $classId <= 0 || $academicYearId <= 0) {
        throw new RuntimeException('Invalid enrollment data.');
    }
    $classRow = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ? LIMIT 1");
    $classRow->execute([$classId, $schoolId]);
    if (!$classRow->fetchColumn()) {
        throw new RuntimeException('Class not found in this school.');
    }
    $stu = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    $stu->execute([$studentId, $schoolId]);
    if (!$stu->fetchColumn()) {
        throw new RuntimeException('Student not found in this school.');
    }
    $year = academic_get_year($pdo, $academicYearId, $schoolId);
    if (!$year) {
        throw new RuntimeException('Academic year not found in this school.');
    }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "INSERT INTO enrollments (school_id, student_id, class_id, academic_year_id, status, enrolled_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), transferred_from_class_id = VALUES(transferred_from_class_id), updated_at = NOW()"
        );
        // Duplicate protection is enforced by uq_enrollment_student_class_year.
        // For a transfer, caller should update transferred_from_class_id before insert.
        $stmt->execute([$schoolId, $studentId, $classId, $academicYearId, $status, date('Y-m-d')]);
        $id = (int)$pdo->lastInsertId();
        if ($status === 'enrolled') {
            // New enrollment only; transfers handled separately.
        }
        $pdo->commit();
        logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'enrollment', $id, 'Enrolled student in class');
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function academic_transfer_enrollment(PDO $pdo, int $schoolId, int $enrollmentId, int $newClassId, int $newYearId, string $status = 'transferred'): bool
{
    $stmt = $pdo->prepare("SELECT id, student_id FROM enrollments WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$enrollmentId, $schoolId]);
    $enr = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$enr) {
        return false;
    }
    $upd = $pdo->prepare("UPDATE enrollments SET class_id = ?, academic_year_id = ?, status = ?, transferred_from_class_id = NULL, updated_at = NOW() WHERE id = ? AND school_id = ?");
    $upd->execute([$newClassId, $newYearId, $status, $enrollmentId, $schoolId]);
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'enrollment', $enrollmentId, 'Transferred enrollment');
    return true;
}

function academic_promote_students(PDO $pdo, int $schoolId, int $fromYearId, int $fromClassId, int $toYearId, int $toClassId, array $studentIds): int
{
    $moved = 0;
    $pdo->beginTransaction();
    try {
        foreach ($studentIds as $sid) {
            $sid = (int)$sid;
            if ($sid <= 0) {
                continue;
            }
            $upd = $pdo->prepare(
                "UPDATE enrollments SET academic_year_id = ?, status = 'transferred', transferred_from_class_id = NULL, updated_at = NOW()
                 WHERE student_id = ? AND class_id = ? AND academic_year_id = ? AND school_id = ?"
            );
            $upd->execute([$toYearId, $sid, $fromClassId, $fromYearId, $schoolId]);
            if ($upd->rowCount() > 0) {
                $moved++;
            }
        }
        $pdo->commit();
        logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'promotion', $toClassId, 'Bulk promoted ' . $moved . ' students');
        return $moved;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
