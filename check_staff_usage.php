<?php
// Check for isStaff() and requireStaff() usage in PHP files
$dir = new RecursiveDirectoryIterator('/f/Xampp/htdocs/student-task-manager');
$files = new RecursiveIteratorIterator($dir);
$patterns = ['isStaff()', 'requireStaff()'];
$found = [];

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    $contents = file_get_contents($path);
    foreach ($patterns as $pattern) {
        if (strpos($contents, $pattern) !== false) {
            $key = $pattern;
            if (!isset($found[$key])) {
                $found[$key] = [];
            }
            $found[$key][] = $path;
        }
    }
}

foreach ($found as $pattern => $files) {
    echo "$pattern found in " . count($files) . " files:\n";
    foreach ($files as $f) {
        echo "  - $f\n";
    }
}

if (empty($found)) {
    echo "No isStaff() or requireStaff() calls found!\n";
}