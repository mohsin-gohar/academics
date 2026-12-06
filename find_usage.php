<?php
$targets = ['isStaff()', 'requireStaff()'];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/f/Xampp/htdocs/student-task-manager'));
foreach ($files as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = $file->getPath();
    $contents = file_get_contents($file->getPathname());
    foreach ($targets as $target) {
        if (strpos($contents, $target) !== false) {
        echo $file->getPathname() . ' contains ' . $target . "\n";
        }
    }
}