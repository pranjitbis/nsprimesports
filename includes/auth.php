<?php
/**
 * NS Prime Sports - Authentication & Authorization Guards
 */

require_once __DIR__ . '/functions.php';

/**
 * Check if a customer is logged in
 */
function isUserLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

/**
 * Get current logged in customer data
 */
function getLoggedInUser(): ?array {
    if (!isUserLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, full_name, email, mobile, referral_code, status, created_at FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

/**
 * Require customer login, redirecting if guest
 */
function requireUserLogin(string $redirectUrl = ''): void {
    if (!isUserLoggedIn()) {
        $target = $redirectUrl ?: $_SERVER['REQUEST_URI'] ?? base_url('login.php');
        $_SESSION['intended_url'] = $target;
        setFlash('warning', 'Please sign in to access your account.');
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

/**
 * Check if Super Admin is logged in
 */
function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']);
}

/**
 * Get current logged in admin data
 */
function getLoggedInAdmin(): ?array {
    if (!isAdminLoggedIn()) return null;
    static $admin = null;
    if ($admin === null) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, email, full_name, role, status FROM admins WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $_SESSION['admin_id']]);
        $admin = $stmt->fetch() ?: null;
    }
    return $admin;
}

/**
 * Require Super Admin login
 */
function requireAdminLogin(): void {
    if (!isAdminLoggedIn()) {
        $_SESSION['admin_intended_url'] = $_SERVER['REQUEST_URI'] ?? base_url('admin/dashboard.php');
        header('Location: ' . base_url('admin/login.php'));
        exit;
    }
}
