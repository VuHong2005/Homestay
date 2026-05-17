<?php
session_start();
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    if ($role === 'admin')      header("Location: /homestay/view/admin/index.php");
    elseif ($role === 'nhanvien') header("Location: /homestay/view/nhanvien/dat_phong.php");
    else                          header("Location: /homestay/view/khachhang/index.php");
} else {
    header("Location: /homestay/view/auth/login.php");
}
exit;
