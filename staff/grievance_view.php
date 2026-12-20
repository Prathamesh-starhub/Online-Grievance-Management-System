<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('staff');
$g = require_grievance('staff', $user);   // 404 unless it belongs to this staff member's category

if (is_post()) {
    handle_grievance_post($g, 'staff', $user);
}
render_header('Grievance ' . $g['grievance_ref'], 'staff', '', $user);
echo '<p><a href="' . e(url('staff/grievances.php')) . '">&larr; Back to grievances</a></p>';
render_grievance_detail($g, 'staff');
render_action_forms($g, 'staff');
render_responses((int)$g['id']);
render_notes((int)$g['id']);
render_history((int)$g['id'], 'staff');
render_footer();
