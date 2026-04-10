-- VIP FARM schema export
-- Database expected: broiler_farm
-- Create the database first, then import this file.

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    payroll_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
    worker_role VARCHAR(80) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS customer_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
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
    payment_account_name VARCHAR(120) NULL,
    payment_reference VARCHAR(120) NULL,
    payment_note TEXT NULL,
    payment_submitted_at TIMESTAMP NULL DEFAULT NULL,
    payment_confirmed_by VARCHAR(120) NULL,
    payment_confirmed_at TIMESTAMP NULL DEFAULT NULL,
    receipt_reference VARCHAR(120) NULL,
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
);

CREATE TABLE IF NOT EXISTS order_alerts (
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
);

CREATE TABLE IF NOT EXISTS worker_reports (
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
);

CREATE TABLE IF NOT EXISTS worker_ops_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    worker_email VARCHAR(120) NOT NULL,
    category VARCHAR(30) NOT NULL,
    reading_value VARCHAR(60) NULL,
    unit VARCHAR(30) NULL,
    summary TEXT NOT NULL,
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_worker_ops_worker (worker_email),
    INDEX idx_worker_ops_category (category)
);

CREATE TABLE IF NOT EXISTS worker_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    worker_email VARCHAR(120) NOT NULL,
    title VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(20) NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_worker_alert_email (worker_email),
    INDEX idx_worker_alert_read (is_read)
);

CREATE TABLE IF NOT EXISTS worker_info_requests (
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
);

CREATE TABLE IF NOT EXISTS worker_specialty_updates (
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
);

CREATE TABLE IF NOT EXISTS worker_payroll (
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
);

CREATE TABLE IF NOT EXISTS houses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    capacity INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS flocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id VARCHAR(20) UNIQUE NOT NULL,
    breed VARCHAR(80) NULL,
    house VARCHAR(20) NULL,
    house_id INT NULL,
    age_days INT DEFAULT 0,
    birds INT NOT NULL,
    status VARCHAR(40) DEFAULT 'Active',
    placement_date DATE NULL,
    start_date DATE NULL,
    end_date DATE NULL
);

CREATE TABLE IF NOT EXISTS sensors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house_id INT NULL,
    type VARCHAR(30),
    value DECIMAL(8,2),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id VARCHAR(20),
    date DATE,
    treatment_type VARCHAR(100),
    medication VARCHAR(100),
    dosage VARCHAR(50),
    status VARCHAR(30) DEFAULT 'pending'
);

CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    category VARCHAR(50),
    message TEXT,
    severity VARCHAR(20),
    status VARCHAR(20) DEFAULT 'Open',
    batch_id VARCHAR(20)
);

CREATE TABLE IF NOT EXISTS water_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id VARCHAR(20),
    date DATE,
    amount DECIMAL(10,2)
);

CREATE TABLE IF NOT EXISTS health_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_date DATE NOT NULL,
    house VARCHAR(20) NOT NULL,
    event VARCHAR(120) NOT NULL,
    event_count INT NOT NULL DEFAULT 0,
    action_taken TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS water_metrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house VARCHAR(20) NOT NULL,
    today_liters INT NOT NULL DEFAULT 0,
    avg_7d_liters INT NOT NULL DEFAULT 0,
    pressure_bar DECIMAL(5,2) NOT NULL DEFAULT 0,
    quality VARCHAR(40) NOT NULL DEFAULT 'Good',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS water_settings (
    id INT PRIMARY KEY,
    chlorine_target DECIMAL(5,2) NOT NULL DEFAULT 1.0,
    flush_interval VARCHAR(40) NOT NULL DEFAULT 'Daily',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS environment_readings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house VARCHAR(20) NOT NULL,
    temp DECIMAL(5,2) NOT NULL DEFAULT 0,
    humidity INT NOT NULL DEFAULT 0,
    ammonia_ppm DECIMAL(6,2) NOT NULL DEFAULT 0,
    fan_speed INT NOT NULL DEFAULT 0,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- VIP FARM initial admin user seed
-- Import this after database_schema.sql into the broiler_farm database.

INSERT INTO users (name, email, password_hash, role, is_active, payroll_rate, worker_role)
VALUES
('Admin User', 'admin@vipfarm.local', '$2y$10$akxuUh6hCF1SqK3fZZidweY5e1uGH9LUCd0/.DXxIZ0czniFsnKDC', 'admin', 1, 0, NULL)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    is_active = VALUES(is_active),
    payroll_rate = VALUES(payroll_rate),
    worker_role = VALUES(worker_role);



