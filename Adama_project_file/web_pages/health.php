<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data.php';
require_once __DIR__ . '/../app/helpers.php';

require_domain_review_access('health');

$page_title = 'Health';
$active_page = 'health';
$pdo = db_connection();
$canManageHealth = user_can_manage_domain('health');
$isAdminReviewer = current_user_role() === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageHealth) {
        set_flash('warning', 'This page is in review mode for your account. Only the assigned health worker can change records here.');
        redirect_to('health.php');
    }

    if (!$pdo) {
        set_flash('warning', 'Database connection unavailable. Health changes were not saved.');
        redirect_to('health.php');
    }

    ensure_admin_ops_tables($pdo);

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('health.php');
    }

    $actionType = (string) ($_POST['action_type'] ?? 'save');

    if ($actionType === 'delete') {
        $recordId = (int) ($_POST['record_id'] ?? 0);
        if ($recordId > 0) {
            execute_stmt($pdo, 'DELETE FROM health_events WHERE id = :id', ['id' => $recordId]);
            set_flash('success', 'Health event deleted.');
        }
        redirect_to('health.php');
    }

    $recordId = (int) ($_POST['record_id'] ?? 0);
    $eventDate = trim((string) ($_POST['event_date'] ?? ''));
    $eventName = trim((string) ($_POST['event_name'] ?? ''));
    $house = trim((string) ($_POST['house'] ?? ''));
    $count = (int) ($_POST['count'] ?? 0);
    $actionTaken = trim((string) ($_POST['action_taken'] ?? ''));

    if ($eventName === '' || $house === '') {
        set_flash('danger', 'Event and house are required.');
        redirect_to($recordId > 0 ? ('health.php?edit=' . $recordId) : 'health.php');
    }

    if ($eventDate === '') {
        $eventDate = date('Y-m-d');
    }

    if ($recordId > 0) {
        execute_stmt(
            $pdo,
            'UPDATE health_events SET event_date = :event_date, house = :house, event = :event, event_count = :event_count, action_taken = :action_taken WHERE id = :id',
            [
                'event_date' => $eventDate,
                'house' => $house,
                'event' => $eventName,
                'event_count' => max(0, $count),
                'action_taken' => $actionTaken !== '' ? $actionTaken : 'Action logged',
                'id' => $recordId,
            ]
        );
        set_flash('success', 'Health event updated.');
    } else {
        execute_stmt(
            $pdo,
            'INSERT INTO health_events (event_date, house, event, event_count, action_taken) VALUES (:event_date, :house, :event, :event_count, :action_taken)',
            [
                'event_date' => $eventDate,
                'house' => $house,
                'event' => $eventName,
                'event_count' => max(0, $count),
                'action_taken' => $actionTaken !== '' ? $actionTaken : 'Action logged',
            ]
        );
        set_flash('success', 'Health event saved.');
    }

    redirect_to('health.php');
}

$events = [];
$workerHealthLogs = [];
$editId = (int) ($_GET['edit'] ?? 0);

if ($pdo) {
    ensure_admin_ops_tables($pdo);
    ensure_worker_ops_logs_table($pdo);

    $stmt = $pdo->query('SELECT id, event_date, house, event, event_count AS count, action_taken AS action FROM health_events ORDER BY event_date DESC, id DESC');
    $events = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $logStmt = $pdo->query("SELECT worker_email, summary, logged_at FROM worker_ops_logs WHERE category = 'Health' ORDER BY id DESC LIMIT 8");
    $workerHealthLogs = $logStmt ? $logStmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

$editing = [
    'id' => 0,
    'event_date' => date('Y-m-d'),
    'event' => '',
    'house' => 'A1',
    'count' => 0,
    'action' => '',
];

if ($editId > 0) {
    foreach ($events as $event) {
        if ((int) ($event['id'] ?? 0) === $editId) {
            $editing = $event;
            break;
        }
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/health.view.php';
include __DIR__ . '/../templates/footer.php';
