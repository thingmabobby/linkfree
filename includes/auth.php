<?php

declare(strict_types=1);

/**
 * Course/demo admin: plaintext password in source is not OK for production;
 * use password_hash() + env/config for real deployments.
 */
const ADMIN_PASSWORD = 'Idontcare!';

function auth_bootstrap(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function is_admin_authenticated(): bool
{
    auth_bootstrap();
    return !empty($_SESSION['admin_authenticated']);
}

function require_admin(): void
{
    auth_bootstrap();
    if (!is_admin_authenticated()) {
        require_once __DIR__ . '/paths.php';
        header('Location: ' . app_url('admin/login.php'), true, 302);
        exit;
    }
}

function admin_login(string $password): bool
{
    auth_bootstrap();
    if (hash_equals($password, ADMIN_PASSWORD)) {
        $_SESSION['admin_authenticated'] = true;
        return true;
    }
    return false;
}

function admin_logout(): void
{
    auth_bootstrap();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    auth_bootstrap();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(?string $token): bool
{
    auth_bootstrap();
    if ($token === null || $token === '' || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $message): void
{
    auth_bootstrap();
    $_SESSION['flash'] = $message;
}

function take_flash(): ?string
{
    auth_bootstrap();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $m = (string) $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $m;
}
