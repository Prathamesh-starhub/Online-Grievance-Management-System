<?php
/* Database layer: one mysqli connection, prepared statements only. */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }
    try {
        $conn = new mysqli(
            env('DB_HOST', 'localhost'),
            env('DB_USER', 'root'),
            env('DB_PASS', ''),
            env('DB_NAME', 'onlinegrievancesystem'),
            (int)env('DB_PORT', '3306')
        );
        $conn->set_charset('utf8mb4');
        $conn->query("SET time_zone = '" . date('P') . "'");
    } catch (mysqli_sql_exception $e) {
        error_log('[ICAN] Database connection failed: ' . $e->getMessage());
        $detail = env_bool('APP_DEBUG') ? ' (' . $e->getMessage() . ')' : '';
        fatal_error('The application could not connect to the database. Check the settings in .env, make sure MySQL is running and that database.sql has been imported.' . $detail, 503);
    }
    return $conn;
}

/** Prepare + bind + execute. Parameter types are inferred (int/float/string). */
function db_run(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = '';
        $vals  = [];
        foreach ($params as $p) {
            if (is_bool($p)) {
                $p = (int)$p;
            }
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
            $vals[] = $p;
        }
        $stmt->bind_param($types, ...$vals);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    $stmt = db_run($sql, $params);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_row(string $sql, array $params = []): ?array
{
    $rows = db_all($sql, $params);
    return $rows[0] ?? null;
}

function db_val(string $sql, array $params = [])
{
    $row = db_row($sql, $params);
    return $row ? reset($row) : null;
}

/** Runs INSERT/UPDATE/DELETE and returns the number of affected rows. */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db_run($sql, $params);
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

function db_insert(string $sql, array $params = []): int
{
    $stmt = db_run($sql, $params);
    $id = (int)db()->insert_id;
    $stmt->close();
    return $id;
}

function db_transaction(callable $fn)
{
    $c = db();
    $c->begin_transaction();
    try {
        $result = $fn();
        $c->commit();
        return $result;
    } catch (Throwable $e) {
        $c->rollback();
        throw $e;
    }
}

/* ---------- application settings (admin editable) ---------- */

function app_settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [
            'allow_student_registration' => '1',
            'email_notifications'        => '0',
            'max_upload_mb'              => '5',
            'contact_email'              => '',
        ];
        try {
            foreach (db_all('SELECT setting_key, setting_value FROM app_settings') as $r) {
                $cache[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) {
            error_log('[ICAN] Could not read app_settings: ' . $e->getMessage());
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $s = app_settings();
    return $s[$key] ?? $default;
}
