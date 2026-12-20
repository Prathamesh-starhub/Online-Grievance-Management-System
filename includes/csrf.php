<?php
/* CSRF protection: one random token per session, checked on every POST. */

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('CSRF token requested without an active session.');
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Aborts with HTTP 403 unless the request carries a valid token. */
function csrf_verify(): void
{
    $sent  = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf'] ?? '';
    if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
        abort(403, 'Your security token is invalid or has expired. Please go back, reload the page and try again.');
    }
}
