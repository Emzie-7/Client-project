<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';

require_login();
require_role('admin');

$page_title = 'Dashboard';
$active_page = 'dashboard';
$pdo = db_connection();

$userCounts = [
    'workers' => 0,
    'customers' => 0,
    'admins' => 0,
];
$pendingSpecialtyUpdates = [];
$pendingReports = [];
$alerts = [];
$decisionSummary = [
    'orders_in_worker_flow' => 0,
    'payment_submissions_waiting' => 0,
    'reports_waiting' => 0,
    'updates_waiting' => 0,
    'action_requested' => 0,
    'open_alerts' => 0,
    'critical_alerts' => 0,
];
$oversightSummary = [
    'earnings_total' => 0,
    'collected_total' => 0,
    'active_workers' => 0,
    'customers_total' => 0,
];
$workerActivityGraph = [];
$attentionGraph = [];
$workerGraphMax = 1;
$attentionGraphMax = 1;

if ($pdo) {
    $alertStmt = $pdo->query("SELECT DATE_FORMAT(time, '%H:%i') AS time, category, message, severity, COALESCE(status, 'Open') AS status
        FROM alerts
        ORDER BY id DESC
        LIMIT 5");
    $alerts = $alertStmt ? $alertStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $countStmt = $pdo->query("SELECT role, COUNT(*) AS c FROM users WHERE is_active = 1 GROUP BY role");
    if ($countStmt) {
        foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $role = (string) ($row['role'] ?? '');
            $count = (int) ($row['c'] ?? 0);
            if ($role === 'worker') {
                $userCounts['workers'] = $count;
            } elseif ($role === 'customer') {
                $userCounts['customers'] = $count;
            } elseif ($role === 'admin') {
                $userCounts['admins'] = $count;
            }
        }
    }

    $pendingSpecialtyStmt = $pdo->query("SELECT id, worker_email, worker_role, title, work_date, admin_review_status
        FROM worker_specialty_updates
        WHERE admin_review_status IN ('Pending Review','Action Requested')
        ORDER BY id DESC
        LIMIT 6");
    $pendingSpecialtyUpdates = $pendingSpecialtyStmt ? $pendingSpecialtyStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $pendingReportsStmt = $pdo->query("SELECT id, worker_email, report_date, shift_label, review_status
        FROM worker_reports
        WHERE review_status IN ('Pending Review','Action Requested')
        ORDER BY id DESC
        LIMIT 6");
    $pendingReports = $pendingReportsStmt ? $pendingReportsStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $decisionStmt = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM customer_orders WHERE status IN ('Received','Checking','Available','Confirmed','Ready')) AS orders_in_worker_flow,
            (SELECT COUNT(*) FROM customer_orders WHERE payment_status = 'Submitted') AS payment_submissions_waiting,
            (SELECT COUNT(*) FROM worker_reports WHERE review_status = 'Pending Review') AS reports_waiting,
            (SELECT COUNT(*) FROM worker_specialty_updates WHERE admin_review_status = 'Pending Review') AS updates_waiting,
            (SELECT COUNT(*) FROM worker_reports WHERE review_status = 'Action Requested') + (SELECT COUNT(*) FROM worker_specialty_updates WHERE admin_review_status = 'Action Requested') AS action_requested,
            (SELECT COUNT(*) FROM alerts WHERE COALESCE(status, 'Open') <> 'Read') AS open_alerts,
            (SELECT COUNT(*) FROM alerts WHERE LOWER(COALESCE(severity, '')) = 'critical' AND COALESCE(status, 'Open') <> 'Read') AS critical_alerts"
    );
    $decisionRow = $decisionStmt ? $decisionStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($decisionRow) {
        $decisionSummary['orders_in_worker_flow'] = (int) ($decisionRow['orders_in_worker_flow'] ?? 0);
        $decisionSummary['payment_submissions_waiting'] = (int) ($decisionRow['payment_submissions_waiting'] ?? 0);
        $decisionSummary['reports_waiting'] = (int) ($decisionRow['reports_waiting'] ?? 0);
        $decisionSummary['updates_waiting'] = (int) ($decisionRow['updates_waiting'] ?? 0);
        $decisionSummary['action_requested'] = (int) ($decisionRow['action_requested'] ?? 0);
        $decisionSummary['open_alerts'] = (int) ($decisionRow['open_alerts'] ?? 0);
        $decisionSummary['critical_alerts'] = (int) ($decisionRow['critical_alerts'] ?? 0);
    }

    $oversightStmt = $pdo->query(
        "SELECT
            COALESCE(SUM(amount_paid), 0) AS earnings_total,
            SUM(CASE WHEN collection_status IN ('Collected','Completed') THEN 1 ELSE 0 END) AS collected_total
         FROM customer_orders"
    );
    $oversightRow = $oversightStmt ? $oversightStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($oversightRow) {
        $oversightSummary['earnings_total'] = (float) ($oversightRow['earnings_total'] ?? 0);
        $oversightSummary['collected_total'] = (int) ($oversightRow['collected_total'] ?? 0);
    }

    $oversightSummary['active_workers'] = (int) ($userCounts['workers'] ?? 0);
    $oversightSummary['customers_total'] = (int) ($userCounts['customers'] ?? 0);

    $workerActivityStmt = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM worker_ops_logs) AS ops_logs,
            (SELECT COUNT(*) FROM worker_reports) AS reports_submitted,
            (SELECT COUNT(*) FROM worker_specialty_updates) AS specialty_updates,
            (SELECT COUNT(*) FROM customer_orders WHERE fulfillment_reported_by IS NOT NULL AND fulfillment_reported_by <> '') AS orders_completed,
            (SELECT COUNT(*) FROM customer_orders WHERE payment_confirmed_by IS NOT NULL AND payment_confirmed_by <> '') AS payments_confirmed"
    );
    $workerActivityRow = $workerActivityStmt ? $workerActivityStmt->fetch(PDO::FETCH_ASSOC) : null;

    $workerActivityGraph = [
        [
            'label' => 'Ops Logs',
            'value' => (int) ($workerActivityRow['ops_logs'] ?? 0),
            'tone' => 'done',
            'note' => 'Daily field entries',
        ],
        [
            'label' => 'Reports Filed',
            'value' => (int) ($workerActivityRow['reports_submitted'] ?? 0),
            'tone' => 'done',
            'note' => 'Worker reports submitted',
        ],
        [
            'label' => 'Specialty Updates',
            'value' => (int) ($workerActivityRow['specialty_updates'] ?? 0),
            'tone' => 'done',
            'note' => 'Role-based updates shared',
        ],
        [
            'label' => 'Orders Completed',
            'value' => (int) ($workerActivityRow['orders_completed'] ?? 0),
            'tone' => 'done',
            'note' => 'Fulfillment handoffs recorded',
        ],
        [
            'label' => 'Payments Confirmed',
            'value' => (int) ($workerActivityRow['payments_confirmed'] ?? 0),
            'tone' => 'done',
            'note' => 'Earnings actions completed',
        ],
    ];

    $attentionGraph = [
        [
            'label' => 'Reports Waiting',
            'value' => (int) ($decisionSummary['reports_waiting'] ?? 0),
            'tone' => 'attention',
            'note' => 'Pending admin review',
        ],
        [
            'label' => 'Updates Waiting',
            'value' => (int) ($decisionSummary['updates_waiting'] ?? 0),
            'tone' => 'attention',
            'note' => 'Specialty items to review',
        ],
        [
            'label' => 'Action Requested',
            'value' => (int) ($decisionSummary['action_requested'] ?? 0),
            'tone' => 'attention',
            'note' => 'Returned for follow-up',
        ],
        [
            'label' => 'Payment Queue',
            'value' => (int) ($decisionSummary['payment_submissions_waiting'] ?? 0),
            'tone' => 'attention',
            'note' => 'Submitted payments waiting',
        ],
        [
            'label' => 'Open Alerts',
            'value' => (int) ($decisionSummary['open_alerts'] ?? 0),
            'tone' => 'attention',
            'note' => 'Operational issues still open',
        ],
    ];

    $workerGraphMax = max(1, ...array_map(static function ($item) {
        return (int) ($item['value'] ?? 0);
    }, $workerActivityGraph));
    $attentionGraphMax = max(1, ...array_map(static function ($item) {
        return (int) ($item['value'] ?? 0);
    }, $attentionGraph));
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/dashboard.view.php';
include __DIR__ . '/../templates/footer.php';
