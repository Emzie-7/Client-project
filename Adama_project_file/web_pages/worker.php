<?php
$page_title = 'Worker Overview';
$active_page = 'worker_overview';

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('worker');

$workerRole = (string) (current_worker_role() ?? 'General Worker');
$workerCaps = worker_capability_map($workerRole);

$roleContentMap = [
    'General Worker' => [
        'hero_title' => 'General Worker Overview',
        'hero_text' => 'Keep daily field activity and task follow-up organized.',
        'workspace_note' => 'Open your work area and keep the latest field entries in one place.',
        'updates_note' => 'Your submitted work stays available for review and follow-up.',
    ],
    'Flock Supervisor' => [
        'hero_title' => 'Flock Supervisor Overview',
        'hero_text' => 'Stay on top of flock activity, batch progress, and readiness.',
        'workspace_note' => 'Manage batch activity and flock records from your main workspace.',
        'updates_note' => 'Review submitted flock updates and follow-up notes easily.',
    ],
    'Health and Biosecurity Officer' => [
        'hero_title' => 'Health and Biosecurity Overview',
        'hero_text' => 'Track treatments, health concerns, and containment follow-up.',
        'workspace_note' => 'Keep health events and biosecurity checks well organized.',
        'updates_note' => 'See your recent health updates and admin responses quickly.',
    ],
    'Environment and Water Officer' => [
        'hero_title' => 'Environment and Water Overview',
        'hero_text' => 'Monitor conditions, readings, and daily operational checks clearly.',
        'workspace_note' => 'Use your hub to manage environment and water activity in one place.',
        'updates_note' => 'Your submitted condition updates remain easy to review.',
    ],
    'Inventory and Feed Officer' => [
        'hero_title' => 'Inventory and Feed Overview',
        'hero_text' => 'Track stock movement, feed use, and supply follow-up without confusion.',
        'workspace_note' => 'Keep inventory and feed activity organized in your workspace.',
        'updates_note' => 'Review your recent supply updates and admin notes quickly.',
    ],
    'Order Fulfillment Officer' => [
        'hero_title' => 'Order Fulfillment Overview',
        'hero_text' => 'Manage customer demand, pickup planning, and order movement cleanly.',
        'workspace_note' => 'Use your workspace and queue to keep order handling on track.',
        'updates_note' => 'Your submitted fulfillment activity stays ready for follow-up.',
    ],
    'Reporting and Compliance Officer' => [
        'hero_title' => 'Reporting and Compliance Overview',
        'hero_text' => 'Keep reporting quality, records, and compliance follow-up aligned.',
        'workspace_note' => 'Organize reporting work and compliance updates from one place.',
        'updates_note' => 'Your submitted reporting activity stays visible for review.',
    ],
];
$roleContent = $roleContentMap[$workerRole] ?? $roleContentMap['General Worker'];

$pdo = db_connection();
$counts = [
    'received' => 0,
    'checking' => 0,
    'available' => 0,
    'ready' => 0,
];
$latestLogs = [];
$pendingDemands = [];
$unreadWorkerAlerts = 0;
$pendingIncomingRequests = 0;
$receivedResponsesCount = 0;
$specialtyUpdatesCount = 0;
$queueSummary = [
    'label' => 'Notifications',
    'value' => 0,
    'note' => 'Unread items waiting for your attention.',
];

if ($pdo) {
    if (!empty($workerCaps['manage_orders'])) {
        $cStmt = $pdo->query("SELECT
            SUM(CASE WHEN status = 'Received' THEN 1 ELSE 0 END) AS received,
            SUM(CASE WHEN status = 'Checking' THEN 1 ELSE 0 END) AS checking,
            SUM(CASE WHEN status = 'Available' OR status = 'Confirmed' THEN 1 ELSE 0 END) AS available,
            SUM(CASE WHEN status = 'Ready' THEN 1 ELSE 0 END) AS ready
            FROM customer_orders");
        $cRow = $cStmt ? $cStmt->fetch(PDO::FETCH_ASSOC) : null;
        if ($cRow) {
            $counts['received'] = (int) ($cRow['received'] ?? 0);
            $counts['checking'] = (int) ($cRow['checking'] ?? 0);
            $counts['available'] = (int) ($cRow['available'] ?? 0);
            $counts['ready'] = (int) ($cRow['ready'] ?? 0);
        }
    }

    $worker = current_user();
    $workerEmail = (string) ($worker['email'] ?? '');

    if (!empty($workerCaps['log_operations'])) {
        $lStmt = $pdo->prepare('SELECT category, reading_value, unit, summary, logged_at FROM worker_ops_logs WHERE worker_email = ? ORDER BY id DESC LIMIT 5');
        $lStmt->execute([$workerEmail]);
        $latestLogs = $lStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (!empty($workerCaps['manage_orders'])) {
        $dStmt = $pdo->query("SELECT id, customer_name, quantity, pickup_date, pickup_time, status FROM customer_orders WHERE status IN ('Received','Checking','Available','Confirmed','Ready') ORDER BY id DESC LIMIT 5");
        $pendingDemands = $dStmt ? $dStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    $aStmt = $pdo->prepare('SELECT COUNT(*) FROM worker_alerts WHERE worker_email = ? AND is_read = 0');
    $aStmt->execute([$workerEmail]);
    $unreadWorkerAlerts = (int) $aStmt->fetchColumn();

    $requestStmt = $pdo->prepare("SELECT
        SUM(CASE WHEN target_worker_email = ? AND status = 'Pending' THEN 1 ELSE 0 END) AS incoming_pending,
        SUM(CASE WHEN requester_email = ? AND status = 'Responded' THEN 1 ELSE 0 END) AS received_responses
        FROM worker_info_requests");
    $requestStmt->execute([$workerEmail, $workerEmail]);
    $requestCounts = $requestStmt ? $requestStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($requestCounts) {
        $pendingIncomingRequests = (int) ($requestCounts['incoming_pending'] ?? 0);
        $receivedResponsesCount = (int) ($requestCounts['received_responses'] ?? 0);
    }

    $specialtyStmt = $pdo->prepare('SELECT COUNT(*) FROM worker_specialty_updates WHERE worker_email = ?');
    $specialtyStmt->execute([$workerEmail]);
    $specialtyUpdatesCount = (int) $specialtyStmt->fetchColumn();
}

if (!empty($workerCaps['manage_orders'])) {
    $queueSummary = [
        'label' => 'Demand Queue',
        'value' => array_sum($counts),
        'note' => 'Orders currently moving through your queue.',
    ];
} else {
    $queueSummary = [
        'label' => 'Notifications',
        'value' => $unreadWorkerAlerts,
        'note' => 'Unread items waiting for your attention.',
    ];
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_overview.view.php';
include __DIR__ . '/../templates/footer.php';
