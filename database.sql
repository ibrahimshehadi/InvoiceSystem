CREATE DATABASE IF NOT EXISTS invoice_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE invoice_system;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    phone_number VARCHAR(20) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone_verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    invoice_number VARCHAR(40) NOT NULL,
    company VARCHAR(160) NOT NULL,
    project VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    watermark_text VARCHAR(190) NULL,
    watermark_file_json TEXT NULL,
    remove_background TINYINT(1) NOT NULL DEFAULT 0,
    phone VARCHAR(20) NOT NULL DEFAULT '',
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    remaining_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
    invoice_date DATE NOT NULL,
    due_date DATE NULL,
    whatsapp_link TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY invoices_user_number_unique (user_id, invoice_number),
    KEY invoices_user_date_index (user_id, invoice_date),
    CONSTRAINT invoices_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
