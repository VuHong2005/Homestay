<?php
session_start();
require_once(__DIR__ . "/../models/HoaDon.php");

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'nhanvien'])) {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$hoaDon = new HoaDon();

if (isset($_POST['pay'])) {
    $id     = (int)$_POST['hd_id'];
    $source = $_POST['source'] ?? '';
    $hoaDon->markPaid($id, $_POST['phuong_thuc'] ?? 'tien_mat');
    $_SESSION['flash_success'] = 'Đã thanh toán thành công!';
    if ($source === 'dat_phong') {
        header("Location: /homestay/view/nhanvien/dat_phong.php");
    } else {
        header("Location: /homestay/view/nhanvien/thanh_toan.php");
    }
    exit;
}
