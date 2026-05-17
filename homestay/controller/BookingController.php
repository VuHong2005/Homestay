<?php
session_start();
require_once(__DIR__ . "/../models/Booking.php");
require_once(__DIR__ . "/../models/Phong.php");
require_once(__DIR__ . "/../models/HoaDon.php");

if (!isset($_SESSION['user'])) {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$bookModel    = new Book();
$phongModel   = new Phong();
$hoaDonModel  = new HoaDon();
$role       = $_SESSION['user']['role'];

// Khach hang dat phong online
if (isset($_POST['book'])) {
    $phong = $phongModel->getById((int)$_POST['phong_id']);
    if (!$phong) {
        header("Location: /homestay/view/khachhang/index.php?notavailable=1");
        exit;
    }
    $ngayNhan = new DateTime($_POST['ngay_nhan']);
    $ngayTra  = new DateTime($_POST['ngay_tra']);
    if ($ngayTra <= $ngayNhan) {
        $_SESSION['flash_error'] = 'Ngày trả phòng phải sau ngày nhận phòng.';
        header("Location: /homestay/view/khachhang/form_dat_phong.php?phong_id={$phong['id']}");
        exit;
    }
    if (!$phongModel->isAvailableForDates($phong['id'], $_POST['ngay_nhan'], $_POST['ngay_tra'])) {
        $_SESSION['flash_error'] = 'Phòng đã có người đặt trong khoảng thời gian này. Vui lòng chọn ngày khác.';
        header("Location: /homestay/view/khachhang/form_dat_phong.php?phong_id={$phong['id']}");
        exit;
    }
    $soNgay   = $ngayNhan->diff($ngayTra)->days;
    $tongTien = $soNgay * $phong['gia'];

    $soNguoi = max(1, (int)($_POST['songuoi'] ?? 1));
    if ($soNguoi < 1 || $soNguoi > (int)$phong['songuoi']) {
        $_SESSION['flash_error'] = 'Số người không hợp lệ. Phòng này tối đa ' . $phong['songuoi'] . ' người.';
        header("Location: /homestay/view/khachhang/form_dat_phong.php?phong_id={$phong['id']}");
        exit;
    }

    $bookId = $bookModel->DatPhong(
        $_SESSION['user']['id'],
        $phong['id'],
        $_POST['hoten'],
        $_POST['sodienthoai'] ?? '',
        $_POST['ngay_nhan'],
        $_POST['ngay_tra'],
        $soNguoi,
        $tongTien,
        $_POST['ghi_chu'] ?? ''
    );
    if (!$bookId) {
        $_SESSION['flash_error'] = 'Đặt phòng thất bại. Vui lòng thử lại.';
        header("Location: /homestay/view/khachhang/form_dat_phong.php?phong_id={$phong['id']}");
        exit;
    }
    // Redirect to deposit page
    header("Location: /homestay/view/khachhang/dat_coc.php?book_id={$bookId}");
    exit;
}

// Thanh toan dat coc (POST - khach hang)
if (isset($_POST['pay_deposit'])) {
    $bookId = (int)$_POST['book_id'];
    $b = $bookModel->getById($bookId);
    if ($b && $b['user_id'] == $_SESSION['user']['id'] && ($b['dat_coc_trang_thai'] ?? 'chua_dat') === 'chua_dat' && $b['status'] == Book::STATUS_PENDING) {
        $bookModel->markDepositPaid($bookId);
        $_SESSION['flash_success'] = 'Đặt cọc thành công! Vui lòng chờ nhân viên xác nhận đặt phòng của bạn.';
    } else {
        $_SESSION['flash_error'] = 'Không thể đặt cọc cho đơn này.';
    }
    header("Location: /homestay/view/khachhang/dat_phong.php");
    exit;
}

// Xac nhan booking (nhan vien/admin)
if (isset($_GET['confirm']) && in_array($role, ['admin', 'nhanvien'])) {
    $id = (int)$_GET['confirm'];
    $b  = $bookModel->getById($id);
    if ($b && $b['status'] == Book::STATUS_PENDING) {
        if (($b['dat_coc_trang_thai'] ?? 'chua_dat') !== 'da_dat') {
            $_SESSION['flash_error'] = 'Khách hàng chưa đặt cọc. Không thể xác nhận đơn này.';
            header("Location: /homestay/view/nhanvien/dat_phong.php");
            exit;
        }
        $bookModel->updateStatus($id, Book::STATUS_CONFIRMED);
        $phongModel->updateStatus($b['phong_id'], 'da_dat');
    }
    $_SESSION['flash_success'] = 'Đã xác nhận đơn đặt phòng.';
    header("Location: /homestay/view/nhanvien/dat_phong.php");
    exit;
}

// Huy booking
if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    $b  = $bookModel->getById($id);
    $coTheHuy = $b && in_array($b['status'], [Book::STATUS_PENDING, Book::STATUS_CONFIRMED]);
    $coQuyen  = $b && ($b['user_id'] == $_SESSION['user']['id'] || in_array($role, ['admin', 'nhanvien']));
    if ($coQuyen && $coTheHuy) {
        $bookModel->HuyDatPhong($id);
        if ($b['status'] == Book::STATUS_CONFIRMED) {
            $phongModel->updateStatus($b['phong_id'], 'trong');
        }
    }
    $_SESSION['flash_success'] = 'Đã hủy đơn đặt phòng.';
    $redirect = $role === 'khachhang'
        ? '/homestay/view/khachhang/dat_phong.php'
        : '/homestay/view/nhanvien/dat_phong.php';
    header("Location: $redirect");
    exit;
}

// Thanh toan booking online (POST)
if (isset($_POST['pay_online']) && in_array($role, ['admin', 'nhanvien'])) {
    $bookId      = (int)$_POST['pay_book_id'];
    $phuong_thuc = $_POST['phuong_thuc'] ?? 'tien_mat';
    $b           = $bookModel->getById($bookId);
    if ($b && $b['status'] == Book::STATUS_COMPLETED) {
        $hd = $hoaDonModel->getByBook($bookId);
        if (!$hd) {
            $hoaDonModel->createForBook($bookId, $b['tong_tien']);
            $hd = $hoaDonModel->getByBook($bookId);
        }
        if ($hd) {
            $hoaDonModel->markPaid($hd['id'], $phuong_thuc);
        }
    }
    $_SESSION['flash_success'] = 'Đã thanh toán thành công!';
    header("Location: /homestay/view/nhanvien/dat_phong.php");
    exit;
}

// Hoan thanh booking (GET)
if (isset($_GET['complete']) && in_array($role, ['admin', 'nhanvien'])) {
    $id = (int)$_GET['complete'];
    $b  = $bookModel->getById($id);
    if ($b && $b['status'] == Book::STATUS_CONFIRMED) {
        $bookModel->updateStatus($id, Book::STATUS_COMPLETED);
        $phongModel->updateStatus($b['phong_id'], 'trong');
        if (!$hoaDonModel->getByBook($id)) {
            $hoaDonModel->createForBook($id, $b['tong_tien']);
        }
    }
    $_SESSION['flash_success'] = 'Đã checkout thành công!';
    header("Location: /homestay/view/nhanvien/dat_phong.php");
    exit;
}
