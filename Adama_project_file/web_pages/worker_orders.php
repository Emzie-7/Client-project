<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';

require_worker_capability('manage_orders');

$page_title = 'Demand Queue';
$active_page = 'worker_orders';

$success = null;
$errors = [];
$demands = [];
$workerRole = (string) (current_worker_role() ?? 'General Worker');
$allowedStatuses = worker_allowed_order_statuses($workerRole);

$pdo = db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        $errors[] = 'Invalid request token.';
    } else {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $status = trim((string) ($_POST['status'] ?? 'Received'));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $proposedDate = trim((string) ($_POST['proposed_pickup_date'] ?? ''));
        $proposedTime = trim((string) ($_POST['proposed_pickup_time'] ?? ''));
        $fulfillmentReportNote = trim((string) ($_POST['fulfillment_report_note'] ?? ''));
        $parsedProposedTime = $proposedTime === '' ? null : parse_meridiem_time($proposedTime);

        if (!in_array($status, $allowedStatuses, true)) {
            $errors[] = 'Your assigned worker role cannot set this status.';
        } elseif ($orderId <= 0) {
            $errors[] = 'Invalid order ID.';
        } elseif ($proposedTime !== '' && $parsedProposedTime === null) {
            $errors[] = 'Invalid proposed pickup time.';
        } else {
            $fetch = $pdo->prepare('SELECT customer_email, payment_status FROM customer_orders WHERE id = ?');
            $fetch->execute([$orderId]);
            $order = $fetch->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $errors[] = 'Order not found.';
            } elseif (in_array($status, ['Confirmed', 'Ready'], true) && (string) ($order['payment_status'] ?? 'Pending') !== 'Paid') {
                $errors[] = 'This order cannot move into official fulfillment until payment is confirmed.';
            } else {
                $worker = current_user();
                $workerEmail = (string) ($worker['email'] ?? '');
                $collectionStatus = in_array($status, ['Collected', 'Completed'], true) ? $status : 'Pending';
                $collectedBy = in_array($status, ['Collected', 'Completed'], true) ? $workerEmail : null;
                $saved = $pdo->prepare(
                    'UPDATE customer_orders
                     SET status = ?, notes = ?, proposed_pickup_date = ?, proposed_pickup_time = ?, assigned_worker_email = ?, collected_by_worker_email = COALESCE(?, collected_by_worker_email), collection_status = ?, collection_note = ?, fulfillment_report_note = ?, fulfillment_reported_by = CASE WHEN ? <> "" THEN ? ELSE fulfillment_reported_by END, fulfillment_reported_at = CASE WHEN ? <> "" THEN COALESCE(fulfillment_reported_at, NOW()) ELSE fulfillment_reported_at END, collected_at = CASE WHEN ? IS NOT NULL THEN COALESCE(collected_at, NOW()) ELSE collected_at END
                     WHERE id = ?'
                )->execute([
                    $status,
                    $notes === '' ? null : $notes,
                    $proposedDate === '' ? null : $proposedDate,
                    $parsedProposedTime,
                    $workerEmail !== '' ? $workerEmail : null,
                    $collectedBy,
                    $collectionStatus,
                    $notes === '' ? null : $notes,
                    $fulfillmentReportNote === '' ? null : $fulfillmentReportNote,
                    $fulfillmentReportNote,
                    $workerEmail !== '' ? $workerEmail : null,
                    $fulfillmentReportNote,
                    $collectedBy,
                    $orderId,
                ]);

                if ($saved) {
                    sync_order_payroll($pdo, $orderId);
                    $success = 'Demand updated and customer notified.';

                    $title = 'Demand Response Update';
                    $msg = 'Your order is now marked as ' . $status . '.';
                    $type = 'info';

                    if ($status === 'Available') {
                        $title = 'Birds Available';
                        $msg = 'Your requested birds are available.';
                        $type = 'success';
                    } elseif ($status === 'Not Available') {
                        $title = 'Availability Notice';
                        $msg = 'Your requested birds are currently not available. We will suggest alternatives.';
                        $type = 'warning';
                    }

                    if ($proposedDate !== '' && $parsedProposedTime !== null) {
                        $msg .= ' Proposed pickup window: ' . $proposedDate . ' at ' . format_time_ampm($parsedProposedTime) . '.';
                    }

                    if ($fulfillmentReportNote !== '') {
                        $msg .= ' Fulfillment update: ' . $fulfillmentReportNote . '.';
                    }

                    create_customer_alert($pdo, $orderId, (string) $order['customer_email'], $title, $msg, $type);

                    if (in_array($status, ['Confirmed', 'Ready'], true)) {
                        create_worker_alerts_by_role(
                            $pdo,
                            'Reporting and Compliance Officer',
                            'Fulfillment Execution Update',
                            'Order #' . $orderId . ' is now marked as ' . $status . '. Review the fulfillment report trail for admin visibility.',
                            'info'
                        );
                    }
                } else {
                    $errors[] = 'Failed to update demand.';
                }
            }
        }
    }
}

if ($pdo) {
    $stmt = $pdo->query("SELECT id, customer_name, customer_phone, quantity, pickup_date, pickup_time, proposed_pickup_date, proposed_pickup_time, status, payment_status, receipt_reference, notes, fulfillment_report_note FROM customer_orders WHERE status IN ('Received','Checking','Available','Confirmed','Ready') ORDER BY pickup_date ASC, pickup_time ASC");
    $demands = $stmt ? decrypt_order_sensitive_rows($stmt->fetchAll(PDO::FETCH_ASSOC)) : [];
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_orders.view.php';
include __DIR__ . '/../templates/footer.php';
