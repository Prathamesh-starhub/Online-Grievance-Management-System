<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
$sid = (int)$user['id'];

$status = get_str('status');
$q = get_str('q');
if ($status !== '' && !isset(STATUSES[$status])) {
    $status = '';
}
$q = substr($q, 0, 100);

$where = 'g.student_id = ?';
$params = [$sid];
if ($status !== '') {
    $where .= ' AND g.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where .= ' AND (g.title LIKE ? OR g.grievance_ref LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
$p = paginate((int)db_val("SELECT COUNT(*) FROM grievances g WHERE $where", $params), 10, int_param($_GET, 'page'));
$rows = db_all("SELECT g.id, g.grievance_ref, g.title, g.grievance_type, g.status, g.created_at, g.updated_at FROM grievances g WHERE $where ORDER BY g.created_at DESC, g.id DESC LIMIT ? OFFSET ?", array_merge($params, [$p['per'], $p['offset']]));

render_header('My Grievances', 'student', 'mine', $user);
?>
<div class="page-head"><h1>My Grievances</h1><a class="btn" href="<?= e(url('student/create_grievance.php')) ?>">+ New grievance</a></div>
<form method="get" class="filters card">
    <label>Search<input type="search" name="q" value="<?= e($q) ?>" placeholder="Title or reference"></label>
    <label>Status<select name="status"><option value="">All</option>
        <?php foreach (STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($status, $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-outline" href="<?= e(url('student/my_grievances.php')) ?>">Reset</a>
</form>
<div class="card">
<?php if (!$rows): ?>
    <p class="muted center">No grievances found.</p>
<?php else: ?>
    <div class="table-wrap"><table class="responsive">
        <thead><tr><th>Reference</th><th>Title</th><th>Category</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td data-label="Reference"><?= e($r['grievance_ref']) ?></td><td data-label="Title"><?= e($r['title']) ?></td>
                <td data-label="Category"><?= e(category_label($r['grievance_type'])) ?></td><td data-label="Status"><?= status_badge($r['status']) ?></td>
                <td data-label="Submitted"><?= e(fmt_date($r['created_at'])) ?></td>
                <td><a class="btn btn-sm" href="<?= e(url('student/grievance_view.php') . '?id=' . (int)$r['id']) ?>">View</a></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($p, ['q' => $q, 'status' => $status], 'student/my_grievances.php') ?>
<?php endif; ?>
</div>
<?php render_footer();
