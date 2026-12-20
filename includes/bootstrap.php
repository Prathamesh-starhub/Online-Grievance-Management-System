<?php
/* Loaded first by every entry script. */
define('ROOT_DIR', str_replace('\\', '/', dirname(__DIR__)));
define('STORAGE_DIR', ROOT_DIR . '/storage');
define('UPLOAD_DIR', STORAGE_DIR . '/uploads');

require_once __DIR__ . '/env.php';
load_env(ROOT_DIR . '/.env');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/notify.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/grievance_view.php';
require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/admin_setup.php';

error_reporting(E_ALL);
ini_set('display_errors', env_bool('APP_DEBUG') ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kolkata') ?: 'Asia/Kolkata');

if (PHP_SAPI !== 'cli') {
    ob_start();
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
}

set_exception_handler(static function (Throwable $e) {
    error_log('[ICAN] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    $detail = env_bool('APP_DEBUG') ? ' ' . $e->getMessage() : '';
    render_header('Error');
    echo '<section class="card narrow center"><h1>Something went wrong</h1><p>An unexpected error occurred. Please try again later.'
        . e($detail) . '</p><p><a class="btn" href="' . e(url('home.php')) . '">Back to home</a></p></section>';
    render_footer();
    exit;
});
