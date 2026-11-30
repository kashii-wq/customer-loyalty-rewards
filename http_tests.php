<?php
// Basic smoke test: run from browser after importing the database.
require_once 'config.php';
header('Content-Type: text/plain; charset=utf-8');
try {
    $pdo = db();
    $tables = ['customers','admins','products','rewards','reward_codes','point_transactions','reward_redemptions'];
    foreach ($tables as $table) {
        $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
        echo "OK: table $table is accessible\n";
    }
    echo "Database connectivity smoke test completed. This does not replace the manual test plan.\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo "FAIL: ".$e->getMessage()."\n";
}
