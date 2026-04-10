<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/helpers.php';

require_role('customer');

$page_title = 'Place Order';
$active_page = 'customer_order';

$errors = [];
$success = null;
$current = current_user();

$name = trim((string) ($current['name'] ?? ''));
$email = trim((string) ($current['email'] ?? ''));
$phone = trim((string) ($current['phone'] ?? ''));
$batchId = trim((string) ($_GET['batch_id'] ?? ''));
$selectedBatch = null;
$date = '';
$time = '';
$quantity = 1;
$notes = '';

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

if (isset($_GET['success'])) {
    $success = 'Thank you, your order demand was received. We will notify you about availability and pickup timing.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) {
        die('Invalid request');
    }

    $name = trim((string) ($_POST['name'] ?? $name));
    $email = trim((string) ($_POST['email'] ?? $email));
    $phone = trim((string) ($_POST['phone'] ?? $phone));
    $batchId = trim((string) ($_POST['batch_id'] ?? $batchId));
    $date = trim((string) ($_POST['date'] ?? $date));
    $time = trim((string) ($_POST['time'] ?? $time));
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $notes = trim((string) ($_POST['notes'] ?? $notes));

    if ($name === '' || $email === '' || $phone === '' || $date === '' || $time === '' || !$quantity || $quantity < 1) {
        $errors[] = 'Please fill all required fields correctly.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }

    if (!preg_match('/^[0-9]{9,15}$/', $phone)) {
        $errors[] = 'Enter a valid phone number.';
    }

    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Pickup date cannot be in the past.';
    }

    $parsedPickupTime = parse_meridiem_time($time);
    if ($parsedPickupTime === null) {
        $errors[] = 'Invalid time format.';
    }

    if (empty($errors)) {
        $pdo = db_connection();

        if ($pdo) {
            ensure_admin_ops_tables($pdo);
            ensure_customer_orders_table($pdo);

            if ($batchId === '') {
                $errors[] = 'Please choose a batch from the available birds page.';
            } else {
                $batchStmt = $pdo->prepare('SELECT batch_id, birds, price_xaf, status FROM flocks WHERE batch_id = ? LIMIT 1');
                $batchStmt->execute([$batchId]);
                $selectedBatch = $batchStmt->fetch(PDO::FETCH_ASSOC) ?: null;

                if (!$selectedBatch) {
                    $errors[] = 'Selected batch was not found.';
                } elseif (strtolower((string) ($selectedBatch['status'] ?? '')) !== 'active') {
                    $errors[] = 'Selected batch is not currently open for ordering.';
                } else {
                    $reservedStmt = $pdo->prepare(
                        "SELECT COALESCE(SUM(quantity), 0) AS reserved_total
                         FROM customer_orders
                         WHERE batch_id = ?
                           AND status NOT IN ('Cancelled', 'Completed')"
                    );
                    $reservedStmt->execute([$batchId]);
                    $reservedTotal = (int) ($reservedStmt->fetchColumn() ?: 0);
                    $remainingBirds = max(0, (int) ($selectedBatch['birds'] ?? 0) - $reservedTotal);

                    if ($quantity > $remainingBirds) {
                        $errors[] = 'Only ' . $remainingBirds . ' birds are currently available in this batch.';
                    }
                }
            }
        }

        if (empty($errors) && $pdo) {
            $stmt = $pdo->prepare(
                'INSERT INTO customer_orders
                (batch_id, customer_name, customer_email, customer_phone, pickup_date, pickup_time, quantity, unit_price, notes, status)
                VALUES (:batch_id, :name, :email, :phone, :date, :time, :quantity, :unit_price, :notes, :status)'
            );

            $saved = $stmt->execute([
                'batch_id' => $batchId,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'date' => $date,
                'time' => $parsedPickupTime,
                'quantity' => $quantity,
                'unit_price' => (float) ($selectedBatch['price_xaf'] ?? 0),
                'notes' => $notes ?: null,
                'status' => 'Received',
            ]);

            if ($saved) {
                $orderId = (int) $pdo->lastInsertId();
                create_customer_alert(
                    $pdo,
                    $orderId,
                    $email,
                    'Order Request Received',
                    'Your demand has been received and is now under worker review for availability.',
                    'info'
                );

                header('Location: customer_order.php?success=1');
                exit();
            }

            $errors[] = 'Unable to save your order. Try again later.';
        } elseif (!$pdo) {
            $errors[] = 'Database connection unavailable.';
        }
    }
}

$pdo = db_connection();
$availableBatches = [];
if ($pdo) {
    ensure_admin_ops_tables($pdo);
    ensure_customer_orders_table($pdo);
    $batchRows = $pdo->query("SELECT batch_id, breed, birds, price_xaf, status FROM flocks WHERE status = 'Active' ORDER BY batch_id ASC");
    $availableBatches = $batchRows ? $batchRows->fetchAll(PDO::FETCH_ASSOC) : [];
    foreach ($availableBatches as &$batch) {
        $reservedStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(quantity), 0) AS reserved_total
             FROM customer_orders
             WHERE batch_id = ?
               AND status NOT IN ('Cancelled', 'Completed')"
        );
        $reservedStmt->execute([(string) ($batch['batch_id'] ?? '')]);
        $reservedTotal = (int) ($reservedStmt->fetchColumn() ?: 0);
        $batch['remaining_birds'] = max(0, (int) ($batch['birds'] ?? 0) - $reservedTotal);
        if ($selectedBatch === null && (string) ($batch['batch_id'] ?? '') === $batchId) {
            $selectedBatch = $batch;
        }
    }
    unset($batch);
}

$orderHighlights = [
    [
        'icon' => '../assets/p13.png',
        'title' => 'Easy Reservation',
        'text' => 'Reserve your birds with the order details the farm needs to plan your request well.',
    ],
    [
        'icon' => '../assets/p14.png',
        'title' => 'Pickup Scheduling',
        'text' => 'Choose the pickup date and time that fits your collection plan more smoothly.',
    ],
    [
        'icon' => '../assets/p12.png',
        'title' => 'Fast Delivery Support',
        'text' => 'Orders can move quickly into delivery planning when availability and timing line up.',
    ],
    [
        'icon' => '../assets/p16.png',
        'title' => 'Live Order Updates',
        'text' => 'Track progress after submission and stay informed as the order moves forward.',
    ],
];

$orderGuidance = [
    'Choose a batch first so your order is tied to a real available flock and live stock count.',
    'Use the notes field for delivery details, business needs, or special coordination.',
    'After submission, the farm team reviews availability and sends updates to your account. From there, you can move on to payment by selecting from the available payment methods list.',
];

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/customer_order.view.php';
include __DIR__ . '/../templates/footer.php';
