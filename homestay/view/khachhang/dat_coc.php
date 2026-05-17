<?php
ob_start();
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('khachhang');
require_once __DIR__ . "/../../models/Booking.php";

$bookModel = new Book();
$bookId    = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;
$booking   = $bookId ? $bookModel->getById($bookId) : null;

// Validate ownership — dung $booking thay vi $b de tranh bi header.php ghi de
$isOwner = $booking
    && isset($booking['user_id'])
    && (int)$booking['user_id'] === (int)$_SESSION['user']['id'];

if ($booking && $isOwner && ($booking['dat_coc_trang_thai'] ?? 'chua_dat') === 'da_dat') {
    ob_end_clean();
    $_SESSION['flash_info'] = 'Đơn này đã được đặt cọc rồi.';
    header("Location: /homestay/view/khachhang/dat_phong.php");
    exit;
}

$datCoc = ($booking && $isOwner && ($booking['dat_coc'] ?? 0) > 0)
    ? $booking['dat_coc']
    : (($booking && $isOwner) ? round($booking['tong_tien'] * 0.2, 2) : 0);
$conLai = $booking ? $booking['tong_tien'] - $datCoc : 0;

ob_end_clean();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="row justify-content-center">
    <div class="col-md-6">

    <?php if (!$booking || !$isOwner): ?>
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <div style="font-size:3rem">📋</div>
                <h5 class="mt-3 mb-2">Không tìm thấy đơn đặt phòng</h5>
                <p class="text-muted small mb-4">Đường dẫn không hợp lệ hoặc đơn không thuộc tài khoản của bạn.</p>
                <a href="/homestay/view/khachhang/dat_phong.php" class="btn btn-primary">
                    Xem đơn đặt phòng
                </a>
            </div>
        </div>

    <?php else: ?>

        <!-- Thong tin don dat phong -->
        <div class="card mb-3 border-0 shadow-sm">
            <div class="card-header bg-dark text-white">
                <h6 class="mb-0">Thông tin đặt phòng #<?= (int)$booking['id'] ?></h6>
            </div>
            <div class="card-body">
                <div class="row g-2 small">
                    <div class="col-5 text-muted">Phòng</div>
                    <div class="col-7 fw-semibold"><?= htmlspecialchars($booking['phong_name'] ?? '—') ?></div>
                    <div class="col-5 text-muted">Ngày nhận</div>
                    <div class="col-7"><?= $booking['ngay_nhan'] ? date('d/m/Y', strtotime($booking['ngay_nhan'])) : '—' ?></div>
                    <div class="col-5 text-muted">Ngày trả</div>
                    <div class="col-7"><?= $booking['ngay_tra'] ? date('d/m/Y', strtotime($booking['ngay_tra'])) : '—' ?></div>
                    <div class="col-5 text-muted">Tổng tiền phòng</div>
                    <div class="col-7 fw-bold"><?= number_format($booking['tong_tien'] ?? 0) ?>đ</div>
                </div>
            </div>
        </div>

        <!-- Card dat coc -->
        <div class="card border-0 shadow">
            <div class="card-body text-center py-4">
                <div class="mb-1 text-muted small">Số tiền đặt cọc (20%)</div>
                <div class="display-6 fw-bold mb-1" style="color:var(--c2)"><?= number_format($datCoc) ?>đ</div>
                <div class="text-muted small mb-4">
                    Số tiền còn lại thanh toán khi checkout:
                    <strong><?= number_format($conLai) ?>đ</strong>
                </div>

                <div class="alert alert-warning text-start small mb-4">
                    <strong>Lưu ý:</strong> Sau khi đặt cọc, nhân viên sẽ xác nhận đơn đặt phòng của bạn.
                    Tiền đặt cọc <strong>không hoàn lại</strong> nếu bạn hủy sau khi đã được xác nhận.
                </div>

                <form method="POST" action="/homestay/controller/BookingController.php">
                    <input type="hidden" name="book_id" value="<?= (int)$booking['id'] ?>">

                    <div class="mb-3 text-start">
                        <label class="form-label fw-semibold">Phương thức thanh toán</label>
                        <select name="phuong_thuc_dat_coc" class="form-select">
                            <option value="tien_mat">Tiền mặt tại quầy</option>
                            <option value="chuyen_khoan">Chuyển khoản ngân hàng</option>
                            <option value="the">Thẻ ngân hàng</option>
                        </select>
                    </div>

                    <button type="submit" name="pay_deposit" class="btn btn-lg w-100 text-white fw-bold"
                            style="background:var(--c2)">
                        Xác nhận đặt cọc <?= number_format($datCoc) ?>đ
                    </button>
                </form>

                <a href="/homestay/view/khachhang/dat_phong.php" class="btn btn-outline-secondary w-100 mt-2">
                    Đặt cọc sau
                </a>
            </div>
        </div>

    <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
