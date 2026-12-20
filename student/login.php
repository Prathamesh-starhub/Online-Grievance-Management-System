<?php
require_once __DIR__ . '/../includes/bootstrap.php';
role_session_start('student');
redirect_if_logged_in('student');

$error = '';
$username = '';
if (is_post()) {
    csrf_verify();
    $username = post_str('username');
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $res = attempt_login('student', $username, $password);
        if (is_array($res)) {
            auth_login('student', (int)$res['id']);
            redirect('student/dashboard.php');
        }
        $error = $res;
    }
}
$notice = login_notice_from_query();
render_header('Student Login');
?>
<section class="card narrow">
    <h1>Student Login</h1>
    <p class="muted">Log in to submit and track your grievances.</p>
    <?php if ($notice && !$error): ?><div class="alert alert-<?= e($notice[0]) ?>"><?= e($notice[1]) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <label>Username<input type="text" name="username" value="<?= e($username) ?>" maxlength="100" required autofocus autocomplete="username"></label>
        <label>Password<input type="password" name="password" maxlength="200" required autocomplete="current-password"></label>
        <button class="btn btn-block" type="submit">Log in</button>
    </form>
    <p class="center small">New student? <a href="<?= e(url('student/signup.php')) ?>">Create an account</a> &middot; <a href="<?= e(url('home.php')) ?>">Home</a></p>
</section>
<?php render_footer();
