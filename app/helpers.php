<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    $base = defined('APP_BASE_URL')
        ? APP_BASE_URL
        : rtrim(str_replace('index.php', '', $_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function normalize_email(string $email): string
{
    return mb_strtolower(trim($email));
}

function password_hash_algorithm(): string|int
{
    return in_array('argon2id', password_algos(), true) ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
}

function password_hash_options(): array
{
    return password_hash_algorithm() === (defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : null)
        ? ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1]
        : [];
}

function password_meets_registration_policy(string $password): bool
{
    return preg_match('/\\p{L}/u', $password) === 1
        && preg_match('/\\p{N}/u', $password) === 1
        && preg_match('/[\\p{P}\\p{S}]/u', $password) === 1;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function require_csrf(): void
{
    $submitted = (string) ($_POST['_csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        require APP_ROOT . '/views/errors/session_expired.php';
        exit;
    }
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $message;
}

function old(array $values, string $key): string
{
    return e((string) ($values[$key] ?? ''));
}

function valid_date(string $value): bool
{
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function valid_money_amount(string $value): bool
{
    return preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value) === 1 && (float) $value > 0;
}
