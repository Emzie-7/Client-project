<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data.php';
require_once __DIR__ . '/../app/helpers.php';

require_domain_review_access('environment');

$page_title = 'Environment';
$active_page = 'environment';
$pdo = db_connection();
$canManageEnvironment = user_can_manage_domain('environment');
$isAdminReviewer = current_user_role() === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageEnvironment) {
        set_flash('warning', 'This page is in review mode for your account. Only the assigned environment worker can change readings here.');
        redirect_to('environment.php');
    }

    if (!$pdo) {
        set_flash('warning', 'Database connection unavailable. Environment changes were not saved.');
        redirect_to('environment.php');
    }

    ensure_admin_ops_tables($pdo);

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('environment.php');
    }

    $house = trim((string) ($_POST['house'] ?? ''));
    $temp = (float) ($_POST['temp'] ?? 0);
    $humidity = (int) ($_POST['humidity'] ?? 0);
    $ammonia = (float) ($_POST['ammonia_ppm'] ?? 0);
    $fanSpeed = (int) ($_POST['fan_speed'] ?? 0);

    if ($house === '') {
        set_flash('danger', 'House is required.');
        redirect_to('environment.php');
    }

    execute_stmt(
        $pdo,
        'INSERT INTO environment_readings (house, temp, humidity, ammonia_ppm, fan_speed) VALUES (:house, :temp, :humidity, :ammonia_ppm, :fan_speed)',
        [
            'house' => $house,
            'temp' => $temp,
            'humidity' => max(0, $humidity),
            'ammonia_ppm' => max(0, $ammonia),
            'fan_speed' => max(0, $fanSpeed),
        ]
    );

    set_flash('success', 'Environment reading saved.');
    redirect_to('environment.php');
}

$data = app_data();
$houses = $data['houses'];
$environmentRows = [];
$workerEnvironmentLogs = [];

if ($pdo) {
    ensure_admin_ops_tables($pdo);
    ensure_worker_ops_logs_table($pdo);

    $stmt = $pdo->query("SELECT e.house AS name, e.temp, e.humidity, e.ammonia_ppm, e.fan_speed
        FROM environment_readings e
        INNER JOIN (
            SELECT house, MAX(id) AS max_id
            FROM environment_readings
            GROUP BY house
        ) latest ON latest.max_id = e.id
        ORDER BY e.house ASC");

    $environmentRows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    if (!empty($environmentRows)) {
        $houses = array_map(function ($row) {
            return [
                'name' => $row['name'],
                'temp' => $row['temp'],
                'humidity' => $row['humidity'],
            ];
        }, $environmentRows);
    }

    $logStmt = $pdo->query("SELECT worker_email, summary, logged_at FROM worker_ops_logs WHERE category = 'Environment' ORDER BY id DESC LIMIT 8");
    $workerEnvironmentLogs = $logStmt ? $logStmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/environment.view.php';
include __DIR__ . '/../templates/footer.php';
