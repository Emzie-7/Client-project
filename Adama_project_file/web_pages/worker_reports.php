<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_worker_capability('view_reports');

$page_title = 'Submitted Updates';
$active_page = 'worker_reports';

$reports = [];
$specialtyUpdates = [];
$pdo = db_connection();
if ($pdo) {
    $worker = current_user();
    $workerEmail = (string) ($worker['email'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM worker_reports WHERE worker_email = ? ORDER BY id DESC');
    $stmt->execute([$workerEmail]);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $specialtyStmt = $pdo->prepare('SELECT * FROM worker_specialty_updates WHERE worker_email = ? ORDER BY id DESC');
    $specialtyStmt->execute([$workerEmail]);
    $specialtyUpdates = $specialtyStmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_reports.view.php';
include __DIR__ . '/../templates/footer.php';

