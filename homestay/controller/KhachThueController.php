<?php
session_start();
require_once(__DIR__ . "/../models/KhachThue.php");

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'nhanvien'])) {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$khachModel = new KhachThue();

if (isset($_GET['delete'])) {
    $khachModel->delete((int)$_GET['delete']);
    $_SESSION['flash_success'] = 'Đã xóa khách thuê!';
    header("Location: /homestay/view/nhanvien/khach_thue.php");
    exit;
}

if (isset($_POST['add'])) {
    $khachModel->ThemMoi(
        $_POST['hoten'],
        $_POST['diachi']      ?? '',
        $_POST['sodienthoai'] ?? ''
    );
    $_SESSION['flash_success'] = 'Đã thêm khách thuê mới!';
    header("Location: /homestay/view/nhanvien/khach_thue.php");
    exit;
}

if (isset($_POST['update'])) {
    $khachModel->update(
        (int)$_POST['id'],
        $_POST['hoten'],
        $_POST['diachi']      ?? '',
        $_POST['sodienthoai'] ?? ''
    );
    $_SESSION['flash_success'] = 'Đã cập nhật thông tin khách!';
    header("Location: /homestay/view/nhanvien/khach_thue.php");
    exit;
}
