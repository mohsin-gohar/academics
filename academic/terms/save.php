<?php
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireSchoolManagement();

$action = $_POST['action'] ?? '';
$yearId = (int)($_POST['year_id'] ?? 0);
$schoolId = currentSchoolId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(405);
    exit('Method not allowed.');
}

if ($action === 'term') {
    academic_create_term($pdo, $yearId, $schoolId, trim($_POST['name'] ?? ''), trim($_POST['start_date'] ?? ''), trim($_POST['end_date'] ?? ''), isset($_POST['is_active']), (int)($_POST['sort_order'] ?? 0));
    setFlashMessage('success', 'Academic term created.');
}

redirect('../../academic/terms/index.php?year_id=' . $yearId);
