<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');
$errors = [];

if (is_post()) {
    csrf_verify();
    $action = post_str('action');
    if ($action === 'app') {
        $mb = int_param($_POST, 'max_upload_mb');
        $contact = post_str('contact_email');
        if ($mb < 1 || $mb > 10) {
            $errors[] = 'Maximum attachment size must be between 1 and 10 MB.';
        }
        if ($contact !== '' && !valid_email_addr($contact)) {
            $errors[] = 'Enter a valid contact e-mail address or leave it empty.';
        }
        if (!$errors) {
            $vals = [
                'allow_student_registration' => isset($_POST['allow_student_registration']) ? '1' : '0',
                'email_notifications'        => isset($_POST['email_notifications']) ? '1' : '0',
                'max_upload_mb'              => (string)$mb,
                'contact_email'              => $contact,
            ];
            foreach ($vals as $k => $val) {
                db_exec('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $val]);
            }
            flash('success', 'Settings saved.');
            redirect('admin/settings.php');
        }
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $con = (string)($_POST['confirm_password'] ?? '');
        $hash = (string)db_val('SELECT password FROM admins WHERE id = ?', [(int)$user['id']]);
        if (!password_verify($cur, $hash)) {
            $errors[] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 10) {
            $errors[] = 'Administrator password must be at least 10 characters long.';
        } elseif ($pp = password_problem($new)) {
            $errors[] = $pp;
        } elseif ($new !== $con) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            db_exec('UPDATE admins SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
            redirect('admin/settings.php');
        }
    }
}
$s = app_settings();
render_header('Settings', 'admin', 'settings', $user);
?>
<?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="two-col">
<section class="card">
    <h2>Application settings</h2>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="app">
        <label class="check"><input type="checkbox" name="allow_student_registration" value="1"<?= checked($s['allow_student_registration'] === '1') ?>> Allow new student registrations</label>
        <label class="check"><input type="checkbox" name="email_notifications" value="1"<?= checked($s['email_notifications'] === '1') ?>> Send e-mail updates to students (requires SMTP configuration and the student's opt-in)</label>
        <label>Maximum attachment size (MB, 1-10)<input type="number" name="max_upload_mb" min="1" max="10" value="<?= e($s['max_upload_mb']) ?>" required>
            <small>Effective limit on this server: <?= e(upload_limit_text()) ?> (also limited by PHP's upload_max_filesize / post_max_size).</small></label>
        <label>Contact e-mail (optional)<input type="email" name="contact_email" value="<?= e($s['contact_email']) ?>" maxlength="100"></label>
        <button class="btn" type="submit">Save settings</button>
    </form>
    <h3>E-mail (SMTP) status</h3>
    <?php if (mail_configured()): ?>
        <p class="alert alert-success">SMTP is configured (server <code><?= e(env('SMTP_HOST')) ?></code>). Credentials are read from <code>.env</code> and are never shown here.</p>
    <?php else: ?>
        <p class="alert alert-warning">SMTP is not configured. Edit <code>.env</code> (see <code>.env.example</code>) to enable e-mail features.</p>
    <?php endif; ?>
</section>
<section class="card">
    <h2>My administrator account</h2>
    <dl class="meta stacked"><div><dt>Username</dt><dd><?= e($user['username']) ?></dd></div><div><dt>E-mail</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Last login</dt><dd><?= e(fmt_dt($user['last_login_at'])) ?></dd></div></dl>
    <h3>Change password</h3>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>New password (min. 10 characters)<input type="password" name="new_password" minlength="10" maxlength="72" required autocomplete="new-password"></label>
        <label>Confirm new password<input type="password" name="confirm_password" minlength="10" maxlength="72" required autocomplete="new-password"></label>
        <button class="btn" type="submit">Change password</button>
    </form>
</section>
</div>
<?php render_footer();
