<?php
echo "tests dir exists: " . (is_dir("tests") ? "yes" : "no") . "\n";
if (is_dir("tests")) {
    echo "tests contents: " . print_r(scandir("tests"), true);
}
echo "PentagiTest exists: " . (file_exists("tests/PentagiTargetAuthorizationTest.php") ? "yes" : "no") . "\n";