<?php
$seed = file_get_contents('database/seed.sql');
echo "seed size: " . ($seed ? strlen($seed) : 0) . " bytes\n";
echo "seed start: " . substr($seed, 0, 200) . "\n";
?>