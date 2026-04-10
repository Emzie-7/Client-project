<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('worker');

$page_title = 'Completed Orders';
$active_page = 'worker_completed';

$orders = [];
$pdo = db_connection();
if ($pdo) {
    ensure_customer_orders_table($pdo);
    $stmt = $pdo->query("SELECT * FROM customer_orders WHERE status = 'Completed' ORDER BY id DESC");
    $orders = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_completed.view.php';
include __DIR__ . '/../templates/footer.php';
