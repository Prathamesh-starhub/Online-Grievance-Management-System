<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login('student');
$g = require_grievance('student', $user);
send_attachment($g);
