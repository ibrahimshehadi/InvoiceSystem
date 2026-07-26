<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth_helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, full_name, phone_number, password_hash FROM users WHERE id = ? LIMIT 1');
$stmt->execute([(int) $_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if ($currentUser === false) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$_SESSION['user_name'] = (string) $currentUser['full_name'];
$currentUserName = (string) $currentUser['full_name'];
$currentUserFirstName = strtok($currentUserName, ' ') ?: $currentUserName;
$currentUserPhone = (string) $currentUser['phone_number'];

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function money(float $value): string
{
    return number_format($value, 2) . ' $';
}

function is_valid_iso_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

function invoice_payment_status(array $invoice): string
{
    $total = (float) ($invoice['total'] ?? 0);
    $paid = (float) ($invoice['paid'] ?? 0);
    $remaining = (float) ($invoice['remaining'] ?? max(0, $total - $paid));

    return $remaining <= 0 ? 'paid' : 'unpaid';
}

function render_invoice_paper(array $invoice): string
{
    $paymentStatus = invoice_payment_status($invoice);
    $statusKey = $paymentStatus === 'paid' ? 'status_paid' : 'status_unpaid';
    $statusClass = $paymentStatus === 'paid' ? 'status-pill status-paid' : 'status-pill status-unpaid';
    $watermarkHtml = '';
    if (($invoice['watermark_file']['is_image'] ?? false) === true) {
        $watermarkHtml = '<img class="invoice-description-watermark invoice-description-watermark-logo" src="' . h((string) $invoice['watermark_file']['url']) . '" alt="">';
    } elseif ((string) ($invoice['watermark_text'] ?? '') !== '') {
        $watermarkHtml = '<span class="invoice-description-watermark invoice-description-watermark-text">' . h((string) $invoice['watermark_text']) . '</span>';
    }

    $logoBoxHtml = ($invoice['watermark_file']['is_image'] ?? false) === true
        ? '<img src="' . h((string) $invoice['watermark_file']['url']) . '" alt="">'
        : '<strong>' . h((string) (($invoice['watermark_text'] ?? '') !== '' ? $invoice['watermark_text'] : app_t('invoice'))) . '</strong>';

    return '<div class="invoice-paper">'
        . '<header class="invoice-paper-header"><div class="invoice-brand"><h3>' . h((string) (($invoice['watermark_text'] ?? '') !== '' ? $invoice['watermark_text'] : app_t('invoice'))) . '</h3></div>'
        . '<div class="invoice-logo-box">' . $logoBoxHtml . '</div></header>'
        . '<section class="invoice-party-line"><div><span>' . h(app_t('issued_from')) . '</span><strong>' . h((string) ($invoice['company'] ?? '')) . '</strong></div>'
        . '<div class="invoice-party-recipient"><span>' . h(app_t('invoice_to')) . '</span><strong>' . h((string) ($invoice['project'] ?? '')) . '</strong></div></section>'
        . '<section class="invoice-number-line"><span>' . h(app_t('invoice_number')) . '</span><strong>' . h((string) ($invoice['number'] ?? '')) . '</strong></section>'
        . '<section class="invoice-payment-status"><span>' . h(app_t('status')) . '</span><strong class="' . h($statusClass) . '">' . h(app_t($statusKey)) . '</strong></section>'
        . '<div class="invoice-rule"></div>'
        . '<section class="invoice-description-preview"><h4>' . h(app_t('invoice_description')) . '</h4><div>' . $watermarkHtml . '<span class="invoice-description-text">' . nl2br(h((string) ($invoice['description'] ?? ''))) . '</span></div></section>'
        . '<dl class="invoice-details"><div><dt>' . h(app_t('invoice_created_date')) . '</dt><dd>' . h((string) ($invoice['invoice_date'] ?? '')) . '</dd></div>'
        . '<div><dt>' . h(app_t('due_date')) . '</dt><dd>' . h((string) ($invoice['due_date'] ?? '')) . '</dd></div></dl>'
        . '<section class="invoice-money-row"><div><span>' . h(app_t('total_amount')) . '</span><strong>' . money((float) ($invoice['total'] ?? 0)) . '</strong></div>'
        . '<div><span>' . h(app_t('paid_amount')) . '</span><strong>' . money((float) ($invoice['paid'] ?? 0)) . '</strong></div>'
        . '<div class="money-total"><span>' . h(app_t('remaining')) . '</span><strong>' . money((float) ($invoice['remaining'] ?? $invoice['total'] ?? 0)) . '</strong></div></section>'
        . '</div>';
}

function render_invoice_print_block(array $invoice): string
{
    $idx = (int) ($invoice['idx'] ?? 0);

    return '<div class="printable-invoice" id="print-invoice-' . $idx . '">'
        . render_invoice_paper($invoice)
        . '</div>';
}

function normalize_stored_whatsapp_link(string $link): string
{
    if ($link === '' || str_contains($link, 'api.whatsapp.com/send')) {
        return $link;
    }

    $parts = parse_url($link);
    $host = $parts['host'] ?? '';

    if (!str_contains($host, 'wa.me')) {
        return $link;
    }

    $phone = trim((string) ($parts['path'] ?? ''), '/');
    $query = [];
    parse_str((string) ($parts['query'] ?? ''), $query);
    $message = (string) ($query['text'] ?? '');

    return auth_whatsapp_url($phone, $message);
}

function save_uploaded_watermark(string $field): ?array
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK || $_FILES[$field]['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $temporaryPath = (string) $_FILES[$field]['tmp_name'];
    if (!is_uploaded_file($temporaryPath)) {
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) ?: '';
    $allowedExtensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedExtensions[$mime])) {
        return null;
    }

    $originalName = basename((string) $_FILES[$field]['name']);
    $extension = $allowedExtensions[$mime];
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($originalName, PATHINFO_FILENAME));
    $safeBase = trim((string) $safeBase, '-') ?: 'watermark';
    $fileName = $safeBase . '-' . date('YmdHis') . '-' . random_int(1000, 9999) . '.' . $extension;
    $target = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($temporaryPath, $target)) {
        return null;
    }

    return [
        'name' => $originalName,
        'url' => 'uploads/' . $fileName,
        'is_image' => true,
        'path' => $target,
    ];
}

function remove_logo_background(array $file): array
{
    if (($file['is_image'] ?? false) !== true || !isset($file['path'])) {
        $file['background_removed'] = false;
        return $file;
    }

    if (!function_exists('imagecreatetruecolor')) {
        $file['background_removed'] = false;
        return $file;
    }

    $imageInfo = getimagesize((string) $file['path']);
    if ($imageInfo === false) {
        $file['background_removed'] = false;
        return $file;
    }

    $mime = $imageInfo['mime'] ?? '';
    $source = match ($mime) {
        'image/jpeg' => function_exists('imagecreatefromjpeg') ? imagecreatefromjpeg((string) $file['path']) : false,
        'image/png' => function_exists('imagecreatefrompng') ? imagecreatefrompng((string) $file['path']) : false,
        'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp((string) $file['path']) : false,
        default => false,
    };

    if (!$source) {
        $file['background_removed'] = false;
        return $file;
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $result = imagecreatetruecolor($width, $height);
    imagealphablending($result, false);
    imagesavealpha($result, true);

    $cornerColors = [
        imagecolorat($source, 0, 0),
        imagecolorat($source, $width - 1, 0),
        imagecolorat($source, 0, $height - 1),
        imagecolorat($source, $width - 1, $height - 1),
    ];
    $background = ['r' => 0, 'g' => 0, 'b' => 0];

    foreach ($cornerColors as $color) {
        $background['r'] += ($color >> 16) & 0xFF;
        $background['g'] += ($color >> 8) & 0xFF;
        $background['b'] += $color & 0xFF;
    }

    $background['r'] = (int) round($background['r'] / 4);
    $background['g'] = (int) round($background['g'] / 4);
    $background['b'] = (int) round($background['b'] / 4);

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgba = imagecolorat($source, $x, $y);
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;
            $distance = sqrt(
                (($r - $background['r']) ** 2)
                + (($g - $background['g']) ** 2)
                + (($b - $background['b']) ** 2)
            );
            $isVeryLight = $r > 238 && $g > 238 && $b > 238;
            $alpha = ($distance < 60 || $isVeryLight) ? 127 : 0;
            $newColor = imagecolorallocatealpha($result, $r, $g, $b, $alpha);
            imagesetpixel($result, $x, $y, $newColor);
        }
    }

    $newPath = preg_replace('/\.[^.]+$/', '', (string) $file['path']) . '-no-bg.png';
    if ($newPath === null || !imagepng($result, $newPath)) {
        imagedestroy($source);
        imagedestroy($result);
        $file['background_removed'] = false;
        return $file;
    }

    imagedestroy($source);
    imagedestroy($result);

    $file['url'] = 'uploads/' . basename($newPath);
    $file['path'] = $newPath;
    $file['name'] = preg_replace('/\.[^.]+$/', '', (string) $file['name']) . ' - ' . app_t('file_without_background') . '.png';
    $file['background_removed'] = true;

    return $file;
}

function invoice_message(array $invoice): string
{
    $watermark = trim((string) ($invoice['watermark_text'] ?? ''));
    $invoiceDate = (string) ($invoice['invoice_date'] ?? date('Y-m-d'));
    $number = (string) ($invoice['number'] ?? '');
    $company = (string) ($invoice['company'] ?? '');
    $project = (string) ($invoice['project'] ?? '');
    $description = (string) ($invoice['description'] ?? '');
    $total = (float) ($invoice['total'] ?? 0);

    return app_t('invoice_message_title') . "\n"
        . app_t('invoice_message_number') . ": {$number}\n"
        . app_t('invoice_message_sender') . ": {$company}\n"
        . app_t('invoice_message_recipient') . ": {$project}\n"
        . ($watermark !== '' ? app_t('invoice_message_watermark') . ": {$watermark}\n" : '')
        . app_t('invoice_message_description') . ": {$description}\n"
        . app_t('invoice_message_total') . ': ' . money($total) . "\n"
        . app_t('invoice_message_paid') . ': ' . money((float) ($invoice['paid'] ?? 0)) . "\n"
        . app_t('invoice_message_remaining') . ': ' . money((float) ($invoice['remaining'] ?? $invoice['total'])) . "\n"
        . app_t('invoice_message_date') . ": {$invoiceDate}";
}

