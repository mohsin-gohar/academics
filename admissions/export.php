<?php
require_once '../includes/functions.php';
require_once '../includes/tenant.php';
require_once '../includes/admissions.php';
startSecureSession();
require_once '../config/db.php';
requireSchoolManagement();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    http_response_code(403);
    exit('Forbidden');
}

$filters = [
    'status' => trim((string)($_GET['status'] ?? '')),
    'year_id' => (int)($_GET['year_id'] ?? 0),
    'class_id' => (int)($_GET['class_id'] ?? 0),
    'search' => trim((string)($_GET['search'] ?? '')),
    'date_from' => trim((string)($_GET['date_from'] ?? '')),
    'date_to' => trim((string)($_GET['date_to'] ?? '')),
];
$applications = admission_list($pdo, $schoolId, $filters, 100, 0);
if (count($applications) === 100) {
    // Export the full filtered set in batches after the first page.
    $seen = count($applications);
    while (true) {
        $batch = admission_list($pdo, $schoolId, $filters, 100, $seen);
        if (!$batch) {
            break;
        }
        $applications = array_merge($applications, $batch);
        $seen += count($batch);
        if (count($batch) < 100) {
            break;
        }
    }
}

$filename = 'admissions-' . date('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, [
    'Reference', 'Admission Number', 'Applicant', 'Applicant Email', 'Applicant Phone',
    'Guardian', 'Guardian Email', 'Guardian Phone', 'Academic Year', 'Grade', 'Section',
    'Status', 'Submitted', 'Reviewed', 'Accepted', 'Student Number', 'Created',
]);
foreach ($applications as $application) {
    fputcsv($out, array_map('safeCsvCell', [
        $application['reference_number'],
        $application['admission_number'],
        $application['applicant_name'],
        $application['applicant_email'],
        $application['applicant_phone'],
        $application['guardian_name'],
        $application['guardian_email'],
        $application['guardian_phone'],
        $application['year_label'],
        $application['grade_level'],
        $application['class_section'],
        admission_status_label((string)$application['status']),
        $application['submitted_at'],
        $application['reviewed_at'],
        $application['accepted_at'],
        $application['student_number'] ?? '',
        $application['created_at'],
    ]));
}
fclose($out);
exit;
