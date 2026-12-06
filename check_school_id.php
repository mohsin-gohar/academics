<?php
// Check for unsafe $schoolId ?? 1 fallbacks
$dir = new RecursiveDirectoryIterator('/f/Xampp/htdocs/student-task-manager');
$files = new RecursiveIteratorIterator($dir);
$content = file_get_contents('/dev/null'); // just to setup
$found = [];

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    $contents = file_get_contents($path);
    // Look for patterns like $schoolId ?? 1 or school_id ?? 1
    if (preg_match_all('/\$?school_id\s*\?\??\s*1/', $contents, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[0] as $m) {
            // Check if it's actually a fallback (not in a condition)
            $found[$path][] = $m[0];
        }
    }
}

foreach ($found as $path => $matches) {
    echo "$path: " . count($matches) . " matches\n";
    foreach ($matches as $m) {
        echo "    - $m\n";
    }
}

if (empty($found)) {
    echo "No unsafe school_id ?? 1 fallbacks found.\n";
}