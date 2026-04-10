<?php
require_once __DIR__ . '/config.php';

function app_tmp_path() {
    $path = __DIR__ . '/../tmp';
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
    return $path;
}

function sensitive_data_key() {
    static $key = null;
    if ($key !== null) {
        return $key;
    }

    $envKey = getenv('DATA_ENCRYPTION_KEY');
    if (is_string($envKey) && trim($envKey) !== '') {
        $normalized = trim($envKey);
        if (strpos($normalized, 'base64:') === 0) {
            $decoded = base64_decode(substr($normalized, 7), true);
            if ($decoded !== false && $decoded !== '') {
                $key = hash('sha256', $decoded, true);
                return $key;
            }
        }

        $key = hash('sha256', $normalized, true);
        return $key;
    }

    $keyFile = app_tmp_path() . '/data_encryption.key';
    if (!is_file($keyFile) || trim((string) @file_get_contents($keyFile)) === '') {
        $generated = 'base64:' . base64_encode(random_bytes(32));
        file_put_contents($keyFile, $generated, LOCK_EX);
    }

    $stored = trim((string) @file_get_contents($keyFile));
    if (strpos($stored, 'base64:') === 0) {
        $decoded = base64_decode(substr($stored, 7), true);
        if ($decoded !== false && $decoded !== '') {
            $key = hash('sha256', $decoded, true);
            return $key;
        }
    }

    $key = hash('sha256', $stored, true);
    return $key;
}

function is_encrypted_sensitive_value($value) {
    return is_string($value) && strpos($value, 'enc:v1:') === 0;
}

function encrypt_sensitive_value($value) {
    if ($value === null) {
        return null;
    }

    $value = (string) $value;
    if ($value === '' || is_encrypted_sensitive_value($value)) {
        return $value;
    }

    $key = sensitive_data_key();
    $iv = random_bytes(16);
    $ciphertext = openssl_encrypt($value, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false) {
        return $value;
    }

    $mac = hash_hmac('sha256', $iv . $ciphertext, $key, true);
    return 'enc:v1:' . base64_encode($iv . $mac . $ciphertext);
}

function decrypt_sensitive_value($value) {
    if ($value === null) {
        return null;
    }

    $value = (string) $value;
    if ($value === '' || !is_encrypted_sensitive_value($value)) {
        return $value;
    }

    $payload = base64_decode(substr($value, 7), true);
    if ($payload === false || strlen($payload) < 49) {
        return '';
    }

    $iv = substr($payload, 0, 16);
    $mac = substr($payload, 16, 32);
    $ciphertext = substr($payload, 48);
    $key = sensitive_data_key();
    $expectedMac = hash_hmac('sha256', $iv . $ciphertext, $key, true);

    if (!hash_equals($expectedMac, $mac)) {
        return '';
    }

    $plaintext = openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $plaintext === false ? '' : $plaintext;
}

function order_sensitive_fields() {
    return [
        'payment_account_name',
        'payment_reference',
        'payment_note',
        'receipt_reference',
        'receipt_note',
    ];
}

function encrypt_order_sensitive_fields(array $row) {
    foreach (order_sensitive_fields() as $field) {
        if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
            $row[$field] = encrypt_sensitive_value($row[$field]);
        }
    }

    return $row;
}

function decrypt_order_sensitive_fields(array $row) {
    foreach (order_sensitive_fields() as $field) {
        if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
            $row[$field] = decrypt_sensitive_value($row[$field]);
        }
    }

    return $row;
}

function decrypt_order_sensitive_rows(array $rows) {
    return array_map('decrypt_order_sensitive_fields', $rows);
}

