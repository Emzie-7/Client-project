<?php
require_once __DIR__ . '/config.php';

$appRoot = dirname(__DIR__);
$tmpPath = $appRoot . '/tmp';
$logPath = $tmpPath . '/logs';

if (!is_dir($tmpPath)) {
    mkdir($tmpPath, 0777, true);
}
if (!is_dir($logPath)) {
    mkdir($logPath, 0777, true);
}

$debugEnabled = filter_var(getenv('APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debugEnabled ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $logPath . '/php-errors.log');

function is_https_request() {
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }

    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        if (is_https_request()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', is_https_request() ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('VIPFARMSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_save_path($tmpPath);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function app_log($level, $message, array $context = []) {
    global $logPath;

    $entry = [
        'time' => date('c'),
        'level' => strtoupper((string) $level),
        'message' => (string) $message,
        'context' => $context,
    ];

    error_log(json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, 3, $logPath . '/app.log');
}

if (!function_exists('http_response_code')) {
    function http_response_code($code = null) {
        if ($code !== null) {
            header('X-PHP-Response-Code: ' . (int) $code, true, (int) $code);
        }
        return $code;
    }
}

set_exception_handler(static function ($throwable) use ($debugEnabled, $appRoot) {
    app_log('error', 'Uncaught exception', [
        'type' => get_class($throwable),
        'message' => $throwable->getMessage(),
        'file' => $throwable->getFile(),
        'line' => $throwable->getLine(),
    ]);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $throwable->getMessage() . PHP_EOL);
        return;
    }

    if (!headers_sent()) {
        http_response_code(500);
    }

    if ($debugEnabled) {
        echo '<pre>' . htmlspecialchars((string) $throwable) . '</pre>';
    } else {
        echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
    }
});

register_shutdown_function(static function () {
    $error = error_get_last();
    if (!$error || !in_array((int) $error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }

    app_log('critical', 'Fatal error', [
        'message' => (string) ($error['message'] ?? ''),
        'file' => (string) ($error['file'] ?? ''),
        'line' => (int) ($error['line'] ?? 0),
    ]);
});

function allowed_roles() {
    return ['admin', 'worker', 'customer'];
}

function internal_roles() {
    return ['admin', 'worker'];
}

function allowed_signup_roles() {
    return ['customer'];
}

function is_valid_role($role) {
    return in_array($role, allowed_roles(), true);
}

function portal_definitions() {
    return [
        'customer' => [
            'roles' => ['customer'],
            'login_path' => '../auth/customer_login.php',
        ],
        'internal' => [
            'roles' => internal_roles(),
            'login_path' => '../auth/system_login.php',
        ],
    ];
}

function is_valid_portal($portal) {
    return array_key_exists((string) $portal, portal_definitions());
}

function portal_for_role($role) {
    $role = (string) $role;
    if ($role === 'customer') {
        return 'customer';
    }

    if (in_array($role, internal_roles(), true)) {
        return 'internal';
    }

    return 'customer';
}

function portal_roles($portal) {
    $portal = (string) $portal;
    $definitions = portal_definitions();
    return $definitions[$portal]['roles'] ?? [];
}

function portal_login_path($portal) {
    $portal = (string) $portal;
    $definitions = portal_definitions();
    return $definitions[$portal]['login_path'] ?? $definitions['customer']['login_path'];
}

function login_path_for_role($role) {
    return portal_login_path(portal_for_role($role));
}

function app_customer_hosts() {
    $configured = trim((string) (getenv('APP_CUSTOMER_HOSTS') ?: ''));
    if ($configured === '') {
        $configured = 'vipfarm.com,www.vipfarm.com,vipfarm.test,localhost';
    }

    $hosts = array_filter(array_map(static function ($host) {
        return strtolower(trim((string) $host));
    }, explode(',', $configured)));

    return array_values(array_unique($hosts));
}

function app_internal_hosts() {
    $configured = trim((string) (getenv('APP_INTERNAL_HOSTS') ?: ''));
    if ($configured === '') {
        $configured = 'system.vipfarm.com,www.system.vipfarm.com,system.vipfarm.test';
    }

    $hosts = array_filter(array_map(static function ($host) {
        return strtolower(trim((string) $host));
    }, explode(',', $configured)));

    return array_values(array_unique($hosts));
}

function portal_from_host() {
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);

    if ($host !== '' && in_array($host, app_internal_hosts(), true)) {
        return 'internal';
    }

    if ($host !== '' && in_array($host, app_customer_hosts(), true)) {
        return 'customer';
    }

    return null;
}

function login_path_for_request() {
    $portal = portal_from_host();
    if ($portal !== null) {
        return portal_login_path($portal);
    }

    return portal_login_path('customer');
}

function redirect_to($path) {
    header("Location: $path");
    exit;
}

function app_root_path() {
    return dirname(__DIR__);
}

function app_timezone() {
    static $timezone = null;
    if ($timezone !== null) {
        return $timezone;
    }

    $default = 'Africa/Lagos';
    $pdo = db_connection();
    if (!$pdo) {
        $timezone = $default;
        return $timezone;
    }

    ensure_farm_settings_table($pdo);
    $stmt = $pdo->query('SELECT timezone FROM farm_settings WHERE id = 1 LIMIT 1');
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    $timezone = normalize_timezone_identifier((string) ($row['timezone'] ?? $default));
    return $timezone;
}

function initialize_app_timezone() {
    date_default_timezone_set(app_timezone());
}

function current_request_ip() {
    $candidates = [
        (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''),
        (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    ];

    foreach ($candidates as $candidate) {
        if ($candidate === '') {
            continue;
        }

        $parts = array_map('trim', explode(',', $candidate));
        foreach ($parts as $part) {
            if (filter_var($part, FILTER_VALIDATE_IP)) {
                return $part;
            }
        }
    }

    return 'unknown';
}

function maintenance_flag_path() {
    return app_root_path() . '/tmp/maintenance.flag';
}

function customer_maintenance_defaults() {
    return [
        'enabled' => false,
        'title' => 'Scheduled Maintenance',
        'message' => 'The customer portal is temporarily unavailable while maintenance is in progress. Please check back shortly.',
        'start_at' => null,
        'end_at' => null,
        'notify_customers' => false,
        'notice_sent_at' => null,
    ];
}

function customer_maintenance_payload() {
    $default = customer_maintenance_defaults();
    $pdo = db_connection();
    if (!$pdo) {
        return $default;
    }

    ensure_farm_settings_table($pdo);
    $stmt = $pdo->query('SELECT customer_maintenance_mode, customer_maintenance_title, customer_maintenance_message, customer_maintenance_start_at, customer_maintenance_end_at, customer_maintenance_notify_customers, customer_maintenance_notice_sent_at FROM farm_settings WHERE id = 1 LIMIT 1');
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    if (!$row) {
        return $default;
    }

    $startAt = trim((string) ($row['customer_maintenance_start_at'] ?? ''));
    $endAt = trim((string) ($row['customer_maintenance_end_at'] ?? ''));
    $enabled = (int) ($row['customer_maintenance_mode'] ?? 0) === 1;

    if ($enabled && $startAt !== '') {
        $now = time();
        $startTs = strtotime($startAt);
        $endTs = $endAt !== '' ? strtotime($endAt) : false;
        if ($startTs !== false) {
            if ($now < $startTs) {
                $enabled = false;
            } elseif ($endTs !== false && $now > $endTs) {
                $enabled = false;
            }
        }
    }

    return [
        'enabled' => $enabled,
        'title' => trim((string) ($row['customer_maintenance_title'] ?? '')) !== '' ? (string) $row['customer_maintenance_title'] : $default['title'],
        'message' => trim((string) ($row['customer_maintenance_message'] ?? '')) !== '' ? (string) $row['customer_maintenance_message'] : $default['message'],
        'start_at' => $startAt !== '' ? $startAt : null,
        'end_at' => $endAt !== '' ? $endAt : null,
        'notify_customers' => (int) ($row['customer_maintenance_notify_customers'] ?? 0) === 1,
        'notice_sent_at' => trim((string) ($row['customer_maintenance_notice_sent_at'] ?? '')) !== '' ? (string) $row['customer_maintenance_notice_sent_at'] : null,
    ];
}

function app_mail_from_address() {
    $from = trim((string) (getenv('MAIL_FROM') ?: ''));
    return $from !== '' ? $from : 'no-reply@vipfarm.local';
}

function smtp_config() {
    return [
        'host' => trim((string) (getenv('SMTP_HOST') ?: '')),
        'port' => (int) (getenv('SMTP_PORT') ?: 587),
        'username' => trim((string) (getenv('SMTP_USERNAME') ?: '')),
        'password' => (string) (getenv('SMTP_PASSWORD') ?: ''),
        'encryption' => strtolower(trim((string) (getenv('SMTP_ENCRYPTION') ?: 'tls'))),
        'timeout' => (int) (getenv('SMTP_TIMEOUT') ?: 15),
    ];
}

function smtp_expect($socket, array $allowedCodes) {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }

    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $allowedCodes, true)) {
        throw new RuntimeException('SMTP unexpected response: ' . trim($response));
    }

    return $response;
}

