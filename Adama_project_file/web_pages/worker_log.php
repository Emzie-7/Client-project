<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_worker_capability('log_operations');

$page_title = 'Operations Log';
$active_page = 'worker_log';

$success = null;
$errors = [];
$logs = [];
$workerRole = (string) (current_worker_role() ?? 'General Worker');
$allowedCategories = worker_allowed_log_categories($workerRole);

$pdo = db_connection();
if ($pdo) {
    ensure_worker_ops_logs_table($pdo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        $errors[] = 'Invalid request token.';
    } else {
        $category = trim((string) ($_POST['category'] ?? ''));
        $readingValue = trim((string) ($_POST['reading_value'] ?? ''));
        $unit = trim((string) ($_POST['unit'] ?? ''));
        $summary = trim((string) ($_POST['summary'] ?? ''));

        if (!in_array($category, $allowedCategories, true) || $summary === '') {
            $errors[] = 'Category and summary are required and must match your assigned role.';
        } else {
            $worker = current_user();
            $workerEmail = (string) ($worker['email'] ?? '');

            $saved = $pdo->prepare('INSERT INTO worker_ops_logs (worker_email, category, reading_value, unit, summary) VALUES (?, ?, ?, ?, ?)')->execute([
                $workerEmail,
                $category,
                $readingValue === '' ? null : $readingValue,
                $unit === '' ? null : $unit,
                $summary,
            ]);

            if ($saved) {
                $success = 'Operational log saved.';
            } else {
                $errors[] = 'Unable to save log.';
            }
        }
    }
}

if ($pdo) {
    $worker = current_user();
    $workerEmail = (string) ($worker['email'] ?? '');
    $stmt = $pdo->prepare('SELECT * FROM worker_ops_logs WHERE worker_email = ? ORDER BY id DESC LIMIT 20');
    $stmt->execute([$workerEmail]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_log.view.php';
include __DIR__ . '/../templates/footer.php';
