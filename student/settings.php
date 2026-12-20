<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
$errors = [];

if (is_post()) {
    csrf_verify();
    $action = post_str('action');
    if ($action === 'prefs') {
        db_exec('UPDATE stud_students SET notify_email = ? WHERE id = ?', [isset($_POST['notify_email']) ? 1 : 0, (int)$user['id']]);
        flash('success', 'Notification preferences saved.');
        redirect('student/settings.php');
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $con = (string)($_POST['confirm_password'] ?? '');
        $hash = (string)db_val('SELECT password FROM stud_students WHERE id = ?', [(int)$user['id']]);
        if (!password_verify($cur, $hash)) {
            $errors[] = 'Your current password is incorrect.';
        } elseif ($p = password_problem($new)) {
            $errors[] = $p;
        } elseif ($new !== $con) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            db_exec('UPDATE stud_students SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
            redirect('student/settings.php');
        }
    }
}
$mailOn = setting('email_notifications', '0') === '1' && mail_configured();
render_header('Settings', 'student', 'settings', $user);
?>
<div class="two-col">
<section class="card">
    <h2>Notification preferences</h2>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="prefs">
        <p class="muted">In-app notifications are always on (see the Notifications page).</p>
        <label class="check"><input type="checkbox" name="notify_email" value="1"<?= checked((int)$user['notify_email'] === 1) ?>> E-mail me when my grievance status changes or I receive a response</label>
        <?php if (!$mailOn): ?><p class="alert alert-info">E-mail updates are not currently enabled by the administrator, so this preference has no effect yet.</p><?php endif; ?>
        <button class="btn" type="submit">Save preferences</button>
    </form>
</section>
<section class="card">
    <h2>Change password</h2>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>New password<input type="password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
        <label>Confirm new password<input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
        <button class="btn" type="submit">Change password</button>
    </form>
</section>
</div>
<?php render_footer();