function db_connection() {
    static $bootstrapped = false;

    $host = getenv('DB_HOST') ?: 'localhost';
    $dbName = getenv('DB_NAME') ?: 'broiler_farm';
    $dbUser = getenv('DB_USER') ?: 'root';
    $dbPass = getenv('DB_PASS');
    if ($dbPass === false) {
        $dbPass = '';
    }

    try {
        $pdo = new PDO(
            "mysql:host={$host};dbname={$dbName};charset=utf8mb4",
            $dbUser,
            $dbPass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if (!$bootstrapped) {
            initialize_app_schema($pdo);
            $bootstrapped = true;
        }
        return $pdo;
    } catch (PDOException $e) {
        return null;
    }
}

function execute_stmt($pdo, $sql, $params = []) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function ensure_users_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin','worker','customer') NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    try { $pdo->exec("ALTER TABLE users ADD COLUMN name VARCHAR(120) NULL AFTER id"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) NULL AFTER email"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN worker_role VARCHAR(80) NULL AFTER role"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN payroll_rate DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER is_active"); } catch (PDOException $e) {}

    try {
        $pdo->exec("UPDATE users SET name = COALESCE(NULLIF(name,''), username, email) WHERE name IS NULL OR name = ''");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("UPDATE users SET password_hash = COALESCE(NULLIF(password_hash,''), password) WHERE password_hash IS NULL OR password_hash = ''");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("UPDATE users SET role = 'worker' WHERE role = 'user'");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role VARCHAR(20) NOT NULL");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN name VARCHAR(120) NOT NULL");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN password_hash VARCHAR(255) NOT NULL");
    } catch (PDOException $e) {}

    try {
        $pdo->exec("UPDATE users SET worker_role = 'General Worker' WHERE role = 'worker' AND (worker_role IS NULL OR worker_role = '')");
    } catch (PDOException $e) {}
}

function ensure_default_admin_if_empty($pdo) {
    ensure_users_table($pdo);
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
    $stmt->execute(['Admin User', 'admin@vipfarm.local', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
}

function ensure_customer_orders_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS customer_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        batch_id VARCHAR(20) NULL,
        customer_name VARCHAR(120) NOT NULL,
        customer_email VARCHAR(120) NOT NULL,
        customer_phone VARCHAR(255) NOT NULL,
        pickup_date DATE NOT NULL,
        pickup_time TIME NOT NULL,
        proposed_pickup_date DATE NULL,
        proposed_pickup_time TIME NULL,
        quantity INT NOT NULL,
        notes TEXT NULL,
        status VARCHAR(40) NOT NULL DEFAULT 'Received',
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
        amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
        payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
        payment_method VARCHAR(40) NULL,
        payment_account_name VARCHAR(255) NULL,
        payment_reference VARCHAR(255) NULL,
        payment_note TEXT NULL,
        payment_submitted_at TIMESTAMP NULL DEFAULT NULL,
        payment_confirmed_by VARCHAR(120) NULL,
        payment_confirmed_at TIMESTAMP NULL DEFAULT NULL,
        receipt_reference VARCHAR(255) NULL,
        receipt_note TEXT NULL,
        fulfillment_report_note TEXT NULL,
        fulfillment_reported_by VARCHAR(120) NULL,
        fulfillment_reported_at TIMESTAMP NULL DEFAULT NULL,
        assigned_worker_email VARCHAR(120) NULL,
        collected_by_worker_email VARCHAR(120) NULL,
        collection_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
        collection_note TEXT NULL,
        collected_at TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    try { $pdo->exec("ALTER TABLE customer_orders MODIFY COLUMN status VARCHAR(40) NOT NULL DEFAULT 'Received'"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN batch_id VARCHAR(20) NULL AFTER id"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders MODIFY COLUMN customer_phone VARCHAR(255) NOT NULL"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN proposed_pickup_date DATE NULL AFTER pickup_time"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN proposed_pickup_time TIME NULL AFTER proposed_pickup_date"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN unit_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER status"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER unit_price"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending' AFTER amount_paid"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_method VARCHAR(40) NULL AFTER payment_status"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_account_name VARCHAR(255) NULL AFTER payment_method"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_reference VARCHAR(255) NULL AFTER payment_account_name"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_note TEXT NULL AFTER payment_reference"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_submitted_at TIMESTAMP NULL DEFAULT NULL AFTER payment_note"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_confirmed_by VARCHAR(120) NULL AFTER payment_submitted_at"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN payment_confirmed_at TIMESTAMP NULL DEFAULT NULL AFTER payment_confirmed_by"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN receipt_reference VARCHAR(255) NULL AFTER payment_confirmed_at"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN receipt_note TEXT NULL AFTER receipt_reference"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN fulfillment_report_note TEXT NULL AFTER receipt_note"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN fulfillment_reported_by VARCHAR(120) NULL AFTER fulfillment_report_note"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN fulfillment_reported_at TIMESTAMP NULL DEFAULT NULL AFTER fulfillment_reported_by"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN assigned_worker_email VARCHAR(120) NULL AFTER payment_status"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN collected_by_worker_email VARCHAR(120) NULL AFTER assigned_worker_email"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN collection_status VARCHAR(30) NOT NULL DEFAULT 'Pending' AFTER collected_by_worker_email"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN collection_note TEXT NULL AFTER collection_status"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders ADD COLUMN collected_at TIMESTAMP NULL DEFAULT NULL AFTER collection_note"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders MODIFY COLUMN payment_account_name VARCHAR(255) NULL"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders MODIFY COLUMN payment_reference VARCHAR(255) NULL"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE customer_orders MODIFY COLUMN receipt_reference VARCHAR(255) NULL"); } catch (PDOException $e) {}
}

function ensure_order_alerts_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS order_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        customer_email VARCHAR(120) NOT NULL,
        title VARCHAR(160) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(20) NOT NULL DEFAULT 'info',
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_customer_email (customer_email),
        INDEX idx_order_id (order_id)
    )";
    $pdo->exec($sql);
}

function ensure_worker_reports_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS worker_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        worker_email VARCHAR(120) NOT NULL,
        report_date DATE NULL,
        shift_label VARCHAR(30) NULL,
        health_summary TEXT NOT NULL,
        environment_summary TEXT NOT NULL,
        water_summary TEXT NOT NULL,
        flock_summary TEXT NOT NULL,
        issues TEXT NULL,
        actions_taken TEXT NULL,
        review_status VARCHAR(30) NOT NULL DEFAULT 'Pending Review',
        admin_note TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed_at TIMESTAMP NULL DEFAULT NULL,
        INDEX idx_worker_email (worker_email)
    )";
    $pdo->exec($sql);
}

