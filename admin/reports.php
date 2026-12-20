<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');
$rf = report_filters_from_get();

if (get_str('export') === 'csv') {
    export_grievances_csv($rf['where'], $rf['params']);
}
$f = $rf['filters'];
$data = build_report($rf['where'], $rf['params']);
render_header('Reports', 'admin', 'reports', $user);
?>
<div class="page-head"><h1>Grievance Reports</h1>
    <a class="btn btn-outline" href="<?= e(url('admin/reports.php') . qs(array_merge($f, ['export' => 'csv']))) ?>">Download CSV</a></div>
<form method="get" class="filters card">
    <label>From<input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label>To<input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <label>Category<select name="category"><option value="">All</option>
        <?php foreach (CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($f['category'], $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label>Status<select name="status"><option value="">All</option>
        <?php foreach (STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <button class="btn" type="submit">Apply</button>
    <a class="btn btn-outline" href="<?= e(url('admin/reports.php')) ?>">Reset</a>
</form>
<?php render_report($data); ?>
<?php render_footer(['chart.umd.js']);
