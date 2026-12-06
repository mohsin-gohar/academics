<?php
require 'config/db.php';
$r = $pdo->query("SHOW TABLES");
$tables = $r->fetchAll(PDO::FETCH_COLUMN);
echo "Tables count: " . count($tables) . "\n";
print_r($tables);
?>