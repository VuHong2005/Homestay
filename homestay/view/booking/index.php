<?php
// Redirect sang trang dat phong khach hang
session_start();
if (isset($_SESSION['user'])) {
    header("Location: /homestay/view/khachhang/index.php");
} else {
    header("Location: /homestay/view/auth/login.php");
}
exit;
