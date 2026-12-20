<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('staff');
$errors = [];
if (is_post()) {
    csrf_verify();
    $cur = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $con = (string)($_POST['confirm_password'] ?? '');
    $hash = (string)db_val('SELECT password FROM users WHERE id = ?', [(int)$user['id']]);
    if (!password_verify($cur, $hash)) {
        $errors[] = 'Your current password is incorrect.';
    } elseif ($p = password_problem($new)) {
        $errors[] = $p;
    } elseif ($new !== $con) {
        $errors[] = 'New password and confirmation do not match.';
    } else {
        db_exec('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
        session_regenerate_id(true);
        flash('success', 'Password changed successfully.');
        redirect('staff/account.php');
    }
}
render_header('My Account', 'staff', 'account', $user);
?>
<div class="two-col">
<section class="card">
    <h1>My account</h1>
    <dl class="meta stacked">
        <div><dt>Name</dt><dd><?= e($user['name']) ?></dd></div>
        <div><dt>Username</dt><dd><?= e($user['username']) ?></dd></div>
        <div><dt>Designation</dt><dd><?= e($user['designation']) ?></dd></div>
        <div><dt>Branch</dt><dd><?= e($user['branch']) ?></dd></div>
        <div><dt>E-mail</dt><dd><?= e($user['email']) ?></dd></div>
        <div><dt>Mobile</dt><dd><?= e($user['mobile']) ?></dd></div>
        <div><dt>Assigned category</dt><dd><strong><?= e(category_label($user['grievance_type'])) ?></strong></dd></div>
    </dl>
    <p class="muted small">Profile details and the assigned category are managed by the administrator.</p>
</section>
<section class="card">
    <h2>Change password</h2>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>New password<input type="password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
        <label>Confirm new password<input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
        <button class="btn" type="submit">Change password</button>
    </form>
</section>
</div>
<?php render_footer();