function invoice_whatsapp_link(array $invoice): string
{
    return auth_whatsapp_url((string) ($invoice['phone'] ?? ''), invoice_message($invoice));
}

function invoice_from_database_row(array $row): array
{
    $watermarkFile = null;
    $watermarkJson = (string) ($row['watermark_file_json'] ?? '');
    if ($watermarkJson !== '') {
        $decodedWatermark = json_decode($watermarkJson, true);
        if (is_array($decodedWatermark)) {
            $watermarkFile = $decodedWatermark;
        }
    }

    $total = (float) ($row['total_amount'] ?? 0);
    $paid = (float) ($row['paid_amount'] ?? 0);
    $remaining = (float) ($row['remaining_amount'] ?? max(0, $total - $paid));
    $paymentStatus = (string) ($row['payment_status'] ?? ($remaining <= 0 ? 'paid' : 'unpaid'));

    return [
        'db_id' => (int) ($row['id'] ?? 0),
        'number' => (string) ($row['invoice_number'] ?? ''),
        'company' => (string) ($row['company'] ?? ''),
        'project' => (string) ($row['project'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'watermark_text' => (string) ($row['watermark_text'] ?? ''),
        'watermark_file' => $watermarkFile,
        'remove_background' => (bool) ($row['remove_background'] ?? false),
        'phone' => (string) ($row['phone'] ?? ''),
        'total' => $total,
        'paid' => $paid,
        'remaining' => $remaining,
        'payment_status' => $paymentStatus,
        'invoice_date' => (string) ($row['invoice_date'] ?? ''),
        'due_date' => (string) ($row['due_date'] ?? ''),
        'status' => app_t($paymentStatus === 'paid' ? 'status_paid' : 'status_unpaid'),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'whatsapp_link' => (string) ($row['whatsapp_link'] ?? ''),
    ];
}

function load_user_invoices(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE user_id = ? ORDER BY id ASC');
    $stmt->execute([$userId]);

    return array_map('invoice_from_database_row', $stmt->fetchAll());
}

function save_invoice_to_database(PDO $pdo, int $userId, array $invoice): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO invoices (
            user_id,
            invoice_number,
            company,
            project,
            description,
            watermark_text,
            watermark_file_json,
            remove_background,
            phone,
            total_amount,
            paid_amount,
            remaining_amount,
            payment_status,
            invoice_date,
            due_date,
            whatsapp_link,
            created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
        ON DUPLICATE KEY UPDATE
            company = VALUES(company),
            project = VALUES(project),
            description = VALUES(description),
            watermark_text = VALUES(watermark_text),
            watermark_file_json = VALUES(watermark_file_json),
            remove_background = VALUES(remove_background),
            phone = VALUES(phone),
            total_amount = VALUES(total_amount),
            paid_amount = VALUES(paid_amount),
            remaining_amount = VALUES(remaining_amount),
            payment_status = VALUES(payment_status),
            invoice_date = VALUES(invoice_date),
            due_date = VALUES(due_date),
            whatsapp_link = VALUES(whatsapp_link),
            created_at = VALUES(created_at)'
    );

    $watermarkFile = $invoice['watermark_file'] ?? null;
    $watermarkJson = is_array($watermarkFile) ? json_encode($watermarkFile, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
    $total = (float) ($invoice['total'] ?? 0);
    $paid = (float) ($invoice['paid'] ?? 0);

    $stmt->execute([
        $userId,
        (string) ($invoice['number'] ?? ''),
        (string) ($invoice['company'] ?? ''),
        (string) ($invoice['project'] ?? ''),
        (string) ($invoice['description'] ?? ''),
        (string) ($invoice['watermark_text'] ?? ''),
        $watermarkJson,
        !empty($invoice['remove_background']) ? 1 : 0,
        (string) ($invoice['phone'] ?? ''),
        $total,
        $paid,
        (float) ($invoice['remaining'] ?? max(0, $total - $paid)),
        (string) ($invoice['payment_status'] ?? 'unpaid'),
        (string) ($invoice['invoice_date'] ?? date('Y-m-d')),
        (string) ($invoice['due_date'] ?? date('Y-m-d')),
        (string) ($invoice['whatsapp_link'] ?? ''),
        (string) ($invoice['created_at'] ?? date('Y-m-d H:i:s')),
    ]);
}

function update_database_customer_invoices(PDO $pdo, int $userId, string $oldName, string $oldPhone, string $newName, string $newPhone): void
{
    $stmt = $pdo->prepare(
        'UPDATE invoices
        SET project = ?, phone = ?, whatsapp_link = NULL
        WHERE user_id = ? AND project = ? AND phone = ?'
    );
    $stmt->execute([$newName, $newPhone, $userId, $oldName, $oldPhone]);
}

function update_database_company_name(PDO $pdo, int $userId, string $oldName, string $newName): void
{
    $stmt = $pdo->prepare(
        'UPDATE invoices
        SET company = ?, whatsapp_link = NULL
        WHERE user_id = ? AND company = ?'
    );
    $stmt->execute([$newName, $userId, $oldName]);
}

function customer_key(string $name, string $phone): string
{
    return substr(hash('sha256', strtolower($name) . '|' . $phone), 0, 16);
}

function customer_initial(string $name): string
{
    if (preg_match('/\p{L}/u', trim($name), $matches) === 1) {
        return strtoupper((string) $matches[0]);
    }

    return '#';
}

function customer_blank_record(string $key, string $name, string $phone, string $createdAt = ''): array
{
    return [
        'key' => $key,
        'name' => $name,
        'phone' => $phone,
        'invoice_count' => 0,
        'collected' => 0.0,
        'invoiced' => 0.0,
        'outstanding' => 0.0,
        'first_date' => '',
        'last_date' => '',
        'created_at' => $createdAt,
        'invoices' => [],
    ];
}

function save_customer_record(string $name, string $phone, string $source = 'manual'): array
{
    $name = trim($name);
    $phone = auth_normalize_phone($phone);
    $key = customer_key($name, $phone);
    $existing = $_SESSION['customer_directory'][$key] ?? [];

    $_SESSION['customer_directory'][$key] = [
        'key' => $key,
        'name' => $name,
        'phone' => $phone,
        'source' => (string) ($existing['source'] ?? $source),
        'created_at' => (string) ($existing['created_at'] ?? date('Y-m-d H:i')),
    ];
    unset($_SESSION['deleted_customer_keys'][$key]);

    return $_SESSION['customer_directory'][$key];
}

function update_customer_record(string $oldKey, string $oldName, string $oldPhone, string $newName, string $newPhone): string
{
    $oldName = trim($oldName);
    $oldPhone = auth_normalize_phone($oldPhone);
    $newName = trim($newName);
    $newPhone = auth_normalize_phone($newPhone);
    $newKey = customer_key($newName, $newPhone);
    $existing = $_SESSION['customer_directory'][$oldKey] ?? [];

    $_SESSION['customer_directory'][$newKey] = [
        'key' => $newKey,
        'name' => $newName,
        'phone' => $newPhone,
        'source' => (string) ($existing['source'] ?? 'manual'),
        'created_at' => (string) ($existing['created_at'] ?? date('Y-m-d H:i')),
    ];

    if ($oldKey !== $newKey) {
        unset($_SESSION['customer_directory'][$oldKey]);
        $_SESSION['deleted_customer_keys'][$oldKey] = true;
    }

    unset($_SESSION['deleted_customer_keys'][$newKey]);

    $matchesOldCustomer = static function (array $invoice) use ($oldKey, $oldName, $oldPhone): bool {
        $invoiceName = trim((string) ($invoice['project'] ?? ''));
        $invoicePhone = auth_normalize_phone((string) ($invoice['phone'] ?? ''));

        return customer_key($invoiceName, $invoicePhone) === $oldKey
            || ($invoiceName === $oldName && $invoicePhone === $oldPhone);
    };

    if (isset($_SESSION['pending_invoice']) && $matchesOldCustomer($_SESSION['pending_invoice'])) {
        $_SESSION['pending_invoice']['project'] = $newName;
        $_SESSION['pending_invoice']['phone'] = $newPhone;
        unset($_SESSION['pending_invoice']['whatsapp_link']);
    }

    foreach ($_SESSION['invoices'] ?? [] as $index => $invoice) {
        if (!$matchesOldCustomer($invoice)) {
            continue;
        }

        $number = (string) ($invoice['number'] ?? '');
        $_SESSION['invoices'][$index]['project'] = $newName;
        $_SESSION['invoices'][$index]['phone'] = $newPhone;
        unset($_SESSION['invoices'][$index]['whatsapp_link']);

        foreach ($_SESSION['transactions'] ?? [] as $transactionIndex => $transaction) {
            $note = (string) ($transaction['note'] ?? '');
            if ($number !== '' && str_contains($note, $number)) {
                $_SESSION['transactions'][$transactionIndex]['note'] = str_replace($oldName, $newName, $note);
                unset($_SESSION['transactions'][$transactionIndex]['whatsapp_link']);
            }
        }
    }

    unset($_SESSION['whatsapp_link']);

    return $newKey;
}

function seed_demo_records(int $count = 10): void
{
    $customers = [
       ];

    foreach (array_slice($customers, 0, $count) as $index => $customer) {
        save_customer_record($customer['name'], $customer['phone'], 'demo');

        $invoiceDate = date('Y-m-d', strtotime('-' . (9 - $index) . ' days'));
        $total = (float) $customer['total'];
        $paid = (float) $customer['paid'];
        $remaining = max(0, $total - $paid);
        $invoice = [
            'number' => 'INV-' . date('ymd', strtotime($invoiceDate)) . '-' . str_pad((string) (count($_SESSION['invoices']) + 1), 3, '0', STR_PAD_LEFT),
            'company' => (string) ($_SESSION['user_name'] ?? app_t('app_name')),
            'project' => $customer['name'],
            'description' => $customer['description'],
            'watermark_text' => '',
            'watermark_file' => null,
            'remove_background' => false,
            'phone' => $customer['phone'],
            'total' => $total,
            'paid' => $paid,
            'remaining' => $remaining,
            'payment_status' => $remaining <= 0 ? 'paid' : 'unpaid',
            'invoice_date' => $invoiceDate,
            'due_date' => date('Y-m-d', strtotime($invoiceDate . ' +7 days')),
            'status' => app_t($remaining <= 0 ? 'status_paid' : 'status_unpaid'),
            'created_at' => $invoiceDate . ' 10:' . str_pad((string) ($index + 10), 2, '0', STR_PAD_LEFT),
        ];
        $invoice['whatsapp_link'] = auth_whatsapp_url((string) $invoice['phone'], invoice_message($invoice));

        $_SESSION['invoices'][] = $invoice;
        $_SESSION['transactions'][] = [
            'date' => $invoiceDate,
            'type' => app_t('invoice_transaction_type'),
            'party' => $invoice['company'],
            'amount' => $invoice['total'],
            'note' => $invoice['number'] . ' - ' . $invoice['project'],
            'whatsapp_link' => $invoice['whatsapp_link'],
        ];
    }
}

function update_session_company_name(string $oldName, string $newName): void
{
    if ($oldName === $newName) {
        return;
    }

    if (isset($_SESSION['pending_invoice']['company']) && $_SESSION['pending_invoice']['company'] === $oldName) {
        $_SESSION['pending_invoice']['company'] = $newName;
    }

    foreach ($_SESSION['invoices'] ?? [] as $index => $invoice) {
        if (($invoice['company'] ?? '') === $oldName) {
            $_SESSION['invoices'][$index]['company'] = $newName;
            unset($_SESSION['invoices'][$index]['whatsapp_link']);
        }
    }

    foreach ($_SESSION['transactions'] ?? [] as $index => $transaction) {
        if (($transaction['party'] ?? '') === $oldName) {
            $_SESSION['transactions'][$index]['party'] = $newName;
            unset($_SESSION['transactions'][$index]['whatsapp_link']);
        }
    }

    unset($_SESSION['whatsapp_link']);
}

if (!isset($_SESSION['companies'])) {
    $_SESSION['companies'] = [
        ['name' => 'شركة النور للمقاولات', 'contact' => 'أحمد حمدان', 'phone' => '96170123456', 'balance' => 4200],
        ['name' => 'مؤسسة السهل التجارية', 'contact' => 'ليلى مراد', 'phone' => '96171111222', 'balance' => 1850],
        ['name' => 'مختبر المدينة', 'contact' => 'سامر خوري', 'phone' => '96176123444', 'balance' => 950],
    ];
}

if (!isset($_SESSION['projects'])) {
    $_SESSION['projects'] = [
        ['name' => 'توريد مواد البناء', 'company' => 'شركة النور للمقاولات', 'status' => 'نشط', 'budget' => 12000],
        ['name' => 'متابعة معاملات يومية', 'company' => 'مؤسسة السهل التجارية', 'status' => 'قيد التنفيذ', 'budget' => 3800],
        ['name' => 'فحوصات مخبرية شهرية', 'company' => 'مختبر المدينة', 'status' => 'نشط', 'budget' => 2100],
    ];
}

$_SESSION['invoices'] ??= [];
$_SESSION['customer_directory'] ??= [];
$_SESSION['deleted_customer_keys'] ??= [];
$_SESSION['transactions'] ??= [
    ['date' => date('Y-m-d'), 'type' => 'قبض', 'party' => 'شركة النور للمقاولات', 'amount' => 600, 'note' => 'دفعة على الحساب'],
    ['date' => date('Y-m-d', strtotime('-1 day')), 'type' => 'مصروف', 'party' => 'مورد قرطاسية', 'amount' => 75, 'note' => 'مصاريف مكتبية'],
];

try {
    $_SESSION['invoices'] = load_user_invoices($pdo, (int) $_SESSION['user_id']);
} catch (PDOException) {
    $_SESSION['flash'] = app_t('db_failed');
}

$allowedPages = ['dashboard', 'invoice', 'records', 'customers', 'settings', 'invoice_view'];
$requestedPage = (string) ($_GET['page'] ?? 'dashboard');
$activePage = $activePage ?? (in_array($requestedPage, $allowedPages, true) ? $requestedPage : 'dashboard');
$pageTitles = [
    'dashboard' => ['', app_t('dashboard')],
    'invoice' => [app_t('create_invoice'), app_t('create_invoice_title')],
    'records' => [app_t('records'), app_t('records_title')],
    'customers' => [app_t('manage_customers'), app_t('customers_title')],
    'settings' => [app_t('settings'), app_t('settings_title')],
];
$pageTitle = $pageTitles[$activePage] ?? $pageTitles['dashboard'];
$flash = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);
$whatsappLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid()) {
        $_SESSION['flash'] = app_t('request_expired');
        header('Location: ' . ($activePage === 'invoice' ? 'index.php?page=invoice' : basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'))));
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add_customer') {
        $customerName = trim((string) ($_POST['customer_name'] ?? ''));
        $customerPhone = auth_normalize_phone((string) ($_POST['customer_phone'] ?? ''));
        $customerKey = customer_key($customerName, $customerPhone);

        if ($customerName === '' || !auth_is_valid_phone($customerPhone)) {
            $_SESSION['flash'] = app_t('customer_invalid_input');
        } elseif (isset($_SESSION['customer_directory'][$customerKey]) && !isset($_SESSION['deleted_customer_keys'][$customerKey])) {
            $_SESSION['flash'] = app_t('customer_already_exists');
        } else {
            save_customer_record($customerName, $customerPhone);
            $_SESSION['flash'] = app_t('customer_added_success');
        }

        header('Location: customers.php');
        exit;
    }

    if ($action === 'update_customer') {
        $oldKey = (string) ($_POST['customer_key'] ?? '');
        $oldName = trim((string) ($_POST['old_customer_name'] ?? ''));
        $oldPhone = auth_normalize_phone((string) ($_POST['old_customer_phone'] ?? ''));
        $customerName = trim((string) ($_POST['customer_name'] ?? ''));
        $customerPhone = auth_normalize_phone((string) ($_POST['customer_phone'] ?? ''));
        $customerKey = customer_key($customerName, $customerPhone);
        $returnTo = (string) ($_POST['return_to'] ?? 'list');

        if ($oldKey === '' || $customerName === '' || !auth_is_valid_phone($customerPhone)) {
            $_SESSION['flash'] = app_t('customer_invalid_input');
            header('Location: customers.php');
            exit;
        }

        if ($customerKey !== $oldKey && isset($_SESSION['customer_directory'][$customerKey]) && !isset($_SESSION['deleted_customer_keys'][$customerKey])) {
            $_SESSION['flash'] = app_t('customer_already_exists');
            header('Location: customers.php');
            exit;
        }

        $newKey = update_customer_record($oldKey, $oldName, $oldPhone, $customerName, $customerPhone);
        try {
            update_database_customer_invoices($pdo, (int) $_SESSION['user_id'], $oldName, $oldPhone, $customerName, $customerPhone);
            $_SESSION['flash'] = app_t('customer_updated_success');
        } catch (PDOException) {
            $_SESSION['flash'] = app_t('db_failed');
        }

        header('Location: ' . ($returnTo === 'detail' ? 'customers.php?customer=' . rawurlencode($newKey) : 'customers.php'));
        exit;
    }

    if ($action === 'delete_customer') {
        $customerKey = (string) ($_POST['customer_key'] ?? '');

        if ($customerKey !== '') {
            $_SESSION['deleted_customer_keys'][$customerKey] = true;
            unset($_SESSION['customer_directory'][$customerKey]);
            $_SESSION['flash'] = app_t('customer_deleted_success');
        }

        header('Location: customers.php');
        exit;
    }

    if ($action === 'update_profile') {
        $oldName = $currentUserName;
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = auth_normalize_phone((string) ($_POST['phone_number'] ?? ''));

        if ($fullName === '' || !auth_is_valid_phone($phone)) {
            $_SESSION['flash'] = app_t('settings_profile_invalid');
        } else {
            try {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE phone_number = ? AND id <> ? LIMIT 1');
                $stmt->execute([$phone, (int) $_SESSION['user_id']]);

                if ($stmt->fetch() !== false) {
                    $_SESSION['flash'] = app_t('settings_phone_taken');
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone_number = ?, phone_verified_at = NOW() WHERE id = ?');
                    $stmt->execute([$fullName, $phone, (int) $_SESSION['user_id']]);

                    $_SESSION['user_name'] = $fullName;
                    update_session_company_name($oldName, $fullName);
                    update_database_company_name($pdo, (int) $_SESSION['user_id'], $oldName, $fullName);
                    $_SESSION['flash'] = app_t('settings_profile_saved');
                }
            } catch (PDOException) {
                $_SESSION['flash'] = app_t('db_failed');
            }
        }

        header('Location: settings.php');
        exit;
    }

    if ($action === 'update_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string) $currentUser['password_hash'])) {
            $_SESSION['flash'] = app_t('settings_current_password_wrong');
        } elseif (strlen($newPassword) < 6) {
            $_SESSION['flash'] = app_t('password_short');
        } elseif ($newPassword !== $confirmPassword) {
            $_SESSION['flash'] = app_t('password_mismatch');
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $_SESSION['user_id']]);
                $_SESSION['flash'] = app_t('settings_password_saved');
            } catch (PDOException) {
                $_SESSION['flash'] = app_t('db_failed');
            }
        }

        header('Location: settings.php');
        exit;
    }

    if ($action === 'create_invoice') {
        unset($_SESSION['whatsapp_link']);

        $company = trim((string) ($_POST['company'] ?? ''));
        $project = trim((string) ($_POST['project'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $watermarkText = trim((string) ($_POST['watermark_text'] ?? ''));
        $watermarkFile = save_uploaded_watermark('watermark_file') ?? save_uploaded_watermark('watermark_camera');
        $removeBackground = isset($_POST['remove_background']);
        if ($removeBackground && $watermarkFile !== null) {
            $watermarkFile = remove_logo_background($watermarkFile);
        }
        $phone = auth_normalize_phone((string) ($_POST['phone'] ?? ''));
        $total = max(0, (float) ($_POST['total_amount'] ?? 0));
        $paid = max(0, (float) ($_POST['paid_amount'] ?? 0));
        $invoiceDate = date('Y-m-d');
        $dueDate = (string) ($_POST['due_date'] ?? $invoiceDate);

        if (
            $company === ''
            || $project === ''
            || !auth_is_valid_phone($phone)
            || $total <= 0
            || $paid > $total
            || !is_valid_iso_date($dueDate)
            || $dueDate < $invoiceDate
        ) {
            if (is_array($watermarkFile) && isset($watermarkFile['path']) && is_file((string) $watermarkFile['path'])) {
                unlink((string) $watermarkFile['path']);
            }
            $_SESSION['flash'] = app_t('invoice_invalid_input');
            header('Location: index.php?page=invoice');
            exit;
        }

        $remaining = max(0, $total - $paid);

        $_SESSION['pending_invoice'] = [
            'number' => 'INV-' . date('ymd') . '-' . str_pad((string) (count($_SESSION['invoices']) + 1), 3, '0', STR_PAD_LEFT),
            'company' => $company,
            'project' => $project,
            'description' => $description !== '' ? $description : app_t('default_invoice_description'),
            'watermark_text' => $watermarkText,
            'watermark_file' => $watermarkFile,
            'remove_background' => $removeBackground,
            'phone' => $phone,
            'total' => $total,
            'paid' => $paid,
            'remaining' => $remaining,
            'payment_status' => $remaining <= 0 ? 'paid' : 'unpaid',
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'status' => app_t('pending_status'),
            'created_at' => date('Y-m-d H:i'),
        ];
        if ($project !== '' && auth_is_valid_phone($phone)) {
            save_customer_record($project, $phone, 'invoice');
        }

        $_SESSION['flash'] = app_t('invoice_prepared_flash');
        header('Location: index.php?page=invoice#review');
        exit;
    }

    if ($action === 'accept_invoice' && isset($_SESSION['pending_invoice'])) {
        $invoice = $_SESSION['pending_invoice'];
        $invoice['payment_status'] = invoice_payment_status($invoice);
        $invoice['status'] = app_t($invoice['payment_status'] === 'paid' ? 'status_paid' : 'status_unpaid');
        $whatsappLink = auth_whatsapp_url((string) $invoice['phone'], invoice_message($invoice));
        $invoice['whatsapp_link'] = $whatsappLink;
        try {
            save_invoice_to_database($pdo, (int) $_SESSION['user_id'], $invoice);
        } catch (PDOException) {
            $_SESSION['flash'] = app_t('db_failed');
            header('Location: index.php?page=invoice#review');
            exit;
        }

        $_SESSION['invoices'][] = $invoice;
        $_SESSION['transactions'][] = [
            'date' => date('Y-m-d'),
            'type' => app_t('invoice_transaction_type'),
            'party' => $invoice['company'],
            'amount' => $invoice['total'],
            'note' => $invoice['number'] . ' - ' . $invoice['project'],
            'whatsapp_link' => $whatsappLink,
        ];
        save_customer_record((string) $invoice['project'], (string) $invoice['phone'], 'invoice');

        $_SESSION['whatsapp_link'] = $whatsappLink;
        unset($_SESSION['pending_invoice']);
        $_SESSION['flash'] = app_t('invoice_accepted_flash');
        header('Location: index.php?page=records');
        exit;
    }

    if ($action === 'reject_invoice') {
        unset($_SESSION['pending_invoice'], $_SESSION['whatsapp_link']);
        $_SESSION['flash'] = app_t('invoice_rejected_flash');
        header('Location: index.php?page=invoice');
        exit;
    }

}

$companies = $_SESSION['companies'];
$projects = $_SESSION['projects'];
$invoices = $_SESSION['invoices'];
$transactions = array_reverse($_SESSION['transactions']);
$recordsSearch = trim((string) ($_GET['records_search'] ?? ''));
if ($recordsSearch !== '') {
    $recordsSearchLower = strtolower($recordsSearch);
    $transactions = array_values(array_filter($transactions, static function (array $transaction) use ($recordsSearchLower): bool {
        $searchable = implode(' ', [
            (string) ($transaction['date'] ?? ''),
            (string) ($transaction['type'] ?? ''),
            (string) ($transaction['party'] ?? ''),
            (string) ($transaction['amount'] ?? ''),
            (string) ($transaction['note'] ?? ''),
        ]);

        return str_contains(strtolower($searchable), $recordsSearchLower);
    }));
}
$invoicesDisplay = [];
foreach ($invoices as $idx => $invoice) {
    $total = (float) ($invoice['total'] ?? 0);
    $paid = (float) ($invoice['paid'] ?? 0);
    $remaining = (float) ($invoice['remaining'] ?? max(0, $total - $paid));
    $invoice['idx'] = $idx;
    $invoice['remaining'] = $remaining;
    $invoice['payment_status'] = invoice_payment_status($invoice);

    if ($recordsSearch !== '') {
        $statusKey = $invoice['payment_status'] === 'paid' ? 'status_paid' : 'status_unpaid';
        $searchable = implode(' ', [
            (string) ($invoice['number'] ?? ''),
            (string) ($invoice['company'] ?? ''),
            (string) ($invoice['project'] ?? ''),
            (string) ($invoice['invoice_date'] ?? ''),
            (string) ($invoice['created_at'] ?? ''),
            app_t($statusKey),
        ]);

        if (!str_contains(strtolower($searchable), $recordsSearchLower)) {
            continue;
        }
    }

    $invoicesDisplay[] = $invoice;
}
$invoicesDisplay = array_reverse($invoicesDisplay);
$pendingInvoice = $_SESSION['pending_invoice'] ?? null;
$whatsappLink = normalize_stored_whatsapp_link((string) ($whatsappLink ?: ($_SESSION['whatsapp_link'] ?? '')));
$totalInvoices = array_sum(array_column($invoices, 'total'));
$openBalance = array_sum(array_map(static fn(array $invoice): float => (float) ($invoice['remaining'] ?? max(0, (float) ($invoice['total'] ?? 0) - (float) ($invoice['paid'] ?? 0))), $invoices));
$activeProjects = count(array_filter($projects, static fn(array $project): bool => $project['status'] !== 'منتهي'));
$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week'));
$monthStart = date('Y-m-01');
$summarizeInvoices = static function (array $invoices, string $startDate, string $endDate): array {
    $summary = [
        'count' => 0,
        'sales' => 0.0,
        'outstanding' => 0.0,
    ];

    foreach ($invoices as $invoice) {
        $invoiceDate = (string) ($invoice['invoice_date'] ?? '');
        if ($invoiceDate < $startDate || $invoiceDate > $endDate) {
            continue;
        }

        $total = (float) ($invoice['total'] ?? 0);
        $paid = (float) ($invoice['paid'] ?? 0);

        $summary['count']++;
        $summary['sales'] += $paid;
        $summary['outstanding'] += (float) ($invoice['remaining'] ?? max(0, $total - $paid));
    }

    return $summary;
};
$todaySummary = $summarizeInvoices($invoices, $today, $today);
$weekSummary = $summarizeInvoices($invoices, $weekStart, $today);
$monthSummary = $summarizeInvoices($invoices, $monthStart, $today);
$allTimeCollected = array_sum(array_map(static fn(array $invoice): float => (float) ($invoice['paid'] ?? 0), $invoices));
$customers = [];
$deletedCustomerKeys = $_SESSION['deleted_customer_keys'];

foreach ($_SESSION['customer_directory'] as $key => $customer) {
    if (isset($deletedCustomerKeys[$key])) {
        continue;
    }

    $customers[$key] = customer_blank_record(
        (string) ($customer['key'] ?? $key),
        (string) ($customer['name'] ?? app_t('unknown_customer')),
        (string) ($customer['phone'] ?? ''),
        (string) ($customer['created_at'] ?? '')
    );
}

foreach ($invoices as $idx => $invoice) {
    $customerName = trim((string) ($invoice['project'] ?? ''));
    if ($customerName === '') {
        $customerName = app_t('unknown_customer');
    }
    $customerPhone = auth_normalize_phone((string) ($invoice['phone'] ?? ''));
    $customerKey = customer_key($customerName, $customerPhone);

    if (isset($deletedCustomerKeys[$customerKey])) {
        continue;
    }

    if (!isset($customers[$customerKey])) {
        $customers[$customerKey] = customer_blank_record($customerKey, $customerName, $customerPhone);
    }

    $total = (float) ($invoice['total'] ?? 0);
    $paid = (float) ($invoice['paid'] ?? 0);
    $remaining = (float) ($invoice['remaining'] ?? max(0, $total - $paid));
    $invoiceDate = (string) ($invoice['invoice_date'] ?? '');
    $invoice['idx'] = $idx;
    $invoice['remaining'] = $remaining;
    $invoice['payment_status'] = invoice_payment_status($invoice);

    $customers[$customerKey]['invoice_count']++;
    $customers[$customerKey]['collected'] += $paid;
    $customers[$customerKey]['invoiced'] += $total;
    $customers[$customerKey]['outstanding'] += $remaining;
    $customers[$customerKey]['invoices'][] = $invoice;

    if ($invoiceDate !== '') {
        if ($customers[$customerKey]['first_date'] === '' || $invoiceDate < $customers[$customerKey]['first_date']) {
            $customers[$customerKey]['first_date'] = $invoiceDate;
        }

        if ($invoiceDate > $customers[$customerKey]['last_date']) {
            $customers[$customerKey]['last_date'] = $invoiceDate;
        }
    }
}

$customersList = array_values($customers);
usort($customersList, static function (array $first, array $second): int {
    return [$second['last_date'], $second['invoice_count']] <=> [$first['last_date'], $first['invoice_count']];
});

$selectedCustomerKey = (string) ($_GET['customer'] ?? '');
$selectedCustomer = $selectedCustomerKey !== '' && isset($customers[$selectedCustomerKey]) ? $customers[$selectedCustomerKey] : null;

if ($selectedCustomer !== null) {
    $selectedCustomer['invoices'] = array_reverse($selectedCustomer['invoices']);
}

$customerTotals = [
    'count' => count($customersList),
    'active' => count(array_filter($customersList, static fn(array $customer): bool => (int) $customer['invoice_count'] > 0)),
    'invoiced' => array_sum(array_map(static fn(array $customer): float => (float) $customer['invoiced'], $customersList)),
    'outstanding' => array_sum(array_map(static fn(array $customer): float => (float) $customer['outstanding'], $customersList)),
];

$topCustomers = array_values(array_filter($customersList, static fn(array $customer): bool => (int) $customer['invoice_count'] > 0));
usort($topCustomers, static function (array $first, array $second): int {
    return [$second['invoice_count'], $second['collected']] <=> [$first['invoice_count'], $first['collected']];
});
$topCustomers = array_slice($topCustomers, 0, 8);

if ($activePage === 'invoice_view') {
    $invoiceIndexRaw = (string) ($_GET['invoice'] ?? '');
    $viewInvoice = null;
    $viewInvoiceIndex = null;

    if ($invoiceIndexRaw !== '' && ctype_digit($invoiceIndexRaw)) {
        $viewInvoiceIndex = (int) $invoiceIndexRaw;
        if (isset($invoices[$viewInvoiceIndex])) {
            $viewInvoice = $invoices[$viewInvoiceIndex];
            $viewInvoice['idx'] = $viewInvoiceIndex;
            $viewInvoice['remaining'] = (float) ($viewInvoice['remaining'] ?? max(0, (float) ($viewInvoice['total'] ?? 0) - (float) ($viewInvoice['paid'] ?? 0)));
            $viewInvoice['payment_status'] = invoice_payment_status($viewInvoice);
        }
    }

    if ($viewInvoice === null) {
        http_response_code(404);
    }

    $viewInvoiceTitle = $viewInvoice !== null ? (string) ($viewInvoice['number'] ?? app_t('view_invoice')) : app_t('invoice_not_found');
    $viewInvoiceWhatsappLink = $viewInvoice !== null ? invoice_whatsapp_link($viewInvoice) : '';
    ?>
<!doctype html>
<html lang="<?= h(app_lang()) ?>" dir="<?= h(app_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($viewInvoiceTitle) ?></title>
    <link rel="stylesheet" href="styles.css?v=invoice-button-left-20260711">
</head>
<body class="invoice-standalone-page">
    <main class="invoice-standalone-shell">
        <header class="invoice-standalone-toolbar">
            <div>
                <p class="eyebrow"><?= h(app_t('view_invoice')) ?></p>
                <h1><?= h($viewInvoiceTitle) ?></h1>
            </div>
            <div class="invoice-standalone-actions">
                <a class="secondary-button" href="index.php?page=records"><?= h(app_t('back_to_records')) ?></a>
                <?php if ($viewInvoice !== null): ?>
                    <a class="action-btn action-whatsapp" href="<?= h($viewInvoiceWhatsappLink) ?>" target="_blank" rel="noopener"><?= h(app_t('whatsapp')) ?></a>
                    <button type="button" class="action-btn action-print" onclick="window.print()"><?= h(app_t('print')) ?></button>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($viewInvoice === null): ?>
            <section class="empty-state">
                <h2><?= h(app_t('invoice_not_found')) ?></h2>
                <p><?= h(app_t('invoice_not_found_hint')) ?></p>
            </section>
        <?php else: ?>
            <section class="invoice-standalone-view" aria-label="<?= h(app_t('view_invoice')) ?>">
                <?= render_invoice_paper($viewInvoice) ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
    <?php
    exit;
}
?>
<!doctype html>
<html lang="<?= h(app_lang()) ?>" dir="<?= h(app_dir()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(app_t('invoice_system')) ?></title>
    <link rel="stylesheet" href="styles.css?v=invoice-button-left-20260711">
</head>
<body class="app-page <?= h($activePage) ?>-page">
    <div class="app-shell">
        <aside class="sidebar" aria-label="<?= h(app_t('sidebar_label')) ?>">
            <div class="brand">
                <img src="assets/mark.svg" alt="" width="42" height="42">
                <div>
                    <strong><?= h(app_t('app_name')) ?></strong>
                    <span><?= h(app_t('app_version')) ?></span>
                </div>
            </div>
            <nav>
                <a href="index.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><?= h(app_t('dashboard')) ?></a>
                <a href="index.php?page=invoice" class="<?= $activePage === 'invoice' ? 'active' : '' ?>"><?= h(app_t('create_invoice')) ?></a>
                <a href="customers.php" class="<?= $activePage === 'customers' ? 'active' : '' ?>"><?= h(app_t('manage_customers')) ?></a>
                <a href="index.php?page=records" class="<?= $activePage === 'records' ? 'active' : '' ?>"><?= h(app_t('records')) ?></a>
                <a href="settings.php" class="<?= $activePage === 'settings' ? 'active' : '' ?>"><?= h(app_t('settings')) ?></a>
                <a href="logout.php"><?= h(app_t('logout')) ?></a>
            </nav>
            <?= app_language_switch() ?>
        </aside>

        <main>
            <section id="page-top" class="topbar">
                <div>
                    <?php if ($pageTitle[0] !== ''): ?>
                        <p class="eyebrow"><?= h($pageTitle[0]) ?></p>
                    <?php endif; ?>
                    <h1><?= h($pageTitle[1]) ?></h1>
                    <p class="user-line"><?= h(app_t('welcome_mr')) ?> <?= h($currentUserFirstName) ?></p>
                </div>
            </section>

            <?php if ($flash !== ''): ?>
                <div class="notice" role="status"><?= h($flash) ?></div>
            <?php endif; ?>

            <?php if ($activePage === 'dashboard'): ?>
            <section class="dashboard-section">
                <div class="dashboard-section-head">
                    <div>
                        <p class="eyebrow"><?= h(app_t('quick_actions')) ?></p>
                        <h2><?= h(app_t('quick_actions_title')) ?></h2>
                    </div>
                    <span><?= h(app_t('quick_actions_subtitle')) ?></span>
                </div>
                <div class="dashboard-actions" aria-label="<?= h(app_t('quick_actions')) ?>">
                    <a class="action-card accent-green" href="index.php?page=invoice">
                        <span><?= h(app_t('quick_actions')) ?></span>
                        <strong><?= h(app_t('create_invoice')) ?></strong>
                        <small><?= h(app_t('create_invoice_hint')) ?></small>
                    </a>
                    <a class="action-card accent-blue" href="customers.php">
                        <span><?= h(app_t('customer_area')) ?></span>
                        <strong><?= h(app_t('manage_customers')) ?></strong>
                        <small><?= h(app_t('customers_card_hint')) ?></small>
                    </a>
                    <a class="action-card accent-amber" href="settings.php">
                        <span><?= h(app_t('system_area')) ?></span>
                        <strong><?= h(app_t('settings')) ?></strong>
                        <small><?= h(app_t('settings_card_hint')) ?></small>
                    </a>
                    <a class="action-card accent-red" href="index.php?page=records">
                        <span><?= h(app_t('tracking')) ?></span>
                        <strong><?= h(app_t('records')) ?></strong>
                        <small><?= h(app_t('records_hint')) ?></small>
                    </a>
                </div>
            </section>

            <section class="dashboard-section">
                <div class="dashboard-section-head">
                    <div>
                        <p class="eyebrow"><?= h(app_t('dashboard_summary')) ?></p>
                        <h2><?= h(app_t('financial_summary_title')) ?></h2>
                    </div>
                    <span><?= h(app_t('financial_summary_subtitle')) ?></span>
                </div>
                <div class="metrics dashboard-metrics" aria-label="<?= h(app_t('dashboard_summary')) ?>">
                    <article class="metric accent-green">
                        <span><?= h(app_t('invoices_summary')) ?></span>
                        <strong><?= h((string) $todaySummary['count']) ?></strong>
                        <small><?= h(app_t('invoices_summary_hint')) ?></small>
                        <dl class="metric-breakdown">
                            <div><dt><?= h(app_t('period_today')) ?></dt><dd><?= h((string) $todaySummary['count']) ?></dd></div>
                            <div><dt><?= h(app_t('period_week')) ?></dt><dd><?= h((string) $weekSummary['count']) ?></dd></div>
                            <div><dt><?= h(app_t('period_month')) ?></dt><dd><?= h((string) $monthSummary['count']) ?></dd></div>
                        </dl>
                    </article>
                    <article class="metric accent-blue">
                        <span><?= h(app_t('collected_money')) ?></span>
                        <strong><?= money((float) $todaySummary['sales']) ?></strong>
                        <small><?= h(app_t('collected_money_hint')) ?></small>
                        <dl class="metric-breakdown">
                            <div><dt><?= h(app_t('period_today')) ?></dt><dd><?= money((float) $todaySummary['sales']) ?></dd></div>
                            <div><dt><?= h(app_t('period_week')) ?></dt><dd><?= money((float) $weekSummary['sales']) ?></dd></div>
                            <div><dt><?= h(app_t('period_month')) ?></dt><dd><?= money((float) $monthSummary['sales']) ?></dd></div>
                        </dl>
                    </article>
                    <article class="metric accent-amber">
                        <span><?= h(app_t('outstanding_money')) ?></span>
                        <strong><?= money((float) $todaySummary['outstanding']) ?></strong>
                        <small><?= h(app_t('outstanding_money_hint')) ?></small>
                        <dl class="metric-breakdown">
                            <div><dt><?= h(app_t('period_today')) ?></dt><dd><?= money((float) $todaySummary['outstanding']) ?></dd></div>
                            <div><dt><?= h(app_t('period_week')) ?></dt><dd><?= money((float) $weekSummary['outstanding']) ?></dd></div>
                            <div><dt><?= h(app_t('period_month')) ?></dt><dd><?= money((float) $monthSummary['outstanding']) ?></dd></div>
                        </dl>
                    </article>
                </div>
            </section>

            <section class="dashboard-section">
                <div class="dashboard-section-head">
                    <div>
                        <p class="eyebrow"><?= h(app_t('reports')) ?></p>
                        <h2><?= h(app_t('customers_reports_title')) ?></h2>
                    </div>
                    <span><?= h(app_t('customers_reports_subtitle')) ?></span>
                </div>
                <div class="dashboard-grid">
                <section class="panel">
                    <div class="section-heading">
                        <p class="eyebrow"><?= h(app_t('top_customers')) ?></p>
                        <h2><?= h(app_t('top_customers_title')) ?></h2>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= h(app_t('customer_or_company')) ?></th>
                                    <th><?= h(app_t('invoice_count')) ?></th>
                                    <th><?= h(app_t('collected_amount')) ?></th>
                                    <th><?= h(app_t('remaining')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($topCustomers === []): ?>
                                    <tr>
                                        <td colspan="4" class="empty-table"><?= h(app_t('no_customers_yet')) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($topCustomers as $customer): ?>
                                    <tr>
                                        <td><?= h($customer['name']) ?></td>
                                        <td><span class="status-pill"><?= h((string) $customer['invoice_count']) ?></span></td>
                                        <td><?= money((float) $customer['collected']) ?></td>
                                        <td><?= money((float) $customer['outstanding']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel reports-panel">
                    <div class="section-heading">
                        <p class="eyebrow"><?= h(app_t('reports')) ?></p>
                        <h2><?= h(app_t('reports_title')) ?></h2>
                    </div>
                    <dl class="report-list">
                        <div>
                            <dt><?= h(app_t('total_invoiced')) ?></dt>
                            <dd><?= money((float) $totalInvoices) ?></dd>
                        </div>
                        <div>
                            <dt><?= h(app_t('all_time_collected')) ?></dt>
                            <dd><?= money((float) $allTimeCollected) ?></dd>
                        </div>
                        <div>
                            <dt><?= h(app_t('all_time_outstanding')) ?></dt>
                            <dd><?= money((float) $openBalance) ?></dd>
                        </div>
                    </dl>
                </section>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($activePage === 'invoice'): ?>
            <section class="work-grid invoice-workspace">
                <form id="invoice" class="panel invoice-form" method="post" action="index.php?page=invoice" enctype="multipart/form-data">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="create_invoice">
                    <div class="section-heading">
                        <p class="eyebrow"><?= h(app_t('invoice_data')) ?></p>
                        <h2><?= h(app_t('invoice_party_heading')) ?></h2>
                    </div>

                    <div class="field-row party-fields">
                        <label>
                            <?= h(app_t('from')) ?>
                            <input name="company" type="text" value="<?= h($currentUserName) ?>" placeholder="<?= h(app_t('from_placeholder')) ?>" required>
                        </label>
                        <label>
                            <?= h(app_t('to')) ?>
                            <input name="project" type="text" placeholder="<?= h(app_t('to_placeholder')) ?>" required>
                        </label>
                    </div>

                    <fieldset class="watermark-box">
                        <legend><?= h(app_t('watermark_title')) ?></legend>
                        <p class="watermark-note"><?= h(app_t('watermark_note')) ?></p>
                        <div class="field-row three">
                            <div class="upload-choice">
                                <span><?= h(app_t('upload_file')) ?></span>
                                <label class="upload-button" data-default-label="<?= h(app_t('choose_file')) ?>" data-selected-label="<?= h(app_t('file_selected')) ?>">
                                    <?= h(app_t('choose_file')) ?>
                                    <input name="watermark_file" type="file" accept="image/*,.pdf,.doc,.docx">
                                </label>
                            </div>
                            <div class="upload-choice">
                                <span><?= h(app_t('take_photo')) ?></span>
                                <label class="upload-button" data-default-label="<?= h(app_t('open_camera')) ?>" data-selected-label="<?= h(app_t('file_selected')) ?>">
                                    <?= h(app_t('open_camera')) ?>
                                    <input name="watermark_camera" type="file" accept="image/*" capture="environment">
                                </label>
                            </div>
                            <div class="upload-choice">
                                <span><?= h(app_t('signature_name')) ?></span>
                                <input name="watermark_text" type="text" placeholder="<?= h(app_t('signature_placeholder')) ?>">
                            </div>
                        </div>
                        <label class="check-line">
                            <input name="remove_background" type="checkbox" value="1">
                            <?= h(app_t('remove_background')) ?>
                        </label>
                    </fieldset>

                    <label>
                        <?= h(app_t('invoice_description')) ?>
                        <textarea class="description-box" name="description" rows="8" placeholder="<?= h(app_t('description_placeholder')) ?>"></textarea>
                    </label>

                    <div class="field-row three amount-fields">
                        <label>
                            <?= h(app_t('total_amount')) ?>
                            <input id="totalAmount" name="total_amount" type="number" min="0" step="0.01" value="" required>
                        </label>
                        <label>
                            <?= h(app_t('paid_amount')) ?>
                            <input id="paidAmount" name="paid_amount" type="number" min="0" step="0.01" value="">
                        </label>
                        <label>
                            <?= h(app_t('remaining')) ?>
                            <input id="remainingAmount" type="number" min="0" step="0.01" value="0" readonly>
                        </label>
                    </div>

                    <div class="field-row contact-fields">
                        <label>
                            <?= h(app_t('phone_number')) ?>
                            <input id="phoneInput" name="phone" type="tel" inputmode="tel" placeholder="96170123456" required>
                        </label>
                        <label>
                            <?= h(app_t('due_date')) ?>
                            <input name="due_date" type="date" value="<?= h(date('Y-m-d', strtotime('+7 days'))) ?>" required>
                        </label>
                    </div>

                    <div class="form-footer invoice-submit-footer">
                        <div class="live-total">
                            <span><?= h(app_t('remaining')) ?></span>
                            <strong id="liveTotal">0.00 $</strong>
                        </div>
                        <button type="submit"><?= h(app_t('prepare_invoice')) ?></button>
                    </div>
                </form>

                <section id="review" class="panel assistant-panel" aria-live="polite">
                    <div class="assistant-head">
                        <div class="bot-mark" aria-hidden="true"></div>
                        <div>
                            <p class="eyebrow"><?= h(app_t('assistant_review')) ?></p>
                            <h2><?= h(app_t('before_send')) ?></h2>
                        </div>
                    </div>

                    <?php if ($pendingInvoice): ?>
                        <?php
                            $pendingPaymentStatus = invoice_payment_status($pendingInvoice);
                            $pendingStatusKey = $pendingPaymentStatus === 'paid' ? 'status_paid' : 'status_unpaid';
                            $pendingStatusClass = $pendingPaymentStatus === 'paid' ? 'status-pill status-paid' : 'status-pill status-unpaid';
                        ?>
                        <div class="robot-message">
                            <div class="invoice-paper">
                                <header class="invoice-paper-header">
                                    <div class="invoice-brand">
                                        <h3><?= h(($pendingInvoice['watermark_text'] ?? '') !== '' ? $pendingInvoice['watermark_text'] : app_t('invoice')) ?></h3>
                                    </div>
                                    <div class="invoice-logo-box">
                                        <?php if (($pendingInvoice['watermark_file']['is_image'] ?? false) === true): ?>
                                            <img src="<?= h($pendingInvoice['watermark_file']['url']) ?>" alt="">
                                        <?php else: ?>
                                            <strong><?= h(($pendingInvoice['watermark_text'] ?? '') !== '' ? $pendingInvoice['watermark_text'] : app_t('invoice')) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                </header>

                                <section class="invoice-party-line">
                                    <div>
                                        <span><?= h(app_t('issued_from')) ?></span>
                                        <strong><?= h($pendingInvoice['company']) ?></strong>
                                    </div>
                                    <div class="invoice-party-recipient">
                                        <span><?= h(app_t('invoice_to')) ?></span>
                                        <strong><?= h($pendingInvoice['project']) ?></strong>
                                    </div>
                                </section>

                                <section class="invoice-number-line">
                                    <span><?= h(app_t('invoice_number')) ?></span>
                                    <strong><?= h($pendingInvoice['number']) ?></strong>
                                </section>

                                <section class="invoice-payment-status">
                                    <span><?= h(app_t('status')) ?></span>
                                    <strong class="<?= h($pendingStatusClass) ?>"><?= h(app_t($pendingStatusKey)) ?></strong>
                                </section>

                                <div class="invoice-rule"></div>

                                <section class="invoice-description-preview">
                                    <h4><?= h(app_t('invoice_description')) ?></h4>
                                    <div>
                                        <?php if (($pendingInvoice['watermark_file']['is_image'] ?? false) === true): ?>
                                            <img class="invoice-description-watermark invoice-description-watermark-logo" src="<?= h($pendingInvoice['watermark_file']['url']) ?>" alt="">
                                        <?php elseif (($pendingInvoice['watermark_text'] ?? '') !== ''): ?>
                                            <span class="invoice-description-watermark invoice-description-watermark-text"><?= h($pendingInvoice['watermark_text']) ?></span>
                                        <?php endif; ?>
                                        <span class="invoice-description-text"><?= nl2br(h($pendingInvoice['description'])) ?></span>
                                    </div>
                                </section>

                                <dl class="invoice-details">
                                    <div><dt><?= h(app_t('invoice_created_date')) ?></dt><dd><?= h($pendingInvoice['invoice_date'] ?? date('Y-m-d')) ?></dd></div>
                                </dl>

                                <section class="invoice-money-row" aria-label="<?= h(app_t('amount_details_label')) ?>">
                                    <div>
                                        <span><?= h(app_t('total_amount')) ?></span>
                                        <strong><?= money((float) $pendingInvoice['total']) ?></strong>
                                    </div>
                                    <div>
                                        <span><?= h(app_t('paid_amount')) ?></span>
                                        <strong><?= money((float) ($pendingInvoice['paid'] ?? 0)) ?></strong>
                                    </div>
                                    <div class="money-total">
                                        <span><?= h(app_t('remaining')) ?></span>
                                        <strong><?= money((float) ($pendingInvoice['remaining'] ?? $pendingInvoice['total'])) ?></strong>
                                    </div>
                                </section>
                            </div>
                        </div>
                        <div class="decision-row">
                            <form method="post">
                                <?= auth_csrf_input() ?>
                                <input type="hidden" name="action" value="accept_invoice">
                                <button class="accept" type="submit"><?= h(app_t('accept_invoice')) ?></button>
                            </form>
                            <form method="post">
                                <?= auth_csrf_input() ?>
                                <input type="hidden" name="action" value="reject_invoice">
                                <button class="reject" type="submit"><?= h(app_t('reject_invoice')) ?></button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <strong><?= h(app_t('no_pending_invoice')) ?></strong>
                            <span><?= h(app_t('pending_hint')) ?></span>
                        </div>
                    <?php endif; ?>
                </section>
            </section>
            <?php endif; ?>

            <?php if ($activePage === 'records'): ?>
            <section class="panel">
                <div class="section-heading">
                    <p class="eyebrow"><?= h(app_t('daily_transactions')) ?></p>
                    <h2><?= h(app_t('all_invoices')) ?></h2>
                </div>
                <form class="records-search" method="get" action="index.php">
                    <input type="hidden" name="page" value="records">
                    <input
                        type="search"
                        name="records_search"
                        value="<?= h($recordsSearch) ?>"
                        placeholder="<?= h(app_t('records_search_placeholder')) ?>"
                        aria-label="<?= h(app_t('records_search')) ?>"
                    >
                    <button type="submit"><?= h(app_t('search')) ?></button>
                    <?php if ($recordsSearch !== ''): ?>
                        <a class="secondary-button" href="index.php?page=records"><?= h(app_t('reset')) ?></a>
                    <?php endif; ?>
                </form>
                <div class="records-subsection">
                    <h3><?= h(app_t('all_invoices')) ?></h3>
                    <div class="table-wrap">
                        <table class="records-invoices-table">
                            <thead>
                                <tr>
                                    <th><?= h(app_t('invoice_number')) ?></th>
                                    <th><?= h(app_t('sender')) ?></th>
                                    <th><?= h(app_t('invoice_to')) ?></th>
                                    <th><?= h(app_t('total_amount')) ?></th>
                                    <th><?= h(app_t('paid_amount')) ?></th>
                                    <th><?= h(app_t('remaining')) ?></th>
                                    <th><?= h(app_t('invoice_created_date')) ?></th>
                                    <th><?= h(app_t('status')) ?></th>
                                    <th><?= h(app_t('actions')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($invoicesDisplay === []): ?>
                                    <tr>
                                        <td colspan="9" class="empty-table"><?= h(app_t('no_invoices_recorded')) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($invoicesDisplay as $invoice): ?>
                                    <?php
                                        $isPaid = (string) ($invoice['payment_status'] ?? 'unpaid') === 'paid';
                                        $statusKey = $isPaid ? 'status_paid' : 'status_unpaid';
                                        $statusClass = $isPaid ? 'status-pill status-paid' : 'status-pill status-unpaid';
                                        $invoiceWhatsappLink = invoice_whatsapp_link($invoice);
                                    ?>
                                    <tr>
                                        <td><?= h((string) ($invoice['number'] ?? '')) ?></td>
                                        <td><?= h((string) ($invoice['company'] ?? '')) ?></td>
                                        <td><?= h((string) ($invoice['project'] ?? '')) ?></td>
                                        <td><?= money((float) ($invoice['total'] ?? 0)) ?></td>
                                        <td><?= money((float) ($invoice['paid'] ?? 0)) ?></td>
                                        <td><?= money((float) ($invoice['remaining'] ?? 0)) ?></td>
                                        <td><?= h((string) ($invoice['invoice_date'] ?? '-')) ?></td>
                                        <td><span class="<?= h($statusClass) ?>"><?= h(app_t($statusKey)) ?></span></td>
                                        <td class="row-actions">
                                            <a class="action-btn action-whatsapp" href="<?= h($invoiceWhatsappLink) ?>" target="_blank" rel="noopener"><?= h(app_t('whatsapp')) ?></a>
                                            <a class="action-btn action-view" href="index.php?page=invoice_view&amp;invoice=<?= (int) $invoice['idx'] ?>" target="_blank" rel="noopener"><?= h(app_t('view_invoice')) ?></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php foreach ($invoicesDisplay as $invoice): ?>
                    <?= render_invoice_print_block($invoice) ?>
                <?php endforeach; ?>
                <?php foreach ($invoicesDisplay as $invoice): ?>
                    <?php $invoiceWhatsappLink = invoice_whatsapp_link($invoice); ?>
                    <div class="invoice-view-modal" id="invoice-view-<?= (int) $invoice['idx'] ?>" role="dialog" aria-modal="true" aria-labelledby="invoice-view-title-<?= (int) $invoice['idx'] ?>" hidden>
                        <div class="invoice-view-backdrop" data-close-invoice-view></div>
                        <div class="invoice-view-panel">
                            <div class="invoice-view-toolbar">
                                <div>
                                    <p class="eyebrow"><?= h(app_t('view_invoice')) ?></p>
                                    <h3 id="invoice-view-title-<?= (int) $invoice['idx'] ?>"><?= h((string) ($invoice['number'] ?? '')) ?></h3>
                                </div>
                                <div class="invoice-view-actions">
                                    <a class="action-btn action-whatsapp" href="<?= h($invoiceWhatsappLink) ?>" target="_blank" rel="noopener"><?= h(app_t('whatsapp')) ?></a>
                                    <button type="button" class="action-btn action-print" onclick="printInvoice(<?= (int) $invoice['idx'] ?>)"><?= h(app_t('print')) ?></button>
                                    <button type="button" class="action-btn action-close" data-close-invoice-view><?= h(app_t('close')) ?></button>
                                </div>
                            </div>
                            <div class="invoice-view-body">
                                <?= render_invoice_paper($invoice) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>

            <?php if ($activePage === 'customers'): ?>
                <?php if ($selectedCustomer === null): ?>
                    <section class="customers-overview">
                        <section class="customer-hero">
                            <div>
                                <p class="eyebrow"><?= h(app_t('customer_area')) ?></p>
                                <h2><?= h(app_t('customer_workspace_title')) ?></h2>
                                <span><?= h(app_t('customer_workspace_hint')) ?></span>
                            </div>
                            <dl class="customer-hero-stats">
                                <div>
                                    <dt><?= h(app_t('total_customers')) ?></dt>
                                    <dd><?= h((string) $customerTotals['count']) ?></dd>
                                </div>
                                <div>
                                    <dt><?= h(app_t('active_customers')) ?></dt>
                                    <dd><?= h((string) $customerTotals['active']) ?></dd>
                                </div>
                                <div>
                                    <dt><?= h(app_t('exchanged_money')) ?></dt>
                                    <dd><?= money((float) $customerTotals['invoiced']) ?></dd>
                                </div>
                                <div>
                                    <dt><?= h(app_t('outstanding_money')) ?></dt>
                                    <dd><?= money((float) $customerTotals['outstanding']) ?></dd>
                                </div>
                            </dl>
                        </section>

                        <form class="panel customer-add-form" method="post" action="customers.php">
                            <?= auth_csrf_input() ?>
                            <input type="hidden" name="action" value="add_customer">
                            <div class="section-heading customer-add-heading">
                                <div>
                                    <p class="eyebrow"><?= h(app_t('add_customer')) ?></p>
                                    <h2><?= h(app_t('add_customer_title')) ?></h2>
                                </div>
                                <span><?= h(app_t('add_customer_hint')) ?></span>
                            </div>
                            <div class="field-row">
                                <label>
                                    <?= h(app_t('customer_company')) ?>
                                    <input name="customer_name" type="text" autocomplete="organization" required>
                                </label>
                                <label>
                                    <?= h(app_t('phone_number')) ?>
                                    <input name="customer_phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="96170123456" required>
                                </label>
                            </div>
                            <div class="form-footer customer-add-footer">
                                <span><?= h(app_t('add_customer_footer')) ?></span>
                                <button type="submit"><?= h(app_t('add_customer_button')) ?></button>
                            </div>
                        </form>

                        <?php if ($customersList === []): ?>
                            <section class="panel">
                                <div class="empty-state">
                                    <strong><?= h(app_t('customer_empty_title')) ?></strong>
                                    <span><?= h(app_t('customer_empty_hint')) ?></span>
                                </div>
                            </section>
                        <?php else: ?>
                            <div class="customer-card-grid">
                                <?php foreach ($customersList as $customer): ?>
                                    <article class="customer-card">
                                        <div class="customer-card-head">
                                            <div class="customer-avatar"><?= h(customer_initial((string) $customer['name'])) ?></div>
                                            <div>
                                                <span><?= h(app_t('customer_company')) ?></span>
                                                <strong><?= h((string) $customer['name']) ?></strong>
                                                <small><?= h((string) ($customer['phone'] !== '' ? $customer['phone'] : app_t('no_phone_number'))) ?></small>
                                            </div>
                                            <b><?= h((string) $customer['invoice_count']) ?></b>
                                        </div>
                                        <dl class="customer-card-stats">
                                            <div>
                                                <dt><?= h(app_t('invoice_count')) ?></dt>
                                                <dd><?= h((string) $customer['invoice_count']) ?></dd>
                                            </div>
                                            <div>
                                                <dt><?= h(app_t('exchanged_money')) ?></dt>
                                                <dd><?= money((float) $customer['invoiced']) ?></dd>
                                            </div>
                                            <div>
                                                <dt><?= h(app_t('outstanding_money')) ?></dt>
                                                <dd><?= money((float) $customer['outstanding']) ?></dd>
                                            </div>
                                        </dl>
                                        <div class="customer-card-actions">
                                            <a class="customer-open" href="customers.php?customer=<?= h((string) $customer['key']) ?>"><?= h(app_t('open_customer')) ?></a>
                                            <details class="customer-edit-collapse">
                                                <summary><?= h(app_t('edit_customer')) ?></summary>
                                                <form class="customer-edit-form" method="post" action="customers.php">
                                                    <?= auth_csrf_input() ?>
                                                    <input type="hidden" name="action" value="update_customer">
                                                    <input type="hidden" name="customer_key" value="<?= h((string) $customer['key']) ?>">
                                                    <input type="hidden" name="old_customer_name" value="<?= h((string) $customer['name']) ?>">
                                                    <input type="hidden" name="old_customer_phone" value="<?= h((string) $customer['phone']) ?>">
                                                    <input type="hidden" name="return_to" value="list">
                                                    <div class="field-row customer-edit-fields">
                                                        <label>
                                                            <?= h(app_t('edit_customer_name')) ?>
                                                            <input name="customer_name" type="text" value="<?= h((string) $customer['name']) ?>" required>
                                                        </label>
                                                        <label>
                                                            <?= h(app_t('phone_number')) ?>
                                                            <input name="customer_phone" type="tel" value="<?= h((string) $customer['phone']) ?>" inputmode="tel" required>
                                                        </label>
                                                    </div>
                                                    <button class="edit-button" type="submit"><?= h(app_t('save_customer_changes')) ?></button>
                                                </form>
                                            </details>
                                            <form method="post" action="customers.php">
                                                <?= auth_csrf_input() ?>
                                                <input type="hidden" name="action" value="delete_customer">
                                                <input type="hidden" name="customer_key" value="<?= h((string) $customer['key']) ?>">
                                                <button class="danger-button" type="submit"><?= h(app_t('delete_customer')) ?></button>
                                            </form>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="customer-detail">
                        <a class="secondary-button back-link" href="customers.php"><?= h(app_t('back_to_customers')) ?></a>

                        <section class="panel customer-profile">
                            <div class="customer-profile-main">
                                <div class="customer-profile-identity">
                                    <div>
                                        <p class="eyebrow"><?= h(app_t('customer_details')) ?></p>
                                        <h2><?= h((string) $selectedCustomer['name']) ?></h2>
                                        <span class="customer-phone-line"><?= h((string) ($selectedCustomer['phone'] !== '' ? $selectedCustomer['phone'] : app_t('no_phone_number'))) ?></span>
                                    </div>
                                </div>
                                <dl class="customer-detail-metrics">
                                    <div>
                                        <dt><?= h(app_t('invoice_count')) ?></dt>
                                        <dd><?= h((string) $selectedCustomer['invoice_count']) ?></dd>
                                    </div>
                                    <div>
                                        <dt><?= h(app_t('exchanged_money')) ?></dt>
                                        <dd><?= money((float) $selectedCustomer['invoiced']) ?></dd>
                                    </div>
                                    <div>
                                        <dt><?= h(app_t('paid_amount')) ?></dt>
                                        <dd><?= money((float) $selectedCustomer['collected']) ?></dd>
                                    </div>
                                    <div>
                                        <dt><?= h(app_t('outstanding_money')) ?></dt>
                                        <dd><?= money((float) $selectedCustomer['outstanding']) ?></dd>
                                    </div>
                                </dl>
                            </div>
                            <div class="customer-profile-side">
                                <form class="customer-edit-form customer-edit-form-always" method="post" action="customers.php">
                                    <?= auth_csrf_input() ?>
                                    <input type="hidden" name="action" value="update_customer">
                                    <input type="hidden" name="customer_key" value="<?= h((string) $selectedCustomer['key']) ?>">
                                    <input type="hidden" name="old_customer_name" value="<?= h((string) $selectedCustomer['name']) ?>">
                                    <input type="hidden" name="old_customer_phone" value="<?= h((string) $selectedCustomer['phone']) ?>">
                                    <input type="hidden" name="return_to" value="detail">
                                    <div class="field-row customer-edit-fields">
                                        <label>
                                            <?= h(app_t('edit_customer_name')) ?>
                                            <input name="customer_name" type="text" value="<?= h((string) $selectedCustomer['name']) ?>" required>
                                        </label>
                                        <label>
                                            <?= h(app_t('phone_number')) ?>
                                            <input name="customer_phone" type="tel" value="<?= h((string) $selectedCustomer['phone']) ?>" inputmode="tel" required>
                                        </label>
                                    </div>
                                    <button class="edit-button" type="submit"><?= h(app_t('save_customer_changes')) ?></button>
                                </form>
                                <dl class="customer-profile-list">
                                    <div>
                                        <dt><?= h(app_t('first_deal')) ?></dt>
                                        <dd><?= h((string) ($selectedCustomer['first_date'] !== '' ? $selectedCustomer['first_date'] : '-')) ?></dd>
                                    </div>
                                    <div>
                                        <dt><?= h(app_t('last_deal')) ?></dt>
                                        <dd><?= h((string) ($selectedCustomer['last_date'] !== '' ? $selectedCustomer['last_date'] : '-')) ?></dd>
                                    </div>
                                </dl>
                                <form method="post" action="customers.php">
                                    <?= auth_csrf_input() ?>
                                    <input type="hidden" name="action" value="delete_customer">
                                    <input type="hidden" name="customer_key" value="<?= h((string) $selectedCustomer['key']) ?>">
                                    <button class="danger-button customer-delete-wide" type="submit"><?= h(app_t('delete_customer')) ?></button>
                                </form>
                            </div>
                        </section>

                        <section class="panel">
                            <div class="section-heading customer-log-heading">
                                <div>
                                    <p class="eyebrow"><?= h(app_t('movement_log')) ?></p>
                                    <h2><?= h(app_t('all_customer_operations')) ?></h2>
                                </div>
                                <span><?= h(app_t('all_customer_operations_hint')) ?></span>
                            </div>
                            <div class="table-wrap">
                                <table class="customer-operations-table">
                                    <thead>
                                        <tr>
                                            <th><?= h(app_t('invoice_number')) ?></th>
                                            <th><?= h(app_t('invoice_created_date')) ?></th>
                                            <th><?= h(app_t('total_amount')) ?></th>
                                            <th><?= h(app_t('paid_amount')) ?></th>
                                            <th><?= h(app_t('remaining')) ?></th>
                                            <th><?= h(app_t('status')) ?></th>
                                            <th><?= h(app_t('actions')) ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($selectedCustomer['invoices'] === []): ?>
                                            <tr>
                                                <td colspan="7" class="empty-table"><?= h(app_t('customer_no_operations')) ?></td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($selectedCustomer['invoices'] as $invoice): ?>
                                            <?php
                                                $isPaid = (string) ($invoice['payment_status'] ?? 'unpaid') === 'paid';
                                                $statusKey = $isPaid ? 'status_paid' : 'status_unpaid';
                                                $statusClass = $isPaid ? 'status-pill status-paid' : 'status-pill status-unpaid';
                                                $invoiceWhatsappLink = invoice_whatsapp_link($invoice);
                                            ?>
                                            <tr>
                                                <td><?= h((string) ($invoice['number'] ?? '')) ?></td>
                                                <td><?= h((string) ($invoice['invoice_date'] ?? '-')) ?></td>
                                                <td><?= money((float) ($invoice['total'] ?? 0)) ?></td>
                                                <td><?= money((float) ($invoice['paid'] ?? 0)) ?></td>
                                                <td><?= money((float) ($invoice['remaining'] ?? 0)) ?></td>
                                                <td><span class="<?= h($statusClass) ?>"><?= h(app_t($statusKey)) ?></span></td>
                                                <td class="row-actions">
                                                    <a class="action-btn action-whatsapp" href="<?= h($invoiceWhatsappLink) ?>" target="_blank" rel="noopener"><?= h(app_t('whatsapp')) ?></a>
                                                    <a class="action-btn action-view" href="index.php?page=invoice_view&amp;invoice=<?= (int) $invoice['idx'] ?>" target="_blank" rel="noopener"><?= h(app_t('view_invoice')) ?></a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php foreach ($selectedCustomer['invoices'] as $invoice): ?>
                                <?= render_invoice_print_block($invoice) ?>
                            <?php endforeach; ?>
                            <?php foreach ($selectedCustomer['invoices'] as $invoice): ?>
                                <?php $invoiceWhatsappLink = invoice_whatsapp_link($invoice); ?>
                                <div class="invoice-view-modal" id="invoice-view-<?= (int) $invoice['idx'] ?>" role="dialog" aria-modal="true" aria-labelledby="invoice-view-title-<?= (int) $invoice['idx'] ?>" hidden>
                                    <div class="invoice-view-backdrop" data-close-invoice-view></div>
                                    <div class="invoice-view-panel">
                                        <div class="invoice-view-toolbar">
                                            <div>
                                                <p class="eyebrow"><?= h(app_t('view_invoice')) ?></p>
                                                <h3 id="invoice-view-title-<?= (int) $invoice['idx'] ?>"><?= h((string) ($invoice['number'] ?? '')) ?></h3>
                                            </div>
                                            <div class="invoice-view-actions">
                                                <a class="action-btn action-whatsapp" href="<?= h($invoiceWhatsappLink) ?>" target="_blank" rel="noopener"><?= h(app_t('whatsapp')) ?></a>
                                                <button type="button" class="action-btn action-print" onclick="printInvoice(<?= (int) $invoice['idx'] ?>)"><?= h(app_t('print')) ?></button>
                                                <button type="button" class="action-btn action-close" data-close-invoice-view><?= h(app_t('close')) ?></button>
                                            </div>
                                        </div>
                                        <div class="invoice-view-body">
                                            <?= render_invoice_paper($invoice) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    </section>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($activePage === 'settings'): ?>
            <section class="settings-grid">
                <form class="panel settings-card" method="post" action="settings.php">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="section-heading">
                        <p class="eyebrow"><?= h(app_t('settings_account')) ?></p>
                        <h2><?= h(app_t('settings_profile_title')) ?></h2>
                        <span><?= h(app_t('settings_profile_hint')) ?></span>
                    </div>
                    <div class="field-row">
                        <label>
                            <?= h(app_t('company_name')) ?>
                            <input name="full_name" type="text" value="<?= h($currentUserName) ?>" autocomplete="organization" required>
                        </label>
                        <label>
                            <?= h(app_t('phone_number')) ?>
                            <input name="phone_number" type="tel" value="<?= h($currentUserPhone) ?>" inputmode="tel" autocomplete="tel" placeholder="96170123456" required>
                        </label>
                    </div>
                    <div class="settings-note">
                        <?= h(app_t('settings_login_note')) ?>
                    </div>
                    <div class="form-footer settings-footer">
                        <span><?= h(app_t('settings_profile_footer')) ?></span>
                        <button type="submit"><?= h(app_t('save_changes')) ?></button>
                    </div>
                </form>

                <form class="panel settings-card" method="post" action="settings.php">
                    <?= auth_csrf_input() ?>
                    <input type="hidden" name="action" value="update_password">
                    <div class="section-heading">
                        <p class="eyebrow"><?= h(app_t('password')) ?></p>
                        <h2><?= h(app_t('settings_password_title')) ?></h2>
                        <span><?= h(app_t('settings_password_hint')) ?></span>
                    </div>
                    <label>
                        <?= h(app_t('current_password')) ?>
                        <input name="current_password" type="password" autocomplete="current-password" required>
                    </label>
                    <div class="field-row">
                        <label>
                            <?= h(app_t('new_password')) ?>
                            <input name="new_password" type="password" autocomplete="new-password" minlength="6" required>
                        </label>
                        <label>
                            <?= h(app_t('confirm_password')) ?>
                            <input name="confirm_password" type="password" autocomplete="new-password" minlength="6" required>
                        </label>
                    </div>
                    <div class="form-footer settings-footer">
                        <span><?= h(app_t('settings_password_footer')) ?></span>
                        <button type="submit"><?= h(app_t('change_password')) ?></button>
                    </div>
                </form>
            </section>
            <?php endif; ?>
        </main>
    </div>
    <script src="script.js?v=invoice-standalone-page-20260709"></script>
</body>
</html>
