<?php
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireSchoolManagement();

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);
$schoolId = currentSchoolId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(405);
    exit('Method not allowed.');
}

try {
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
} catch (Throwable $e) {
    $msg = $e->getMessage();
    if ($e instanceof PDOException || stripos($msg, 'duplicate') !== false || stripos($msg, 'uq_academic_years') !== false) {
        $msg = 'An academic year with that label already exists for this school.';
    }
    setFlashMessage('error', $msg);
}

redirect('../../academic/years/index.php');
