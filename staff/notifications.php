<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('staff');
notifications_page('staff', $user, 'staff/grievance_view.php');
