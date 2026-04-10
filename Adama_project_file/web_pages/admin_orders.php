<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_role('admin');

$page_title = 'Orders';
$active_page = 'admin_orders';
$success = null;
$errors = [];
$orders = [];
$isOverrideMode = true;
$summary = [
    'orders_total' => 0,
    'earnings_total' => 0,
    'collected_total' => 0,
    'pending_collection' => 0,
];

$pdo = db_connection();
if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            $errors[] = 'Invalid request token.';
        } else {
            $actionType = trim((string) ($_POST['action_type'] ?? 'admin_override'));
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $unitPrice = (float) ($_POST['unit_price'] ?? 0);
            $amountPaid = (float) ($_POST['amount_paid'] ?? 0);
            $paymentStatus = trim((string) ($_POST['payment_status'] ?? 'Pending'));
            $collectionStatus = trim((string) ($_POST['collection_status'] ?? 'Pending'));
            $collectionNote = trim((string) ($_POST['collection_note'] ?? ''));
            $overrideReason = trim((string) ($_POST['override_reason'] ?? ''));

            if ($orderId <= 0) {
                $errors[] = 'Invalid order selected.';
            } elseif ($actionType !== 'admin_override') {
                $errors[] = 'Invalid admin action.';
            } elseif ($overrideReason === '' || strlen($overrideReason) < 8) {
                $errors[] = 'Admin override reason is required.';
            } elseif (!in_array($paymentStatus, ['Pending', 'Submitted', 'Part Paid', 'Paid', 'Rejected'], true)) {
                $errors[] = 'Invalid payment status.';
            } elseif (!in_array($collectionStatus, ['Pending', 'Collected', 'Completed'], true)) {
                $errors[] = 'Invalid collection status.';
            } else {
                $finalCollectionNote = $collectionNote;
                $overridePrefix = 'Admin override: ' . $overrideReason;
                if ($finalCollectionNote === '') {
                    $finalCollectionNote = $overridePrefix;
                } elseif (strpos($finalCollectionNote, $overridePrefix) === false) {
                    $finalCollectionNote .= ' | ' . $overridePrefix;
                }

                $saved = $pdo->prepare(
                    'UPDATE customer_orders
                     SET unit_price = ?, amount_paid = ?, payment_status = ?, collection_status = ?, collection_note = ?, collected_at = CASE WHEN ? IN (\'Collected\', \'Completed\') THEN COALESCE(collected_at, NOW()) ELSE collected_at END
                     WHERE id = ?'
                )->execute([
                    $unitPrice,
                    $amountPaid,
                    $paymentStatus,
                    $collectionStatus,
                    $finalCollectionNote === '' ? null : $finalCollectionNote,
                    $collectionStatus,
                    $orderId,
                ]);

                if ($saved) {
                    sync_order_payroll($pdo, $orderId);
                    $success = 'Admin override saved to the order record.';
                } else {
                    $errors[] = 'Unable to update order.';
                }
            }
        }
    }

    $summaryStmt = $pdo->query(
        "SELECT
            COUNT(*) AS orders_total,
            COALESCE(SUM(amount_paid), 0) AS earnings_total,
            SUM(CASE WHEN collection_status IN ('Collected','Completed') THEN 1 ELSE 0 END) AS collected_total,
            SUM(CASE WHEN collection_status = 'Pending' THEN 1 ELSE 0 END) AS pending_collection
         FROM customer_orders"
    );
    $summaryRow = $summaryStmt ? $summaryStmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($summaryRow) {
        $summary['orders_total'] = (int) ($summaryRow['orders_total'] ?? 0);
        $summary['earnings_total'] = (float) ($summaryRow['earnings_total'] ?? 0);
        $summary['collected_total'] = (int) ($summaryRow['collected_total'] ?? 0);
        $summary['pending_collection'] = (int) ($summaryRow['pending_collection'] ?? 0);
    }

    $stmt = $pdo->query(
        "SELECT id, customer_name, customer_email, customer_phone, pickup_date, pickup_time, quantity, status, unit_price, amount_paid, payment_status, payment_method, payment_account_name, payment_reference, payment_note, payment_submitted_at, payment_confirmed_by, payment_confirmed_at, receipt_reference, receipt_note, fulfillment_report_note, fulfillment_reported_by, fulfillment_reported_at, assigned_worker_email, collected_by_worker_email, collection_status, collection_note, collected_at, notes
         FROM customer_orders
         ORDER BY id DESC"
    );
    $orders = $stmt ? decrypt_order_sensitive_rows($stmt->fetchAll(PDO::FETCH_ASSOC)) : [];
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/admin_orders.view.php';
include __DIR__ . '/../templates/footer.php';
