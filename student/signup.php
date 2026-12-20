<?php
require_once __DIR__ . '/../includes/bootstrap.php';
role_session_start('student');
redirect_if_logged_in('student');

$open = setting('allow_student_registration', '1') === '1';
$errors = [];
$v = ['full_name' => '', 'gender' => '', 'enrollment_number' => '', 'mobile_number' => '', 'course' => '', 'username' => '', 'email' => ''];

if (is_post() && $open) {
    csrf_verify();
    foreach ($v as $k => $_) {
        $v[$k] = post_str($k);
    }
    $v['mobile_number'] = normalize_phone($v['mobile_number']);
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (str_len($v['full_name']) < 2 || str_len($v['full_name']) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }
    if (!in_array($v['gender'], GENDERS, true)) {
        $errors[] = 'Please select a gender.';
    }
    if (!preg_match('/^[A-Za-z0-9\/\-_.]{3,50}$/', $v['enrollment_number'])) {
        $errors[] = 'Enrollment number must be 3-50 characters (letters, numbers, / - _ .).';
    }
    if (!valid_phone($v['mobile_number'])) {
        $errors[] = 'Enter a valid mobile number (10-13 digits).';
    }
    if (!in_array($v['course'], COURSES, true)) {
        $errors[] = 'Please select your course.';
    }
    if (!valid_username($v['username'])) {
        $errors[] = 'Username must be 3-30 characters (letters, numbers, dot, underscore).';
    }
    if (!valid_email_addr($v['email'])) {
        $errors[] = 'Enter a valid e-mail address.';
    }
    if ($p = password_problem($password)) {
        $errors[] = $p;
    } elseif ($password !== $confirm) {
        $errors[] = 'Password and confirmation do not match.';
    }

    if (!$errors) {
        if (db_val('SELECT COUNT(*) FROM stud_students WHERE username = ?', [$v['username']])) {
            $errors[] = 'That username is already taken.';
        }
        if (db_val('SELECT COUNT(*) FROM stud_students WHERE email = ?', [$v['email']])) {
            $errors[] = 'An account with that e-mail already exists.';
        }
        if (db_val('SELECT COUNT(*) FROM stud_students WHERE enrollment_number = ?', [$v['enrollment_number']])) {
            $errors[] = 'An account with that enrollment number already exists.';
        }
    }
    if (!$errors) {
        try {
            db_insert(
                'INSERT INTO stud_students (full_name, gender, enrollment_number, mobile_number, course, username, email, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$v['full_name'], $v['gender'], $v['enrollment_number'], $v['mobile_number'], $v['course'], $v['username'], $v['email'], password_hash($password, PASSWORD_DEFAULT)]
            );
            flash('success', 'Registration successful. You can now log in.');
            redirect('student/login.php');
        } catch (mysqli_sql_exception $ex) {
            if (!is_duplicate_key($ex)) {
                throw $ex;
            }
            $errors[] = 'Username, e-mail or enrollment number is already registered.';
        }
    }
}
render_header('Student Registration');
?>
<section class="card narrow wide">
    <h1>Student Registration</h1>
    <?php if (!$open): ?>
        <div class="alert alert-warning">Student registration is currently closed by the administrator.</div>
        <p class="center"><a class="btn" href="<?= e(url('student/login.php')) ?>">Go to login</a></p>
    <?php else: ?>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="form-grid" autocomplete="on">
            <?= csrf_field() ?>
            <label class="span2">Full name<input type="text" name="full_name" value="<?= e($v['full_name']) ?>" maxlength="100" required></label>
            <label>Gender<select name="gender" required><option value="">Select</option>
                <?php foreach (GENDERS as $g): ?><option<?= selected($v['gender'], $g) ?>><?= e($g) ?></option><?php endforeach; ?></select></label>
            <label>Course<select name="course" required><option value="">Select</option>
                <?php foreach (COURSES as $c): ?><option<?= selected($v['course'], $c) ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
            <label>Enrollment number<input type="text" name="enrollment_number" value="<?= e($v['enrollment_number']) ?>" maxlength="50" required></label>
            <label>Mobile number<input type="tel" name="mobile_number" value="<?= e($v['mobile_number']) ?>" maxlength="20" required></label>
            <label>Username<input type="text" name="username" value="<?= e($v['username']) ?>" maxlength="30" required autocomplete="username"></label>
            <label>E-mail<input type="email" name="email" value="<?= e($v['email']) ?>" maxlength="100" required autocomplete="email"></label>
            <label>Password<input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"><small>At least 8 characters with a letter and a number.</small></label>
            <label>Confirm password<input type="password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></label>
            <div class="span2"><button class="btn btn-block" type="submit">Create account</button></div>
        </form>
        <p class="center small">Already registered? <a href="<?= e(url('student/login.php')) ?>">Log in</a></p>
    <?php endif; ?>
</section>
<?php render_footer();
