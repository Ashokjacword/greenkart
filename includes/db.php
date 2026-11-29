<?php
/**
 * Shared MySQL connection for the shop and the admin panel.
 * Database name is greenkarts_db on the local XAMPP server.
 */

define('GK_DB_HOST', '127.0.0.1');
define('GK_DB_PORT', '3306');
define('GK_DB_NAME', 'greenkarts_db');
define('GK_DB_USER', 'root');
define('GK_DB_CHARSET', 'utf8mb4');

if (!defined('GK_DB_PASS')) {
    define('GK_DB_PASS', '');
}

function gk_db()
{
    static $pdo = false;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if ($pdo === null) {
        return null;
    }
    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $server = new PDO(
            'mysql:host=' . GK_DB_HOST . ';port=' . GK_DB_PORT . ';charset=' . GK_DB_CHARSET,
            GK_DB_USER,
            GK_DB_PASS,
            $options
        );
        $server->exec(
            'CREATE DATABASE IF NOT EXISTS `' . GK_DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
        $pdo = new PDO(
            'mysql:host=' . GK_DB_HOST . ';port=' . GK_DB_PORT . ';dbname=' . GK_DB_NAME . ';charset=' . GK_DB_CHARSET,
            GK_DB_USER,
            GK_DB_PASS,
            $options
        );
        gk_db_migrate($pdo);
        return $pdo;
    } catch (Throwable $e) {
        $pdo = null;
        return null;
    }
}

function gk_db_migrate(PDO $pdo)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $found = $pdo->query("SHOW TABLES LIKE 'admins'")->fetch();
    if ($found) {
        gk_db_ensure_payment_columns($pdo);
        gk_db_ensure_member_location($pdo);
        gk_db_ensure_shop_address($pdo);
        gk_db_ensure_delivery_columns($pdo);
        gk_db_ensure_reviews($pdo);
        gk_db_ensure_chat($pdo);
        gk_db_ensure_notification_logs($pdo);
        gk_db_ensure_delivery_boys($pdo);
        return;
    }
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database.sql';
    $sql = is_file($path) ? file_get_contents($path) : '';
    $sql = preg_replace('/^\s*--.*$/m', '', (string) $sql);
    $parts = preg_split('/;\s*(?:\r\n|\n|\r|$)/', $sql);
    foreach ($parts as $statement) {
        $statement = trim($statement);
        if ($statement === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        $pdo->exec($statement);
    }
    gk_db_ensure_payment_columns($pdo);
    gk_db_ensure_member_location($pdo);
    gk_db_ensure_shop_address($pdo);
    gk_db_ensure_delivery_columns($pdo);
    gk_db_ensure_reviews($pdo);
    gk_db_ensure_chat($pdo);
    gk_db_ensure_notification_logs($pdo);
    gk_db_ensure_delivery_boys($pdo);
}

function gk_db_ensure_payment_columns(PDO $pdo)
{
    $found = $pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_status'")->fetch();
    if ($found) {
        return;
    }
    $pdo->exec(
        "ALTER TABLE orders
            ADD COLUMN payment_status ENUM('not_required', 'pending', 'submitted', 'paid', 'rejected') NOT NULL DEFAULT 'not_required' AFTER payment,
            ADD COLUMN payment_utr VARCHAR(40) NOT NULL DEFAULT '' AFTER payment_status,
            ADD COLUMN payment_app VARCHAR(20) NOT NULL DEFAULT '' AFTER payment_utr"
    );
}

function gk_db_ensure_member_location(PDO $pdo)
{
    $columns = [
        'phone' => "ALTER TABLE members ADD COLUMN phone VARCHAR(20) NOT NULL DEFAULT '' AFTER password_hash",
        'whatsapp_opt_in' => 'ALTER TABLE members ADD COLUMN whatsapp_opt_in TINYINT(1) NOT NULL DEFAULT 1 AFTER phone',
        'ip_address' => 'ALTER TABLE members ADD COLUMN ip_address VARCHAR(45) NULL DEFAULT NULL',
        'latitude' => 'ALTER TABLE members ADD COLUMN latitude DECIMAL(10,8) NULL DEFAULT NULL',
        'longitude' => 'ALTER TABLE members ADD COLUMN longitude DECIMAL(11,8) NULL DEFAULT NULL',
    ];
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    foreach ($columns as $name => $sql) {
        $stmt->execute(['members', $name]);
        if (!$stmt->fetch()) {
            $pdo->exec($sql);
        }
    }
}

