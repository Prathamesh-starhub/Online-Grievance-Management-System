<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
$errors = [];
$v = [
    'full_name' => $user['full_name'], 'gender' => $user['gender'], 'mobile_number' => $user['mobile_number'],
    'course' => $user['course'], 'email' => $user['email'],
];
if (is_post()) {
    csrf_verify();
    foreach ($v as $k => $_) {
        $v[$k] = post_str($k);
    }
    $v['mobile_number'] = normalize_phone($v['mobile_number']);
    if (str_len($v['full_name']) < 2 || str_len($v['full_name']) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }
    if (!in_array($v['gender'], GENDERS, true)) {
        $errors[] = 'Please select a gender.';
    }
    if (!valid_phone($v['mobile_number'])) {
        $errors[] = 'Enter a valid mobile number (10-13 digits).';
    }
    if (!in_array($v['course'], COURSES, true)) {
        $errors[] = 'Please select your course.';
    }
    if (!valid_email_addr($v['email'])) {
        $errors[] = 'Enter a valid e-mail address.';
    }
    if (!$errors && db_val('SELECT COUNT(*) FROM stud_students WHERE email = ? AND id <> ?', [$v['email'], (int)$user['id']])) {
        $errors[] = 'That e-mail address is used by another account.';
    }
    if (!$errors) {
        try {
            db_exec('UPDATE stud_students SET full_name = ?, gender = ?, mobile_number = ?, course = ?, email = ? WHERE id = ?',
                [$v['full_name'], $v['gender'], $v['mobile_number'], $v['course'], $v['email'], (int)$user['id']]);
            flash('success', 'Profile updated.');
            redirect('student/profile.php');
        } catch (mysqli_sql_exception $ex) {
            if (!is_duplicate_key($ex)) {
                throw $ex;
            }
            $errors[] = 'That e-mail address is used by another account.';
        }
    }
}
render_header('My Profile', 'student', 'profile', $user);
?>
<section class="card narrow wide">
    <h1>My Profile</h1>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label>Username<input type="text" value="<?= e($user['username']) ?>" disabled></label>
        <label>Enrollment number<input type="text" value="<?= e($user['enrollment_number']) ?>" disabled></label>
        <label class="span2">Full name<input type="text" name="full_name" value="<?= e($v['full_name']) ?>" maxlength="100" required></label>
        <label>Gender<select name="gender"><?php foreach (GENDERS as $g): ?><option<?= selected($v['gender'], $g) ?>><?= e($g) ?></option><?php endforeach; ?></select></label>
        <label>Course<select name="course"><?php foreach (COURSES as $c): ?><option<?= selected($v['course'], $c) ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
        <label>Mobile number<input type="tel" name="mobile_number" value="<?= e($v['mobile_number']) ?>" maxlength="20" required></label>
        <label>E-mail<input type="email" name="email" value="<?= e($v['email']) ?>" maxlength="100" required></label>
        <div class="span2"><button class="btn" type="submit">Save profile</button></div>
    </form>
    <p class="muted small">Member since <?= e(fmt_date($user['created_at'])) ?>. Username and enrollment number cannot be changed.</p>
</section>
<?php render_footer();
