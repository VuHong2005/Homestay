<?php
session_start();
require_once(__DIR__ . "/../models/DanhGia.php");

if (!isset($_SESSION['user'])) {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$dg   = new DanhGia();
$role = $_SESSION['user']['role'];

if (isset($_POST['review']) && $role === 'khachhang') {
    $dg->create(
        $_SESSION['user']['id'],
        (int)$_POST['phong_id'],
        (int)$_POST['book_id'],
        (int)$_POST['diem'],
        $_POST['noi_dung'] ?? ''
    );
    $_SESSION['flash_success'] = 'Cảm ơn bạn đã đánh giá!';
    header("Location: /homestay/view/khachhang/dat_phong.php");
    exit;
}

if (isset($_GET['delete']) && in_array($role, ['admin', 'nhanvien'])) {
    $dg->delete((int)$_GET['delete']);
    $_SESSION['flash_success'] = 'Đã xóa đánh giá!';
    header("Location: /homestay/view/nhanvien/danh_gia.php");
    exit;
}

if (isset($_POST['reply']) && in_array($role, ['admin', 'nhanvien'])) {
    $dg->reply((int)$_POST['dg_id'], trim($_POST['phan_hoi'] ?? ''));
    $_SESSION['flash_success'] = 'Đã gửi phản hồi thành công!';
    header("Location: /homestay/view/nhanvien/danh_gia.php");
    exit;
}