function gk_db_shop_address_rows()
{
    return [
        ['Sample Leaf Counter', 'Sample shop front, Harmu Chowk, Harmu, Ranchi, Jharkhand 834002', '23.36180000', '85.30120000'],
        ['Sample Pot Corner', 'Sample shop front, Lalpur Chowk, Lalpur, Ranchi, Jharkhand 834001', '23.37820000', '85.33780000'],
        ['Sample Garden Desk', 'Sample shop front, Club Road, Doranda, Ranchi, Jharkhand 834002', '23.33840000', '85.32150000'],
        ['Sample Shade House', 'Sample shop front, Kanke Road, Kanke, Ranchi, Jharkhand 834006', '23.42450000', '85.32080000'],
        ['Sample Fern Stall', 'Sample shop front, Bariatu Road, Bariatu, Ranchi, Jharkhand 834009', '23.39720000', '85.34860000'],
        ['Sample Planter Point', 'Sample shop front, Morabadi Maidan, Morabadi, Ranchi, Jharkhand 834008', '23.39140000', '85.33280000'],
        ['Sample Cactus Shelf', 'Sample shop front, Hinoo Chowk, Hinoo, Ranchi, Jharkhand 834002', '23.32860000', '85.30780000'],
        ['Sample Moss Bench', 'Sample shop front, Argora Chowk, Argora, Ranchi, Jharkhand 834002', '23.36540000', '85.29160000'],
        ['Sample Vine Counter', 'Sample shop front, Kantatoli Chowk, Kantatoli, Ranchi, Jharkhand 834001', '23.36280000', '85.34920000'],
        ['Sample Sapling Desk', 'Sample shop front, Hatia Station Road, Hatia, Ranchi, Jharkhand 834003', '23.28740000', '85.31260000'],
    ];
}

