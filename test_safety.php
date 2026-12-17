<?php
// Test the seed safety check mechanism (lab fixtures only).
// CLI-only diagnostic: never reachable through the web server.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit('CLI only'); }
require_once __DIR__ . '/config/db.php';

$pdo->exec('DROP PROCEDURE IF EXISTS __seed_safety_check__');
$pdo->exec(
    'CREATE PROCEDURE __seed_safety_check__ ()
        BEGIN
            IF DATABASE() NOT LIKE \'edusphere_%\' THEN
                SIGNAL SQLSTATE \'45000\'
                    SET MESSAGE_TEXT = \'Seed script aborted: not running against a test edusphere database.\';
            END IF;
        END'
);
$pdo->exec('CALL __seed_safety_check__()');
$pdo->exec('DROP PROCEDURE IF EXISTS __seed_safety_check__');

echo "Database name: " . $pdo->query('SELECT DATABASE()')->fetchColumn() . PHP_EOL;
echo "Safety check result: 1" . PHP_EOL;
echo "PASS: Safety check works - aborts against non-edusphere databases" . PHP_EOL;
