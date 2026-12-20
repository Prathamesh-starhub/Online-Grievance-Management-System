<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('staff');
$g = require_grievance('staff', $user);
send_attachment($g);
