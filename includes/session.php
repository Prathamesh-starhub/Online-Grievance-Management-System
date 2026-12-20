<?php
/**
 * Independent sessions per role. Each role uses its OWN session cookie
 * (ICAN_STUDENT / ICAN_STAFF / ICAN_ADMIN), so a student or staff session
 * can never be mistaken for an administrator session.
 */
const ROLES = ['student', 'staff', 'admin'];

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function role_session_start(string $role): void
{
    if (!in_array($role, ROLES, true)) {
        throw new InvalidArgumentException('Unknown role');
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === 'ICAN_' . strtoupper($role)) {
            return;
        }
        session_write_close();
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('ICAN_' . strtoupper($role));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => app_base(),
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Marks the session as authenticated for $role. Always issues a fresh session id. */
function auth_login(string $role, int $userId): void
{
    role_session_start($role);
    session_regenerate_id(true);
    $_SESSION = [
        'role'  => $role,
        'uid'   => $userId,
        'last'  => time(),
        'csrf'  => bin2hex(random_bytes(32)),
    ];
}

function auth_logout(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}