function smtp_command($socket, $command, array $allowedCodes) {
    fwrite($socket, $command . "\r\n");
    return smtp_expect($socket, $allowedCodes);
}

function smtp_send_mail($to, $subject, $message) {
    $config = smtp_config();
    if ($config['host'] === '') {
        return false;
    }

    $scheme = $config['encryption'] === 'ssl' ? 'ssl://' : '';
    $socket = @stream_socket_client(
        $scheme . $config['host'] . ':' . $config['port'],
        $errno,
        $errstr,
        max(5, $config['timeout'])
    );

    if (!$socket) {
        throw new RuntimeException('SMTP connection failed: ' . $errstr . ' (' . $errno . ')');
    }

    stream_set_timeout($socket, max(5, $config['timeout']));
    smtp_expect($socket, [220]);
    smtp_command($socket, 'EHLO vipfarm.local', [250]);

    if ($config['encryption'] === 'tls') {
        smtp_command($socket, 'STARTTLS', [220]);
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('SMTP TLS negotiation failed.');
        }
        smtp_command($socket, 'EHLO vipfarm.local', [250]);
    }

    if ($config['username'] !== '') {
        smtp_command($socket, 'AUTH LOGIN', [334]);
        smtp_command($socket, base64_encode($config['username']), [334]);
        smtp_command($socket, base64_encode($config['password']), [235]);
    }

    $from = app_mail_from_address();
    smtp_command($socket, 'MAIL FROM:<' . $from . '>', [250]);
    smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtp_command($socket, 'DATA', [354]);

    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'From: VIP FARM <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ];
    $bodyLines = preg_split("/\\r\\n|\\r|\\n/", $message) ?: [''];
    $escapedLines = array_map(static function ($line) {
        $line = (string) $line;
        return str_starts_with($line, '.') ? '.' . $line : $line;
    }, $bodyLines);
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $escapedLines) . "\r\n.";
    fwrite($socket, $payload . "\r\n");
    smtp_expect($socket, [250]);
    smtp_command($socket, 'QUIT', [221]);
    fclose($socket);
    return true;
}

