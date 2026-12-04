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

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $sStmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
        $sStmt->execute([$studentId, $schoolId]);
        if (!$sStmt->fetchColumn()) {
            throw new RuntimeException('Student not found in this school.');
        }

        // Lock the destination class so concurrent admissions cannot exceed capacity.
        $cStmt = $pdo->prepare(
            "SELECT id, academic_year_id, capacity, is_active
             FROM classes WHERE id = ? AND school_id = ? LIMIT 1 FOR UPDATE"
        );
        $cStmt->execute([$classId, $schoolId]);
        $class = $cStmt->fetch(PDO::FETCH_ASSOC);
        if (!$class || (int)$class['is_active'] !== 1) {
            throw new RuntimeException('Active class not found in this school.');
        }
        if ((int)$class['academic_year_id'] !== $academicYearId) {
            throw new RuntimeException('Class does not belong to the selected academic year.');
        }

        $yStmt = $pdo->prepare("SELECT id FROM academic_years WHERE id = ? AND school_id = ? LIMIT 1");
        $yStmt->execute([$academicYearId, $schoolId]);
        if (!$yStmt->fetchColumn()) {
            throw new RuntimeException('Academic year not found in this school.');
        }

        if ($courseId > 0) {
            $coStmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND school_id = ? LIMIT 1");
            $coStmt->execute([$courseId, $schoolId]);
            if (!$coStmt->fetchColumn()) {
                throw new RuntimeException('Course not found in this school.');
            }
        }

        $dup = $pdo->prepare(
            "SELECT id FROM enrollments
             WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ?
             LIMIT 1"
        );
        $dup->execute([$schoolId, $studentId, $classId, $academicYearId]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Student already has an enrollment record for this class and academic year.');
        }

        if ($class['capacity'] !== null) {
            $count = $pdo->prepare(
                "SELECT COUNT(*) FROM enrollments
                 WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'"
            );
            $count->execute([$schoolId, $classId, $academicYearId]);
            if ((int)$count->fetchColumn() >= (int)$class['capacity']) {
                throw new RuntimeException('This class has reached its enrollment capacity.');
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO enrollments (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$schoolId, $studentId, $courseId > 0 ? $courseId : null, $classId, $academicYearId, date('Y-m-d'), $status]);
        $id = (int)$pdo->lastInsertId();

        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'create', 'enrollment', $id, 'Enrolled student in class');
    return $id;
}