function ensure_worker_ops_logs_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS worker_ops_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        worker_email VARCHAR(120) NOT NULL,
        category VARCHAR(30) NOT NULL,
        reading_value VARCHAR(60) NULL,
        unit VARCHAR(30) NULL,
        summary TEXT NOT NULL,
        logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_worker_ops_worker (worker_email),
        INDEX idx_worker_ops_category (category)
    )";
    $pdo->exec($sql);
}

function ensure_worker_alerts_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS worker_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        worker_email VARCHAR(120) NOT NULL,
        title VARCHAR(160) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(20) NOT NULL DEFAULT 'info',
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_worker_alert_email (worker_email),
        INDEX idx_worker_alert_read (is_read)
    )";
    $pdo->exec($sql);
}

function ensure_worker_info_requests_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS worker_info_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        requester_email VARCHAR(120) NOT NULL,
        requester_role VARCHAR(120) NOT NULL,
        target_worker_email VARCHAR(120) NOT NULL,
        target_worker_role VARCHAR(120) NOT NULL,
        topic VARCHAR(160) NOT NULL,
        request_message TEXT NOT NULL,
        response_message TEXT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        responded_at TIMESTAMP NULL DEFAULT NULL,
        INDEX idx_requester_email (requester_email),
        INDEX idx_target_worker_email (target_worker_email),
        INDEX idx_request_status (status)
    )";
    $pdo->exec($sql);
}

function ensure_worker_specialty_updates_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS worker_specialty_updates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        worker_email VARCHAR(120) NOT NULL,
        worker_role VARCHAR(120) NOT NULL,
        specialty_key VARCHAR(50) NOT NULL,
        work_date DATE NOT NULL,
        title VARCHAR(160) NOT NULL,
        related_house VARCHAR(40) NULL,
        related_batch VARCHAR(50) NULL,
        metric_value VARCHAR(60) NULL,
        unit VARCHAR(30) NULL,
        summary TEXT NOT NULL,
        linked_request_ids TEXT NULL,
        collaboration_summary TEXT NULL,
        admin_review_status VARCHAR(30) NOT NULL DEFAULT 'Pending Review',
        admin_note TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed_at TIMESTAMP NULL DEFAULT NULL,
        INDEX idx_specialty_worker_email (worker_email),
        INDEX idx_specialty_status (admin_review_status)
    )";
    $pdo->exec($sql);
}

