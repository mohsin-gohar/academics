<?php
$files = shell_exec('git ls-files -- "*.php" 2>/dev/null');
echo $files ? $files : "no php files found";