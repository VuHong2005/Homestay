<?php
session_start();
require_once(__DIR__ . "/../models/ThuePhong.php");
require_once(__DIR__ . "/../models/KhachThue.php");
require_once(__DIR__ . "/../models/Phong.php");
require_once(__DIR__ . "/../models/HoaDon.php");
require_once(__DIR__ . "/../config/database.php");

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'nhanvien'])) {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$thuePhongModel = new ThuePhong();
$khachModel     = new KhachThue();
$phongModel     = new Phong();
$hoaDonModel    = new HoaDon();
$db             = (new Database())->connect();

// Tao phieu thue phong moi (check-in truc tiep)
if (isset($_POST['thue_moi'])) {
    $phong = $phongModel->getById((int)$_POST['phong_id']);
    $ngayNhan = $_POST['ngay_nhan'] ?? date('Y-m-d');
    $ngayTra  = $_POST['ngay_tra']  ?? date('Y-m-d', strtotime('+1 day'));
    if (!$phong || !$phongModel->isAvailableForDates($phong['id'], $ngayNhan, $ngayTra)) {
        $_SESSION['flash_error'] = 'Phòng không trống hoặc không tồn tại.';
        header("Location: /homestay/view/nhanvien/thue_phong.php");
        exit;
    }

    // Them hoac lay khach thue
    $khach_id = (int)($_POST['khachhang_id'] ?? 0);
    if (!$khach_id) {
        $khach_id = $khachModel->ThemMoi(
            $_POST['hoten_khach'],
            $_POST['diachi_khach']  ?? '',
            $_POST['sdt_khach']     ?? ''
        );
    }

    if (!$khach_id) {
        $_SESSION['flash_error'] = 'Lỗi thông tin khách hàng. Vui lòng kiểm tra lại.';
        header("Location: /homestay/view/nhanvien/thue_phong.php");
        exit;
    }

    $timeIn   = date('Y-m-d H:i:s'); // Gio thuc te luc check-in
    $timeOut  = null;
    $ghiChu   = $_POST['ghi_chu'] ?? '';
    $soNguoi = max(1, (int)($_POST['songuoi'] ?? 1));
    if ($soNguoi < 1 || $soNguoi > (int)$phong['songuoi']) {
        $_SESSION['flash_error'] = 'Số người không hợp lệ. Phòng này tối đa ' . $phong['songuoi'] . ' người.';
        header("Location: /homestay/view/nhanvien/thue_phong.php");
        exit;
    }

    // Tinh tong tien theo so ngay du kien
    $soNgayDuKien = max(1, (int)((strtotime($ngayTra) - strtotime($ngayNhan)) / 86400));
    $tongTien     = $soNgayDuKien * $phong['gia'];

    $thueId = $thuePhongModel->ThuePhongMoi($khach_id, $phong['id'], $timeIn, $timeOut, $ghiChu, $tongTien, $ngayTra, $soNguoi);
    if ($thueId) {
        $hoaDonModel->create($thueId, 0);
        $phongModel->updateStatus($phong['id'], 'da_dat');
        // solanthue duoc dem dong tu bang thue_phong, khong can cap nhat thu cong
    }
    $_SESSION['flash_success'] = 'Đã tạo phiếu thuê phòng! Khách hàng đã check-in thành công.';
    header("Location: /homestay/view/nhanvien/thue_phong.php");
    exit;
}

// Check-out va cap nhat hoa don
if (isset($_GET['checkout'])) {
    $id = (int)$_GET['checkout'];
    $tp = $thuePhongModel->getById($id);
    if ($tp && !$tp['timeOut']) {
        $thuePhongModel->CheckOut($id);
        $phongModel->updateStatus($tp['phong_id'], 'trong');

        // Tinh tong tien theo so ngay HOP DONG (ngay_nhan → ngay_tra da chon khi check-in)
        $inDate   = date('Y-m-d', strtotime($tp['timeIn']));
        $outDate  = !empty($tp['ngay_tra']) ? $tp['ngay_tra'] : date('Y-m-d');
        $soNgay   = max(1, (int)((strtotime($outDate) - strtotime($inDate)) / 86400));
        $tongTien = $soNgay * $tp['gia'];

        $db->query("UPDATE thue_phong SET tong_tien=$tongTien WHERE id=$id");

        $hd = $hoaDonModel->getByThuePhong($id);
        if ($hd) {
            $db->query("UPDATE hoa_don SET so_tien=$tongTien WHERE id={$hd['id']}");
        }
    }
    $_SESSION['flash_success'] = 'Đã check-out thành công!';
    header("Location: /homestay/view/nhanvien/thue_phong.php");
    exit;
}
