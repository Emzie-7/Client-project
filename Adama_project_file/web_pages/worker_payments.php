<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';

require_worker_capability('manage_payments');

$page_title = 'Payment Desk';
$active_page = 'worker_payments';

$success = null;
$errors = [];
$rows = [];
$currentWorker = current_user();
$workerEmail = (string) ($currentWorker['email'] ?? '');

$pdo = db_connection();
if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            $errors[] = 'Invalid request token.';
        } else {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $decision = trim((string) ($_POST['decision'] ?? ''));
            $receiptNote = trim((string) ($_POST['receipt_note'] ?? ''));

            $stmt = $pdo->prepare(
                'SELECT id, customer_email, customer_name, quantity, pickup_date, pickup_time, proposed_pickup_date, proposed_pickup_time, amount_paid, created_at, payment_status, receipt_reference
                 FROM customer_orders
                 WHERE id = ?
                 LIMIT 1'
            );
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($order) {
                $decryptedRows = decrypt_order_sensitive_rows([$order]);
                $order = $decryptedRows[0] ?? $order;
            }

            if (!$order) {
                $errors[] = 'Payment record not found.';
            } elseif (!in_array($decision, ['confirm', 'reject'], true)) {
                $errors[] = 'Invalid payment action.';
            } else {
                $receiptReference = trim((string) ($order['receipt_reference'] ?? ''));
                if ($decision === 'confirm' && $receiptReference === '') {
                    $receiptReference = build_order_receipt_reference((int) $order['id']);
                }

                $receiptSummary = build_order_receipt_text($order, $receiptReference);
                $storedReceiptNote = $receiptNote;

                $newStatus = $decision === 'confirm' ? 'Paid' : 'Rejected';
                $saved = $pdo->prepare(
                    "UPDATE customer_orders
                     SET payment_status = ?,
                         payment_confirmed_by = ?,
                         payment_confirmed_at = NOW(),
                         receipt_reference = ?,
                         receipt_note = ?,
                         status = CASE WHEN ? = 'confirm' AND status IN ('Available', 'Confirmed') THEN 'Confirmed' ELSE status END
                     WHERE id = ?"
                )->execute([
                    $newStatus,
                    $workerEmail !== '' ? $workerEmail : null,
                    $decision === 'confirm' ? encrypt_sensitive_value($receiptReference) : null,
                    $storedReceiptNote === '' ? null : encrypt_sensitive_value($storedReceiptNote),
                    $decision,
                    $orderId,
                ]);

                if ($saved) {
                    if ($decision === 'confirm') {
                        $alertMessage = "Payment received and confirmed.\n\n" . $receiptSummary;
                        create_customer_alert(
                            $pdo,
                            $orderId,
                            (string) $order['customer_email'],
                            'Payment Confirmed',
                            $alertMessage,
                            'success'
                        );

                        $emailSent = send_app_email(
                            (string) $order['customer_email'],
                            'VIP FARM Receipt For Order #' . $orderId,
                            $receiptSummary . "\n\nThank you for choosing VIP FARM."
                        );

                        create_worker_alerts_by_role(
                            $pdo,
                            'Order Fulfillment Officer',
                            'Paid Order Ready For Fulfillment',
                            'Order #' . $orderId . ' has a confirmed payment and can now move into official fulfillment execution.',
                            'success'
                        );
                        create_worker_alerts_by_role(
                            $pdo,
                            'Reporting and Compliance Officer',
                            'Payment Confirmation Logged',
                            'Order #' . $orderId . ' payment was confirmed and the secured receipt details were issued. Admin can review this in Orders.',
                            'info'
                        );
                        $success = $emailSent
                            ? 'Payment confirmed, receipt issued, customer notified, and fulfillment notified.'
                            : 'Payment confirmed, receipt issued, and fulfillment notified. Customer email could not be sent from this environment.';
                    } else {
                        create_customer_alert(
                            $pdo,
                            $orderId,
                            (string) $order['customer_email'],
                            'Payment Needs Review',
                            'Your payment submission needs attention. Please check the latest note and submit updated details.',
                            'warning'
                        );
                        $success = 'Payment was marked for revision and the customer was notified.';
                    }
                } else {
                    $errors[] = 'Unable to update payment record.';
                }
            }
        }
    }

    $listStmt = $pdo->query(
        "SELECT id, customer_name, customer_email, quantity, pickup_date, pickup_time, proposed_pickup_date, proposed_pickup_time, created_at, status, payment_status, amount_paid, payment_method, payment_account_name, payment_reference, payment_note, payment_submitted_at, receipt_reference, receipt_note, payment_confirmed_by, payment_confirmed_at
         FROM customer_orders
         WHERE payment_status IN ('Submitted', 'Rejected', 'Paid')
         ORDER BY CASE WHEN payment_status = 'Submitted' THEN 0 WHEN payment_status = 'Rejected' THEN 1 ELSE 2 END, id DESC"
    );
    $rows = $listStmt ? decrypt_order_sensitive_rows($listStmt->fetchAll(PDO::FETCH_ASSOC)) : [];
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_payments.view.php';
include __DIR__ . '/../templates/footer.php';