function send_app_email($to, $subject, $message) {
    $to = trim((string) $to);
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $subject = trim((string) $subject);
    $message = trim((string) $message);

    try {
        $sent = smtp_send_mail($to, $subject, $message);
        if ($sent) {
            return true;
        }
    } catch (Throwable $e) {
        app_log('warning', 'SMTP send failed', ['to' => $to, 'subject' => $subject, 'error' => $e->getMessage()]);
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: VIP FARM <' . app_mail_from_address() . '>',
    ];
    $sent = @mail($to, $subject, $message, implode("\r\n", $headers));
    if (!$sent) {
        app_log('warning', 'Mail send failed', ['to' => $to, 'subject' => $subject]);
    }

    return $sent;
}

function process_customer_maintenance_notifications() {
    if (PHP_SAPI === 'cli') {
        return;
    }

    $pdo = db_connection();
    if (!$pdo) {
        return;
    }

    ensure_farm_settings_table($pdo);
    ensure_customer_maintenance_notice_table($pdo);

    $payload = customer_maintenance_payload();
    if (empty($payload['notify_customers']) || empty($payload['start_at'])) {
        return;
    }

    $startTs = strtotime((string) $payload['start_at']);
    if ($startTs === false) {
        return;
    }

    $notifyAt = strtotime('-3 days', $startTs);
    if ($notifyAt === false || time() < $notifyAt) {
        return;
    }

    $subject = (string) $payload['title'];
    $startLabel = date('F j, Y g:i A', $startTs);
    $durationText = 'until further notice';
    if (!empty($payload['end_at'])) {
        $endTs = strtotime((string) $payload['end_at']);
        if ($endTs !== false && $endTs > $startTs) {
            $durationText = 'until ' . date('F j, Y g:i A', $endTs);
        }
    }

    $body = trim((string) $payload['message'])
        . "\n\nScheduled start: " . $startLabel
        . "\nExpected duration: " . $durationText
        . "\n\nThank you for your patience.\nVIP FARM";

    $stmt = $pdo->query("SELECT email FROM users WHERE role = 'customer' AND is_active = 1 ORDER BY email ASC");
    $customers = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    if (empty($customers)) {
        $pdo->prepare('UPDATE farm_settings SET customer_maintenance_notice_sent_at = NOW() WHERE id = 1')->execute();
        return;
    }

    $checkStmt = $pdo->prepare('SELECT id FROM customer_maintenance_notices WHERE customer_email = ? AND maintenance_start_at = ? LIMIT 1');
    $insertStmt = $pdo->prepare('INSERT IGNORE INTO customer_maintenance_notices (customer_email, maintenance_start_at) VALUES (?, ?)');

    $allSent = true;
    foreach ($customers as $email) {
        $email = (string) $email;
        $checkStmt->execute([$email, date('Y-m-d H:i:s', $startTs)]);
        if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
            continue;
        }

        if (send_app_email($email, $subject, $body)) {
            $insertStmt->execute([$email, date('Y-m-d H:i:s', $startTs)]);
        } else {
            $allSent = false;
        }
    }

    if ($allSent) {
        $pdo->prepare('UPDATE farm_settings SET customer_maintenance_notice_sent_at = NOW() WHERE id = 1')->execute();
    }
}

