<?php
require_once __DIR__ . '/../includes/bootstrap.php';
role_session_start('admin');
redirect_if_logged_in('admin');

$error = '';
$username = '';
if (is_post()) {
    csrf_verify();
    $username = post_str('username');
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $res = attempt_login('admin', $username, $password);
        if (is_array($res)) {
            auth_login('admin', (int)$res['id']);
            redirect('admin/dashboard.php');
        }
        $error = $res;
    }
}
$notice = login_notice_from_query();
$noAdmin = false;
try {
    $noAdmin = admin_count() === 0;
} catch (Throwable $ex) {
    $noAdmin = false;
}
render_header('Administrator Login');
?>
<section class="card narrow">
    <h1>Administrator Login</h1>
    <p class="muted">Restricted area. Administrator credentials are separate from student and staff accounts.</p>
    <?php if ($noAdmin): ?><div class="alert alert-warning">No administrator exists yet. Create the first one with <code>php scripts/create_admin.php</code> (see README).</div><?php endif; ?>
    <?php if ($notice && !$error): ?><div class="alert alert-<?= e($notice[0]) ?>"><?= e($notice[1]) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Username<input type="text" name="username" value="<?= e($username) ?>" maxlength="100" required autofocus autocomplete="username"></label>
        <label>Password<input type="password" name="password" maxlength="200" required autocomplete="current-password"></label>
        <button class="btn btn-block" type="submit">Log in</button>
    </form>
    <p class="center small"><a href="<?= e(url('home.php')) ?>">Home</a></p>
</section>
<?php render_footer();
