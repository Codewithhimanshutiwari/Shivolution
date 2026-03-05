<?php
// admin/logout.php
require_once '../config/db.php';
session_unset();
session_destroy();
header('Location: ' . SITE_URL . '/admin/login.php');
exit;