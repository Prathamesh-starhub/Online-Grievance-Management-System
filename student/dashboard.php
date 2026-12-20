<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
$sid = (int)$user['id'];

$counts = grievance_counts('g.student_id = ?', [$sid]);
$recent = db_all('SELECT id, grievance_ref, title, status, created_at FROM grievances WHERE student_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', [$sid]);
$activity = recent_activity('g.student_id = ?', [$sid], 8);

render_header('Student Dashboard', 'student', 'dashboard', $user);
?>
<div class="page-head"><h1>Welcome, <?= e($user['full_name']) ?></h1>
    <a class="btn" href="<?= e(url('student/create_grievance.php')) ?>">+ Submit new grievance</a></div>
<?= render_stat_cards($counts) ?>
<div class="two-col">
    <div class="card">
        <h2>Recent grievances</h2>
        <?php if (!$recent): ?>
            <p class="muted">You have not submitted any grievances yet.</p>
        <?php else: ?>
        <div class="table-wrap"><table class="responsive">
            <thead><tr><th>Reference</th><th>Title</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
            <?php foreach ($recent as $r): ?>
                <tr><td data-label="Reference"><a href="<?= e(url('student/grievance_view.php') . '?id=' . (int)$r['id']) ?>"><?= e($r['grievance_ref']) ?></a></td>
                    <td data-label="Title"><?= e($r['title']) ?></td><td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Submitted"><?= e(fmt_date($r['created_at'])) ?></td></tr>
            <?php endforeach; ?></tbody></table></div>
        <p><a href="<?= e(url('student/my_grievances.php')) ?>">View all my grievances &rarr;</a></p>
        <?php endif; ?>
    </div>
    <div class="card"><h2>Recent activity</h2><?= render_activity($activity, 'student') ?></div>
</div>
<?php render_footer();
