<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/db.php';

require_login();
require_role('admin');

$page_title = 'User Management';
$active_page = 'admin_users';

$workerRoleOptions = worker_role_options();

$pdo = db_connection();
$workers = [];
$customers = [];
$stats = [
    'workers_active' => 0,
    'workers_total' => 0,
    'customers_total' => 0,
];

if (!$pdo) {
    set_flash('danger', 'Database unavailable.');
    redirect_to('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('admin_users.php');
    }

    $actionType = (string) ($_POST['action_type'] ?? '');

    if ($actionType === 'create_worker') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $workerRole = trim((string) ($_POST['worker_role'] ?? 'General Worker'));

        if (!in_array($workerRole, $workerRoleOptions, true)) {
            $workerRole = 'General Worker';
        }

        if ($name === '' || strlen($name) < 2) {
            set_flash('danger', 'Worker name is required.');
            redirect_to('admin_users.php');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Please enter a valid worker email.');
            redirect_to('admin_users.php');
        }

        if (strlen($password) < 8) {
            set_flash('danger', 'Worker password must be at least 8 characters.');
            redirect_to('admin_users.php');
        }

        $existsStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $existsStmt->execute([$email]);
        if ($existsStmt->fetch()) {
            set_flash('warning', 'A user with that email already exists.');
            redirect_to('admin_users.php');
        }

        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, worker_role, is_active) VALUES (?, ?, ?, ?, ?, 1)');
        $saved = $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'worker', $workerRole]);

        if ($saved) {
            create_worker_alert(
                $pdo,
                $email,
                'Worker Account Created',
                'Your worker account was created by admin. Assigned role: ' . $workerRole . '.',
                'info'
            );
        }

        set_flash($saved ? 'success' : 'danger', $saved ? 'Worker account created.' : 'Could not create worker account.');
        redirect_to('admin_users.php');
    }

    $targetId = (int) ($_POST['user_id'] ?? 0);
    if ($targetId <= 0) {
        set_flash('danger', 'Invalid user target.');
        redirect_to('admin_users.php');
    }

    $targetStmt = $pdo->prepare('SELECT id, role, email, is_active, name, COALESCE(worker_role, "General Worker") AS worker_role FROM users WHERE id = ? LIMIT 1');
    $targetStmt->execute([$targetId]);
    $target = $targetStmt->fetch(PDO::FETCH_ASSOC);

    if (!$target) {
        set_flash('danger', 'User not found.');
        redirect_to('admin_users.php');
    }

    $targetRole = (string) ($target['role'] ?? '');
    $targetEmail = strtolower((string) ($target['email'] ?? ''));

    if ($targetRole !== 'worker') {
        set_flash('warning', 'This action applies to worker accounts only.');
        redirect_to('admin_users.php');
    }

    if ($actionType === 'deactivate_worker') {
        $saved = $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$targetId]);
        if ($saved) {
            create_worker_alert(
                $pdo,
                $targetEmail,
                'Role Demotion',
                'Your worker access level was demoted by admin. Contact admin for details.',
                'warning'
            );
        }
        set_flash($saved ? 'success' : 'danger', $saved ? 'Worker demoted (deactivated).' : 'Unable to demote worker.');
        redirect_to('admin_users.php');
    }

    if ($actionType === 'activate_worker') {
        $saved = $pdo->prepare('UPDATE users SET is_active = 1 WHERE id = ?')->execute([$targetId]);
        if ($saved) {
            create_worker_alert(
                $pdo,
                $targetEmail,
                'Access Restored',
                'Your worker account was restored by admin. You can log in again.',
                'info'
            );
        }
        set_flash($saved ? 'success' : 'danger', $saved ? 'Worker re-activated.' : 'Unable to activate worker.');
        redirect_to('admin_users.php');
    }

    if ($actionType === 'delete_worker') {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE customer_orders SET assigned_worker_email = NULL WHERE assigned_worker_email = ?')->execute([$targetEmail]);
            $pdo->prepare('UPDATE customer_orders SET collected_by_worker_email = NULL WHERE collected_by_worker_email = ?')->execute([$targetEmail]);
            $pdo->prepare('DELETE FROM worker_alerts WHERE worker_email = ?')->execute([$targetEmail]);
            $pdo->prepare('DELETE FROM worker_ops_logs WHERE worker_email = ?')->execute([$targetEmail]);
            $pdo->prepare('DELETE FROM worker_reports WHERE worker_email = ?')->execute([$targetEmail]);
            $pdo->prepare('DELETE FROM worker_info_requests WHERE requester_email = ? OR target_worker_email = ?')->execute([$targetEmail, $targetEmail]);
            $pdo->prepare('DELETE FROM worker_specialty_updates WHERE worker_email = ?')->execute([$targetEmail]);
            $pdo->prepare('DELETE FROM worker_payroll WHERE worker_email = ?')->execute([$targetEmail]);
            $saved = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'worker'")->execute([$targetId]);
            if ($saved) {
                $pdo->commit();
                set_flash('success', 'Worker account deleted permanently.');
            } else {
                $pdo->rollBack();
                set_flash('danger', 'Unable to delete worker account.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Unable to delete worker account.');
        }
        redirect_to('admin_users.php');
    }

    if ($actionType === 'assign_worker_role') {
        $newRole = trim((string) ($_POST['worker_role'] ?? 'General Worker'));
        if (!in_array($newRole, $workerRoleOptions, true)) {
            set_flash('danger', 'Invalid worker role selection.');
            redirect_to('admin_users.php');
        }

        $oldRole = (string) ($target['worker_role'] ?? 'General Worker');
        $saved = $pdo->prepare('UPDATE users SET worker_role = ? WHERE id = ?')->execute([$newRole, $targetId]);

        if ($saved) {
            $title = 'Role Update';
            $msg = 'Your worker role was updated by admin to: ' . $newRole . '.';
            if (strcasecmp($oldRole, $newRole) !== 0) {
                if ($newRole === 'Reporting and Compliance Officer' || $newRole === 'Flock Supervisor') {
                    $title = 'Role Promotion';
                }
                if ($oldRole === 'Flock Supervisor' && $newRole === 'General Worker') {
                    $title = 'Role Demotion';
                }
                $msg .= ' Previous role: ' . $oldRole . '.';
            }

            create_worker_alert($pdo, $targetEmail, $title, $msg, 'info');
        }

        set_flash($saved ? 'success' : 'danger', $saved ? 'Worker role updated and notification sent.' : 'Unable to update worker role.');
        redirect_to('admin_users.php');
    }

    set_flash('warning', 'Unknown action.');
    redirect_to('admin_users.php');
}

$workersStmt = $pdo->query("SELECT id, name, email, role, COALESCE(worker_role, 'General Worker') AS worker_role, is_active, created_at FROM users WHERE role = 'worker' ORDER BY id DESC");
$workers = $workersStmt ? $workersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

$customersStmt = $pdo->query("SELECT id, name, email, is_active, created_at FROM users WHERE role = 'customer' ORDER BY id DESC");
$customers = $customersStmt ? $customersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

$statsStmt = $pdo->query("SELECT
    SUM(CASE WHEN role = 'worker' AND is_active = 1 THEN 1 ELSE 0 END) AS workers_active,
    SUM(CASE WHEN role = 'worker' THEN 1 ELSE 0 END) AS workers_total,
    SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) AS customers_total
FROM users");
if ($statsStmt) {
    $row = $statsStmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $stats['workers_active'] = (int) ($row['workers_active'] ?? 0);
        $stats['workers_total'] = (int) ($row['workers_total'] ?? 0);
        $stats['customers_total'] = (int) ($row['customers_total'] ?? 0);
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/admin_users.view.php';
include __DIR__ . '/../templates/footer.php';
