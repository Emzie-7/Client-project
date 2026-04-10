<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_login();
require_role('admin');

$page_title = 'Reports';
$active_page = 'reports';
$reports = [];
$specialtyUpdates = [];
$summary = [
    'reports_total' => 0,
    'reports_pending' => 0,
    'reports_reviewed' => 0,
    'updates_total' => 0,
    'updates_pending' => 0,
    'updates_reviewed' => 0,
];

$pdo = db_connection();
if ($pdo) {
    ensure_worker_reports_table($pdo);
    $stmt = $pdo->query('SELECT * FROM worker_reports ORDER BY id DESC');
    $reports = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    ensure_worker_specialty_updates_table($pdo);
    $specialtyStmt = $pdo->query('SELECT * FROM worker_specialty_updates ORDER BY id DESC');
    $specialtyUpdates = $specialtyStmt ? $specialtyStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $summaryStmt = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM worker_reports) AS reports_total,
            (SELECT COUNT(*) FROM worker_reports WHERE review_status = 'Pending Review') AS reports_pending,
            (SELECT COUNT(*) FROM worker_reports WHERE review_status IN ('Reviewed', 'Closed')) AS reports_reviewed,
            (SELECT COUNT(*) FROM worker_specialty_updates) AS updates_total,
            (SELECT COUNT(*) FROM worker_specialty_updates WHERE admin_review_status = 'Pending Review') AS updates_pending,
            (SELECT COUNT(*) FROM worker_specialty_updates WHERE admin_review_status IN ('Reviewed', 'Closed')) AS updates_reviewed"
    );
    $summaryRow = $summaryStmt ? $summaryStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($summaryRow) {
        $summary['reports_total'] = (int) ($summaryRow['reports_total'] ?? 0);
        $summary['reports_pending'] = (int) ($summaryRow['reports_pending'] ?? 0);
        $summary['reports_reviewed'] = (int) ($summaryRow['reports_reviewed'] ?? 0);
        $summary['updates_total'] = (int) ($summaryRow['updates_total'] ?? 0);
        $summary['updates_pending'] = (int) ($summaryRow['updates_pending'] ?? 0);
        $summary['updates_reviewed'] = (int) ($summaryRow['updates_reviewed'] ?? 0);
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/reports.view.php';
include __DIR__ . '/../templates/footer.php';
