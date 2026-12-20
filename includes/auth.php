<?php
/* Authentication + authorization guards for the three modules. */

const ROLE_CONFIG = [
    'student' => ['table' => 'stud_students', 'name' => 'full_name', 'active' => 'status',    'login' => 'student/login.php', 'home' => 'student/dashboard.php', 'label' => 'Student'],
    'staff'   => ['table' => 'users',         'name' => 'name',      'active' => 'status',    'login' => 'staff/login.php',   'home' => 'staff/dashboard.php',   'label' => 'Staff'],
    'admin'   => ['table' => 'admins',        'name' => 'username',  'active' => 'is_active', 'login' => 'admin/login.php',   'home' => 'admin/dashboard.php',   'label' => 'Administrator'],
];

/* Used only to burn the same CPU time when a username does not exist. */
const DUMMY_HASH = '$2y$10$lFmAKpaASvWVWxy3ZZGxYOWg4MPtekDYbqET/WgKwHiTIhSlIAyui';

const LOGIN_NOTICES = [
    'expired'   => ['warning', 'Your session expired. Please log in again.'],
    'denied'    => ['warning', 'Please log in to continue.'],
    'loggedout' => ['success', 'You have been logged out.'],
];

function session_timeout(): int
{
    return max(300, (int)env('SESSION_TIMEOUT', '3600'));
}

function send_no_cache_headers(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

/**
 * Verifies credentials. Returns the user row on success or an error string.
 * Prepared statement + password_verify(); same generic message for unknown user / wrong password.
 */
function attempt_login(string $role, string $username, string $password)
{
    $cfg = ROLE_CONFIG[$role];
    if (strlen($username) > 100 || strlen($password) > 200) {
        return 'Invalid username or password.';
    }
    $row  = db_row("SELECT * FROM {$cfg['table']} WHERE username = ? LIMIT 1", [$username]);
    $hash = $row['password'] ?? DUMMY_HASH;
    $ok   = password_verify($password, $hash);
    if (!$row || !$ok) {
        return 'Invalid username or password.';
    }
    if ((int)$row[$cfg['active']] !== 1) {
        return 'This account has been deactivated. Please contact the administrator.';
    }
    if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
        db_exec("UPDATE {$cfg['table']} SET password = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), (int)$row['id']]);
    }
    if ($role === 'admin') {
        db_exec('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [(int)$row['id']]);
    }
    return $row;
}

/** Guard for every protected page. Returns the current user (without password hash). */
function require_login(string $role): array
{
    $cfg = ROLE_CONFIG[$role];
    role_session_start($role);
    send_no_cache_headers();

    $deny = static function (string $msg) use ($cfg) {
        auth_logout();
        header('Location: ' . url($cfg['login']) . '?msg=' . $msg);
        exit;
    };

    $sessRole = $_SESSION['role'] ?? null;
    if ($sessRole !== $role || empty($_SESSION['uid'])) {
        if ($sessRole === null) {
            $deny('denied');            // anonymous visitor: drop the empty session
        }
        // A valid session of ANOTHER role (e.g. replayed cookie): refuse, but never destroy it.
        session_write_close();
        header('Location: ' . url($cfg['login']) . '?msg=denied');
        exit;
    }
    if (time() - (int)($_SESSION['last'] ?? 0) > session_timeout()) {
        $deny('expired');
    }
    $user = db_row("SELECT * FROM {$cfg['table']} WHERE id = ? AND {$cfg['active']} = 1 LIMIT 1", [(int)$_SESSION['uid']]);
    if (!$user) {
        $deny('denied');
    }
    $_SESSION['last'] = time();
    unset($user['password']);
    $user['display_name'] = $user[$cfg['name']];
    return $user;
}

/** On login/signup pages: send already-authenticated users to their dashboard. */
function redirect_if_logged_in(string $role): void
{
    if (($_SESSION['role'] ?? null) === $role && !empty($_SESSION['uid'])
        && time() - (int)($_SESSION['last'] ?? 0) <= session_timeout()) {
        header('Location: ' . url(ROLE_CONFIG[$role]['home']));
        exit;
    }
}

/** Logout endpoint body: only a POST with a valid CSRF token ends the session. */
function handle_logout(string $role): void
{
    role_session_start($role);
    if (is_post()) {
        csrf_verify();
        auth_logout();
        header('Location: ' . url(ROLE_CONFIG[$role]['login']) . '?msg=loggedout');
        exit;
    }
    header('Location: ' . url(ROLE_CONFIG[$role]['home']));
    exit;
}

function login_notice_from_query(): ?array
{
    $m = $_GET['msg'] ?? '';
    return (is_string($m) && isset(LOGIN_NOTICES[$m])) ? LOGIN_NOTICES[$m] : null;
}
