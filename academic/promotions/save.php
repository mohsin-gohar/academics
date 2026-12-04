<?php
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireSchoolManagement();

$action = $_POST['action'] ?? '';
$schoolId = currentSchoolId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(405);
    exit('Method not allowed.');
}

if ($action === 'promote') {
    $moved = academic_promote_students(
        $pdo,
        $schoolId,
        (int)($_POST['from_year_id'] ?? 0),
        (int)($_POST['from_class_id'] ?? 0),
        (int)($_POST['to_year_id'] ?? 0),
        (int)($_POST['to_class_id'] ?? 0),
        array_map('intval', (array)($_POST['student_ids'] ?? []))
    );
    setFlashMessage('success', 'Promotion completed. Students moved: ' . $moved);
} elseif ($action === 'promote_one') {
    $moved = academic_promote_students(
        $pdo,
        $schoolId,
        (int)($_POST['from_year_id'] ?? 0),
        (int)($_POST['from_class_id'] ?? 0),
        (int)($_POST['to_year_id'] ?? 0),
        (int)($_POST['to_class_id'] ?? 0),
        [(int)($_POST['student_ids'][0] ?? 0)]
    );
    setFlashMessage('success', 'Promotion completed. Students moved: ' . $moved);
}

redirect('../../academic/promotions/index.php?from_class_id=' . (int)($_POST['from_class_id'] ?? 0));
