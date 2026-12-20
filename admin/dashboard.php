<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');

$counts   = grievance_counts();
$matrix   = category_matrix();
$students = (int)db_val('SELECT COUNT(*) FROM stud_students');
$staffAll = (int)db_val('SELECT COUNT(*) FROM users');
$staffAct = (int)db_val('SELECT COUNT(*) FROM users WHERE status = 1');
$latest   = db_all('SELECT g.id, g.grievance_ref, g.title, g.grievance_type, g.status, g.created_at FROM grievances g ORDER BY g.created_at DESC, g.id DESC LIMIT 8');
$activity = recent_activity('1=1', [], 8);

render_header('Administrator Dashboard', 'admin', 'dashboard', $user);
?>
<div class="page-head"><h1>Administrator Dashboard</h1><span class="muted">Live figures from the database</span></div>
<?= render_stat_cards($counts, ['Students' => $students, 'Staff (active)' => $staffAct]) ?>
<div class="card">
    <h2>Category-wise grievances</h2>
    <div class="table-wrap"><table class="responsive">
        <thead><tr><th>Category</th><th>Total</th><th>Pending</th><th>In progress</th><th>Resolved</th><th>Resolved %</th></tr></thead><tbody>
        <?php foreach ($matrix as $k => $m): $pct = $m['total'] ? (int)round($m['resolved'] * 100 / $m['total']) : 0; ?>
            <tr><td data-label="Category"><a href="<?= e(url('admin/grievances.php') . '?category=' . $k) ?>"><?= e(category_label($k)) ?></a></td>
                <td data-label="Total"><?= $m['total'] ?></td><td data-label="Pending"><?= $m['pending'] ?></td><td data-label="In progress"><?= $m['in_progress'] ?></td><td data-label="Resolved"><?= $m['resolved'] ?></td>
                <td data-label="Resolved %"><div class="bar"><span data-width="<?= $pct ?>"></span></div> <?= $pct ?>%</td></tr>
        <?php endforeach; ?></tbody></table></div>
    <p class="muted small">Staff accounts: <?= $staffAct ?> active of <?= $staffAll ?> total.</p>
</div>
<div class="two-col">
    <div class="card"><h2>Latest grievances</h2>
    <?php if (!$latest): ?><p class="muted">No grievances have been submitted yet.</p><?php else: ?>
        <ul class="plain-list"><?php foreach ($latest as $r): ?>
            <li><a href="<?= e(url('admin/grievance_view.php') . '?id=' . (int)$r['id']) ?>"><?= e($r['grievance_ref']) ?> &ndash; <?= e($r['title']) ?></a>
                <small><?= e(category_label($r['grievance_type'])) ?> &middot; <?= status_badge($r['status']) ?> &middot; <?= e(fmt_date($r['created_at'])) ?></small></li>
        <?php endforeach; ?></ul><?php endif; ?></div>
    <div class="card"><h2>Recent activity</h2><?= render_activity($activity, 'admin') ?></div>
</div>
<?php render_footer();
