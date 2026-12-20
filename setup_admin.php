<?php
/**
 * One-time web setup for the FIRST administrator.
 * Disabled unless SETUP_TOKEN (>= 16 characters) is set in .env, and permanently
 * refuses to run once any administrator exists. Remove SETUP_TOKEN afterwards.
 */
require_once __DIR__ . '/includes/bootstrap.php';
role_session_start('admin');

$token = (string)env('SETUP_TOKEN', '');
if (strlen($token) < 16) {
    abort(403, 'Web setup is disabled. Set SETUP_TOKEN (16+ characters) in .env, or run "php scripts/create_admin.php" from the command line.');
}
if (admin_count() > 0) {
    abort(403, 'Setup is already complete: an administrator exists. Remove SETUP_TOKEN from .env.');
}
$errors = [];
$username = '';
$email = '';
if (is_post()) {
    csrf_verify();
    $given = (string)($_POST['setup_token'] ?? '');
    $username = post_str('username');
    $email = post_str('email');
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['confirm_password'] ?? '');
    if (!hash_equals($token, $given)) {
        $errors[] = 'The setup token is incorrect.';
    } elseif ($pw !== $pw2) {
        $errors[] = 'Password and confirmation do not match.';
    } else {
        $errors = create_admin_account($username, $email, $pw);
        if (!$errors) {
            flash('success', 'Administrator created. Remove SETUP_TOKEN from .env, then log in.');
            redirect('admin/login.php');
        }
    }
}
render_header('First Administrator Setup');
?>
<section class="card narrow">
    <h1>Create the first administrator</h1>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label>Setup token (from .env)<input type="password" name="setup_token" required></label>
        <label>Username<input type="text" name="username" value="<?= e($username) ?>" maxlength="30" required></label>
        <label>E-mail<input type="email" name="email" value="<?= e($email) ?>" maxlength="100" required></label>
        <label>Password (min. 10 characters)<input type="password" name="password" minlength="10" maxlength="72" required autocomplete="new-password"></label>
        <label>Confirm password<input type="password" name="confirm_password" minlength="10" maxlength="72" required autocomplete="new-password"></label>
        <button class="btn btn-block" type="submit">Create administrator</button>
    </form>
</section>
<?php render_footer();
