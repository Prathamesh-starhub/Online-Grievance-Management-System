<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');

$id = int_param($_GET, 'id') ?: int_param($_POST, 'id');
$editing = $id > 0;
$cur = null;
if ($editing) {
    $cur = db_row('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$cur) {
        abort(404, 'Staff member not found.');
    }
}
$v = [
    'name' => $cur['name'] ?? '', 'username' => $cur['username'] ?? '', 'email' => $cur['email'] ?? '', 'mobile' => $cur['mobile'] ?? '',
    'branch' => $cur['branch'] ?? 'General', 'designation' => $cur['designation'] ?? '', 'grievance_type' => $cur['grievance_type'] ?? '',
];
$errors = [];
if (is_post()) {
    csrf_verify();
    foreach ($v as $k => $_) {
        $v[$k] = post_str($k);
    }
    $v['mobile'] = normalize_phone($v['mobile']);
    $password = (string)($_POST['password'] ?? '');
    if (str_len($v['name']) < 2 || str_len($v['name']) > 100) {
        $errors[] = 'Name must be between 2 and 100 characters.';
    }
    if (!valid_username($v['username'])) {
        $errors[] = 'Username must be 3-30 characters (letters, numbers, dot, underscore).';
    }
    if (!valid_email_addr($v['email'])) {
        $errors[] = 'Enter a valid e-mail address.';
    }
    if (!valid_phone($v['mobile'])) {
        $errors[] = 'Enter a valid mobile number (10-13 digits).';
    }
    if (!in_array($v['branch'], STAFF_BRANCHES, true)) {
        $errors[] = 'Please choose a branch.';
    }
    if (str_len($v['designation']) < 2 || str_len($v['designation']) > 100) {
        $errors[] = 'Designation must be between 2 and 100 characters.';
    }
    if (!isset(CATEGORIES[$v['grievance_type']])) {
        $errors[] = 'Please assign a grievance category.';
    }
    if (!$editing || $password !== '') {
        if ($pp = password_problem($password)) {
            $errors[] = $pp;
        }
    }
    if (!$errors) {
        $dup = (int)db_val('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$v['username'], $id]);
        if ($dup) {
            $errors[] = 'That username is already in use.';
        }
        if ((int)db_val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$v['email'], $id])) {
            $errors[] = 'That e-mail address is already in use.';
        }
    }
    if (!$errors) {
        try {
            if ($editing) {
                if ($password !== '') {
                    db_exec('UPDATE users SET name=?, username=?, email=?, mobile=?, branch=?, designation=?, grievance_type=?, password=? WHERE id=?',
                        [$v['name'], $v['username'], $v['email'], $v['mobile'], $v['branch'], $v['designation'], $v['grievance_type'], password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    db_exec('UPDATE users SET name=?, username=?, email=?, mobile=?, branch=?, designation=?, grievance_type=? WHERE id=?',
                        [$v['name'], $v['username'], $v['email'], $v['mobile'], $v['branch'], $v['designation'], $v['grievance_type'], $id]);
                }
                flash('success', 'Staff member updated.');
            } else {
                db_insert('INSERT INTO users (name, username, email, mobile, branch, designation, grievance_type, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
                    [$v['name'], $v['username'], $v['email'], $v['mobile'], $v['branch'], $v['designation'], $v['grievance_type'], password_hash($password, PASSWORD_DEFAULT)]);
                flash('success', 'Staff member created.');
            }
            redirect('admin/staff.php');
        } catch (mysqli_sql_exception $ex) {
            if (!is_duplicate_key($ex)) {
                throw $ex;
            }
            $errors[] = 'Username or e-mail is already in use.';
        }
    }
}
render_header($editing ? 'Edit Staff Member' : 'Add Staff Member', 'admin', 'staff', $user);
?>
<section class="card narrow wide">
    <h1><?= $editing ? 'Edit staff member' : 'Add staff member' ?></h1>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form-grid" autocomplete="off">
        <?= csrf_field() ?><?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>
        <label class="span2">Full name<input type="text" name="name" value="<?= e($v['name']) ?>" maxlength="100" required></label>
        <label>Username<input type="text" name="username" value="<?= e($v['username']) ?>" maxlength="30" required></label>
        <label>E-mail<input type="email" name="email" value="<?= e($v['email']) ?>" maxlength="100" required></label>
        <label>Mobile<input type="tel" name="mobile" value="<?= e($v['mobile']) ?>" maxlength="20" required></label>
        <label>Branch<select name="branch"><?php foreach (STAFF_BRANCHES as $b): ?><option<?= selected($v['branch'], $b) ?>><?= e($b) ?></option><?php endforeach; ?></select></label>
        <label>Designation<input type="text" name="designation" value="<?= e($v['designation']) ?>" maxlength="100" required></label>
        <label>Assigned grievance category<select name="grievance_type" required><option value="">Select</option>
            <?php foreach (CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($v['grievance_type'], $k) ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <small>The staff member can only see and handle this category.</small></label>
        <label class="span2"><?= $editing ? 'New password (leave blank to keep the current one)' : 'Initial password' ?>
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password"<?= $editing ? '' : ' required' ?>></label>
        <div class="span2"><button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Create staff account' ?></button>
            <a class="btn btn-outline" href="<?= e(url('admin/staff.php')) ?>">Cancel</a></div>
    </form>
</section>
<?php render_footer();