function maintenance_payload() {
    $default = [
        'enabled' => false,
        'title' => 'Scheduled Maintenance',
        'message' => 'The system is temporarily unavailable while maintenance is in progress. Please check back shortly.',
    ];

    $flagPath = maintenance_flag_path();
    if (!is_file($flagPath)) {
        return $default;
    }

    $raw = trim((string) @file_get_contents($flagPath));
    if ($raw === '') {
        $default['enabled'] = true;
        return $default;
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return array_merge($default, $decoded, ['enabled' => true]);
    }

    $default['enabled'] = true;
    $default['message'] = $raw;
    return $default;
}

function maintenance_bypass_allowed() {
    $bypassKey = trim((string) (getenv('MAINTENANCE_BYPASS_KEY') ?: ''));
    $provided = trim((string) ($_GET['maintenance_bypass'] ?? ''));

    if ($bypassKey !== '' && hash_equals($bypassKey, $provided)) {
        $_SESSION['maintenance_bypass'] = true;
    }

    return !empty($_SESSION['maintenance_bypass']);
}

function maintenance_bypass_active() {
    return current_user_role() === 'admin' || maintenance_bypass_allowed();
}

function is_maintenance_mode() {
    $envEnabled = filter_var(getenv('APP_MAINTENANCE') ?: '0', FILTER_VALIDATE_BOOLEAN);
    return $envEnabled || maintenance_payload()['enabled'] === true;
}

function is_customer_maintenance_request() {
    $currentScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $basename = basename($currentScript);

    if ($basename === 'customer_login.php' || $basename === 'signup.php') {
        return true;
    }

    if ($basename !== 'logout.php' && current_user_role() === 'customer') {
        return true;
    }

    return str_starts_with($basename, 'customer_');
}

