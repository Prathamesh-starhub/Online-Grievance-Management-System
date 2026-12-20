<?php
/* Shared constants and small utility functions. */

const CATEGORIES = [
    'academic'       => 'Academic Issue',
    'infrastructure' => 'Infrastructure Problem',
    'faculty'        => 'Faculty / Staff Related',
    'administrative' => 'Administrative Issue',
    'other'          => 'Other',
];
const STATUSES = [
    'pending'     => 'Pending',
    'in_progress' => 'In Progress',
    'resolved'    => 'Resolved',
];
const COURSES = ['CO', 'AIML', 'EE', 'ENTC', 'CE', 'ME'];
const GENDERS = ['Male', 'Female', 'Other'];
const STAFF_BRANCHES = ['CO', 'AIML', 'EE', 'ENTC', 'CE', 'ME', 'General'];

/* ---------- output / URLs ---------- */

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Base URL path of the application (e.g. "/ICAN/" or "/"), derived from the running script. */
function app_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $base = '/';
    if (PHP_SAPI === 'cli') {
        return $base;
    }
    $script = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $root   = str_replace('\\', '/', (string)realpath(ROOT_DIR));
    $name   = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
    if ($script !== '' && strncasecmp($script, $root . '/', strlen($root) + 1) === 0) {
        $rel = substr($script, strlen($root) + 1);
        if (strcasecmp(substr($name, -(strlen($rel) + 1)), '/' . $rel) === 0) {
            $base = substr($name, 0, strlen($name) - strlen($rel));
            return $base;
        }
    }
    $dir = rtrim(str_replace('\\', '/', dirname($name)), '/');
    $base = ($dir === '' ? '' : $dir) . '/';
    return $base;
}

function url(string $path = ''): string
{
    return app_base() . ltrim($path, '/');
}

function asset(string $path): string
{
    return app_base() . 'assets/' . ltrim($path, '/');
}

/** Redirect to an internal path only (never to user-supplied URLs). */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- request helpers ---------- */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function get_str(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Positive integer from GET/POST or 0 when missing/invalid. */
function int_param(array $source, string $key): int
{
    $v = $source[$key] ?? '';
    if (is_string($v) && ctype_digit($v) && strlen($v) <= 10) {
        return (int)$v;
    }
    return 0;
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function qs(array $params): string
{
    $params = array_filter($params, static function ($v) {
        return $v !== '' && $v !== null;
    });
    return $params ? '?' . http_build_query($params) : '';
}

/* ---------- flash messages ---------- */

function flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }
}

function consume_flash(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['flash'])) {
        return [];
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- labels / formatting ---------- */

function category_label(?string $key): string
{
    return CATEGORIES[$key] ?? ucfirst((string)$key);
}

function status_label(?string $key): string
{
    return STATUSES[$key] ?? ucfirst((string)$key);
}

function status_badge(?string $status): string
{
    $s = isset(STATUSES[$status]) ? $status : 'pending';
    return '<span class="badge badge-' . e($s) . '">' . e(STATUSES[$s]) . '</span>';
}

function fmt_dt(?string $ts): string
{
    if (!$ts) {
        return '—';
    }
    $t = strtotime($ts);
    return $t ? date('d M Y, h:i A', $t) : e($ts);
}

function fmt_date(?string $ts): string
{
    if (!$ts) {
        return '—';
    }
    $t = strtotime($ts);
    return $t ? date('d M Y', $t) : e($ts);
}

function selected($a, $b): string
{
    return (string)$a === (string)$b ? ' selected' : '';
}

function checked(bool $c): string
{
    return $c ? ' checked' : '';
}

/* ---------- pagination ---------- */

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return ['total' => $total, 'per' => $perPage, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $perPage];
}

function pagination_html(array $p, array $params, string $path): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $out = '<nav class="pagination" aria-label="Pagination">';
    $link = static function (int $n, string $label, bool $active = false, bool $disabled = false) use ($params, $path) {
        if ($disabled) {
            return '<span class="page disabled">' . e($label) . '</span>';
        }
        $cls = 'page' . ($active ? ' active' : '');
        return '<a class="' . $cls . '" href="' . e(url($path) . qs(array_merge($params, ['page' => $n]))) . '">' . e($label) . '</a>';
    };
    $out .= $link($p['page'] - 1, 'Previous', false, $p['page'] <= 1);
    $start = max(1, $p['page'] - 2);
    $end   = min($p['pages'], $p['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $out .= $link($i, (string)$i, $i === $p['page']);
    }
    $out .= $link($p['page'] + 1, 'Next', false, $p['page'] >= $p['pages']);
    return $out . '</nav>';
}

/* ---------- validation helpers ---------- */

function valid_username(string $u): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_.]{3,30}$/', $u);
}

function valid_email_addr(string $e): bool
{
    return str_len($e) <= 100 && filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

function normalize_phone(string $p): string
{
    return preg_replace('/[\s\-()]/', '', $p);
}

function valid_phone(string $p): bool
{
    return (bool)preg_match('/^\+?[0-9]{10,13}$/', $p);
}

/** Returns an error message or '' when the password is acceptable. */
function password_problem(string $pw): string
{
    if (strlen($pw) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (strlen($pw) > 72) {
        return 'Password must not be longer than 72 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        return 'Password must contain at least one letter and one number.';
    }
    return '';
}

function is_duplicate_key(Throwable $e): bool
{
    return $e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062;
}

/* ---------- error pages ---------- */

function abort(int $code, string $message): void
{
    http_response_code($code);
    render_header('Error ' . $code);
    echo '<section class="card narrow center"><h1>' . e($code) . '</h1><p>' . e($message) . '</p>'
        . '<p><a class="btn" href="' . e(url('home.php')) . '">Back to home</a></p></section>';
    render_footer();
    exit;
}

function fatal_error(string $message, int $code = 500): void
{
    abort($code, $message);
}

/* ---------- history helper text ---------- */

function history_text(array $h): string
{
    switch ($h['action']) {
        case 'submitted':
            return 'Grievance submitted';
        case 'status_changed':
            return 'Status changed from ' . status_label($h['old_status']) . ' to ' . status_label($h['new_status']);
        case 'response_added':
            return 'Response added';
        case 'reassigned':
            return 'Category changed' . (!empty($h['note']) ? ' (' . $h['note'] . ')' : '');
        default:
            return ucfirst(str_replace('_', ' ', (string)$h['action']));
    }
}
