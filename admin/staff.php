<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');

if (is_post()) {
    csrf_verify();
    $id = int_param($_POST, 'id');
    if (post_str('action') === 'toggle' && $id > 0) {
        $row = db_row('SELECT name, status FROM users WHERE id = ?', [$id]);
        if ($row) {
            $new = (int)$row['status'] === 1 ? 0 : 1;
            db_exec('UPDATE users SET status = ? WHERE id = ?', [$new, $id]);
            flash('success', $row['name'] . ($new ? ' was activated.' : ' was deactivated and can no longer log in.'));
        } else {
            flash('error', 'Staff member not found.');
        }
    }
    redirect('admin/staff.php' . qs(['q' => get_str('q'), 'category' => get_str('category'), 'status' => get_str('status')]));
}

$q = substr(get_str('q'), 0, 100);
$cat = get_str('category');
$st = get_str('status');
if ($cat !== '' && !isset(CATEGORIES[$cat])) {
    $cat = '';
}
if ($st !== '' && $st !== '0' && $st !== '1') {
    $st = '';
}
$where = '1=1';
$params = [];
if ($q !== '') {
    $where .= ' AND (u.name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if ($cat !== '') {
    $where .= ' AND u.grievance_type = ?';
    $params[] = $cat;
}
if ($st !== '') {
    $where .= ' AND u.status = ?';
    $params[] = (int)$st;
}
$p = paginate((int)db_val("SELECT COUNT(*) FROM users u WHERE $where", $params), 15, int_param($_GET, 'page'));
$rows = db_all(
    "SELECT u.*, (SELECT COUNT(*) FROM grievances g WHERE g.grievance_type = u.grievance_type) AS cat_total,
            (SELECT COUNT(*) FROM grievances g WHERE g.grievance_type = u.grievance_type AND g.status <> 'resolved') AS cat_open
     FROM users u WHERE $where ORDER BY u.status DESC, u.name LIMIT ? OFFSET ?",
    array_merge($params, [$p['per'], $p['offset']])
);
render_header('Staff Management', 'admin', 'staff', $user);
?>
<div class="page-head"><h1>Staff Members</h1><a class="btn" href="<?= e(url('admin/staff_form.php')) ?>">+ Add staff member</a></div>
<form method="get" class="filters card">
    <label>Search<input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, username or e-mail"></label>
    <label>Category<select name="category"><option value="">All</option>
        <?php foreach (CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($cat, $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label>Account<select name="status"><option value="">All</option><option value="1"<?= selected($st, '1') ?>>Active</option><option value="0"<?= selected($st, '0') ?>>Deactivated</option></select></label>
    <button class="btn" type="submit">Filter</button>
</form>
<div class="card">
<?php if (!$rows): ?><p class="muted center">No staff members found.</p>
<?php else: ?>
    <div class="table-wrap"><table class="responsive">
        <thead><tr><th>Name</th><th>Username</th><th>Category</th><th>Branch</th><th>Contact</th><th>Open / total</th><th>Account</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td data-label="Name"><?= e($r['name']) ?><br><small><?= e($r['designation']) ?></small></td>
                <td data-label="Username"><?= e($r['username']) ?></td><td data-label="Category"><?= e(category_label($r['grievance_type'])) ?></td>
                <td data-label="Branch"><?= e($r['branch']) ?></td>
                <td data-label="Contact"><?= e($r['email']) ?><br><small><?= e($r['mobile']) ?></small></td>
                <td data-label="Open / total"><?= (int)$r['cat_open'] ?> / <?= (int)$r['cat_total'] ?></td>
                <td data-label="Account"><?= (int)$r['status'] === 1 ? '<span class="badge badge-resolved">Active</span>' : '<span class="badge badge-off">Deactivated</span>' ?></td>
                <td class="actions"><a class="btn btn-sm btn-outline" href="<?= e(url('admin/staff_form.php') . '?id=' . (int)$r['id']) ?>">Edit</a>
                    <form method="post" class="inline-form" data-confirm="<?= (int)$r['status'] === 1 ? 'Deactivate this staff account? They will be logged out and unable to sign in.' : 'Re-activate this staff account?' ?>">
                        <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm <?= (int)$r['status'] === 1 ? 'btn-danger' : '' ?>" type="submit"><?= (int)$r['status'] === 1 ? 'Deactivate' : 'Activate' ?></button></form></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($p, ['q' => $q, 'category' => $cat, 'status' => $st], 'admin/staff.php') ?>
<?php endif; ?>
</div>
<?php render_footer();
