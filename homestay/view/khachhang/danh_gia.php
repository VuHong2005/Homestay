<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('khachhang');
require_once __DIR__ . "/../../models/Booking.php";
require_once __DIR__ . "/../../models/DanhGia.php";

if (!isset($_GET['book_id'])) {
    header("Location: /homestay/view/khachhang/dat_phong.php");
    exit;
}

$bookModel = new Book();
$dgModel   = new DanhGia();
$book      = $bookModel->getById((int)$_GET['book_id']);

if (!$book
    || $book['user_id'] != $_SESSION['user']['id']
    || $book['status'] != Book::STATUS_COMPLETED
    || $dgModel->hasReviewed($book['id'])) {
    header("Location: /homestay/view/khachhang/dat_phong.php");
    exit;
}
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header">
                <h5 class="mb-0">Đánh giá phòng: <?= htmlspecialchars($book['phong_name']) ?></h5>
            </div>
            <div class="card-body">
                <div class="alert alert-light mb-4">
                    <small>
                        Ngày nhận: <strong><?= $book['ngay_nhan'] ?></strong> &mdash;
                        Ngày trả: <strong><?= $book['ngay_tra'] ?></strong>
                    </small>
                </div>
                <form method="POST" action="/homestay/controller/DanhGiaController.php">
                    <input type="hidden" name="book_id"  value="<?= $book['id'] ?>">
                    <input type="hidden" name="phong_id" value="<?= $book['phong_id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Điểm đánh giá <span class="text-danger">*</span></label>
                        <select name="diem" class="form-select" required>
                            <option value="5">★★★★★ — Xuất sắc</option>
                            <option value="4">★★★★☆ — Tốt</option>
                            <option value="3">★★★☆☆ — Bình thường</option>
                            <option value="2">★★☆☆☆ — Tệ</option>
                            <option value="1">★☆☆☆☆ — Rất tệ</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nhận xét</label>
                        <textarea name="noi_dung" class="form-control" rows="4"
                                  placeholder="Chia sẻ trải nghiệm của bạn..."></textarea>
                    </div>
                    <button type="submit" name="review" class="btn btn-warning w-100">Gửi đánh giá</button>
                    <a href="/homestay/view/khachhang/dat_phong.php" class="btn btn-outline-secondary w-100 mt-2">Quay lại</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