function is_customer_maintenance_mode() {
    return customer_maintenance_payload()['enabled'] === true;
}

function enforce_customer_maintenance_mode() {
    if (PHP_SAPI === 'cli' || !is_customer_maintenance_request() || !is_customer_maintenance_mode() || maintenance_bypass_active()) {
        return;
    }

    $currentScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if ($currentScript !== '' && basename($currentScript) === 'maintenance.php') {
        return;
    }

    http_response_code(503);
    header('Retry-After: 900');
    $maintenance = customer_maintenance_payload();
    require app_root_path() . '/maintenance.php';
    exit;
}

function role_landing_page($role) {
    $routes = [
        'admin' => '../web_pages/dashboard.php',
        'worker' => '../web_pages/worker.php',
        'customer' => '../web_pages/customer.php',
    ];

    return $routes[$role] ?? '../web_pages/dashboard.php';
}

function db_user_by_email($email) {
    $email = strtolower(trim((string) $email));
    $pdo = db_connection();
    if (!$pdo) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role, COALESCE(worker_role, "General Worker") AS worker_role, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}

function login_user($email, $role) {
    session_regenerate_id(true);
    $_SESSION['user'] = ['email' => $email, 'role' => $role, 'logged_in_at' => time()];
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function current_user_role() {
    return $_SESSION['user']['role'] ?? null;
}

function is_logged_in() {
    return isset($_SESSION['user']);
}

function current_worker_role() {
    if (current_user_role() !== 'worker') {
        return null;
    }

    $email = (string) (current_user()['email'] ?? '');
    $dbUser = db_user_by_email($email);
    return (string) ($dbUser['worker_role'] ?? 'General Worker');
}

function worker_role_options() {
    return [
        'General Worker',
        'Flock Supervisor',
        'Health and Biosecurity Officer',
        'Environment and Water Officer',
        'Inventory and Feed Officer',
        'Earnings Officer',
        'Order Fulfillment Officer',
        'Reporting and Compliance Officer',
    ];
}

function specialty_domain_role_map() {
    return [
        'flocks' => ['Flock Supervisor'],
        'health' => ['Health and Biosecurity Officer'],
        'environment' => ['Environment and Water Officer'],
        'water_metrics' => ['Environment and Water Officer'],
    ];
}

function specialty_roles_for_domain($domain) {
    $map = specialty_domain_role_map();
    return $map[(string) $domain] ?? [];
}

function user_can_review_domain($domain) {
    $domain = (string) $domain;
    if (current_user_role() === 'admin') {
        return true;
    }

    if (current_user_role() !== 'worker') {
        return false;
    }

    return in_array((string) current_worker_role(), specialty_roles_for_domain($domain), true);
}

function user_can_manage_domain($domain) {
    if (current_user_role() !== 'worker') {
        return false;
    }

    return in_array((string) current_worker_role(), specialty_roles_for_domain((string) $domain), true);
}

function require_domain_review_access($domain) {
    require_login();
    if (!user_can_review_domain($domain)) {
        set_flash('danger', 'You do not have access to that section.');
        redirect_to(role_landing_page(current_user_role()));
    }
}

function worker_workspace_label($workerRole) {
    $map = [
        'General Worker' => 'Operations Hub',
        'Flock Supervisor' => 'Flocks Hub',
        'Health and Biosecurity Officer' => 'Health Hub',
        'Environment and Water Officer' => 'Environment Hub',
        'Inventory and Feed Officer' => 'Inventory Hub',
        'Earnings Officer' => 'Earnings Desk',
        'Order Fulfillment Officer' => 'Fulfillment Hub',
        'Reporting and Compliance Officer' => 'Reporting Hub',
    ];

    return $map[$workerRole] ?? 'Operations Hub';
}

function worker_specialty_key($workerRole) {
    $map = [
        'General Worker' => 'general',
        'Flock Supervisor' => 'flocks',
        'Health and Biosecurity Officer' => 'health',
        'Environment and Water Officer' => 'environment_water',
        'Inventory and Feed Officer' => 'inventory_feed',
        'Earnings Officer' => 'earnings',
        'Order Fulfillment Officer' => 'orders',
        'Reporting and Compliance Officer' => 'reporting',
    ];

    return $map[$workerRole] ?? 'general';
}

function worker_role_dependencies($workerRole) {
    $map = [
        'General Worker' => [],
        'Flock Supervisor' => ['Health and Biosecurity Officer', 'Environment and Water Officer', 'Inventory and Feed Officer'],
        'Health and Biosecurity Officer' => ['Flock Supervisor'],
        'Environment and Water Officer' => ['Flock Supervisor', 'Inventory and Feed Officer'],
        'Inventory and Feed Officer' => ['Flock Supervisor', 'Environment and Water Officer'],
        'Earnings Officer' => ['Order Fulfillment Officer'],
        'Order Fulfillment Officer' => ['Flock Supervisor', 'Inventory and Feed Officer'],
        'Reporting and Compliance Officer' => ['Flock Supervisor', 'Health and Biosecurity Officer', 'Environment and Water Officer', 'Inventory and Feed Officer', 'Earnings Officer', 'Order Fulfillment Officer'],
    ];

    return $map[$workerRole] ?? [];
}

function worker_role_requires_linked_input($workerRole) {
    $required = [
        'Order Fulfillment Officer',
        'Reporting and Compliance Officer',
    ];

    return in_array($workerRole, $required, true);
}

function worker_capability_map($workerRole) {
    $general = [
        'view_overview' => true,
        'view_notifications' => true,
        'submit_reports' => true,
        'view_reports' => true,
        'log_operations' => true,
        'manage_orders' => false,
        'manage_payments' => false,
    ];

    $map = [
        'General Worker' => $general,
        'Flock Supervisor' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => true,
            'manage_orders' => false,
            'manage_payments' => false,
        ],
        'Health and Biosecurity Officer' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => true,
            'manage_orders' => false,
            'manage_payments' => false,
        ],
        'Environment and Water Officer' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => true,
            'manage_orders' => false,
            'manage_payments' => false,
        ],
        'Inventory and Feed Officer' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => false,
            'manage_orders' => false,
            'manage_payments' => false,
        ],
        'Earnings Officer' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => false,
            'manage_orders' => false,
            'manage_payments' => true,
        ],
        'Order Fulfillment Officer' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => false,
            'manage_orders' => true,
            'manage_payments' => false,
        ],
        'Reporting and Compliance Officer' => [
            'view_overview' => true,
            'view_notifications' => true,
            'submit_reports' => false,
            'view_reports' => true,
            'log_operations' => false,
            'manage_orders' => false,
            'manage_payments' => false,
        ],
    ];

    return $map[$workerRole] ?? $general;
}

