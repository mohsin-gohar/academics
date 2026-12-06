<?php
echo "migrate exists: " . (file_exists('database/migrate.php') ? 'yes' : 'no') . "\n";
echo "seed exists: " . (file_exists('database/seed.sql') ? 'yes' : 'no') . "\n";
?>