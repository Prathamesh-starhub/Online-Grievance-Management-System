<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');

$errors = [];
$v = ['title' => '', 'grievance_type' => '', 'description' => '', 'anonymous' => ''];

if (is_post()) {
    csrf_verify();
    $v['title'] = post_str('title');
    $v['grievance_type'] = post_str('grievance_type');
    $v['description'] = post_str('description');
    $v['anonymous'] = isset($_POST['anonymous']) ? '1' : '';

    if (str_len($v['title']) < 5 || str_len($v['title']) > 255) {
        $errors[] = 'Title must be between 5 and 255 characters.';
    }
    if (!isset(CATEGORIES[$v['grievance_type']])) {
        $errors[] = 'Please choose a grievance category.';
    }
    if (str_len($v['description']) < 10 || str_len($v['description']) > 5000) {
        $errors[] = 'Description must be between 10 and 5000 characters.';
    }
    $upload = null;
    if (!$errors) {
        $upload = process_upload('attachment', $errors);
    }
    if (!$errors) {
        try {
            $gid = db_transaction(function () use ($user, $v, $upload) {
                $id = db_insert(
                    'INSERT INTO grievances (student_id, grievance_type, title, description, attachment_path, attachment_original, attachment_mime, anonymous_submission, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [(int)$user['id'], $v['grievance_type'], $v['title'], $v['description'],
                     $upload['stored'] ?? null, $upload['original'] ?? null, $upload['mime'] ?? null, $v['anonymous'] === '1' ? 1 : 0, 'pending']
                );
                $ref = 'GRV-' . date('Ymd') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
                db_exec('UPDATE grievances SET grievance_ref = ? WHERE id = ?', [$ref, $id]);
                db_insert('INSERT INTO grievance_history (grievance_id, actor_role, actor_name, action, new_status) VALUES (?, ?, ?, ?, ?)', [$id, 'student', 'Student', 'submitted', 'pending']);
                notify_category_staff($v['grievance_type'], $id, 'New grievance ' . $ref . ': ' . $v['title']);
                return $id;
            });
            flash('success', 'Your grievance was submitted successfully.');
            redirect('student/grievance_view.php?id=' . $gid);
        } catch (Throwable $ex) {
            if ($upload) {
                delete_stored_file($upload['stored']);
            }
            throw $ex;
        }
    }
}
render_header('New Grievance', 'student', 'new', $user);
?>
<section class="card narrow wide">
    <h1>Submit a Grievance</h1>
    <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>Grievance title<input type="text" name="title" value="<?= e($v['title']) ?>" maxlength="255" required></label>
        <label>Category<select name="grievance_type" required><option value="">Select a category</option>
            <?php foreach (CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($v['grievance_type'], $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label>Detailed description<textarea name="description" rows="7" maxlength="5000" required><?= e($v['description']) ?></textarea></label>
        <label>Supporting document (optional)<input type="file" name="attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
            <small>PDF, DOC, DOCX, JPG or PNG, up to <?= e(upload_limit_text()) ?>.</small></label>
        <label class="check"><input type="checkbox" name="anonymous" value="1"<?= checked($v['anonymous'] === '1') ?>> Submit anonymously (your name is hidden from staff; administrators can still see it for accountability)</label>
        <button class="btn" type="submit">Submit grievance</button>
    </form>
</section>
<?php render_footer();
