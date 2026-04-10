<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data.php';
require_once __DIR__ . '/../app/helpers.php';

require_domain_review_access('flocks');

$page_title = 'Flocks';
$active_page = 'flocks';
$pdo = db_connection();
$canManageFlocks = user_can_manage_domain('flocks');
$isAdminReviewer = current_user_role() === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageFlocks) {
        set_flash('warning', 'This page is in review mode for your account. Only the assigned flock worker can change records here.');
        redirect_to('flocks.php');
    }

    if (!$pdo) {
        set_flash('warning', 'Database connection unavailable. Flock changes were not saved.');
        redirect_to('flocks.php');
    }

    ensure_admin_ops_tables($pdo);

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('flocks.php');
    }

    $actionType = (string) ($_POST['action_type'] ?? 'save');

    if ($actionType === 'delete') {
        $recordId = (int) ($_POST['record_id'] ?? 0);
        if ($recordId > 0) {
            execute_stmt($pdo, 'DELETE FROM flocks WHERE id = :id', ['id' => $recordId]);
            set_flash('success', 'Flock record deleted.');
        }
        redirect_to('flocks.php');
    }

    $recordId = (int) ($_POST['record_id'] ?? 0);
    $batchId = trim((string) ($_POST['batch_id'] ?? ''));
    $breed = trim((string) ($_POST['breed'] ?? ''));
    $house = trim((string) ($_POST['house'] ?? ''));
    $placementDate = trim((string) ($_POST['placement_date'] ?? ''));
    $birds = (int) ($_POST['birds'] ?? 0);
    $priceXaf = (float) ($_POST['price_xaf'] ?? 0);
    $status = trim((string) ($_POST['status'] ?? 'Active'));

    if ($batchId === '' || $house === '' || $birds <= 0) {
        set_flash('danger', 'Batch ID, house, and valid bird count are required.');
        redirect_to($recordId > 0 ? ('flocks.php?edit=' . $recordId) : 'flocks.php');
    }

    $ageDays = 0;
    if ($placementDate !== '') {
        $placed = strtotime($placementDate);
        if ($placed !== false) {
            $ageDays = max(0, (int) floor((time() - $placed) / 86400));
        }
    }

    if ($recordId > 0) {
        execute_stmt(
            $pdo,
            'UPDATE flocks SET batch_id = :batch_id, breed = :breed, house = :house, placement_date = :placement_date, age_days = :age_days, birds = :birds, price_xaf = :price_xaf, status = :status WHERE id = :id',
            [
                'batch_id' => $batchId,
                'breed' => $breed !== '' ? $breed : null,
                'house' => $house,
                'placement_date' => $placementDate !== '' ? $placementDate : null,
                'age_days' => $ageDays,
                'birds' => $birds,
                'price_xaf' => max(0, $priceXaf),
                'status' => $status !== '' ? $status : 'Active',
                'id' => $recordId,
            ]
        );
        set_flash('success', 'Flock record updated.');
    } else {
        execute_stmt(
            $pdo,
            'INSERT INTO flocks (batch_id, breed, house, placement_date, age_days, birds, price_xaf, status) VALUES (:batch_id, :breed, :house, :placement_date, :age_days, :birds, :price_xaf, :status)',
            [
                'batch_id' => $batchId,
                'breed' => $breed !== '' ? $breed : null,
                'house' => $house,
                'placement_date' => $placementDate !== '' ? $placementDate : null,
                'age_days' => $ageDays,
                'birds' => $birds,
                'price_xaf' => max(0, $priceXaf),
                'status' => $status !== '' ? $status : 'Active',
            ]
        );
        set_flash('success', 'Flock record saved to database.');
    }

    redirect_to('flocks.php');
}

$flocks = [];
$workerFlockLogs = [];
$editId = (int) ($_GET['edit'] ?? 0);

if ($pdo) {
    ensure_admin_ops_tables($pdo);
    ensure_worker_ops_logs_table($pdo);

    $stmt = $pdo->query('SELECT id, batch_id, breed, house, placement_date, age_days, birds, price_xaf, status FROM flocks ORDER BY id DESC');
    $flocks = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $logStmt = $pdo->query("SELECT worker_email, summary, logged_at FROM worker_ops_logs WHERE category = 'Flock' ORDER BY id DESC LIMIT 8");
    $workerFlockLogs = $logStmt ? $logStmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

$editing = [
    'id' => 0,
    'batch_id' => '',
    'breed' => '',
    'house' => '',
    'placement_date' => '',
    'birds' => '',
    'price_xaf' => '',
    'status' => 'Active',
];

if ($editId > 0) {
    foreach ($flocks as $flock) {
        if ((int) ($flock['id'] ?? 0) === $editId) {
            $editing = $flock;
            break;
        }
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/flocks.view.php';
include __DIR__ . '/../templates/footer.php';