function worker_allowed_log_categories($workerRole) {
    $map = [
        'General Worker' => ['Flock', 'Water', 'Environment', 'Health'],
        'Flock Supervisor' => ['Flock', 'Water', 'Environment', 'Health'],
        'Health and Biosecurity Officer' => ['Health', 'Flock'],
        'Environment and Water Officer' => ['Environment', 'Water'],
        'Inventory and Feed Officer' => ['Flock', 'Water'],
        'Earnings Officer' => [],
        'Order Fulfillment Officer' => [],
        'Reporting and Compliance Officer' => [],
    ];

    return $map[$workerRole] ?? ['Flock', 'Water', 'Environment', 'Health'];
}

function worker_allowed_order_statuses($workerRole) {
    $map = [
        'General Worker' => [],
        'Flock Supervisor' => ['Received', 'Checking', 'Available', 'Not Available', 'Confirmed', 'Ready', 'Collected', 'Completed'],
        'Order Fulfillment Officer' => ['Received', 'Checking', 'Available', 'Not Available', 'Confirmed', 'Ready'],
        'Health and Biosecurity Officer' => [],
        'Environment and Water Officer' => [],
        'Inventory and Feed Officer' => [],
        'Earnings Officer' => [],
        'Reporting and Compliance Officer' => [],
    ];

    return $map[$workerRole] ?? [];
}

