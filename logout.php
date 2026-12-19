<?php
/**
 * NS Prime Sports - Customer Logout
 */
require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
setFlash('info', 'You have been safely signed out.');
header("Location: " . base_url('login.php'));
exit;
