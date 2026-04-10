<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_worker_capability('view_notifications');

$page_title = 'Worker Notifications';
$active_page = 'worker_notifications';

$alerts = [];
$current = current_user();
$workerEmail = (string) ($current['email'] ?? '');

$pdo = db_connection();
if ($pdo) {
    ensure_worker_alerts_table($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            set_flash('danger', 'Invalid request token.');
            redirect_to('worker_notifications.php');
        }

        $actionType = (string) ($_POST['action_type'] ?? '');
        if ($actionType === 'mark_all_read') {
            $stmt = $pdo->prepare('UPDATE worker_alerts SET is_read = 1 WHERE worker_email = ?');
            $stmt->execute([$workerEmail]);
            set_flash('success', 'All notifications marked as read.');
            redirect_to('worker_notifications.php');
        }
    }

    $stmt = $pdo->prepare('SELECT id, title, message, type, is_read, created_at FROM worker_alerts WHERE worker_email = ? ORDER BY id DESC LIMIT 100');
    $stmt->execute([$workerEmail]);
    $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_notifications.view.php';
include __DIR__ . '/../templates/footer.php';

