<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');

$status = get_str('status');
$cat = get_str('category');
$q = substr(get_str('q'), 0, 100);
if ($status !== '' && !isset(STATUSES[$status])) {
    $status = '';
}
if ($cat !== '' && !isset(CATEGORIES[$cat])) {
    $cat = '';
}
$where = '1=1';
$params = [];
if ($status !== '') {
    $where .= ' AND g.status = ?';
    $params[] = $status;
}
if ($cat !== '') {
    $where .= ' AND g.grievance_type = ?';
    $params[] = $cat;
}
if ($q !== '') {
    $where .= ' AND (g.title LIKE ? OR g.grievance_ref LIKE ? OR s.full_name LIKE ? OR s.enrollment_number LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like, $like);
}
$from = 'FROM grievances g JOIN stud_students s ON s.id = g.student_id';
$p = paginate((int)db_val("SELECT COUNT(*) $from WHERE $where", $params), 15, int_param($_GET, 'page'));
$rows = db_all(
    "SELECT g.id, g.grievance_ref, g.title, g.grievance_type, g.status, g.anonymous_submission, g.created_at, s.full_name $from WHERE $where ORDER BY g.created_at DESC, g.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$p['per'], $p['offset']])
);
render_header('All Grievances', 'admin', 'grievances', $user);
?>
<div class="page-head"><h1>All Grievances</h1><span class="muted"><?= (int)$p['total'] ?> found</span></div>
<form method="get" class="filters card">
    <label>Search<input type="search" name="q" value="<?= e($q) ?>" placeholder="Title, reference, student or enrollment"></label>
    <label>Category<select name="category"><option value="">All</option>
        <?php foreach (CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($cat, $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label>Status<select name="status"><option value="">All</option>
        <?php foreach (STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($status, $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-outline" href="<?= e(url('admin/grievances.php')) ?>">Reset</a>
</form>
<div class="card">
<?php if (!$rows): ?><p class="muted center">No grievances match the selected filters.</p>
<?php else: ?>
    <div class="table-wrap"><table class="responsive">
        <thead><tr><th>Reference</th><th>Title</th><th>Category</th><th>Student</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td data-label="Reference"><?= e($r['grievance_ref']) ?></td><td data-label="Title"><?= e($r['title']) ?></td>
                <td data-label="Category"><?= e(category_label($r['grievance_type'])) ?></td>
                <td data-label="Student"><?= e($r['full_name']) ?><?= (int)$r['anonymous_submission'] ? ' <span class="tag">anon</span>' : '' ?></td>
                <td data-label="Status"><?= status_badge($r['status']) ?></td><td data-label="Submitted"><?= e(fmt_date($r['created_at'])) ?></td>
                <td><a class="btn btn-sm" href="<?= e(url('admin/grievance_view.php') . '?id=' . (int)$r['id']) ?>">Open</a></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($p, ['q' => $q, 'category' => $cat, 'status' => $status], 'admin/grievances.php') ?>
<?php endif; ?>
</div>
<?php render_footer();
