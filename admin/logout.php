<?php
/**
 * NS Prime Sports - Super Admin Logout
 */
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['admin_id'], $_SESSION['admin_user'], $_SESSION['admin_name'], $_SESSION['admin_role']);
setFlash('info', 'Admin session ended.');
header("Location: " . base_url('admin/login.php'));
exit;
