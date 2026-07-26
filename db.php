<?php
declare(strict_types=1);

// Environment variables make production credentials configurable while the
// defaults keep a standard local XAMPP installation working out of the box.
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbName = getenv('DB_NAME') ?: 'invoice_system';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbCharset = getenv('DB_CHARSET') ?: 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$pdo = new PDO($dsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(120) NOT NULL,
        phone_number VARCHAR(20) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        phone_verified_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('phone_number', $columns, true)) {
    $pdo->exec('ALTER TABLE users ADD phone_number VARCHAR(20) NULL AFTER full_name');
}

if (!in_array('phone_verified_at', $columns, true)) {
    $pdo->exec('ALTER TABLE users ADD phone_verified_at DATETIME NULL AFTER password_hash');
}

if (in_array('email', $columns, true)) {
    $pdo->exec('ALTER TABLE users MODIFY email VARCHAR(190) NULL');
}

try {
    $pdo->exec('ALTER TABLE users ADD UNIQUE KEY users_phone_number_unique (phone_number)');
} catch (PDOException) {
    // The unique index already exists.
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS invoices (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
