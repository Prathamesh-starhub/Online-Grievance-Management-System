<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');
$data = build_report('1=1', []);
render_header('Grievance Summary', 'admin', 'summary', $user);
?>
<div class="page-head"><h1>Grievance Summary</h1><span class="muted">All grievances since the system started</span></div>
<?php render_report($data); ?>
<?php render_footer(['chart.umd.js']);
