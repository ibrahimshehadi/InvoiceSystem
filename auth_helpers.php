<?php
declare(strict_types=1);

function auth_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function auth_normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }

    if (str_starts_with($digits, '0')) {
        $digits = '961' . substr($digits, 1);
    }

    return $digits;
}

function auth_is_valid_phone(string $phone): bool
{
    $length = strlen($phone);

    return $length >= 8 && $length <= 15;
}

function auth_whatsapp_url(string $phone, string $message): string
{
    $normalizedPhone = auth_normalize_phone($phone);
    $query = $normalizedPhone === '' ? [] : ['phone' => $normalizedPhone];
    $query['text'] = $message;

    return 'https://api.whatsapp.com/send?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function auth_sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = (string) $user['full_name'];
    unset($_SESSION['csrf_token']);
}

function auth_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function auth_csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . auth_h(auth_csrf_token()) . '">';
}

function auth_csrf_is_valid(): bool
{
    $submittedToken = $_POST['csrf_token'] ?? null;

    return is_string($submittedToken) && hash_equals(auth_csrf_token(), $submittedToken);
}
