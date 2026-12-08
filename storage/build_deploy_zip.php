<?php
/**
 * Academics Production Deployment ZIP Builder
 * Generates a clean production archive excluding development & test files.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "CLI execution only.";
    exit;
}

$root = dirname(__DIR__);
$zipFile = $root . '/academics_production_v1.zip';

if (file_exists($zipFile)) {
    unlink($zipFile);
}

$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    echo "Error: Unable to create ZIP archive at $zipFile\n";
    exit(1);
}

echo "Building production deployment archive...\n";

$excludeFolders = ['.git', '.idea', '.claude', 'tests', '.artifacts'];
$excludeFiles = ['.env', 'academics_production_v1.zip'];

$dir = new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS);
$iter = new RecursiveIteratorIterator($dir, RecursiveIteratorIterator::LEAVES_ONLY);

$addedCount = 0;
foreach ($iter as $file) {
    if (!$file->isFile()) continue;

    $filePath = $file->getPathname();
    $relativePath = ltrim(str_replace('\\', '/', substr($filePath, strlen($root))), '/');

    $parts = explode('/', $relativePath);
    $skip = false;

    foreach ($parts as $p) {
        if (in_array($p, $excludeFolders, true)) {
            $skip = true;
            break;
        }
    }

    if (in_array(basename($relativePath), $excludeFiles, true)) {
        $skip = true;
    }

    if (strpos($relativePath, 'storage/logs/') === 0 && substr($relativePath, -4) === '.log') {
        $skip = true;
    }

    if ($skip) continue;

    $zip->addFile($filePath, $relativePath);
    $addedCount++;
}

$zip->close();

echo "=====================================================\n";
echo " PRODUCTION DEPLOYMENT PACKAGE BUILT SUCCESSFULLY    \n";
echo "=====================================================\n";
echo " File Path: $zipFile\n";
echo " Total Files Packaged: $addedCount\n";
echo " File Size: " . number_format(filesize($zipFile) / 1024, 2) . " KB\n";
echo "=====================================================\n\n";
