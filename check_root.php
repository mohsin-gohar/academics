<?php
$files = [
    'drop_targets.php',
    'create_refunds_table.php', 
    'create_r4.php',
    'final_test.php',
    'create_tables.php',
    'check_refunds2.php',
    'check_tables.php',
    'check_tables2.php',
    'create_r.php',
    'create_r2.php',
    'create_refunds.php',
    'create_teacher_assignments.php',
    'tables_list.php'
];

foreach ($files as $f) {
    echo $f . ': ' . (file_exists($f) ? 'EXISTS' : 'NOT FOUND') . "\n";
}