function ensure_worker_payroll_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS worker_payroll (
        id INT AUTO_INCREMENT PRIMARY KEY,
        worker_email VARCHAR(120) NOT NULL,
        order_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 0,
        rate_per_unit DECIMAL(10,2) NOT NULL DEFAULT 0,
        amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        status VARCHAR(30) NOT NULL DEFAULT 'Accrued',
        note TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_order_id (order_id),
        INDEX idx_payroll_worker_email (worker_email),
        INDEX idx_payroll_status (status)
    )";
    $pdo->exec($sql);
}

function ensure_customer_maintenance_notice_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS customer_maintenance_notices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_email VARCHAR(120) NOT NULL,
        maintenance_start_at DATETIME NOT NULL,
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_customer_maintenance_notice (customer_email, maintenance_start_at),
        INDEX idx_customer_maintenance_start (maintenance_start_at)
    )";
    $pdo->exec($sql);
}

function ensure_login_rate_limits_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS login_rate_limits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        identifier_hash CHAR(64) NOT NULL,
        portal VARCHAR(20) NOT NULL,
        email VARCHAR(120) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        failure_count INT NOT NULL DEFAULT 0,
        first_failed_at TIMESTAMP NULL DEFAULT NULL,
        last_failed_at TIMESTAMP NULL DEFAULT NULL,
        locked_until TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_identifier_hash (identifier_hash),
        INDEX idx_login_rate_portal (portal),
        INDEX idx_login_rate_locked_until (locked_until)
    )";
    $pdo->exec($sql);
}

