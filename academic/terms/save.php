<?php
require_once '../includes/header.php';
requireAuth();

$action = $_POST['action'] ?? '';
$yearId = (int)($_POST['year_id'] ?? 0);
$schoolId = currentSchoolId();

if ($action === 'term') {
    academic_create_term($pdo, $yearId, $schoolId, trim($_POST['name'] ?? ''), trim($_POST['start_date'] ?? ''), trim($_POST['end_date'] ?? ''), isset($_POST['is_active']), (int)($_POST['sort_order'] ?? 0));
    setFlashMessage('success', 'Academic term created.');
}

redirect('index.php?year_id=' . $yearId);
