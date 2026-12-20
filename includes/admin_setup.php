<?php
/* First-administrator creation, shared by scripts/create_admin.php (CLI) and setup_admin.php (token-protected web page). */

function admin_count(): int
{
    return (int)db_val('SELECT COUNT(*) FROM admins');
}

/** @return string[] list of validation errors (empty on success) */
function create_admin_account(string $username, string $email, string $password): array
{
    $errors = [];
    if (!valid_username($username)) {
        $errors[] = 'Username must be 3-30 characters (letters, numbers, dot, underscore).';
    }
    if (!valid_email_addr($email)) {
        $errors[] = 'Enter a valid e-mail address.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Administrator password must be at least 10 characters long.';
    } elseif ($p = password_problem($password)) {
        $errors[] = $p;
    }
    if ($errors) {
        return $errors;
    }
    try {
        db_insert(
            'INSERT INTO admins (username, email, password, is_active) VALUES (?, ?, ?, 1)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
    } catch (Throwable $e) {
        if (is_duplicate_key($e)) {
            return ['An administrator with that username or e-mail already exists.'];
        }
        throw $e;
    }
    return [];
}
