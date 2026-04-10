<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_worker_capability('submit_reports');

$page_title = 'Send Report';
$active_page = 'worker_report';

$errors = [];
$success = null;

$reportDate = date('Y-m-d');
$shiftLabel = 'Day';
$healthSummary = '';
$environmentSummary = '';
$waterSummary = '';
$flockSummary = '';
$issues = '';
$actionsTaken = '';

$pdo = db_connection();
if ($pdo) {
    ensure_worker_reports_table($pdo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        $errors[] = 'Invalid request token.';
    } else {
        $reportDate = trim((string) ($_POST['report_date'] ?? ''));
        $shiftLabel = trim((string) ($_POST['shift_label'] ?? 'Day'));
        $healthSummary = trim((string) ($_POST['health_summary'] ?? ''));
        $environmentSummary = trim((string) ($_POST['environment_summary'] ?? ''));
        $waterSummary = trim((string) ($_POST['water_summary'] ?? ''));
        $flockSummary = trim((string) ($_POST['flock_summary'] ?? ''));
        $issues = trim((string) ($_POST['issues'] ?? ''));
        $actionsTaken = trim((string) ($_POST['actions_taken'] ?? ''));

        if ($healthSummary === '' || $environmentSummary === '' || $waterSummary === '' || $flockSummary === '' || $reportDate === '') {
            $errors[] = 'Report date and all operational summary fields are required.';
        }

        if (empty($errors)) {
            if (!$pdo) {
                $errors[] = 'Database connection unavailable.';
            } else {
                $worker = current_user();
                $workerEmail = (string) ($worker['email'] ?? '');

                $stmt = $pdo->prepare(
                    'INSERT INTO worker_reports (worker_email, report_date, shift_label, health_summary, environment_summary, water_summary, flock_summary, issues, actions_taken)
                     VALUES (:worker_email, :report_date, :shift_label, :health_summary, :environment_summary, :water_summary, :flock_summary, :issues, :actions_taken)'
                );

                $saved = $stmt->execute([
                    'worker_email' => $workerEmail,
                    'report_date' => $reportDate,
                    'shift_label' => $shiftLabel === '' ? null : $shiftLabel,
                    'health_summary' => $healthSummary,
                    'environment_summary' => $environmentSummary,
                    'water_summary' => $waterSummary,
                    'flock_summary' => $flockSummary,
                    'issues' => $issues === '' ? null : $issues,
                    'actions_taken' => $actionsTaken === '' ? null : $actionsTaken,
                ]);

                if ($saved) {
                    $success = 'Daily/shift report sent to admin successfully.';
                    $healthSummary = '';
                    $environmentSummary = '';
                    $waterSummary = '';
                    $flockSummary = '';
                    $issues = '';
                    $actionsTaken = '';
                } else {
                    $errors[] = 'Unable to save report.';
                }
            }
        }
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/worker_report.view.php';
include __DIR__ . '/../templates/footer.php';

