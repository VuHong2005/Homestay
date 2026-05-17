<?php
session_start();
if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
    header("Location: /homestay/view/admin/phong.php");
} else {
    header("Location: /homestay/view/khachhang/index.php");
}
exit;
