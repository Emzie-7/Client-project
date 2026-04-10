<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/data.php';

require_role('customer');

$page_title = 'Customer Dashboard';
$active_page = 'customer';

$data = app_data();
$metrics = $data['metrics'];
$pdo = db_connection();
$flocks = $pdo ? fetch_live_flocks($pdo) : $data['flocks'];

$availableBirds = 0;
$activeFlocks = 0;
foreach ($flocks as $flock) {
    if (strtolower((string) ($flock['status'] ?? '')) === 'active') {
        $activeFlocks++;
        $availableBirds += (int) ($flock['birds'] ?? 0);
    }
}

$current = current_user();
$email = (string) ($current['email'] ?? '');

$recentOrders = [];
if ($pdo) {
    $stmt = $pdo->prepare('SELECT id, pickup_date, pickup_time, quantity, status FROM customer_orders WHERE customer_email = ? ORDER BY id DESC LIMIT 5');
    $stmt->execute([$email]);
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer.view.php';
include __DIR__ . '/../templates/footer.php';
