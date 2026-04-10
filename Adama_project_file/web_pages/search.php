<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/data.php';

require_login();

$page_title = 'Search';
$active_page = 'search';

$query = trim((string) ($_GET['q'] ?? ''));
$role = current_user_role();
$pdo = db_connection();
$current = current_user();
$currentEmail = (string) ($current['email'] ?? '');
$workerRole = (string) (current_worker_role() ?? 'General Worker');
$workerCaps = $role === 'worker' ? worker_capability_map($workerRole) : [];
$like = '%' . $query . '%';

$sections = [];
$searchContextLabel = 'records';
$searchTips = [];

if ($query !== '') {
    if ($role === 'admin') {
        $searchContextLabel = 'orders, users, and worker updates';
        $searchTips = ['order number', 'customer email', 'worker role', 'review status'];
        $sections[] = [
            'title' => 'Orders',
            'description' => 'Customer demand records, order status, and pickup details.',
            'items' => admin_search_orders($pdo, $like),
        ];
        $sections[] = [
            'title' => 'Users',
            'description' => 'Customer, worker, and admin accounts.',
            'items' => admin_search_users($pdo, $like),
        ];
        $sections[] = [
            'title' => 'Worker Updates',
            'description' => 'Submitted field updates, summaries, and admin review notes.',
            'items' => admin_search_worker_updates($pdo, $like),
        ];
    } elseif ($role === 'worker') {
        $searchContextLabel = 'workspace updates, worker alerts, and demand queue records';
        $searchTips = ['report title', 'alert type', 'customer name', 'payment status'];
        $sections[] = [
            'title' => 'My Updates',
            'description' => 'Reports and updates you have submitted.',
            'items' => worker_search_updates($pdo, $currentEmail, $like),
        ];
        $sections[] = [
            'title' => 'Notifications',
            'description' => 'Worker alerts, review notes, and assignment messages.',
            'items' => worker_search_notifications($pdo, $currentEmail, $like),
        ];
        if (!empty($workerCaps['manage_orders'])) {
            $sections[] = [
                'title' => 'Demand Queue',
                'description' => 'Customer orders waiting for review, payment, or fulfillment.',
                'items' => worker_search_orders($pdo, $like),
            ];
        }
    } elseif ($role === 'customer') {
        $searchContextLabel = 'your orders, bird availability, and notifications';
        $searchTips = ['order number', 'pickup date', 'breed', 'notification type'];
        $sections[] = [
            'title' => 'My Orders',
            'description' => 'Your submitted orders, pickup schedule, and payment trail.',
            'items' => customer_search_orders($pdo, $currentEmail, $like),
        ];
        $sections[] = [
            'title' => 'Available Birds',
            'description' => 'Batch availability, breed, readiness, and housing info.',
            'items' => customer_search_flocks($pdo, $like),
        ];
        $sections[] = [
            'title' => 'Notifications',
            'description' => 'Order alerts, reminders, and payment responses.',
            'items' => customer_search_notifications($pdo, $currentEmail, $like),
        ];
    }
}

