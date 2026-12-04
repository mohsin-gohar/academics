<?php
require_once '../includes/header.php';
requireAuth();

$action = $_POST['action'] ?? '';
$schoolId = currentSchoolId();

if ($action === 'promote') {
    $fromYearId = (int)($_POST['from_year_id'] ?? 0);
    $fromClassId = (int)($_POST['from_class_id'] ?? 0);
    $toYearId = (int)($_POST['to_year_id'] ?? 0);
    $toClassId = (int)($_POST['to_class_id'] ?? 0);
    $studentIds = isset($_POST['student_ids']) && is_array($_POST['student_ids']) ? array_map('intval', $_POST['student_ids']) : [];
    $moved = academic_promote_students($pdo, $schoolId, $fromYearId, $fromClassId, $toYearId, $toClassId, $studentIds);
    setFlashMessage('success', 'Promotion completed. Students moved: ' . $moved);
} elseif ($action === 'promote_one') {
    $fromYearId = (int)($_POST['from_year_id'] ?? 0);
    $fromClassId = (int)($_POST['from_class_id'] ?? 0);
    $toYearId = (int)($_POST['to_year_id'] ?? 0);
    $toClassId = (int)($_POST['to_class_id'] ?? 0);
    $studentId = (int)($_POST['student_ids'][0] ?? 0);
    $moved = academic_promote_students($pdo, $schoolId, $fromYearId, $fromClassId, $toYearId, $toClassId, [$studentId]);
    setFlashMessage('success', 'Promotion completed. Students moved: ' . $moved);
}

redirect('index.php?from_class_id=' . (int)($_POST['from_class_id'] ?? 0));
