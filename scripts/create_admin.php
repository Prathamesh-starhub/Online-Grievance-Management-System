<?php
/**
 * Create an administrator account from the command line.
 *   php scripts/create_admin.php
 *   php scripts/create_admin.php --username=principal --email=principal@example.com
 * The password is typed at the prompt (or taken from the ICAN_ADMIN_PASSWORD
 * environment variable for automated installs). It is never stored in a file.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}
require_once __DIR__ . '/../includes/bootstrap.php';

$opts = getopt('', ['username::', 'email::']);

function ask(string $label, bool $hidden = false): string
{
    echo $label;
    if ($hidden && DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec')) {
        shell_exec('stty -echo 2>/dev/null');
        $v = trim((string)fgets(STDIN));
        shell_exec('stty echo 2>/dev/null');
        echo PHP_EOL;
        return $v;
    }
    return trim((string)fgets(STDIN));
}

$username = $opts['username'] ?? ask('Administrator username: ');
$email    = $opts['email'] ?? ask('Administrator e-mail: ');
$password = getenv('ICAN_ADMIN_PASSWORD') ?: '';
if ($password === '') {
    $password = ask('Password (min. 10 chars, letters + numbers): ', true);
    $confirm  = ask('Confirm password: ', true);
    if ($password !== $confirm) {
        fwrite(STDERR, "Passwords do not match.\n");
        exit(1);
    }
}
$errors = create_admin_account($username, $email, $password);
if ($errors) {
    foreach ($errors as $er) {
        fwrite(STDERR, "- $er\n");
    }
    exit(1);
}
echo "Administrator '$username' created. You can now log in at /admin/login.php\n";
