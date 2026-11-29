-- GreenKart database structure
-- Database name: greenkarts_db
-- Import this file in phpMyAdmin if the tables are not created automatically.
-- The file creates tables only. It does not insert sample orders, members, or enquiries.

CREATE DATABASE IF NOT EXISTS greenkarts_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE greenkarts_db;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS members (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL DEFAULT '',
    whatsapp_opt_in TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    ip_address VARCHAR(45) NULL DEFAULT NULL,
    latitude DECIMAL(10,8) NULL DEFAULT NULL,
    longitude DECIMAL(11,8) NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_members_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(64) NOT NULL,
    name VARCHAR(80) NOT NULL,
    blurb VARCHAR(255) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL DEFAULT '',
    status ENUM('active', 'hidden') NOT NULL DEFAULT 'active',
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sku VARCHAR(32) NOT NULL,
    name VARCHAR(120) NOT NULL,
    product_group ENUM('plants', 'pots', 'accessories') NOT NULL DEFAULT 'plants',
    category_slug VARCHAR(64) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    rating DECIMAL(2,1) NOT NULL DEFAULT 0.0,
    reviews INT UNSIGNED NOT NULL DEFAULT 0,
    image VARCHAR(255) NOT NULL DEFAULT '',
    bestseller TINYINT(1) NOT NULL DEFAULT 0,
    tags_json TEXT NOT NULL,
    filters_json TEXT NOT NULL,
    sizes_json TEXT NOT NULL,
    light VARCHAR(120) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    status ENUM('active', 'hidden') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_sku (sku),
    KEY idx_products_category (category_slug),
    KEY idx_products_status (status),
    CONSTRAINT fk_products_category FOREIGN KEY (category_slug) REFERENCES categories (slug)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_code VARCHAR(32) NOT NULL,
    member_id INT UNSIGNED NULL,
    customer_name VARCHAR(80) NOT NULL,
    customer_email VARCHAR(190) NOT NULL DEFAULT '',
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(80) NOT NULL,
    pincode VARCHAR(12) NOT NULL,
    payment VARCHAR(20) NOT NULL,
    payment_status ENUM('not_required', 'pending', 'submitted', 'paid', 'rejected') NOT NULL DEFAULT 'not_required',
    payment_utr VARCHAR(40) NOT NULL DEFAULT '',
    payment_app VARCHAR(20) NOT NULL DEFAULT '',
    status ENUM('pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    note VARCHAR(400) NOT NULL DEFAULT '',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    customer_latitude DECIMAL(10,8) NULL DEFAULT NULL,
    customer_longitude DECIMAL(11,8) NULL DEFAULT NULL,
    delivery_shop_id INT NULL DEFAULT NULL,
    delivery_shop_name VARCHAR(255) NOT NULL DEFAULT '',
    delivery_shop_address VARCHAR(500) NOT NULL DEFAULT '',
    delivery_shop_latitude DECIMAL(10,8) NULL DEFAULT NULL,
    delivery_shop_longitude DECIMAL(11,8) NULL DEFAULT NULL,
    delivery_distance_km DECIMAL(10,3) NULL DEFAULT NULL,
    delivery_billable_km INT NULL DEFAULT NULL,
    delivery_rate DECIMAL(10,2) NULL DEFAULT NULL,
    delivery_label VARCHAR(80) NOT NULL DEFAULT '',
    placed_on VARCHAR(40) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_code (order_code),
    KEY idx_orders_status (status),
    KEY idx_orders_created (created_at),
    CONSTRAINT fk_orders_member FOREIGN KEY (member_id) REFERENCES members (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL DEFAULT NULL,
    product_name VARCHAR(120) NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT '',
    size_label VARCHAR(40) NOT NULL DEFAULT '',
    qty INT UNSIGNED NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    line_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_product (product_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_reviews (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    enquiry_code VARCHAR(32) NOT NULL,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied', 'archived') NOT NULL DEFAULT 'new',
    note VARCHAR(400) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_enquiries_code (enquiry_code),
    KEY idx_enquiries_status (status),
    KEY idx_enquiries_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_content (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    content_key VARCHAR(64) NOT NULL,
    content_value MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_content_key (content_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_activity (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_text VARCHAR(180) NOT NULL,
    event_type VARCHAR(20) NOT NULL DEFAULT 'admin',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_address (
    id INT NOT NULL AUTO_INCREMENT,
    shop_name VARCHAR(255) NOT NULL,
    shop_address TEXT NOT NULL,
    shop_latitude DECIMAL(10,8) NOT NULL,
    shop_longitude DECIMAL(11,8) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_shop_address_name (shop_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_meta (
    meta_key VARCHAR(64) NOT NULL,
    meta_value VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (meta_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_conversations (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_boys (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_assignments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_delivery_secrets (
    order_id INT UNSIGNED NOT NULL,
    code_cipher TEXT NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    verified_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (order_id),
    CONSTRAINT fk_order_delivery_secrets_order FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
