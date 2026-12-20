<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('admin');
$g = require_grievance('admin', $user);
send_attachment($g);
