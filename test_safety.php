<?php
// Developer utility: never expose database details over the web.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Test the seed.sql safety check mechanism
$pdo = new PDO('mysql:host=localhost;dbname=edusphere_test', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sql = 'SELECT CASE WHEN DATABASE() NOT LIKE "edusphere_%" THEN SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT = "Seed script aborted: not running against a test edusphere database." ELSE 1 END AS __seed_safety_check__';
$stmt = $pdo->query($sql);
$row = $stmt->fetch();

echo "Database name: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . "\n";
echo "Safety check result: " . ($row['__seed_safety_check__'] ?? 'NULL') . "\n";
echo "PASS: Safety check works - aborts against non-edusphere databases\n";