function worker_has_capability($capability) {
    if (current_user_role() !== 'worker') {
        return false;
    }
    $workerRole = current_worker_role();
    $caps = worker_capability_map((string) $workerRole);
    return (bool) ($caps[$capability] ?? false);
}

function require_worker_capability($capability) {
    require_role('worker');
    if (!worker_has_capability($capability)) {
        set_flash('warning', 'Your assigned worker role does not allow access to that section.');
        redirect_to('worker.php');
    }
}

function logout_user() {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', !empty($params['secure']), !empty($params['httponly']));
    }
    session_destroy();
}

function require_login($preferredRole = null) {
    $loginPath = $preferredRole !== null ? login_path_for_role($preferredRole) : login_path_for_request();

    if (!isset($_SESSION['user'])) {
        redirect_to($loginPath);
    }

    $email = (string) ($_SESSION['user']['email'] ?? '');
    $dbUser = db_user_by_email($email);

    if (!$dbUser || (int) ($dbUser['is_active'] ?? 0) !== 1) {
        logout_user();
        redirect_to($loginPath);
    }

    $_SESSION['user']['role'] = (string) ($dbUser['role'] ?? 'customer');
}

function require_role($role) {
    require_login($role);
    if (current_user_role() !== $role) {
        set_flash('danger', 'You do not have access to that page.');
        redirect_to(role_landing_page(current_user_role()));
    }
}

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }

    return null;
}

function get_flash() {
    return flash();
}

function csrf_token() {
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $token);
}

function login_rate_limit_identifier($email, $portal, $ipAddress) {
    return hash('sha256', strtolower(trim((string) $portal)) . '|' . strtolower(trim((string) $email)) . '|' . trim((string) $ipAddress));
}

function login_rate_limit_policy() {
    return [
        'max_attempts' => 5,
        'lock_minutes' => 15,
    ];
}

function login_rate_limit_status($email, $portal) {
    $pdo = db_connection();
    if (!$pdo) {
        return ['limited' => false, 'remaining_seconds' => 0];
    }

    $ipAddress = current_request_ip();
    $identifierHash = login_rate_limit_identifier($email, $portal, $ipAddress);
    $stmt = $pdo->prepare('SELECT failure_count, locked_until FROM login_rate_limits WHERE identifier_hash = ? LIMIT 1');
    $stmt->execute([$identifierHash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || empty($row['locked_until'])) {
        return ['limited' => false, 'remaining_seconds' => 0];
    }

    $remaining = strtotime((string) $row['locked_until']) - time();
    if ($remaining <= 0) {
        return ['limited' => false, 'remaining_seconds' => 0];
    }

    return ['limited' => true, 'remaining_seconds' => $remaining];
}

function clear_login_rate_limit($email, $portal) {
    $pdo = db_connection();
    if (!$pdo) {
        return;
    }

    $identifierHash = login_rate_limit_identifier($email, $portal, current_request_ip());
    $stmt = $pdo->prepare('DELETE FROM login_rate_limits WHERE identifier_hash = ?');
    $stmt->execute([$identifierHash]);
}

function record_failed_login_attempt($email, $portal) {
    $pdo = db_connection();
    if (!$pdo) {
        return ['limited' => false, 'remaining_seconds' => 0];
    }

    $policy = login_rate_limit_policy();
    $email = strtolower(trim((string) $email));
    $portal = trim((string) $portal);
    $ipAddress = current_request_ip();
    $identifierHash = login_rate_limit_identifier($email, $portal, $ipAddress);

    $stmt = $pdo->prepare('SELECT id, failure_count, first_failed_at, locked_until FROM login_rate_limits WHERE identifier_hash = ? LIMIT 1');
    $stmt->execute([$identifierHash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $failureCount = (int) ($row['failure_count'] ?? 0) + 1;
        $lockedUntil = null;
        if ($failureCount >= $policy['max_attempts']) {
            $lockedUntil = date('Y-m-d H:i:s', strtotime('+' . (int) $policy['lock_minutes'] . ' minutes'));
        }

        $updateStmt = $pdo->prepare('UPDATE login_rate_limits SET failure_count = ?, last_failed_at = NOW(), locked_until = ?, email = ?, ip_address = ? WHERE id = ?');
        $updateStmt->execute([$failureCount, $lockedUntil, $email, $ipAddress, (int) $row['id']]);
    } else {
        $failureCount = 1;
        $lockedUntil = null;
        $insertStmt = $pdo->prepare('INSERT INTO login_rate_limits (identifier_hash, portal, email, ip_address, failure_count, first_failed_at, last_failed_at, locked_until) VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?)');
        $insertStmt->execute([$identifierHash, $portal, $email, $ipAddress, $failureCount, $lockedUntil]);
    }

    $status = login_rate_limit_status($email, $portal);
    app_log('warning', 'Failed login attempt', [
        'portal' => $portal,
        'email' => $email,
        'ip' => $ipAddress,
        'limited' => $status['limited'],
    ]);
    return $status;
}

function register_user($name, $email, $password, $role, &$error = null) {
    $name = trim((string) $name);
    $email = strtolower(trim((string) $email));
    $password = (string) $password;
    $role = (string) $role;

    if ($name === '' || strlen($name) < 2) {
        $error = 'Please enter your full name.';
        return false;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
        return false;
    }

    if (!in_array($role, allowed_signup_roles(), true)) {
        $error = 'You cannot self-register as this user type.';
        return false;
    }

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
        return false;
    }

    $pdo = db_connection();
    if (!$pdo) {
        $error = 'Database unavailable for registration.';
        return false;
    }

    $exists = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        $error = 'An account with this email already exists.';
        return false;
    }

    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
    $ok = $stmt->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $role,
    ]);

    if (!$ok) {
        $error = 'Unable to create account now. Please try again.';
        return false;
    }

    return true;
}

