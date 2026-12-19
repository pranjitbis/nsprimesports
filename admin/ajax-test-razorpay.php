<?php
/**
 * NS Prime Sports - Super Admin AJAX Razorpay API Connection Tester
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Super Admin login required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$json = json_decode($raw ?: '{}', true);
$input = is_array($json) && !empty($json) ? $json : $_POST;

if (!verify_csrf_token($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security session expired. Refresh page and try again.']);
    exit;
}

$keyId = trim((string)($input['key_id'] ?? ''));
$keySecret = trim((string)($input['key_secret'] ?? ''));

$res = RazorpayService::testConnection($keyId !== '' ? $keyId : null, $keySecret !== '' ? $keySecret : null);
echo json_encode($res);
