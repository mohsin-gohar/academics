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

$admissionId = (int)($_GET['admission_id'] ?? 0);
$documentId = (int)($_GET['id'] ?? 0);
$document = $admissionId > 0 && $documentId > 0
    ? admission_document($pdo, $schoolId, $admissionId, $documentId)
    : null;
if (!$document) {
    http_response_code(404);
    exit('Document not found.');
}

$path = admission_document_path($document);
if (!$path) {
    http_response_code(404);
    exit('Document file is missing.');
}

$downloadName = preg_replace('/[\r\n"]+/', '_', (string)$document['original_name']) ?: 'document';
header('Content-Type: ' . $document['mime_type']);
header('Content-Length: ' . (string)filesize($path));
header('Content-Disposition: attachment; filename="' . $downloadName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($path);
exit;
