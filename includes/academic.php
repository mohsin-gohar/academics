<?php
/**
 * Academic Foundation helpers (Phase 3 + Phase 3.1 alignment).
 *
 * Covers: academic years, terms, classes, enrollments, teacher assignments
 * and student promotion. All writes are school-scoped and audited via
 * logActivity(). Bulk operations run inside transactions where applicable.
 *
 * NOTE: column names follow the live schema - the legacy `enrollments` table
 * (course-based) was extended in migration 0016 with class-based columns
 * (class_id, academic_year_id, transferred_from_class_id), so inserts/selects
 * below use the post-alignment column names.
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
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $startDate, $s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $endDate, $e)) {
        throw new RuntimeException('Academic year dates must be YYYY-MM-DD.');
    }
    if (!checkdate((int)$s[2], (int)$s[3], (int)$s[1]) || !checkdate((int)$e[2], (int)$e[3], (int)$e[1])) {
        throw new RuntimeException('Academic year dates are invalid.');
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
    $upd = $pdo->prepare("UPDATE academic_years SET is_active = 0, status = 'archived' WHERE school_id = ? AND is_active = 1");
    $upd->execute([(int)$schoolId]);
    $act = $pdo->prepare("UPDATE academic_years SET is_active = 1, status = 'active' WHERE id = ? AND school_id = ?");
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
        $upd = $pdo->prepare("UPDATE academic_years SET is_active = 0, status = 'archived' WHERE school_id = ? AND is_active = 1");
        $upd->execute([(int)$schoolId]);
        $act = $pdo->prepare("UPDATE academic_years SET is_active = 1, status = 'active' WHERE id = ? AND school_id = ?");
        $act->execute([$yearId, (int)$schoolId]);
        $pdo->commit();
        logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'academic_year', $yearId, 'Activated academic year ' . $yearId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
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
    $sql = 'SELECT * FROM academic_terms WHERE academic_year_id = ?';
    $params = [(int)$academicYearId];
    if ($schoolId !== null) {
        $sql .= ' AND EXISTS (SELECT 1 FROM academic_years y WHERE y.id = academic_terms.academic_year_id AND y.school_id = ?)';
        $params[] = (int)$schoolId;
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function academic_create_term(PDO $pdo, int $academicYearId, int $schoolId, string $name, string $startDate, string $endDate, bool $isActive, int $sortOrder = 0): int
{
    if ($name === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $startDate, $s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $endDate, $e)) {
        throw new RuntimeException('Term dates must be YYYY-MM-DD.');
    }
    if (!checkdate((int)$s[2], (int)$s[3], (int)$s[1]) || !checkdate((int)$e[2], (int)$e[3], (int)$e[1])) {
        throw new RuntimeException('Term dates are invalid.');
    }
    if (strtotime($endDate) < strtotime($startDate)) {
        throw new RuntimeException('Term end date must be after start date.');
    }
    $year = academic_get_year($pdo, $academicYearId, $schoolId);
    if (!$year) {
        throw new RuntimeException('Academic year not found in this school.');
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

function academic_create_class(PDO $pdo, int $schoolId, int $academicYearId, int $gradeLevel, string $section, ?int $capacity): int
{
    if ($academicYearId <= 0 || $gradeLevel <= 0 || trim($section) === '') {
        throw new RuntimeException('Invalid class data.');
    }
    if ($gradeLevel > 12) {
        throw new RuntimeException('Grade level must be between 1 and 12.');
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

function academic_assign_teacher(PDO $pdo, int $schoolId, int $teacherUserId, int $classId, ?int $subjectId, ?string $validFrom, ?string $validTo, string $status = 'active'): int
{
    if ($teacherUserId <= 0 || $classId <= 0) {
        throw new RuntimeException('Invalid teacher assignment data.');
    }
    if ($validFrom !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $validFrom)) {
        throw new RuntimeException('Assignment start date must be YYYY-MM-DD.');
    }
    if ($validTo !== null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $validTo) || strtotime($validTo) < strtotime((string)$validFrom))) {
        throw new RuntimeException('Assignment end date must be after start date.');
    }
    $tStmt = $pdo->prepare("SELECT id, role, is_active FROM users WHERE id = ? AND school_id = ? LIMIT 1");
    $tStmt->execute([$teacherUserId, $schoolId]);
    $teacher = $tStmt->fetch(PDO::FETCH_ASSOC);
    if (!$teacher || (int)$teacher['is_active'] !== 1 || $teacher['role'] !== 'teacher') {
        throw new RuntimeException('Teacher not found or inactive in this school.');
    }
    $cStmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ? LIMIT 1");
    $cStmt->execute([$classId, $schoolId]);
    if (!$cStmt->fetchColumn()) {
        throw new RuntimeException('Class not found in this school.');
    }
    if ($subjectId !== null) {
        $sStmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND school_id = ? LIMIT 1");
        $sStmt->execute([$subjectId, $schoolId]);
        if (!$sStmt->fetchColumn()) {
            throw new RuntimeException('Subject course not found in this school.');
        }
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

function academic_enroll_student(PDO $pdo, int $schoolId, int $studentId, int $classId, int $academicYearId, int $courseId, string $status = 'Enrolled'): int
{
    if ($studentId <= 0 || $classId <= 0 || $academicYearId <= 0) {
        throw new RuntimeException('Invalid enrollment data.');
    }
    if (!in_array($status, ['Enrolled', 'transferred', 'Withdrawn', 'graduated', 'Completed', 'Dropped'], true)) {
        throw new RuntimeException('Invalid enrollment status.');
    }
    $sStmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    $sStmt->execute([$studentId, $schoolId]);
    if (!$sStmt->fetchColumn()) {
        throw new RuntimeException('Student not found in this school.');
    }
    $cStmt = $pdo->prepare("SELECT id, academic_year_id FROM classes WHERE id = ? AND school_id = ? LIMIT 1");
    $cStmt->execute([$classId, $schoolId]);
    $class = $cStmt->fetch(PDO::FETCH_ASSOC);
    if (!$class) {
        throw new RuntimeException('Class not found in this school.');
    }
    if ((int)$class['academic_year_id'] !== (int)$academicYearId) {
        throw new RuntimeException('Class does not belong to the selected academic year.');
    }
    $yStmt = $pdo->prepare("SELECT id FROM academic_years WHERE id = ? AND school_id = ? LIMIT 1");
    $yStmt->execute([$academicYearId, $schoolId]);
    if (!$yStmt->fetchColumn()) {
        throw new RuntimeException('Academic year not found in this school.');
    }
    $coStmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND school_id = ? LIMIT 1");
    if ($courseId > 0) {
        $coStmt->execute([$courseId, $schoolId]);
        if (!$coStmt->fetchColumn()) {
            throw new RuntimeException('Course not found in this school.');
        }
    }
    // Duplicate prevention: one class-based enrollment per school/student/class/year.
    $dup = $pdo->prepare("SELECT id FROM enrollments WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ? LIMIT 1");
    $dup->execute([$schoolId, $studentId, $classId, $academicYearId]);
    if ($dup->fetchColumn()) {
        throw new RuntimeException('Student is already enrolled in this class for this academic year.');
    }
    $stmt = $pdo->prepare(
        "INSERT INTO enrollments (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$schoolId, $studentId, $courseId > 0 ? $courseId : null, $classId, $academicYearId, date('Y-m-d'), $status]);
    $id = (int)$pdo->lastInsertId();
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'enrollment', $id, 'Enrolled student in class');
    return $id;
}

function academic_transfer_enrollment(PDO $pdo, int $schoolId, int $enrollmentId, int $newClassId, int $newYearId, string $status = 'transferred'): bool
{
    $eStmt = $pdo->prepare("SELECT id, student_id, class_id FROM enrollments WHERE id = ? AND school_id = ? LIMIT 1");
    $eStmt->execute([$enrollmentId, $schoolId]);
    $enr = $eStmt->fetch(PDO::FETCH_ASSOC);
    if (!$enr) {
        return false;
    }
    $cStmt = $pdo->prepare("SELECT id FROM classes WHERE id = ? AND school_id = ? LIMIT 1");
    $cStmt->execute([$newClassId, $schoolId]);
    if (!$cStmt->fetchColumn()) {
        return false;
    }
    $yStmt = $pdo->prepare("SELECT id FROM academic_years WHERE id = ? AND school_id = ? LIMIT 1");
    $yStmt->execute([$newYearId, $schoolId]);
    if (!$yStmt->fetchColumn()) {
        return false;
    }
    $upd = $pdo->prepare(
        "UPDATE enrollments
         SET class_id = ?, academic_year_id = ?, status = ?, transferred_from_class_id = ?, updated_at = NOW()
         WHERE id = ? AND school_id = ?"
    );
    $upd->execute([$newClassId, $newYearId, $status, (int)$enr['class_id'], $enrollmentId, $schoolId]);
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'enrollment', $enrollmentId, 'Transferred enrollment');
    return true;
}

function academic_withdraw_student(PDO $pdo, int $schoolId, int $enrollmentId, string $status = 'Withdrawn'): bool
{
    $upd = $pdo->prepare("UPDATE enrollments SET status = ? WHERE id = ? AND school_id = ?");
    $upd->execute([$status, $enrollmentId, $schoolId]);
    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'enrollment', $enrollmentId, 'Withdrew enrollment status=' . $status);
    return (int)$upd->rowCount() > 0;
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
            // Never promote students who are withdrawn, graduated or otherwise
            // no longer in an active enrollment state.
            $st = $pdo->prepare("SELECT status FROM enrollments WHERE student_id = ? AND class_id = ? AND academic_year_id = ? AND school_id = ? LIMIT 1");
            $st->execute([$sid, $fromClassId, $fromYearId, $schoolId]);
            $enrStatus = (string)($st->fetchColumn() ?? '');
            if ($enrStatus !== 'Enrolled') {
                continue;
            }
            $upd = $pdo->prepare(
                "UPDATE enrollments
                 SET academic_year_id = ?, class_id = ?, status = 'transferred', transferred_from_class_id = ?, updated_at = NOW()
                 WHERE student_id = ? AND class_id = ? AND academic_year_id = ? AND school_id = ?"
            );
            $upd->execute([$toYearId, $toClassId, $fromClassId, $sid, $fromClassId, $fromYearId, $schoolId]);
            if ($upd->rowCount() > 0) {
                $moved++;
            }
        }
        $pdo->commit();
        logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'promotion', $toClassId, 'Bulk promoted ' . $moved . ' students');
        return $moved;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
}
