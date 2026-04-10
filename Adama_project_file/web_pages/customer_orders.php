<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';

require_role('customer');

$page_title = 'My Orders';
$active_page = 'customer_orders';

$current = current_user();
$email = (string) ($current['email'] ?? '');
$orders = [];
$success = null;
$errors = [];
$paymentMethods = [
    'MTN Mobile Money',
    'Orange Money',
    'Bank Transfer',
    'Cash Deposit',
];

$pdo = db_connection();
if ($pdo) {
    ensure_customer_orders_table($pdo);
    ensure_order_alerts_table($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            $errors[] = 'Invalid request token.';
        } else {
            $actionType = trim((string) ($_POST['action_type'] ?? ''));
            if ($actionType === 'submit_payment') {
                $orderId = (int) ($_POST['order_id'] ?? 0);
                $paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
                $paymentAccountName = trim((string) ($_POST['payment_account_name'] ?? ''));
                $paymentReference = trim((string) ($_POST['payment_reference'] ?? ''));
                $paymentAmount = (float) ($_POST['payment_amount'] ?? 0);
                $paymentNote = trim((string) ($_POST['payment_note'] ?? ''));

                $orderStmt = $pdo->prepare(
                    'SELECT id, customer_name, customer_email, quantity, status, payment_status
                     FROM customer_orders
                     WHERE id = ? AND customer_email = ?
                     LIMIT 1'
                );
                $orderStmt->execute([$orderId, $email]);
                $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

                if (!$order) {
                    $errors[] = 'Order not found for this account.';
                } elseif (!in_array($paymentMethod, $paymentMethods, true)) {
                    $errors[] = 'Please choose a valid payment method.';
                } elseif ($paymentAccountName === '' || $paymentReference === '') {
                    $errors[] = 'Payment account name and payment reference are required.';
                } elseif ($paymentAmount <= 0) {
                    $errors[] = 'Payment amount must be greater than zero.';
                } elseif (!in_array((string) ($order['status'] ?? ''), ['Available', 'Confirmed', 'Ready'], true)) {
                    $errors[] = 'Payment can only be submitted after the order is available or confirmed.';
                } else {
                    $saved = $pdo->prepare(
                        "UPDATE customer_orders
                         SET amount_paid = ?,
                             payment_status = 'Submitted',
                             payment_method = ?,
                             payment_account_name = ?,
                             payment_reference = ?,
                             payment_note = ?,
                             payment_submitted_at = NOW(),
                             payment_confirmed_by = NULL,
                             payment_confirmed_at = NULL,
                             receipt_reference = NULL,
                             receipt_note = NULL
                         WHERE id = ? AND customer_email = ?"
                    )->execute([
                        $paymentAmount,
                        $paymentMethod,
                        encrypt_sensitive_value($paymentAccountName),
                        encrypt_sensitive_value($paymentReference),
                        $paymentNote === '' ? null : encrypt_sensitive_value($paymentNote),
                        $orderId,
                        $email,
                    ]);

                    if ($saved) {
                        create_customer_alert(
                            $pdo,
                            $orderId,
                            $email,
                            'Payment Submitted',
                            'Your payment details were submitted and are now waiting for earnings confirmation.',
                            'info'
                        );

                        $workerMessage = 'Order #' . $orderId . ' payment was submitted by ' . (string) ($order['customer_name'] ?? 'customer') . '. Method: ' . $paymentMethod . '. Review the secured payment details in the payment desk.';
                        create_worker_alerts_by_role($pdo, 'Earnings Officer', 'Payment Waiting For Review', $workerMessage, 'warning');
                        create_worker_alerts_by_role($pdo, 'General Worker', 'Payment Waiting For Review', $workerMessage, 'warning');

                        $success = 'Payment details submitted successfully. The earnings desk will review and confirm your payment.';
                    } else {
                        $errors[] = 'Unable to submit payment details right now.';
                    }
                }
            }
        }
    }

    $stmt = $pdo->prepare('SELECT * FROM customer_orders WHERE customer_email = ? ORDER BY id DESC');
    $stmt->execute([$email]);
    $orders = decrypt_order_sensitive_rows($stmt->fetchAll(PDO::FETCH_ASSOC));
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer_orders.view.php';
include __DIR__ . '/../templates/footer.php';
