<?php
require_once '../includes/header.php';
requireAuth();

$action = $_POST['action'] ?? '';
$schoolId = currentSchoolId();

if ($action === 'enroll') {
    academic_enroll_student($pdo, $schoolId, (int)($_POST['student_id'] ?? 0), (int)($_POST['class_id'] ?? 0), (int)($_POST['year_id'] ?? 0), 'enrolled');
    setFlashMessage('success', 'Student enrolled.');
} elseif ($action === 'transfer') {
    academic_transfer_enrollment($pdo, $schoolId, (int)($_POST['enrollment_id'] ?? 0), (int)($_POST['new_class_id'] ?? 0), (int)($_POST['new_year_id'] ?? 0), 'transferred');
    setFlashMessage('success', 'Enrollment transferred.');
}

redirect('index.php?class_id=' . (int)($_POST['class_id'] ?? 0));
