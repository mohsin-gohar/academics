<?php
require_once '../includes/header.php';
requireAuth();

$action = $_POST['action'] ?? '';
$schoolId = currentSchoolId();

if ($action === 'class') {
    $yearId = (int)($_POST['year_id'] ?? 0);
    $gradeLevel = (int)($_POST['grade_level'] ?? 0);
    $section = trim($_POST['section'] ?? '');
    $capacity = isset($_POST['capacity']) && $_POST['capacity'] !== '' ? (int)$_POST['capacity'] : null;
    $classId = academic_create_class($pdo, $schoolId, $yearId, $gradeLevel, $section, $capacity);
    setFlashMessage('success', 'Class created.');
}

if ($action === 'delete_class') {
    $classId = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ? AND school_id = ?");
    $stmt->execute([$classId, $schoolId]);
    setFlashMessage('success', 'Class deleted.');
}

if ($action === 'assign_teacher') {
    $teacherUserId = (int)($_POST['teacher_user_id'] ?? 0);
    $classId = (int)($_POST['class_id'] ?? 0);
    $subjectId = isset($_POST['subject_id']) && $_POST['subject_id'] !== '' ? (int)$_POST['subject_id'] : null;
    $academicCreateClassId = (int)($_POST['academic_create_class_id'] ?? 0);
    academic_assign_teacher($pdo, $schoolId, $teacherUserId, $classId, $subjectId, date('Y-m-d'), null, 'active');
    setFlashMessage('success', 'Teacher assignment saved.');
}

redirect('index.php?year_id=' . (isset($_POST['year_id']) ? (int)$_POST['year_id'] : 0));
