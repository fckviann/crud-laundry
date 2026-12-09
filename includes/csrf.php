<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (function_exists('start_secure_session')) {
        start_secure_session();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): bool
{
    if (function_exists('start_secure_session')) {
        start_secure_session();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $submitted = $_POST['_csrf_token'] ?? '';
    $stored = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($submitted) || !is_string($stored) || $submitted === '' || $stored === '') {
        return false;
    }
    return hash_equals($stored, $submitted);
}

function require_valid_csrf(string $redirectTo = ''): void
{
    if (!verify_csrf()) {
        set_flash('danger', 'Permintaan tidak valid atau sesi telah kedaluwarsa. Silakan coba lagi.');
        if ($redirectTo !== '') {
            redirect($redirectTo);
        }
        http_response_code(403);
        exit('Token CSRF tidak valid.');
    }
}
