<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');
$g = require_grievance('admin', $user);

if (is_post()) {
    handle_grievance_post($g, 'admin', $user);
}
render_header('Grievance ' . $g['grievance_ref'], 'admin', 'grievances', $user);
echo '<p><a href="' . e(url('admin/grievances.php')) . '">&larr; Back to all grievances</a></p>';
render_grievance_detail($g, 'admin');
render_action_forms($g, 'admin');
render_responses((int)$g['id']);
render_notes((int)$g['id']);
render_history((int)$g['id'], 'admin');
render_admin_only_forms($g);
render_footer();
