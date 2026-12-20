<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('staff');
$cat = (string)$user['grievance_type'];

$status = get_str('status');
if ($status !== '' && !isset(STATUSES[$status])) {
    $status = '';
}
$q = substr(get_str('q'), 0, 100);

// The department restriction is ALWAYS part of the query, taken from the authenticated record.
$where = 'g.grievance_type = ?';
$params = [$cat];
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
$rows = db_all(
    "SELECT g.id, g.grievance_ref, g.title, g.status, g.created_at, g.updated_at,
            CASE WHEN g.anonymous_submission = 1 THEN NULL ELSE s.full_name END AS submitter
     FROM grievances g JOIN stud_students s ON s.id = g.student_id
     WHERE $where ORDER BY g.created_at DESC, g.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$p['per'], $p['offset']])
);
$active = $status === '' ? 'history' : $status;
$heading = $status === '' ? 'Grievance history (all statuses)' : status_label($status) . ' grievances';

render_header($heading, 'staff', $active, $user);
?>
<div class="page-head"><h1><?= e($heading) ?></h1><span class="tag"><?= e(category_label($cat)) ?></span></div>
<form method="get" class="filters card">
    <label>Search<input type="search" name="q" value="<?= e($q) ?>" placeholder="Title or reference"></label>
    <label>Status<select name="status"><option value="">All</option>
        <?php foreach (STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($status, $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <button class="btn" type="submit">Filter</button>
</form>
<div class="card">
<?php if (!$rows): ?><p class="muted center">No grievances found.</p>
<?php else: ?>
    <div class="table-wrap"><table class="responsive">
        <thead><tr><th>Reference</th><th>Title</th><th>Submitted by</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td data-label="Reference"><?= e($r['grievance_ref']) ?></td><td data-label="Title"><?= e($r['title']) ?></td>
                <td data-label="Submitted by"><?= $r['submitter'] === null ? '<em>Anonymous</em>' : e($r['submitter']) ?></td>
                <td data-label="Status"><?= status_badge($r['status']) ?></td><td data-label="Submitted"><?= e(fmt_date($r['created_at'])) ?></td>
                <td><a class="btn btn-sm" href="<?= e(url('staff/grievance_view.php') . '?id=' . (int)$r['id']) ?>">Open</a></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?= pagination_html($p, ['q' => $q, 'status' => $status], 'staff/grievances.php') ?>
<?php endif; ?>
</div>
<?php render_footer();