function ensure_farm_settings_table($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS farm_settings (
        id INT PRIMARY KEY,
        farm_name VARCHAR(160) NOT NULL DEFAULT 'My Farm',
        location VARCHAR(160) NOT NULL DEFAULT 'Buea',
        timezone VARCHAR(80) NOT NULL DEFAULT 'Africa/Lagos',
        sms_critical TINYINT(1) NOT NULL DEFAULT 1,
        email_daily TINYINT(1) NOT NULL DEFAULT 1,
        push_warning TINYINT(1) NOT NULL DEFAULT 0,
        customer_maintenance_mode TINYINT(1) NOT NULL DEFAULT 0,
        customer_maintenance_title VARCHAR(160) NOT NULL DEFAULT 'Scheduled Maintenance',
        customer_maintenance_message TEXT NULL,
        customer_maintenance_start_at DATETIME NULL,
        customer_maintenance_end_at DATETIME NULL,
        customer_maintenance_notify_customers TINYINT(1) NOT NULL DEFAULT 0,
        customer_maintenance_notice_sent_at DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_mode TINYINT(1) NOT NULL DEFAULT 0 AFTER push_warning"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_title VARCHAR(160) NOT NULL DEFAULT 'Scheduled Maintenance' AFTER customer_maintenance_mode"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_message TEXT NULL AFTER customer_maintenance_title"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_start_at DATETIME NULL AFTER customer_maintenance_message"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_end_at DATETIME NULL AFTER customer_maintenance_start_at"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_notify_customers TINYINT(1) NOT NULL DEFAULT 0 AFTER customer_maintenance_end_at"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE farm_settings ADD COLUMN customer_maintenance_notice_sent_at DATETIME NULL AFTER customer_maintenance_notify_customers"); } catch (PDOException $e) {}

    $stmt = $pdo->prepare(
        "INSERT INTO farm_settings (id, farm_name, location, timezone, sms_critical, email_daily, push_warning, customer_maintenance_mode, customer_maintenance_title, customer_maintenance_message, customer_maintenance_start_at, customer_maintenance_end_at, customer_maintenance_notify_customers, customer_maintenance_notice_sent_at)
         VALUES (1, 'My Farm', 'Buea', 'Africa/Lagos', 1, 1, 0, 0, 'Scheduled Maintenance', 'The customer portal is temporarily unavailable while maintenance is in progress. Please check back shortly.', NULL, NULL, 0, NULL)
         ON DUPLICATE KEY UPDATE id = id"
    );
    $stmt->execute();
}

function initialize_app_schema($pdo) {
    ensure_users_table($pdo);
    ensure_customer_orders_table($pdo);
    ensure_order_alerts_table($pdo);
    ensure_worker_reports_table($pdo);
    ensure_worker_ops_logs_table($pdo);
    ensure_worker_alerts_table($pdo);
    ensure_worker_info_requests_table($pdo);
    ensure_worker_specialty_updates_table($pdo);
    ensure_worker_payroll_table($pdo);
    ensure_login_rate_limits_table($pdo);
    ensure_customer_maintenance_notice_table($pdo);
    ensure_farm_settings_table($pdo);
    ensure_admin_ops_tables($pdo);
    ensure_default_admin_if_empty($pdo);
}

function ensure_legacy_farm_tables($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS houses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        capacity INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS flocks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        batch_id VARCHAR(20) UNIQUE NOT NULL,
        breed VARCHAR(80) NULL,
        house VARCHAR(20) NULL,
        house_id INT NULL,
        age_days INT DEFAULT 0,
        birds INT NOT NULL,
        price_xaf DECIMAL(10,2) NOT NULL DEFAULT 0,
        status VARCHAR(40) DEFAULT 'Active',
        placement_date DATE NULL,
        start_date DATE NULL,
        end_date DATE NULL
    )");
    try { $pdo->exec("ALTER TABLE flocks ADD COLUMN price_xaf DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER birds"); } catch (PDOException $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS sensors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        house_id INT NULL,
        type VARCHAR(30),
        value DECIMAL(8,2),
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS treatments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        batch_id VARCHAR(20),
        date DATE,
        treatment_type VARCHAR(100),
        medication VARCHAR(100),
        dosage VARCHAR(50),
        status VARCHAR(30) DEFAULT 'pending'
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        category VARCHAR(50),
        message TEXT,
        severity VARCHAR(20),
        status VARCHAR(20) DEFAULT 'Open',
        batch_id VARCHAR(20)
    )");
    try { $pdo->exec("ALTER TABLE alerts ADD COLUMN status VARCHAR(20) DEFAULT 'Open' AFTER severity"); } catch (PDOException $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS water_usage (
        id INT AUTO_INCREMENT PRIMARY KEY,
        batch_id VARCHAR(20),
        date DATE,
        amount DECIMAL(10,2)
    )");
}

function ensure_admin_ops_tables($pdo) {
    ensure_legacy_farm_tables($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS health_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_date DATE NOT NULL,
        house VARCHAR(20) NOT NULL,
        event VARCHAR(120) NOT NULL,
        event_count INT NOT NULL DEFAULT 0,
        action_taken TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS water_metrics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        house VARCHAR(20) NOT NULL,
        today_liters INT NOT NULL DEFAULT 0,
        avg_7d_liters INT NOT NULL DEFAULT 0,
        pressure_bar DECIMAL(5,2) NOT NULL DEFAULT 0,
        quality VARCHAR(40) NOT NULL DEFAULT 'Good',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS water_settings (
        id INT PRIMARY KEY,
        chlorine_target DECIMAL(5,2) NOT NULL DEFAULT 1.0,
        flush_interval VARCHAR(40) NOT NULL DEFAULT 'Daily',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS environment_readings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        house VARCHAR(20) NOT NULL,
        temp DECIMAL(5,2) NOT NULL DEFAULT 0,
        humidity INT NOT NULL DEFAULT 0,
        ammonia_ppm DECIMAL(6,2) NOT NULL DEFAULT 0,
        fan_speed INT NOT NULL DEFAULT 0,
        recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt = $pdo->prepare("INSERT INTO water_settings (id, chlorine_target, flush_interval) VALUES (1, 1.0, 'Daily') ON DUPLICATE KEY UPDATE id = id");
    $stmt->execute();
}

function fetch_live_flocks($pdo) {
    if (!$pdo) {
        return [];
    }

    ensure_admin_ops_tables($pdo);
    $stmt = $pdo->query('SELECT id, batch_id, breed, house, placement_date, age_days, birds, price_xaf, status FROM flocks ORDER BY id DESC');
    return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

function create_customer_alert($pdo, $orderId, $customerEmail, $title, $message, $type = 'info') {
    ensure_order_alerts_table($pdo);

    $stmt = $pdo->prepare(
        'INSERT INTO order_alerts (order_id, customer_email, title, message, type)
         VALUES (:order_id, :customer_email, :title, :message, :type)'
    );

    $stmt->execute([
        'order_id' => (int) $orderId,
        'customer_email' => (string) $customerEmail,
        'title' => (string) $title,
        'message' => (string) $message,
        'type' => (string) $type,
    ]);
}

function create_worker_alert($pdo, $workerEmail, $title, $message, $type = 'info') {
    ensure_worker_alerts_table($pdo);

    $stmt = $pdo->prepare(
        'INSERT INTO worker_alerts (worker_email, title, message, type)
         VALUES (:worker_email, :title, :message, :type)'
    );

    $stmt->execute([
        'worker_email' => (string) $workerEmail,
        'title' => (string) $title,
        'message' => (string) $message,
        'type' => (string) $type,
    ]);
}

function worker_emails_by_role($pdo, $workerRole) {
    ensure_users_table($pdo);

    $stmt = $pdo->prepare(
        "SELECT email
         FROM users
         WHERE role = 'worker' AND is_active = 1 AND COALESCE(worker_role, 'General Worker') = ?
         ORDER BY email ASC"
    );
    $stmt->execute([(string) $workerRole]);
    return array_values(array_filter(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [])));
}

function create_worker_alerts_by_role($pdo, $workerRole, $title, $message, $type = 'info') {
    $emails = worker_emails_by_role($pdo, $workerRole);
    foreach ($emails as $email) {
        create_worker_alert($pdo, $email, $title, $message, $type);
    }
}

function sync_order_payroll($pdo, $orderId) {
    ensure_customer_orders_table($pdo);
    ensure_users_table($pdo);
    ensure_worker_payroll_table($pdo);

    $stmt = $pdo->prepare(
        "SELECT id, quantity, status, collection_status, assigned_worker_email, collected_by_worker_email
         FROM customer_orders
         WHERE id = ? LIMIT 1"
    );
    $stmt->execute([(int) $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        return;
    }

    $workerEmail = (string) (($order['collected_by_worker_email'] ?? '') !== '' ? $order['collected_by_worker_email'] : ($order['assigned_worker_email'] ?? ''));
    $eligibleStatuses = ['Collected', 'Completed'];
    $orderStatus = (string) ($order['status'] ?? '');
    $collectionStatus = (string) ($order['collection_status'] ?? '');
    $isEligible = in_array($orderStatus, $eligibleStatuses, true) || in_array($collectionStatus, $eligibleStatuses, true);

    if ($workerEmail === '' || !$isEligible) {
        $deleteStmt = $pdo->prepare('DELETE FROM worker_payroll WHERE order_id = ?');
        $deleteStmt->execute([(int) $orderId]);
        return;
    }

    $workerStmt = $pdo->prepare('SELECT payroll_rate FROM users WHERE email = ? LIMIT 1');
    $workerStmt->execute([$workerEmail]);
    $workerRow = $workerStmt->fetch(PDO::FETCH_ASSOC);
    $rate = (float) ($workerRow['payroll_rate'] ?? 0);
    $quantity = (int) ($order['quantity'] ?? 0);
    $amount = round($quantity * $rate, 2);

    $upsert = $pdo->prepare(
        "INSERT INTO worker_payroll (worker_email, order_id, quantity, rate_per_unit, amount, status)
         VALUES (?, ?, ?, ?, ?, 'Accrued')
         ON DUPLICATE KEY UPDATE
            worker_email = VALUES(worker_email),
            quantity = VALUES(quantity),
            rate_per_unit = VALUES(rate_per_unit),
            amount = VALUES(amount)"
    );
    $upsert->execute([
        $workerEmail,
        (int) $orderId,
        $quantity,
        $rate,
        $amount,
    ]);
}
