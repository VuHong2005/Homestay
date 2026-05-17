<?php
session_start();
require_once(__DIR__ . "/../models/User.php");

if (!isset($_SESSION['user'])) {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$userModel = new User();

if (isset($_POST['update'])) {
    $id = $_SESSION['user']['id'];
    $userModel->update($id, $_POST['hoten'], $_POST['email'], $_POST['sdt']);
    $_SESSION['user'] = $userModel->getById($id);
    $_SESSION['flash_success'] = 'Đã cập nhật hồ sơ cá nhân!';
    header("Location: /homestay/view/khachhang/profile.php");
    exit;
}

if (isset($_POST['change_password'])) {
    $id         = $_SESSION['user']['id'];
    $user       = $userModel->getById($id);
    $matKhauCu  = $_POST['mat_khau_cu']  ?? '';
    $matKhauMoi = $_POST['mat_khau_moi'] ?? '';
    $xacNhan    = $_POST['xac_nhan_mk']  ?? '';

    if ($user['password'] !== $matKhauCu) {
        $_SESSION['flash_error'] = 'Mật khẩu cũ không đúng.';
        header("Location: /homestay/view/khachhang/profile.php");
        exit;
    }
    if (strlen($matKhauMoi) < 6) {
        $_SESSION['flash_error'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        header("Location: /homestay/view/khachhang/profile.php");
        exit;
    }
    if ($matKhauMoi !== $xacNhan) {
        $_SESSION['flash_error'] = 'Mật khẩu xác nhận không khớp.';
        header("Location: /homestay/view/khachhang/profile.php");
        exit;
    }
    $userModel->DoiMatKhau($id, $matKhauMoi);
    $_SESSION['flash_success'] = 'Đã đổi mật khẩu thành công!';
    header("Location: /homestay/view/khachhang/profile.php");
    exit;
}
