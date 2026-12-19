<?php
/**
 * Vercel Serverless PHP Dispatcher for NS Prime Sports
 * Routes storefront, admin, checkout, user, and API PHP endpoints cleanly.
 */
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$relPath = ltrim($uriPath, '/');

if ($relPath === '' || str_ends_with($relPath, '/')) {
    $relPath .= 'index.php';
}

$rootDir = realpath(__DIR__ . '/..');
$candidate = $rootDir ? realpath($rootDir . '/' . $relPath) : false;

if ($candidate && is_dir($candidate)) {
    $candidate = realpath($candidate . '/index.php');
    $relPath = rtrim($relPath, '/') . '/index.php';
}

$firstSeg = explode('/', $relPath)[0] ?? '';
$blockedTop = ['config', 'includes', 'cache', 'scratch'];

if (
    !$rootDir ||
    !$candidate ||
    !str_starts_with($candidate, $rootDir . DIRECTORY_SEPARATOR) ||
    !is_file($candidate) ||
    strtolower((string)pathinfo($candidate, PATHINFO_EXTENSION)) !== 'php' ||
    in_array($firstSeg, $blockedTop, true) ||
    basename($candidate) === 'vercel.php'
) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$_SERVER['SCRIPT_FILENAME'] = $candidate;
$_SERVER['SCRIPT_NAME'] = '/' . ltrim($relPath, '/');
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
chdir(dirname($candidate));
require $candidate;
