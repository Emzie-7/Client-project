<?php
require_once __DIR__ . '/db.php';

$pdo = db_connection();
if (!$pdo) {
    die("Database connection failed.\n");
}

initialize_app_schema($pdo);

echo "Application schema ensured successfully.\n";
