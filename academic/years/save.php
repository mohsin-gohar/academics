<?php
require_once '../includes/header.php';
requireAuth();

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);
$schoolId = currentSchoolId();

if ($action === 'create') {
    academic_create_year($pdo, $schoolId, trim($_POST['year_label'] ?? ''), trim($_POST['start_date'] ?? ''), trim($_POST['end_date'] ?? ''));
    setFlashMessage('success', 'Academic year created.');
} elseif ($action === 'edit') {
    if ($id > 0) {
        academic_update_year($pdo, $id, $schoolId, trim($_POST['year_label'] ?? ''), trim($_POST['start_date'] ?? ''), trim($_POST['end_date'] ?? ''));
        setFlashMessage('success', 'Academic year updated.');
    }
} elseif ($action === 'activate') {
    if ($id > 0) {
        academic_set_active_year($pdo, $id, $schoolId);
        setFlashMessage('success', 'Academic year activated.');
    }
} elseif ($action === 'archive') {
    if ($id > 0) {
        academic_archive_year($pdo, $id, $schoolId);
        setFlashMessage('success', 'Academic year archived.');
    }
}

redirect('index.php');