function gk_db_ensure_shop_address(PDO $pdo)
{
    $exists = $pdo->query("SHOW TABLES LIKE 'shop_address'")->fetch();
    if (!$exists) {
        $pdo->exec(
            'CREATE TABLE shop_address (
                id INT NOT NULL AUTO_INCREMENT,
                shop_name VARCHAR(255) NOT NULL,
                shop_address TEXT NOT NULL,
                shop_latitude DECIMAL(10,8) NOT NULL,
                shop_longitude DECIMAL(11,8) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_shop_address_name (shop_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
    $count = (int) $pdo->query('SELECT COUNT(*) FROM shop_address')->fetchColumn();
    if ($count > 0) {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO shop_address (shop_name, shop_address, shop_latitude, shop_longitude) VALUES (?, ?, ?, ?)'
    );
    $seen = [];
    foreach (gk_db_shop_address_rows() as $row) {
        $name = trim((string) $row[0]);
        $address = trim((string) $row[1]);
        $latitude = (string) $row[2];
        $longitude = (string) $row[3];
        if ($name === '' || $address === '' || isset($seen[$name])) {
            continue;
        }
        if (!preg_match('/^-?\d+\.\d+$/', $latitude) || !preg_match('/^-?\d+\.\d+$/', $longitude)) {
            continue;
        }
        $lat = (float) $latitude;
        $lng = (float) $longitude;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            continue;
        }
        $seen[$name] = true;
        $stmt->execute([$name, $address, $latitude, $longitude]);
    }
}

function gk_db_ensure_delivery_columns(PDO $pdo)
{
    $columns = [
        'customer_latitude' => 'ALTER TABLE orders ADD COLUMN customer_latitude DECIMAL(10,8) NULL DEFAULT NULL',
        'customer_longitude' => 'ALTER TABLE orders ADD COLUMN customer_longitude DECIMAL(11,8) NULL DEFAULT NULL',
        'delivery_shop_id' => 'ALTER TABLE orders ADD COLUMN delivery_shop_id INT NULL DEFAULT NULL',
        'delivery_shop_name' => "ALTER TABLE orders ADD COLUMN delivery_shop_name VARCHAR(255) NOT NULL DEFAULT ''",
        'delivery_shop_address' => "ALTER TABLE orders ADD COLUMN delivery_shop_address VARCHAR(500) NOT NULL DEFAULT ''",
        'delivery_shop_latitude' => 'ALTER TABLE orders ADD COLUMN delivery_shop_latitude DECIMAL(10,8) NULL DEFAULT NULL',
        'delivery_shop_longitude' => 'ALTER TABLE orders ADD COLUMN delivery_shop_longitude DECIMAL(11,8) NULL DEFAULT NULL',
        'delivery_distance_km' => 'ALTER TABLE orders ADD COLUMN delivery_distance_km DECIMAL(10,3) NULL DEFAULT NULL',
        'delivery_billable_km' => 'ALTER TABLE orders ADD COLUMN delivery_billable_km INT NULL DEFAULT NULL',
        'delivery_rate' => 'ALTER TABLE orders ADD COLUMN delivery_rate DECIMAL(10,2) NULL DEFAULT NULL',
    ];
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    foreach ($columns as $name => $sql) {
        $stmt->execute(['orders', $name]);
        if (!$stmt->fetch()) {
            $pdo->exec($sql);
        }
    }
}

function gk_db_ensure_reviews(PDO $pdo)
{
    $table = $pdo->query("SHOW TABLES LIKE 'product_reviews'")->fetch();
    if (!$table) {
        $pdo->exec(
            "CREATE TABLE product_reviews (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id INT UNSIGNED NOT NULL,
                member_id INT UNSIGNED NOT NULL,
                rating TINYINT UNSIGNED NOT NULL,
                review TEXT NOT NULL,
                status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_product_reviews_member (product_id, member_id),
                KEY idx_product_reviews_status (status),
                KEY idx_product_reviews_product (product_id, status),
                KEY idx_product_reviews_rating (rating),
                CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products (id)
                    ON DELETE CASCADE,
                CONSTRAINT fk_product_reviews_member FOREIGN KEY (member_id) REFERENCES members (id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    $column = $pdo->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $column->execute(['order_items', 'product_id']);
    if (!$column->fetch()) {
        $pdo->exec(
            'ALTER TABLE order_items
                ADD COLUMN product_id INT UNSIGNED NULL DEFAULT NULL AFTER order_id,
                ADD KEY idx_order_items_product (product_id)'
        );
    }
    $pdo->exec(
        'UPDATE order_items oi
         JOIN products p ON p.name = oi.product_name
         LEFT JOIN products other_name ON other_name.name = oi.product_name AND other_name.id <> p.id
         SET oi.product_id = p.id
         WHERE oi.product_id IS NULL AND other_name.id IS NULL'
    );
}

function gk_db_ensure_chat(PDO $pdo)
{
    $conversations = $pdo->query("SHOW TABLES LIKE 'chat_conversations'")->fetch();
    if (!$conversations) {
        $pdo->exec(
            "CREATE TABLE chat_conversations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                member_id INT UNSIGNED NOT NULL,
                status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
                last_message_at DATETIME NULL DEFAULT NULL,
                member_last_seen_at DATETIME NULL DEFAULT NULL,
                admin_last_seen_at DATETIME NULL DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_chat_conversations_member (member_id),
                KEY idx_chat_conversations_last (last_message_at),
                KEY idx_chat_conversations_status (status),
                CONSTRAINT fk_chat_conversations_member FOREIGN KEY (member_id) REFERENCES members (id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    $messages = $pdo->query("SHOW TABLES LIKE 'chat_messages'")->fetch();
    if (!$messages) {
        $pdo->exec(
            "CREATE TABLE chat_messages (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                conversation_id INT UNSIGNED NOT NULL,
                sender_type ENUM('member', 'admin') NOT NULL,
                sender_id INT UNSIGNED NOT NULL,
                message TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_chat_messages_conversation (conversation_id, id),
                KEY idx_chat_messages_unread (conversation_id, sender_type, is_read),
                CONSTRAINT fk_chat_messages_conversation FOREIGN KEY (conversation_id) REFERENCES chat_conversations (id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
}

function gk_db_ensure_notification_logs(PDO $pdo)
{
    $table = $pdo->query("SHOW TABLES LIKE 'notification_logs'")->fetch();
    if ($table) {
        return;
    }
    $pdo->exec(
        "CREATE TABLE notification_logs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NULL DEFAULT NULL,
            order_code VARCHAR(40) NOT NULL DEFAULT '',
            member_id INT UNSIGNED NULL DEFAULT NULL,
            mobile_number VARCHAR(20) NOT NULL DEFAULT '',
            notification_type VARCHAR(40) NOT NULL DEFAULT 'order_confirmation',
            template_name VARCHAR(80) NOT NULL DEFAULT '',
            status ENUM('pending', 'sent', 'failed', 'skipped') NOT NULL DEFAULT 'pending',
            provider_message_id VARCHAR(120) NOT NULL DEFAULT '',
            error_message VARCHAR(500) NOT NULL DEFAULT '',
            sent_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_notification_logs_order (order_id),
            KEY idx_notification_logs_order_code (order_code),
            KEY idx_notification_logs_member (member_id),
            KEY idx_notification_logs_type_status (notification_type, status),
            CONSTRAINT fk_notification_logs_order FOREIGN KEY (order_id) REFERENCES orders (id)
                ON DELETE SET NULL,
            CONSTRAINT fk_notification_logs_member FOREIGN KEY (member_id) REFERENCES members (id)
                ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function gk_db_ensure_delivery_boys(PDO $pdo)
{
    $boys = $pdo->query("SHOW TABLES LIKE 'delivery_boys'")->fetch();
    if (!$boys) {
        $pdo->exec(
            "CREATE TABLE delivery_boys (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(80) NOT NULL,
                mobile VARCHAR(20) NOT NULL,
                email VARCHAR(190) NOT NULL DEFAULT '',
                username VARCHAR(60) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                image VARCHAR(255) NOT NULL DEFAULT '',
                address VARCHAR(255) NOT NULL DEFAULT '',
                status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_delivery_boys_username (username),
                UNIQUE KEY uq_delivery_boys_mobile (mobile)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    $assignments = $pdo->query("SHOW TABLES LIKE 'delivery_assignments'")->fetch();
    if (!$assignments) {
        $pdo->exec(
            "CREATE TABLE delivery_assignments (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id INT UNSIGNED NOT NULL,
                delivery_boy_id INT UNSIGNED NOT NULL,
                assigned_by_admin_id INT UNSIGNED NULL DEFAULT NULL,
                assignment_status ENUM('active', 'reassigned', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
                verify_attempts INT UNSIGNED NOT NULL DEFAULT 0,
                locked_until DATETIME NULL DEFAULT NULL,
                assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                started_at DATETIME NULL DEFAULT NULL,
                completed_at DATETIME NULL DEFAULT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_delivery_assignments_order (order_id),
                KEY idx_delivery_assignments_boy (delivery_boy_id),
                KEY idx_delivery_assignments_status (assignment_status),
                KEY idx_delivery_assignments_active_order (order_id, assignment_status),
                CONSTRAINT fk_delivery_assignments_order FOREIGN KEY (order_id) REFERENCES orders (id)
                    ON DELETE CASCADE,
                CONSTRAINT fk_delivery_assignments_boy FOREIGN KEY (delivery_boy_id) REFERENCES delivery_boys (id)
                    ON DELETE RESTRICT,
                CONSTRAINT fk_delivery_assignments_admin FOREIGN KEY (assigned_by_admin_id) REFERENCES admins (id)
                    ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    $secrets = $pdo->query("SHOW TABLES LIKE 'order_delivery_secrets'")->fetch();
    if (!$secrets) {
        $pdo->exec(
            "CREATE TABLE order_delivery_secrets (
                order_id INT UNSIGNED NOT NULL,
                code_cipher TEXT NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                verified_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (order_id),
                CONSTRAINT fk_order_delivery_secrets_order FOREIGN KEY (order_id) REFERENCES orders (id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
}
