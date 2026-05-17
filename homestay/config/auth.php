<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['user'])) {
        header("Location: /homestay/view/auth/login.php");
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (is_string($roles)) $roles = [$roles];
    if (!in_array($_SESSION['user']['role'], $roles)) {
        header("Location: /homestay/view/auth/login.php");
        exit;
    }
}
