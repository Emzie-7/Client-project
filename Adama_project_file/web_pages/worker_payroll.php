<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('worker');

$page_title = 'Payroll';
$active_page = 'worker_payroll';
$rows = [];
$summary = [
    'accrued' => 0,
    'paid' => 0,
    'rate' => 0,
];

$worker = current_user();
$workerEmail = (string) ($worker['email'] ?? '');
$pdo = db_connection();
if ($pdo) {
    $rateStmt = $pdo->prepare('SELECT payroll_rate FROM users WHERE email = ? LIMIT 1');
    $rateStmt->execute([$workerEmail]);
    $summary['rate'] = (float) $rateStmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT * FROM worker_payroll WHERE worker_email = ? ORDER BY id DESC');
    $stmt->execute([$workerEmail]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sumStmt = $pdo->prepare("SELECT
        COALESCE(SUM(CASE WHEN status = 'Accrued' THEN amount ELSE 0 END), 0) AS accrued,
        COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) AS paid
        FROM worker_payroll
        WHERE worker_email = ?");
    $sumStmt->execute([$workerEmail]);
    $sum = $sumStmt->fetch(PDO::FETCH_ASSOC);
    if ($sum) {
        $summary['accrued'] = (float) ($sum['accrued'] ?? 0);
        $summary['paid'] = (float) ($sum['paid'] ?? 0);
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_payroll.view.php';
include __DIR__ . '/../templates/footer.php';
