<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('customer');

$page_title = 'Notifications';
$active_page = 'customer_notifications';

$current = current_user();
$email = (string) ($current['email'] ?? '');

$notifications = [];
$summary = [
    'total' => 0,
    'payment' => 0,
    'reminders' => 0,
    'new' => 0,
];

$pdo = db_connection();
if ($pdo) {
    $alertsStmt = $pdo->prepare('SELECT id, order_id, title, message, type, created_at FROM order_alerts WHERE customer_email = ? ORDER BY id DESC LIMIT 30');
    $alertsStmt->execute([$email]);
    $alerts = $alertsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($alerts as $a) {
        $title = (string) ($a['title'] ?? 'Update');
        $message = (string) ($a['message'] ?? '');
        $createdAt = (string) ($a['created_at'] ?? '');
        $isPaymentUpdate = stripos($title, 'payment') !== false || stripos($message, 'payment') !== false || stripos($message, 'receipt') !== false;
        $notifications[] = [
            'type' => (string) ($a['type'] ?? 'info'),
            'title' => $title,
            'message' => $message,
            'meta' => 'Order #' . (int) ($a['order_id'] ?? 0) . ' | ' . $createdAt,
            'order_id' => (int) ($a['order_id'] ?? 0),
            'created_at' => $createdAt,
            'is_new' => $createdAt !== '' && strtotime($createdAt) >= strtotime('-1 day'),
            'category' => $isPaymentUpdate ? 'payment' : 'order',
        ];
    }

    $ordersStmt = $pdo->prepare('SELECT id, pickup_date, pickup_time, status FROM customer_orders WHERE customer_email = ? ORDER BY pickup_date ASC');
    $ordersStmt->execute([$email]);
    $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

    $today = new DateTime('today');
    foreach ($orders as $order) {
        $status = (string) ($order['status'] ?? '');
        if ($status === 'Completed') {
            continue;
        }

        $pickupDateRaw = (string) ($order['pickup_date'] ?? '');
        $pickupDate = DateTime::createFromFormat('Y-m-d', $pickupDateRaw);
        if (!$pickupDate) {
            continue;
        }

        $days = (int) $today->diff($pickupDate)->format('%r%a');
        $pickupTime = format_time_ampm((string) ($order['pickup_time'] ?? ''));

        if ($days >= 0 && $days <= 2) {
            $when = $days === 0 ? 'today' : ($days === 1 ? 'tomorrow' : 'in 2 days');
            $notifications[] = [
                'type' => 'warning',
                'title' => 'Pickup Reminder',
                'message' => 'Your pickup is ' . $when . ' at ' . $pickupTime . '.',
                'meta' => 'Order #' . (int) ($order['id'] ?? 0),
                'order_id' => (int) ($order['id'] ?? 0),
                'created_at' => date('Y-m-d H:i:s'),
                'is_new' => true,
                'category' => 'reminder',
            ];
        }
    }
}

usort($notifications, static function ($left, $right) {
    return strcmp((string) ($right['created_at'] ?? ''), (string) ($left['created_at'] ?? ''));
});

foreach ($notifications as $note) {
    $summary['total']++;
    if (($note['category'] ?? '') === 'payment') {
        $summary['payment']++;
    }
    if (($note['category'] ?? '') === 'reminder') {
        $summary['reminders']++;
    }
    if (!empty($note['is_new'])) {
        $summary['new']++;
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer_notifications.view.php';
include __DIR__ . '/../templates/footer.php';
