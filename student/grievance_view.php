<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
$g = require_grievance('student', $user);

render_header('Grievance ' . $g['grievance_ref'], 'student', 'mine', $user);
echo '<p><a href="' . e(url('student/my_grievances.php')) . '">&larr; Back to my grievances</a></p>';
render_grievance_detail($g, 'student');
render_responses((int)$g['id']);
render_history((int)$g['id'], 'student');
render_footer();
