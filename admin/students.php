<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');

if (is_post()) {
    csrf_verify();
    $id = int_param($_POST, 'id');
    if (post_str('action') === 'toggle' && $id > 0) {
        $row = db_row('SELECT full_name, status FROM stud_students WHERE id = ?', [$id]);
        if ($row) {
            $new = (int)$row['status'] === 1 ? 0 : 1;
            db_exec('UPDATE stud_students SET status = ? WHERE id = ?', [$new, $id]);
            flash('success', $row['full_name'] . ($new ? ' was activated.' : ' was deactivated and can no longer log in.'));
        }
    }
    redirect('admin/students.php' . qs(['q' => get_str('q')]));
}
$q = substr(get_str('q'), 0, 100);
$where = '1=1';
$params = [];
if ($q !== '') {
    $where = '(s.full_name LIKE ? OR s.username LIKE ? OR s.email LIKE ? OR s.enrollment_number LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params = [$like, $like, $like, $like];
}
$p = paginate((int)db_val("SELECT COUNT(*) FROM stud_students s WHERE $where", $params), 15, int_param($_GET, 'page'));
$rows = db_all(
    "SELECT s.*, (SELECT COUNT(*) FROM grievances g WHERE g.student_id = s.id) AS n FROM stud_students s WHERE $where ORDER BY s.created_at DESC, s.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$p['per'], $p['offset']])
);
render_header('Students', 'admin', 'students', $user);
?>
<div class="page-head"><h1>Registered Students</h1><span class="muted"><?= (int)$p['total'] ?> found</span></div>
<form method="get" class="filters card"><label>Search<input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, username, e-mail or enrollment"></label><button class="btn" type="submit">Search</button></form>
<div class="card">
<?php if (!$rows): ?><p class="muted center">No students found.</p>
<?php else: ?>
    <div class="table-wrap"><table class="responsive">
        <thead><tr><th>Name</th><th>Enrollment</th><th>Course</th><th>Username</th><th>E-mail</th><th>Grievances</th><th>Registered</th><th>Account</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td data-label="Name"><?= e($r['full_name']) ?></td><td data-label="Enrollment"><?= e($r['enrollment_number']) ?></td><td data-label="Course"><?= e($r['course']) ?></td>
                <td data-label="Username"><?= e($r['username']) ?></td><td data-label="E-mail"><?= e($r['email']) ?></td><td data-label="Grievances"><?= (int)$r['n'] ?></td>
                <td data-label="Registered"><?= e(fmt_date($r['created_at'])) ?></td>
                <td class="actions"><form method="post" class="inline-form" data-confirm="<?= (int)$r['status'] === 1 ? 'Deactivate this student account?' : 'Re-activate this student account?' ?>">
                    <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-sm <?= (int)$r['status'] === 1 ? 'btn-outline' : '' ?>" type="submit"><?= (int)$r['status'] === 1 ? 'Active – deactivate' : 'Deactivated – activate' ?></button></form></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($p, ['q' => $q], 'admin/students.php') ?>
<?php endif; ?>
</div>
<?php render_footer();
