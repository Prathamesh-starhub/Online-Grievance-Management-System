<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
notifications_page('student', $user, 'student/grievance_view.php');
