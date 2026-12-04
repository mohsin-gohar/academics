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

if ($action === 'enroll') {
    academic_enroll_student($pdo, $schoolId, (int)($_POST['student_id'] ?? 0), (int)($_POST['class_id'] ?? 0), (int)($_POST['year_id'] ?? 0), (int)($_POST['course_id'] ?? 0), 'Enrolled');
    setFlashMessage('success', 'Student enrolled.');
} elseif ($action === 'transfer') {
    academic_transfer_enrollment($pdo, $schoolId, (int)($_POST['enrollment_id'] ?? 0), (int)($_POST['new_class_id'] ?? 0), (int)($_POST['new_year_id'] ?? 0), 'transferred');
    setFlashMessage('success', 'Enrollment transferred.');
}

redirect('../../academic/enrollments/index.php?class_id=' . (int)($_POST['class_id'] ?? 0));