function login_attempt_for_portal($email, $password, $portal, &$error = null) {
    $email = strtolower(trim((string) $email));
    $password = (string) $password;
    $portal = (string) $portal;

    if (!is_valid_portal($portal)) {
        $error = 'Invalid login portal.';
        return false;
    }

    $rateLimit = login_rate_limit_status($email, $portal);
    if (!empty($rateLimit['limited'])) {
        $minutes = max(1, (int) ceil(((int) $rateLimit['remaining_seconds']) / 60));
        $error = 'Too many failed sign-in attempts. Try again in about ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
        return false;
    }

    $user = db_user_by_email($email);
    if (!$user) {
        record_failed_login_attempt($email, $portal);
        $error = 'Invalid credentials.';
        return false;
    }

    if ((int) ($user['is_active'] ?? 0) !== 1) {
        app_log('warning', 'Blocked inactive account login', [
            'portal' => $portal,
            'email' => $email,
            'ip' => current_request_ip(),
        ]);
        $error = 'This account is inactive.';
        return false;
    }

    $role = (string) ($user['role'] ?? '');
    if (!in_array($role, portal_roles($portal), true)) {
        record_failed_login_attempt($email, $portal);
        $error = 'Invalid credentials.';
        return false;
    }

    if (!password_verify($password, (string) ($user['password_hash'] ?? ''))) {
        $status = record_failed_login_attempt($email, $portal);
        if (!empty($status['limited'])) {
            $minutes = max(1, (int) ceil(((int) $status['remaining_seconds']) / 60));
            $error = 'Too many failed sign-in attempts. Try again in about ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
        } else {
            $error = 'Invalid credentials.';
        }
        return false;
    }

    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo = db_connection();
        if ($pdo) {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
        }
    }

    clear_login_rate_limit($email, $portal);
    app_log('info', 'Successful login', [
        'portal' => $portal,
        'email' => $email,
        'role' => $role,
        'ip' => current_request_ip(),
    ]);
    login_user((string) $user['email'], $role);
    return true;
}

initialize_app_timezone();
enforce_customer_maintenance_mode();
process_customer_maintenance_notifications();
