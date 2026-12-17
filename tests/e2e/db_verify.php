<?php
/**
 * CLI helper for browser CRUD audits: verifies that a test record really
 * persisted in the isolated test database. Never used by the web application.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../../config/db.php';

$kind = $argv[1] ?? '';
$value = $argv[2] ?? '';
$queries = [
    'student_email' => "SELECT id, full_name, status FROM students WHERE email = ?",
    'course_code'   => "SELECT id, course_name, status FROM courses WHERE course_code = ?",
    'task_title'    => "SELECT id, status FROM tasks WHERE title = ?",
    'event_title'   => "SELECT id, status FROM school_events WHERE title = ?",
    'invoice_number'=> "SELECT id, status, total_amount FROM fees_invoices WHERE invoice_number = ?",
    'user_email'    => "SELECT id, role, is_active FROM users WHERE email = ?",
    'leave_reason'  => "SELECT id, status FROM leave_requests WHERE reason = ?",
    'note_title'    => "SELECT id, title FROM announcements WHERE title = ?",
];
if (!isset($queries[$kind])) {
    echo json_encode(['error' => 'unknown kind', 'kind' => $kind]);
    exit(1);
}
try {
    $stmt = $pdo->prepare($queries[$kind]);
    $stmt->execute([$value]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['found' => (bool)$row, 'row' => $row ?: null]);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit(1);
}
