<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data.php';
require_once __DIR__ . '/../app/helpers.php';

require_domain_review_access('water_metrics');

$page_title = 'Water';
$active_page = 'water';
$pdo = db_connection();
$canManageWaterMetrics = user_can_manage_domain('water_metrics');
$canManageWaterSettings = false;
$isAdminReviewer = current_user_role() === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$pdo) {
        set_flash('warning', 'Database connection unavailable. Water changes were not saved.');
        redirect_to('water.php');
    }

    ensure_admin_ops_tables($pdo);

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('water.php');
    }

    $actionType = (string) ($_POST['action_type'] ?? '');

    if ($actionType === 'save_settings') {
        if (!$canManageWaterSettings) {
            set_flash('warning', 'Only admin can change water settings.');
            redirect_to('water.php');
        }

        $chlorine = (float) ($_POST['chlorine_target'] ?? 0);
        $flushInterval = trim((string) ($_POST['flush_interval'] ?? 'Daily'));

        execute_stmt(
            $pdo,
            'INSERT INTO water_settings (id, chlorine_target, flush_interval) VALUES (1, :chlorine, :flush_interval)
             ON DUPLICATE KEY UPDATE chlorine_target = VALUES(chlorine_target), flush_interval = VALUES(flush_interval)',
            ['chlorine' => $chlorine, 'flush_interval' => $flushInterval]
        );

        set_flash('success', 'Water settings saved.');
        redirect_to('water.php');
    }

    if ($actionType === 'delete_metrics') {
        if (!$canManageWaterMetrics) {
            set_flash('warning', 'Only the assigned environment and water worker can delete water metrics.');
            redirect_to('water.php');
        }

        $recordId = (int) ($_POST['record_id'] ?? 0);
        if ($recordId > 0) {
            execute_stmt($pdo, 'DELETE FROM water_metrics WHERE id = :id', ['id' => $recordId]);
            set_flash('success', 'Water metric deleted.');
        }
        redirect_to('water.php');
    }

    if ($actionType === 'save_metrics') {
        if (!$canManageWaterMetrics) {
            set_flash('warning', 'Only the assigned environment and water worker can update water metrics.');
            redirect_to('water.php');
        }

        $recordId = (int) ($_POST['record_id'] ?? 0);
        $house = trim((string) ($_POST['house'] ?? ''));
        $todayLiters = (int) ($_POST['today_liters'] ?? 0);
        $avg7d = (int) ($_POST['avg_7d_liters'] ?? 0);
        $pressure = (float) ($_POST['pressure_bar'] ?? 0);
        $quality = trim((string) ($_POST['quality'] ?? 'Good'));

        if ($house === '') {
            set_flash('danger', 'House is required.');
            redirect_to($recordId > 0 ? ('water.php?edit=' . $recordId) : 'water.php');
        }

        if ($recordId > 0) {
            execute_stmt(
                $pdo,
                'UPDATE water_metrics SET house = :house, today_liters = :today_liters, avg_7d_liters = :avg_7d_liters, pressure_bar = :pressure_bar, quality = :quality WHERE id = :id',
                [
                    'house' => $house,
                    'today_liters' => $todayLiters,
                    'avg_7d_liters' => $avg7d,
                    'pressure_bar' => $pressure,
                    'quality' => $quality !== '' ? $quality : 'Good',
                    'id' => $recordId,
                ]
            );
            set_flash('success', 'Water metric updated.');
        } else {
            execute_stmt(
                $pdo,
                'INSERT INTO water_metrics (house, today_liters, avg_7d_liters, pressure_bar, quality) VALUES (:house, :today_liters, :avg_7d_liters, :pressure_bar, :quality)',
                [
                    'house' => $house,
                    'today_liters' => $todayLiters,
                    'avg_7d_liters' => $avg7d,
                    'pressure_bar' => $pressure,
                    'quality' => $quality !== '' ? $quality : 'Good',
                ]
            );
            set_flash('success', 'Water metric saved.');
        }

        redirect_to('water.php');
    }
}

$waterRows = [];
$workerWaterLogs = [];
$waterSettings = [
    'chlorine_target' => 1.0,
    'flush_interval' => 'Daily',
];

if ($pdo) {
    ensure_admin_ops_tables($pdo);
    ensure_worker_ops_logs_table($pdo);

    $rowsStmt = $pdo->query('SELECT id, house, today_liters, avg_7d_liters, pressure_bar, quality FROM water_metrics ORDER BY id DESC');
    $waterRows = $rowsStmt ? $rowsStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $settingsStmt = $pdo->query('SELECT chlorine_target, flush_interval FROM water_settings WHERE id = 1 LIMIT 1');
    $savedSettings = $settingsStmt ? $settingsStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($savedSettings) {
        $waterSettings = $savedSettings;
    }

    $logStmt = $pdo->query("SELECT worker_email, summary, logged_at FROM worker_ops_logs WHERE category = 'Water' ORDER BY id DESC LIMIT 8");
    $workerWaterLogs = $logStmt ? $logStmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = ['id' => 0, 'house' => '', 'today_liters' => '', 'avg_7d_liters' => '', 'pressure_bar' => '', 'quality' => 'Good'];
if ($editId > 0) {
    foreach ($waterRows as $row) {
        if ((int) ($row['id'] ?? 0) === $editId) {
            $editing = $row;
            break;
        }
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/water.view.php';
include __DIR__ . '/../templates/footer.php';
