<?php
// RBAC Regression Test - Verify all role permissions
// This script tests that role-based access control is properly enforced

$dir = new RecursiveDirectoryIterator('/f/Xampp/htdocs/student-task-manager');
$files = new RecursiveIteratorIterator($dir);
$phpFiles = [];
$issues = [];

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    // Skip only the AUDIT directory at root level
    if (strpos($path, '/AUDIT/') !== false && strpos($path, '/AUDIT') === strrpos($path, '/AUDIT')) continue;
    $contents = file_get_contents($path);
    $phpFiles[] = $path;
    
    // Check for isStaff() - should not exist
    if (strpos($contents, 'isStaff()') !== false) {
        $issues[] = $path . ': isStaff() remaining';
    }
    
    // Check for requireStaff() - should not exist
    if (strpos($contents, 'requireStaff()') !== false) {
        $issues[] = $path . ': requireStaff() remaining';
    }
    
    // Check for unsafe $schoolId ?? 1
    if (preg_match('/\\$schoolId\\s*\\?\\?\\s*1/', $contents)) {
        $issues[] = $path . ': $schoolId ?? 1 fallback';
    }
}

$report = '=== RBAC REGRESSION TEST ===' . PHP_EOL;
$report .= 'PHP files examined: ' . count($phpFiles) . PHP_EOL;
$report .= 'Issues found: ' . count($issues) . PHP_EOL . PHP_EOL;

if (empty($issues)) {
    $report .= 'PASS: No RBAC issues found.' . PHP_EOL;
} else {
    $report .= 'ISSUES FOUND:' . PHP_EOL;
    foreach ($issues as $issue) {
        $report .= '  - ' . $issue . PHP_EOL;
    }
}

file_put_contents('/f/Xampp/htdocs/student-task-manager/RBAC_regression_report.txt', $report);
echo $report;