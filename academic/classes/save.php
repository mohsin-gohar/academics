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

try {
    if ($action === 'class') {
        $yearId = (int)($_POST['academic_year_id'] ?? $_POST['year_id'] ?? 0);
        $gradeLevel = (int)($_POST['grade_level'] ?? 0);
        $section = trim($_POST['section'] ?? '');
        $capacity = isset($_POST['capacity']) && $_POST['capacity'] !== '' ? (int)$_POST['capacity'] : null;
        academic_create_class($pdo, $schoolId, $yearId, $gradeLevel, $section, $capacity);
        setFlashMessage('success', 'Class created.');
    } elseif ($action === 'delete_class') {
        $classId = (int)($_POST['id'] ?? 0);
        // Preserve enrollment history: refuse to delete a class that still has enrollments.
        $chk = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE class_id = ? AND school_id = ?");
        $chk->execute([$classId, $schoolId]);
        if ((int)$chk->fetchColumn() > 0) {
            setFlashMessage('error', 'This class has enrollment history and cannot be deleted. Archive it instead.');
        } else {
            $del = $pdo->prepare("DELETE FROM classes WHERE id = ? AND school_id = ?");
            $del->execute([$classId, $schoolId]);
            setFlashMessage('success', 'Class deleted.');
        }
    } elseif ($action === 'assign_teacher') {
        $teacherUserId = (int)($_POST['teacher_user_id'] ?? 0);
        $classId = (int)($_POST['class_id'] ?? 0);
        $subjectId = isset($_POST['subject_id']) && $_POST['subject_id'] !== '' ? (int)$_POST['subject_id'] : null;
        academic_assign_teacher($pdo, $schoolId, $teacherUserId, $classId, $subjectId, date('Y-m-d'), null, 'active');
        setFlashMessage('success', 'Teacher assignment saved.');
    }
} catch (Throwable $e) {
    $msg = $e->getMessage();
    if ($e instanceof PDOException || stripos($msg, 'duplicate') !== false) {
        $msg = 'Could not save the class. Check for duplicate grade/section in this year.';
    }
    setFlashMessage('error', $msg);
}

redirect('../../academic/classes/index.php?year_id=' . (int)(($yearId > 0) ? $yearId : (isset($_POST['year_id']) ? (int)$_POST['year_id'] : 0)));
