<?php
session_start();
require_once(__DIR__ . "/../models/User.php");
require_once(__DIR__ . "/../models/LoaiPhong.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$userModel      = new User();
$loaiPhongModel = new LoaiPhong();

// --- Quan ly nguoi dung ---
if (isset($_GET['delete_user'])) {
    $userModel->delete((int)$_GET['delete_user']);
    $_SESSION['flash_success'] = 'Đã xóa người dùng!';
    header("Location: /homestay/view/admin/users.php");
    exit;
}

if (isset($_POST['update_role'])) {
    $userModel->updateRole((int)$_POST['user_id'], $_POST['role']);
    $_SESSION['flash_success'] = 'Đã cập nhật quyền người dùng!';
    header("Location: /homestay/view/admin/users.php");
    exit;
}

if (isset($_POST['add_user'])) {
    $userModel->register(
        $_POST['username'],
        $_POST['password'],
        $_POST['hoten']  ?? '',
        $_POST['email']  ?? '',
        $_POST['sdt']    ?? '',
        $_POST['role']   ?? 'khachhang'
    );
    $_SESSION['flash_success'] = 'Đã thêm người dùng mới!';
    header("Location: /homestay/view/admin/users.php");
    exit;
}

// --- Quan ly loai phong ---
if (isset($_GET['delete_loai'])) {
    $loaiPhongModel->delete((int)$_GET['delete_loai']);
    $_SESSION['flash_success'] = 'Đã xóa loại phòng!';
    header("Location: /homestay/view/admin/loai_phong.php");
    exit;
}

if (isset($_POST['add_loai'])) {
    $loaiPhongModel->create(
        $_POST['name'],
        (int)($_POST['tinhtien'] ?? 1),
        $_POST['mo_ta'] ?? ''
    );
    $_SESSION['flash_success'] = 'Đã thêm loại phòng mới!';
    header("Location: /homestay/view/admin/loai_phong.php");
    exit;
}

if (isset($_POST['update_loai'])) {
    $loaiPhongModel->update(
        (int)$_POST['id'],
        $_POST['name'],
        (int)($_POST['tinhtien'] ?? 1),
        $_POST['mo_ta'] ?? ''
    );
    $_SESSION['flash_success'] = 'Đã cập nhật loại phòng!';
    header("Location: /homestay/view/admin/loai_phong.php");
    exit;
}
