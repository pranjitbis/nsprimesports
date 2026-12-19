<?php
/**
 * NS Prime Sports - Postal Pincode Verification Endpoint
 */

header('Content-Type: application/json; charset=utf-8');
$pincode = preg_replace('/[^0-9]/', '', $_GET['pincode'] ?? $_POST['pincode'] ?? '');

if (strlen($pincode) !== 6) {
    echo json_encode(['status' => 'Error', 'message' => 'Please enter a valid 6-digit Indian pincode.']);
    exit;
}

$url = "https://api.postalpincode.in/pincode/" . $pincode;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 6);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'NSPrimeSports/1.0');
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200 && $response) {
    echo $response;
} else {
    echo json_encode([[
        'Status' => 'Error',
        'Message' => 'Could not verify pincode through Postal service.'
    ]]);
}
