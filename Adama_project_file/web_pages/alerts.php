<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data.php';
require_once __DIR__ . '/../app/helpers.php';

require_login();
require_role('admin');

$page_title = 'Alerts';
$active_page = 'alerts';
$pdo = db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$pdo) {
        set_flash('warning', 'Database connection unavailable.');
        redirect_to('alerts.php');
    }

    ensure_admin_ops_tables($pdo);

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('alerts.php');
    }

    $actionType = (string) ($_POST['action_type'] ?? '');
    if ($actionType === 'mark_all_read') {
        execute_stmt($pdo, "UPDATE alerts SET status = 'Read' WHERE COALESCE(status, 'Open') != 'Read'");
        set_flash('success', 'All alerts marked as read.');
    }

    redirect_to('alerts.php');
}

$alerts = app_data()['alerts'];
if ($pdo) {
    ensure_admin_ops_tables($pdo);
    $stmt = $pdo->query("SELECT DATE_FORMAT(time, '%H:%i') AS time, category, message, severity, COALESCE(status, 'Open') AS status FROM alerts ORDER BY id DESC");
    $dbAlerts = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    if (!empty($dbAlerts)) {
        $alerts = $dbAlerts;
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/alerts.view.php';
include __DIR__ . '/../templates/footer.php';
