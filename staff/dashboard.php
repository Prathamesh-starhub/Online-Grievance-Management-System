<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('staff');
$cat = (string)$user['grievance_type'];

$counts = grievance_counts('g.grievance_type = ?', [$cat]);
$pending = db_all(
    "SELECT g.id, g.grievance_ref, g.title, g.created_at FROM grievances g WHERE g.grievance_type = ? AND g.status = 'pending' ORDER BY g.created_at ASC, g.id ASC LIMIT 5",
    [$cat]
);
$activity = recent_activity('g.grievance_type = ?', [$cat], 8);

render_header('Staff Dashboard', 'staff', 'dashboard', $user);
?>
<div class="page-head"><div><h1>Welcome, <?= e($user['name']) ?></h1>
    <p class="muted"><?= e($user['designation']) ?> &middot; handling <strong><?= e(category_label($cat)) ?></strong> grievances</p></div></div>
<?= render_stat_cards($counts) ?>
<div class="two-col">
    <div class="card">
        <h2>Oldest pending grievances</h2>
        <?php if (!$pending): ?><p class="muted">Nothing is waiting for action.</p>
        <?php else: ?><ul class="plain-list">
            <?php foreach ($pending as $p): ?>
                <li><a href="<?= e(url('staff/grievance_view.php') . '?id=' . (int)$p['id']) ?>"><?= e($p['grievance_ref']) ?> &ndash; <?= e($p['title']) ?></a><small><?= e(fmt_dt($p['created_at'])) ?></small></li>
            <?php endforeach; ?></ul>
            <p><a href="<?= e(url('staff/grievances.php?status=pending')) ?>">View all pending &rarr;</a></p><?php endif; ?>
    </div>
    <div class="card"><h2>Recent activity</h2><?= render_activity($activity, 'staff') ?></div>
</div>
<?php render_footer();