function academic_transfer_enrollment(PDO $pdo, int $schoolId, int $enrollmentId, int $newClassId, int $newYearId, string $status = 'transferred'): bool
{
    if ($enrollmentId <= 0 || $newClassId <= 0 || $newYearId <= 0 || $status !== 'transferred') {
        throw new RuntimeException('Invalid transfer request.');
    }

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $eStmt = $pdo->prepare(
            "SELECT id, student_id, course_id, class_id, academic_year_id, status
             FROM enrollments
             WHERE id = ? AND school_id = ? LIMIT 1 FOR UPDATE"
        );
        $eStmt->execute([$enrollmentId, $schoolId]);
        $enr = $eStmt->fetch(PDO::FETCH_ASSOC);
        if (!$enr || strcasecmp((string)$enr['status'], 'Enrolled') !== 0) {
            throw new RuntimeException('Only an active enrollment can be transferred.');
        }

        $cStmt = $pdo->prepare(
            "SELECT c.id, c.academic_year_id, c.capacity, c.is_active
             FROM classes c
             JOIN academic_years y ON y.id = c.academic_year_id AND y.school_id = c.school_id
             WHERE c.id = ? AND c.school_id = ? AND c.academic_year_id = ?
             LIMIT 1 FOR UPDATE"
        );
        $cStmt->execute([$newClassId, $schoolId, $newYearId]);
        $targetClass = $cStmt->fetch(PDO::FETCH_ASSOC);
        if (!$targetClass || (int)$targetClass['is_active'] !== 1) {
            throw new RuntimeException('Destination class does not belong to the selected school and academic year, or is inactive.');
        }
        if ((int)$enr['class_id'] === $newClassId && (int)$enr['academic_year_id'] === $newYearId) {
            throw new RuntimeException('Choose a different destination class or academic year.');
        }

        $dup = $pdo->prepare(
            "SELECT id FROM enrollments
             WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ?
             LIMIT 1"
        );
        $dup->execute([$schoolId, (int)$enr['student_id'], $newClassId, $newYearId]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('The student already has an enrollment record in the destination class and year.');
        }

        if ($targetClass['capacity'] !== null) {
            $count = $pdo->prepare(
                "SELECT COUNT(*) FROM enrollments
                 WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'"
            );
            $count->execute([$schoolId, $newClassId, $newYearId]);
            if ((int)$count->fetchColumn() >= (int)$targetClass['capacity']) {
                throw new RuntimeException('The destination class has reached its enrollment capacity.');
            }
        }

        $upd = $pdo->prepare(
            "UPDATE enrollments SET status = 'transferred', updated_at = NOW()
             WHERE id = ? AND school_id = ? AND status = 'Enrolled'"
        );
        $upd->execute([$enrollmentId, $schoolId]);
        if ($upd->rowCount() !== 1) {
            throw new RuntimeException('The source enrollment changed before transfer could complete.');
        }

        // Preserve the source row and create a separate active destination row.
        $insert = $pdo->prepare(
            "INSERT INTO enrollments
                (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status, transferred_from_class_id)
             VALUES (?, ?, ?, ?, ?, ?, 'Enrolled', ?)"
        );
        $insert->execute([
            $schoolId,
            (int)$enr['student_id'],
            $enr['course_id'] !== null ? (int)$enr['course_id'] : null,
            $newClassId,
            $newYearId,
            date('Y-m-d'),
            (int)$enr['class_id']
        ]);

        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'transfer', 'enrollment', $enrollmentId, 'Created destination enrollment ' . (int)$pdo->lastInsertId());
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
    if ($schoolId <= 0 || $fromYearId <= 0 || $fromClassId <= 0 || $toYearId <= 0 || $toClassId <= 0) {
        throw new RuntimeException('Invalid promotion request.');
    }
    if ($fromYearId === $toYearId && $fromClassId === $toClassId) {
        throw new RuntimeException('Choose a different destination class or academic year.');
    }

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    $moved = 0;
    try {
        $sourceClass = $pdo->prepare(
            "SELECT id FROM classes
             WHERE id = ? AND school_id = ? AND academic_year_id = ? LIMIT 1"
        );
        $sourceClass->execute([$fromClassId, $schoolId, $fromYearId]);
        if (!$sourceClass->fetchColumn()) {
            throw new RuntimeException('Source class does not belong to the selected school and year.');
        }

        // Lock the destination class for race-safe capacity enforcement.
        $targetClassStmt = $pdo->prepare(
            "SELECT c.id, c.capacity, c.is_active
             FROM classes c
             JOIN academic_years y ON y.id = c.academic_year_id AND y.school_id = c.school_id
             WHERE c.id = ? AND c.school_id = ? AND c.academic_year_id = ?
             LIMIT 1 FOR UPDATE"
        );
        $targetClassStmt->execute([$toClassId, $schoolId, $toYearId]);
        $targetClass = $targetClassStmt->fetch(PDO::FETCH_ASSOC);
        if (!$targetClass || (int)$targetClass['is_active'] !== 1) {
            throw new RuntimeException('Destination class does not belong to the selected school and year, or is inactive.');
        }

        $capacity = $targetClass['capacity'] === null ? null : (int)$targetClass['capacity'];
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM enrollments
             WHERE school_id = ? AND class_id = ? AND academic_year_id = ? AND status = 'Enrolled'"
        );
        $countStmt->execute([$schoolId, $toClassId, $toYearId]);
        $activeDestinationCount = (int)$countStmt->fetchColumn();

        $sourceStmt = $pdo->prepare(
            "SELECT id, course_id FROM enrollments
             WHERE student_id = ? AND class_id = ? AND academic_year_id = ?
               AND school_id = ? AND status = 'Enrolled'
             LIMIT 1 FOR UPDATE"
        );
        $destinationStmt = $pdo->prepare(
            "SELECT id FROM enrollments
             WHERE school_id = ? AND student_id = ? AND class_id = ? AND academic_year_id = ?
             LIMIT 1"
        );
        $updateStmt = $pdo->prepare(
            "UPDATE enrollments SET status = 'transferred', updated_at = NOW()
             WHERE id = ? AND school_id = ? AND status = 'Enrolled'"
        );
        $insertStmt = $pdo->prepare(
            "INSERT INTO enrollments
                (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status, transferred_from_class_id)
             VALUES (?, ?, ?, ?, ?, ?, 'Enrolled', ?)"
        );

        foreach (array_unique(array_filter(array_map('intval', $studentIds), static function ($id) { return $id > 0; })) as $sid) {
            $sourceStmt->execute([$sid, $fromClassId, $fromYearId, $schoolId]);
            $source = $sourceStmt->fetch(PDO::FETCH_ASSOC);
            if (!$source) {
                continue;
            }

            $destinationStmt->execute([$schoolId, $sid, $toClassId, $toYearId]);
            if ($destinationStmt->fetchColumn()) {
                continue;
            }
            if ($capacity !== null && $activeDestinationCount >= $capacity) {
                continue;
            }

            $updateStmt->execute([(int)$source['id'], $schoolId]);
            if ($updateStmt->rowCount() !== 1) {
                continue;
            }

            $insertStmt->execute([
                $schoolId,
                $sid,
                $source['course_id'] !== null ? (int)$source['course_id'] : null,
                $toClassId,
                $toYearId,
                date('Y-m-d'),
                $fromClassId
            ]);
            $activeDestinationCount++;
            $moved++;
        }

        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    logActivity($pdo, (int)($_SESSION['user_id'] ?? 0), 'update', 'promotion', $toClassId, 'Bulk promoted ' . $moved . ' students; source enrollments preserved');
    return $moved;
}

