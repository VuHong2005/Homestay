<?php
session_start();
require_once(__DIR__ . "/../models/User.php");

$user = new User();

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: /homestay/view/auth/login.php");
    exit;
}

if (isset($_POST['register'])) {
    $user->register(
        $_POST['username'],
        $_POST['password'],
        $_POST['hoten'] ?? '',
        $_POST['email'] ?? '',
        $_POST['sdt'] ?? ''
    );
    header("Location: /homestay/view/auth/login.php?registered=1");
    exit;
}

if (isset($_POST['login'])) {
    $data = $user->login($_POST['username'], $_POST['password']);
    if ($data) {
        $_SESSION['user'] = $data;
        if ($data['role'] === 'admin') {
            header("Location: /homestay/view/admin/index.php");
        } elseif ($data['role'] === 'nhanvien') {
            header("Location: /homestay/view/nhanvien/dat_phong.php");
        } else {
            header("Location: /homestay/view/khachhang/index.php");
        }
        exit;
    } else {
        header("Location: /homestay/view/auth/login.php?error=1");
        exit;
    }
}
