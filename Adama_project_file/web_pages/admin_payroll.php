<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('admin');

$page_title = 'Payroll';
$active_page = 'admin_payroll';
$success = null;
$errors = [];
$workers = [];
$payroll = [];
$summary = [
    'accrued' => 0,
    'paid' => 0,
    'workers' => 0,
];

$pdo = db_connection();
if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            $errors[] = 'Invalid request token.';
        } else {
            $actionType = (string) ($_POST['action_type'] ?? '');
            if ($actionType === 'update_rate') {
                $workerId = (int) ($_POST['worker_id'] ?? 0);
                $payrollRate = (float) ($_POST['payroll_rate'] ?? 0);
                $saved = $pdo->prepare("UPDATE users SET payroll_rate = ? WHERE id = ? AND role = 'worker'")->execute([$payrollRate, $workerId]);
                if ($saved) {
                    $orderStmt = $pdo->prepare("SELECT id FROM customer_orders WHERE (assigned_worker_email = (SELECT email FROM users WHERE id = ? LIMIT 1) OR collected_by_worker_email = (SELECT email FROM users WHERE id = ? LIMIT 1))");
                    $orderStmt->execute([$workerId, $workerId]);
                    foreach ($orderStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        sync_order_payroll($pdo, (int) ($row['id'] ?? 0));
                    }
                    $success = 'Payroll rate updated.';
                } else {
                    $errors[] = 'Unable to update payroll rate.';
                }
            } elseif ($actionType === 'mark_paid') {
                $payrollId = (int) ($_POST['payroll_id'] ?? 0);
                $saved = $pdo->prepare("UPDATE worker_payroll SET status = 'Paid' WHERE id = ?")->execute([$payrollId]);
                if ($saved) {
                    $success = 'Payroll record marked as paid.';
                } else {
                    $errors[] = 'Unable to update payroll record.';
                }
            }
        }
    }

    $workersStmt = $pdo->query("SELECT id, name, email, payroll_rate FROM users WHERE role = 'worker' ORDER BY name ASC");
    $workers = $workersStmt ? $workersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $payrollStmt = $pdo->query("SELECT * FROM worker_payroll ORDER BY id DESC");
    $payroll = $payrollStmt ? $payrollStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $summaryStmt = $pdo->query("SELECT
        COUNT(DISTINCT worker_email) AS workers,
        COALESCE(SUM(CASE WHEN status = 'Accrued' THEN amount ELSE 0 END), 0) AS accrued,
        COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) AS paid
        FROM worker_payroll");
    $summaryRow = $summaryStmt ? $summaryStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($summaryRow) {
        $summary['workers'] = (int) ($summaryRow['workers'] ?? 0);
        $summary['accrued'] = (float) ($summaryRow['accrued'] ?? 0);
        $summary['paid'] = (float) ($summaryRow['paid'] ?? 0);
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/admin_payroll.view.php';
include __DIR__ . '/../templates/footer.php';
