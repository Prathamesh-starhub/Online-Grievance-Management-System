<?php
/**
 * Minimal .env loader. Real environment variables win over the .env file.
 * Values containing '#' or spaces must be wrapped in quotes.
 */
$GLOBALS['__ICAN_ENV'] = [];

function load_env(string $path): void
{
    if (!is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        if (!preg_match('/^([A-Za-z0-9_]+)\s*=\s*(.*)$/', $line, $m)) {
            continue;
        }
        $val = trim($m[2]);
        if ($val !== '' && ($val[0] === '"' || $val[0] === "'")) {
            $quote = $val[0];
            $end = strrpos($val, $quote);
            $val = ($end > 0) ? substr($val, 1, $end - 1) : substr($val, 1);
        } else {
            $val = trim(preg_replace('/\s+#.*$/', '', $val));
        }
        $GLOBALS['__ICAN_ENV'][$m[1]] = $val;
    }
}

function env(string $key, ?string $default = null): ?string
{
    $real = getenv($key);
    if ($real !== false && $real !== '') {
        return $real;
    }
    if (array_key_exists($key, $GLOBALS['__ICAN_ENV'])) {
        return $GLOBALS['__ICAN_ENV'][$key];
    }
    return $default;
}

function env_bool(string $key, bool $default = false): bool
{
    $v = env($key);
    if ($v === null || $v === '') {
        return $default;
    }
    return in_array(strtolower($v), ['1', 'true', 'yes', 'on'], true);
}
