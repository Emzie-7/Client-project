<?php
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/data.php';

require_login();
require_role('admin');

$page_title = 'Settings';
$active_page = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db_connection();
    if (!$pdo) {
        set_flash('warning', 'Database connection unavailable. Settings were not saved.');
        redirect_to('settings.php');
    }

    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token.');
        redirect_to('settings.php');
    }

    $farmName = trim((string) ($_POST['farm_name'] ?? ''));
    $location = trim((string) ($_POST['location'] ?? ''));
    $timezone = normalize_timezone_identifier((string) ($_POST['timezone'] ?? 'Africa/Lagos'));
    $smsCritical = isset($_POST['sms_critical']) ? 1 : 0;
    $emailDaily = isset($_POST['email_daily']) ? 1 : 0;
    $pushWarning = isset($_POST['push_warning']) ? 1 : 0;
    $customerMaintenanceMode = isset($_POST['customer_maintenance_mode']) ? 1 : 0;
    $customerMaintenanceTitle = trim((string) ($_POST['customer_maintenance_title'] ?? 'Scheduled Maintenance'));
    $customerMaintenanceMessage = trim((string) ($_POST['customer_maintenance_message'] ?? ''));
    $customerMaintenanceStartAt = trim((string) ($_POST['customer_maintenance_start_at'] ?? ''));
    $customerMaintenanceEndAt = trim((string) ($_POST['customer_maintenance_end_at'] ?? ''));
    $customerMaintenanceNotifyCustomers = isset($_POST['customer_maintenance_notify_customers']) ? 1 : 0;

    if ($farmName === '' || $location === '') {
        set_flash('danger', 'Farm name and location are required.');
        redirect_to('settings.php');
    }

    if ($customerMaintenanceMode === 1 && $customerMaintenanceTitle === '') {
        set_flash('danger', 'Maintenance title is required when customer maintenance mode is enabled.');
        redirect_to('settings.php');
    }

    $startAtDb = null;
    $endAtDb = null;
    if ($customerMaintenanceStartAt !== '') {
        $startTs = strtotime($customerMaintenanceStartAt);
        if ($startTs === false) {
            set_flash('danger', 'Invalid customer maintenance start date.');
            redirect_to('settings.php');
        }
        $startAtDb = date('Y-m-d H:i:s', $startTs);
    }

    if ($customerMaintenanceEndAt !== '') {
        $endTs = strtotime($customerMaintenanceEndAt);
        if ($endTs === false) {
            set_flash('danger', 'Invalid customer maintenance end date.');
            redirect_to('settings.php');
        }
        $endAtDb = date('Y-m-d H:i:s', $endTs);
    }

    if ($startAtDb !== null && $endAtDb !== null && strtotime($endAtDb) <= strtotime($startAtDb)) {
        set_flash('danger', 'Customer maintenance end time must be after the start time.');
        redirect_to('settings.php');
    }

    $previousSettingsStmt = $pdo->query('SELECT customer_maintenance_start_at, customer_maintenance_notify_customers, customer_maintenance_notice_sent_at FROM farm_settings WHERE id = 1 LIMIT 1');
    $previousSettings = $previousSettingsStmt ? $previousSettingsStmt->fetch(PDO::FETCH_ASSOC) : null;
    $resetNoticeSent = false;
    if ($customerMaintenanceNotifyCustomers === 1) {
        $previousStart = trim((string) ($previousSettings['customer_maintenance_start_at'] ?? ''));
        $previousNotify = (int) ($previousSettings['customer_maintenance_notify_customers'] ?? 0) === 1;
        if (!$previousNotify || $previousStart !== ($startAtDb ?? '')) {
            $resetNoticeSent = true;
        }
    }

    execute_stmt(
        $pdo,
        'INSERT INTO farm_settings (id, farm_name, location, timezone, sms_critical, email_daily, push_warning, customer_maintenance_mode, customer_maintenance_title, customer_maintenance_message, customer_maintenance_start_at, customer_maintenance_end_at, customer_maintenance_notify_customers, customer_maintenance_notice_sent_at)
         VALUES (1, :farm_name, :location, :timezone, :sms_critical, :email_daily, :push_warning, :customer_maintenance_mode, :customer_maintenance_title, :customer_maintenance_message, :customer_maintenance_start_at, :customer_maintenance_end_at, :customer_maintenance_notify_customers, :customer_maintenance_notice_sent_at)
         ON DUPLICATE KEY UPDATE
         farm_name = VALUES(farm_name),
         location = VALUES(location),
         timezone = VALUES(timezone),
         sms_critical = VALUES(sms_critical),
         email_daily = VALUES(email_daily),
         push_warning = VALUES(push_warning),
         customer_maintenance_mode = VALUES(customer_maintenance_mode),
         customer_maintenance_title = VALUES(customer_maintenance_title),
         customer_maintenance_message = VALUES(customer_maintenance_message),
         customer_maintenance_start_at = VALUES(customer_maintenance_start_at),
         customer_maintenance_end_at = VALUES(customer_maintenance_end_at),
         customer_maintenance_notify_customers = VALUES(customer_maintenance_notify_customers),
         customer_maintenance_notice_sent_at = VALUES(customer_maintenance_notice_sent_at)',
        [
            'farm_name' => $farmName,
            'location' => $location,
            'timezone' => $timezone,
            'sms_critical' => $smsCritical,
            'email_daily' => $emailDaily,
            'push_warning' => $pushWarning,
            'customer_maintenance_mode' => $customerMaintenanceMode,
            'customer_maintenance_title' => $customerMaintenanceTitle !== '' ? $customerMaintenanceTitle : 'Scheduled Maintenance',
            'customer_maintenance_message' => $customerMaintenanceMessage !== '' ? $customerMaintenanceMessage : 'The customer portal is temporarily unavailable while maintenance is in progress. Please check back shortly.',
            'customer_maintenance_start_at' => $startAtDb,
            'customer_maintenance_end_at' => $endAtDb,
            'customer_maintenance_notify_customers' => $customerMaintenanceNotifyCustomers,
            'customer_maintenance_notice_sent_at' => $resetNoticeSent ? null : ($previousSettings['customer_maintenance_notice_sent_at'] ?? null),
        ]
    );

    set_flash('success', 'System settings saved to database.');
    redirect_to('settings.php');
}

$data = app_data();
$settings = $data['farm_settings'];
$settings['customer_maintenance_mode'] = 0;
$settings['customer_maintenance_title'] = 'Scheduled Maintenance';
$settings['customer_maintenance_message'] = 'The customer portal is temporarily unavailable while maintenance is in progress. Please check back shortly.';
$settings['customer_maintenance_start_at'] = '';
$settings['customer_maintenance_end_at'] = '';
$settings['customer_maintenance_notify_customers'] = 0;
$settings['customer_maintenance_notice_sent_at'] = null;
$timezoneOptions = all_timezone_identifiers();

$pdo = db_connection();
if ($pdo) {
    ensure_farm_settings_table($pdo);
    $stmt = $pdo->query('SELECT farm_name, location, timezone, sms_critical, email_daily, push_warning, customer_maintenance_mode, customer_maintenance_title, customer_maintenance_message, customer_maintenance_start_at, customer_maintenance_end_at, customer_maintenance_notify_customers, customer_maintenance_notice_sent_at FROM farm_settings WHERE id = 1 LIMIT 1');
    $savedSettings = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    if ($savedSettings) {
        $settings = array_merge($settings, $savedSettings);
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
require_once __DIR__ . '/../views/settings.view.php';
include __DIR__ . '/../templates/footer.php';

