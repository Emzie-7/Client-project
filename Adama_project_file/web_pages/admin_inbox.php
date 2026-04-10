<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('admin');

$page_title = 'Operations Inbox';
$active_page = 'admin_inbox';

$errors = [];
$success = null;
$pendingOrders = [];
$reports = [];
$specialtyUpdates = [];
$summary = [
    'pending_orders' => 0,
    'reports_pending' => 0,
    'reports_action_requested' => 0,
    'updates_pending' => 0,
    'updates_action_requested' => 0,
];

$pdo = db_connection();
if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            $errors[] = 'Invalid request token.';
        } else {
            $actionType = (string) ($_POST['action_type'] ?? 'review_report');
            $allowed = ['Pending Review', 'Reviewed', 'Action Requested', 'Closed'];

            if ($actionType === 'review_specialty_update') {
                $updateId = (int) ($_POST['update_id'] ?? 0);
                $reviewStatus = trim((string) ($_POST['admin_review_status'] ?? 'Pending Review'));
                $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

                if (!in_array($reviewStatus, $allowed, true)) {
                    $errors[] = 'Invalid review status.';
                } elseif ($updateId > 0) {
                    $emailStmt = $pdo->prepare('SELECT worker_email FROM worker_specialty_updates WHERE id = ? LIMIT 1');
                    $emailStmt->execute([$updateId]);
                    $row = $emailStmt->fetch(PDO::FETCH_ASSOC);
                    $workerEmail = (string) ($row['worker_email'] ?? '');

                    $saved = $pdo->prepare('UPDATE worker_specialty_updates SET admin_review_status = ?, admin_note = ?, reviewed_at = NOW() WHERE id = ?')->execute([
                        $reviewStatus,
                        $adminNote === '' ? null : $adminNote,
                        $updateId,
                    ]);

                    if ($saved) {
                        if ($workerEmail !== '') {
                            $message = 'Your specialty update #' . $updateId . ' was reviewed. Status: ' . $reviewStatus . '.';
                            if ($adminNote !== '') {
                                $message .= ' Admin note: ' . $adminNote;
                            }
                            create_worker_alert(
                                $pdo,
                                $workerEmail,
                                'Admin Specialty Update Response',
                                $message,
                                $reviewStatus === 'Action Requested' ? 'warning' : 'info'
                            );
                        }
                        $success = 'Specialty update reviewed and worker notified.';
                    } else {
                        $errors[] = 'Unable to update specialty review.';
                    }
                }
            } else {
                $reportId = (int) ($_POST['report_id'] ?? 0);
                $reviewStatus = trim((string) ($_POST['review_status'] ?? 'Pending Review'));
                $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

                if (!in_array($reviewStatus, $allowed, true)) {
                    $errors[] = 'Invalid review status.';
                } elseif ($reportId > 0) {
                    $workerEmail = null;
                    $emailStmt = $pdo->prepare('SELECT worker_email FROM worker_reports WHERE id = ? LIMIT 1');
                    $emailStmt->execute([$reportId]);
                    $row = $emailStmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $workerEmail = (string) ($row['worker_email'] ?? '');
                    }

                    $saved = $pdo->prepare('UPDATE worker_reports SET review_status = ?, admin_note = ?, reviewed_at = NOW() WHERE id = ?')->execute([
                        $reviewStatus,
                        $adminNote === '' ? null : $adminNote,
                        $reportId,
                    ]);

                    if ($saved) {
                        if ($workerEmail !== null && $workerEmail !== '') {
                            $message = 'Your report #' . $reportId . ' was reviewed. Status: ' . $reviewStatus . '.';
                            if ($adminNote !== '') {
                                $message .= ' Admin note: ' . $adminNote;
                            }
                            create_worker_alert(
                                $pdo,
                                $workerEmail,
                                'Admin Report Response',
                                $message,
                                $reviewStatus === 'Action Requested' ? 'warning' : 'info'
                            );
                        }
                        $success = 'Report review updated and worker notified.';
                    } else {
                        $errors[] = 'Unable to update report review.';
                    }
                }
            }
        }
    }

    $pendingStmt = $pdo->query("SELECT id, customer_name, quantity, pickup_date, pickup_time, status FROM customer_orders WHERE status IN ('Received', 'Checking', 'Available', 'Confirmed', 'Ready') ORDER BY id DESC LIMIT 8");
    $pendingOrders = $pendingStmt ? $pendingStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $reportStmt = $pdo->query("SELECT * FROM worker_reports WHERE review_status IN ('Pending Review', 'Action Requested') ORDER BY id DESC LIMIT 12");
    $reports = $reportStmt ? $reportStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $specialtyStmt = $pdo->query("SELECT * FROM worker_specialty_updates WHERE admin_review_status IN ('Pending Review', 'Action Requested') ORDER BY id DESC LIMIT 12");
    $specialtyUpdates = $specialtyStmt ? $specialtyStmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $summaryStmt = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM customer_orders WHERE status IN ('Received', 'Checking', 'Available', 'Confirmed', 'Ready')) AS pending_orders,
            (SELECT COUNT(*) FROM worker_reports WHERE review_status = 'Pending Review') AS reports_pending,
            (SELECT COUNT(*) FROM worker_reports WHERE review_status = 'Action Requested') AS reports_action_requested,
            (SELECT COUNT(*) FROM worker_specialty_updates WHERE admin_review_status = 'Pending Review') AS updates_pending,
            (SELECT COUNT(*) FROM worker_specialty_updates WHERE admin_review_status = 'Action Requested') AS updates_action_requested"
    );
    $summaryRow = $summaryStmt ? $summaryStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($summaryRow) {
        $summary['pending_orders'] = (int) ($summaryRow['pending_orders'] ?? 0);
        $summary['reports_pending'] = (int) ($summaryRow['reports_pending'] ?? 0);
        $summary['reports_action_requested'] = (int) ($summaryRow['reports_action_requested'] ?? 0);
        $summary['updates_pending'] = (int) ($summaryRow['updates_pending'] ?? 0);
        $summary['updates_action_requested'] = (int) ($summaryRow['updates_action_requested'] ?? 0);
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/admin_inbox.view.php';
include __DIR__ . '/../templates/footer.php';
