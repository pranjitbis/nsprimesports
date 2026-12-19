<?php
/**
 * NS Prime Sports - Super Admin Invoice Forwarder
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();
$orderId = (int)($_GET['order_id'] ?? 0);
if ($orderId <= 0) {
    die("Invalid Order ID.");
}

header("Location: " . base_url('invoice.php?order_id=' . $orderId));
exit;
