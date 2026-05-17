<?php
session_start();
require_once(__DIR__ . "/../models/Phong.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: /homestay/view/auth/login.php");
    exit;
}

$phong = new Phong();

if (isset($_GET['delete'])) {
    $phong->delete((int)$_GET['delete']);
    $_SESSION['flash_success'] = 'Đã xóa phòng!';
    header("Location: /homestay/view/admin/phong.php");
    exit;
}

function handleImageUpload($fileInput) {
    if (empty($_FILES[$fileInput]['name'])) return null;
    $file     = $_FILES[$fileInput];
    $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mime     = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed)) return null;
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('phong_') . '.' . strtolower($ext);
    $dest     = __DIR__ . '/../uploads/phong/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) return $filename;
    return null;
}

if (isset($_POST['add'])) {
    $anh = handleImageUpload('anh');
    $phong->create(
        (int)($_POST['loai_phong_id'] ?? 0) ?: null,
        $_POST['name'],
        (int)$_POST['gia'],
        (int)$_POST['songuoi'],
        $_POST['mota'] ?? '',
        $anh
    );
    $_SESSION['flash_success'] = 'Đã thêm phòng mới!';
    header("Location: /homestay/view/admin/phong.php");
    exit;
}

if (isset($_POST['update'])) {
    $anh = handleImageUpload('anh');
    $phong->update(
        (int)$_POST['id'],
        (int)($_POST['loai_phong_id'] ?? 0) ?: null,
        $_POST['name'],
        (int)$_POST['gia'],
        (int)$_POST['songuoi'],
        $_POST['mota'] ?? '',
        $_POST['trang_thai'],
        $anh
    );
    $_SESSION['flash_success'] = 'Đã cập nhật phòng!';
    header("Location: /homestay/view/admin/phong.php");
    exit;
}
