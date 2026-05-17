<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('admin');
require_once __DIR__ . "/../../models/User.php";
require_once __DIR__ . "/../../models/Phong.php";
require_once __DIR__ . "/../../models/Booking.php";
require_once __DIR__ . "/../../models/KhachThue.php";
require_once __DIR__ . "/../../models/ThuePhong.php";
require_once __DIR__ . "/../../models/HoaDon.php";

$userModel      = new User();
$phongModel     = new Phong();
$bookModel      = new Book();
$khachModel     = new KhachThue();
$thuePhongModel = new ThuePhong();
$hoaDonModel    = new HoaDon();

// Tu dong giai phong phong co booking online qua han
$phongModel->autoReleaseOverdue();

$bookings = $bookModel->getAll();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-4">Tổng quan - Quản trị viên</h4>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-bg-primary h-100">
            <div class="card-body">
                <h6 class="opacity-75">Khách đăng ký online</h6>
                <h2 class="mb-0"><?= $userModel->countByRole('khachhang') ?></h2>
                <small class="opacity-75">Tổng tài khoản: <?= $userModel->count() ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-success h-100">
            <div class="card-body">
                <h6 class="opacity-75">Phòng trống / Tổng</h6>
                <h2 class="mb-0"><?= $phongModel->countTrong() ?> / <?= $phongModel->count() ?></h2>
                <small class="opacity-75">Đang có khách: <?= $phongModel->count() - $phongModel->countTrong() ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-warning h-100">
            <div class="card-body">
                <h6 class="opacity-75">Đặt phòng chờ xác nhận</h6>
                <h2 class="mb-0"><?= $bookModel->countByStatus(Book::STATUS_PENDING) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-danger h-100">
            <div class="card-body">
                <h6 class="opacity-75">Tổng doanh thu</h6>
                <h3 class="mb-0"><?= number_format($hoaDonModel->tongDoanhThu() + $bookModel->tongDoanhThu()) ?>đ</h3>
                <small class="opacity-75">
                    HĐ trực tiếp: <?= number_format($hoaDonModel->tongDoanhThu()) ?>đ<br>
                    Online: <?= number_format($bookModel->tongDoanhThu()) ?>đ
                </small>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card text-bg-info h-100">
            <div class="card-body">
                <h6 class="opacity-75">Khách thuê trực tiếp</h6>
                <h2 class="mb-0"><?= $khachModel->count() ?></h2>
                <small class="opacity-75">(walk-in, không có tài khoản)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-secondary h-100">
            <div class="card-body">
                <h6 class="opacity-75">Đang check-in</h6>
                <h2 class="mb-0"><?= $thuePhongModel->countDangThue() ?></h2>
                <small class="opacity-75">Trực tiếp: <?= $thuePhongModel->countDangThue() ?> &nbsp;|&nbsp; Online xác nhận: <?= $bookModel->countByStatus(Book::STATUS_CONFIRMED) ?></small>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header fw-bold">Đặt phòng online gần đây</div>
            <div class="card-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Khách</th><th>Phòng</th><th>Tổng tiền</th><th>Trạng thái</th></tr>
                    </thead>
                    <tbody>
                    <?php $i = 0; while ($b = $bookings->fetch_assoc()): if ($i++ >= 8) break;
                        $sl = Book::$statusLabel[$b['status']] ?? ['color'=>'secondary','label'=>'?'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($b['hoten']) ?></td>
                        <td><?= htmlspecialchars($b['phong_name']) ?></td>
                        <td><?= number_format($b['tong_tien']) ?>đ</td>
                        <td><span class="badge bg-<?= $sl['color'] ?>"><?= $sl['label'] ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-header fw-bold">Liên kết nhanh</div>
            <div class="card-body d-grid gap-2">
                <a href="/homestay/view/admin/users.php"         class="btn btn-outline-primary">Quản lý người dùng</a>
                <a href="/homestay/view/admin/loai_phong.php"    class="btn btn-outline-info">Quản lý loại phòng</a>
                <a href="/homestay/view/admin/phong.php"         class="btn btn-outline-success">Quản lý phòng</a>
                <a href="/homestay/view/nhanvien/dat_phong.php"  class="btn btn-outline-warning">Đặt phòng trực tuyến</a>
                <a href="/homestay/view/nhanvien/thue_phong.php" class="btn btn-outline-secondary">Thuê phòng / Check-in</a>
                <a href="/homestay/view/nhanvien/thanh_toan.php" class="btn btn-outline-dark">Quản lý hóa đơn</a>
                <a href="/homestay/view/admin/doanh_thu.php"     class="btn btn-outline-danger">Báo cáo doanh thu</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