function admin_search_orders($pdo, $like) {
    if (!$pdo) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT id, customer_name, customer_email, quantity, status, pickup_date, pickup_time, payment_status
        FROM customer_orders
        WHERE CAST(id AS CHAR) LIKE ?
           OR customer_name LIKE ?
           OR customer_email LIKE ?
           OR status LIKE ?
           OR COALESCE(notes, '') LIKE ?
           OR COALESCE(payment_status, '') LIKE ?
           OR CAST(pickup_date AS CHAR) LIKE ?
           OR COALESCE(pickup_time, '') LIKE ?
        ORDER BY id DESC
        LIMIT 12");
    $stmt->execute([$like, $like, $like, $like, $like, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => 'Order #' . (int) $row['id'] . ' - ' . (string) $row['customer_name'],
            'meta' => (string) $row['customer_email'],
            'detail' => 'Qty: ' . (int) $row['quantity'] . ' | Status: ' . (string) $row['status'] . ' | Payment: ' . (string) ($row['payment_status'] ?: 'Pending'),
            'link' => 'admin_orders.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function admin_search_users($pdo, $like) {
    if (!$pdo) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT name, email, role, COALESCE(worker_role, '') AS worker_role
        FROM users
        WHERE name LIKE ?
           OR email LIKE ?
           OR role LIKE ?
           OR COALESCE(worker_role, '') LIKE ?
        ORDER BY id DESC
        LIMIT 12");
    $stmt->execute([$like, $like, $like, $like]);
    return array_map(static function ($row) {
        $meta = (string) $row['email'];
        $detail = ucfirst((string) $row['role']);
        if (!empty($row['worker_role'])) {
            $detail .= ' | ' . (string) $row['worker_role'];
        }
        return [
            'title' => (string) $row['name'],
            'meta' => $meta,
            'detail' => $detail,
            'link' => 'admin_users.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function admin_search_worker_updates($pdo, $like) {
    if (!$pdo) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT title, worker_email, worker_role, admin_review_status
        FROM worker_specialty_updates
        WHERE title LIKE ?
           OR worker_email LIKE ?
           OR worker_role LIKE ?
           OR summary LIKE ?
           OR COALESCE(admin_note, '') LIKE ?
        ORDER BY id DESC
        LIMIT 12");
    $stmt->execute([$like, $like, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => (string) $row['title'],
            'meta' => (string) $row['worker_email'],
            'detail' => (string) $row['worker_role'] . ' | ' . (string) $row['admin_review_status'],
            'link' => 'admin_inbox.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function worker_search_updates($pdo, $email, $like) {
    if (!$pdo || $email === '') {
        return [];
    }
    $stmt = $pdo->prepare("SELECT title, admin_review_status AS status, created_at, admin_note, summary
        FROM worker_specialty_updates
        WHERE worker_email = ?
          AND (
              title LIKE ?
              OR summary LIKE ?
              OR COALESCE(admin_note, '') LIKE ?
          )
        ORDER BY id DESC
        LIMIT 10");
    $stmt->execute([$email, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => (string) $row['title'],
            'meta' => (string) $row['created_at'],
            'detail' => (string) $row['status'] . (!empty($row['summary']) ? ' | ' . (string) $row['summary'] : ''),
            'link' => 'worker_reports.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function worker_search_notifications($pdo, $email, $like) {
    if (!$pdo || $email === '') {
        return [];
    }
    $stmt = $pdo->prepare("SELECT title, message, created_at, type
        FROM worker_alerts
        WHERE worker_email = ?
          AND (title LIKE ? OR message LIKE ? OR type LIKE ?)
        ORDER BY id DESC
        LIMIT 10");
    $stmt->execute([$email, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => (string) $row['title'],
            'meta' => (string) $row['created_at'],
            'detail' => (string) $row['message'],
            'link' => 'worker_notifications.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function worker_search_orders($pdo, $like) {
    if (!$pdo) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT id, customer_name, customer_email, quantity, status, pickup_date, payment_status
        FROM customer_orders
        WHERE CAST(id AS CHAR) LIKE ?
           OR customer_name LIKE ?
           OR customer_email LIKE ?
           OR status LIKE ?
           OR COALESCE(notes, '') LIKE ?
           OR CAST(pickup_date AS CHAR) LIKE ?
           OR COALESCE(payment_status, '') LIKE ?
        ORDER BY id DESC
        LIMIT 10");
    $stmt->execute([$like, $like, $like, $like, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => 'Order #' . (int) $row['id'] . ' - ' . (string) $row['customer_name'],
            'meta' => (string) $row['customer_email'],
            'detail' => 'Qty: ' . (int) $row['quantity'] . ' | ' . (string) $row['status'] . ' | Payment: ' . (string) ($row['payment_status'] ?: 'Pending'),
            'link' => 'worker_orders.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function customer_search_orders($pdo, $email, $like) {
    if (!$pdo || $email === '') {
        return [];
    }
    $stmt = $pdo->prepare("SELECT id, quantity, pickup_date, pickup_time, status, payment_status, payment_method
        FROM customer_orders
        WHERE customer_email = ?
          AND (
              CAST(id AS CHAR) LIKE ?
              OR status LIKE ?
              OR COALESCE(notes, '') LIKE ?
              OR CAST(pickup_date AS CHAR) LIKE ?
              OR COALESCE(payment_status, '') LIKE ?
              OR COALESCE(payment_method, '') LIKE ?
              OR COALESCE(pickup_time, '') LIKE ?
          )
        ORDER BY id DESC
        LIMIT 12");
    $stmt->execute([$email, $like, $like, $like, $like, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => 'Order #' . (int) $row['id'],
            'meta' => 'Pickup: ' . (string) $row['pickup_date'] . (!empty($row['pickup_time']) ? ' at ' . format_time_ampm((string) $row['pickup_time']) : ''),
            'detail' => 'Qty: ' . (int) $row['quantity'] . ' | ' . (string) $row['status'] . ' | Payment: ' . (string) ($row['payment_status'] ?: 'Pending'),
            'link' => 'customer_orders.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function customer_search_flocks($pdo, $like) {
    if (!$pdo) {
        return [];
    }

    $flocks = fetch_live_flocks($pdo);
    $items = [];
    foreach ($flocks as $flock) {
        $haystack = strtolower(
            implode(' ', [
                (string) ($flock['batch_id'] ?? ''),
                (string) ($flock['breed'] ?? ''),
                (string) ($flock['house'] ?? ''),
                (string) ($flock['status'] ?? ''),
                (string) ($flock['age_days'] ?? ''),
                (string) ($flock['available_count'] ?? ''),
                (string) ($flock['notes'] ?? ''),
            ])
        );
        $needle = strtolower(trim($like, '%'));
        if ($needle === '' || strpos($haystack, $needle) !== false) {
            $items[] = [
                'title' => (string) ($flock['batch_id'] ?? ''),
                'meta' => (string) ($flock['breed'] ?? ''),
                'detail' => 'House ' . (string) ($flock['house'] ?? '') . ' | ' . (string) ($flock['status'] ?? ''),
                'link' => 'customer_available.php',
            ];
        }
    }
    return array_slice($items, 0, 12);
}

function customer_search_notifications($pdo, $email, $like) {
    if (!$pdo || $email === '') {
        return [];
    }
    $stmt = $pdo->prepare("SELECT title, message, created_at, type
        FROM order_alerts
        WHERE customer_email = ?
          AND (title LIKE ? OR message LIKE ? OR type LIKE ?)
        ORDER BY id DESC
        LIMIT 12");
    $stmt->execute([$email, $like, $like, $like]);
    return array_map(static function ($row) {
        return [
            'title' => (string) $row['title'],
            'meta' => (string) $row['created_at'],
            'detail' => (string) $row['message'],
            'link' => 'customer_notifications.php',
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/search.view.php';
include __DIR__ . '/../templates/footer.php';
