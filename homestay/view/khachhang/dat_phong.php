<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('khachhang');
require_once __DIR__ . "/../../models/Booking.php";
require_once __DIR__ . "/../../models/DanhGia.php";

$bookModel = new Book();
$dgModel   = new DanhGia();
$userId    = (int)$_SESSION['user']['id'];
$bookings  = $bookModel->getByUser($userId);

// Danh dau booking + reply da xem — xoa ca 2 loai badge
$_seenMap = [];
$_tmpRes  = $bookModel->getByUser($userId);
while ($_b = $_tmpRes->fetch_assoc()) {
    $_seenMap[(string)$_b['id']] = (int)$_b['status'];
}
$_SESSION['seen_book_statuses'] = $_seenMap;

// Danh dau cac phan hoi tu nhan vien da xem
if (!class_exists('Database')) require_once __DIR__ . '/../../config/database.php';
$_rconn = (new Database())->connect();
$_rRes  = $_rconn->query(
    "SELECT dg.id FROM danh_gia dg
     JOIN book b ON dg.book_id = b.id
     WHERE b.user_id=$userId AND dg.phan_hoi IS NOT NULL"
);
$_seenReplies = [];
while ($_row = $_rRes->fetch_assoc()) $_seenReplies[] = (int)$_row['id'];
$_SESSION['khach_seen_reply_ids'] = $_seenReplies;

$statusLabel = [
    Book::STATUS_PENDING   => ['color' => 'warning text-dark', 'label' => 'Chờ xác nhận'],
    Book::STATUS_CONFIRMED => ['color' => 'primary',            'label' => 'Đã xác nhận'],
    Book::STATUS_CANCELLED => ['color' => 'danger',             'label' => 'Đã hủy'],
    Book::STATUS_COMPLETED => ['color' => 'success',            'label' => 'Đã checkout'],
];
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Đơn đặt phòng của tôi</h4>


<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr><th>ID</th><th>Phòng</th><th>Ngày nhận</th><th>Ngày trả</th><th>Tổng tiền</th><th>Đặt cọc</th><th>Trạng thái</th><th>Hành động</th></tr>
            </thead>
            <tbody>
            <?php
            $hasRows = false;
            while ($b = $bookings->fetch_assoc()):
                $hasRows  = true;
                $reviewed = $dgModel->hasReviewed($b['id']);
                $sl       = $statusLabel[$b['status']] ?? ['color'=>'secondary','label'=>'?'];
                $datCocPaid = ($b['dat_coc_trang_thai'] ?? 'chua_dat') === 'da_dat';
                $datCocAmt  = $b['dat_coc'] > 0 ? $b['dat_coc'] : round($b['tong_tien'] * 0.2);
            ?>
            <tr>
                <td><?= $b['id'] ?></td>
                <td><?= htmlspecialchars($b['phong_name']) ?></td>
                <td><?= date('d/m/Y', strtotime($b['ngay_nhan'])) ?></td>
                <td><?= date('d/m/Y', strtotime($b['ngay_tra'])) ?></td>
                <td class="fw-bold"><?= number_format($b['tong_tien']) ?>đ</td>
                <td>
                    <?php if ($b['status'] == Book::STATUS_CANCELLED): ?>
                        <span class="text-muted small">—</span>
                    <?php elseif ($datCocPaid): ?>
                        <span class="badge bg-success">Đã đặt cọc</span>
                        <div class="small text-muted"><?= number_format($datCocAmt) ?>đ</div>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Chưa đặt cọc</span>
                        <?php if ($b['status'] == Book::STATUS_PENDING): ?>
                        <div class="mt-1">
                            <a href="/homestay/view/khachhang/dat_coc.php?book_id=<?= $b['id'] ?>"
                               class="btn btn-xs btn-sm btn-outline-danger py-0 px-2" style="font-size:11px">
                                Đặt cọc ngay
                            </a>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td><span class="badge bg-<?= $sl['color'] ?>"><?= $sl['label'] ?></span></td>
                <td>
                    <?php if ($b['status'] == Book::STATUS_PENDING): ?>
                        <a href="/homestay/controller/BookingController.php?cancel=<?= $b['id'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Bạn có chắc muốn hủy?')">Hủy</a>
                    <?php elseif ($b['status'] == Book::STATUS_COMPLETED && !$reviewed): ?>
                        <a href="/homestay/view/khachhang/danh_gia.php?book_id=<?= $b['id'] ?>"
                           class="btn btn-sm btn-warning">Đánh giá</a>
                    <?php elseif ($b['status'] == Book::STATUS_COMPLETED && $reviewed):
                        $myReview = $dgModel->getByBook($b['id']); ?>
                        <button class="btn btn-sm btn-success" type="button"
                                data-bs-toggle="collapse" data-bs-target="#review<?= $b['id'] ?>">
                            Đã đánh giá ▾
                        </button>
                        <div class="collapse mt-2 text-start" id="review<?= $b['id'] ?>">
                            <div class="card card-body p-2 border-0 bg-light">
                                <div class="text-warning small">
                                    <?= str_repeat('★', $myReview['diem']) ?><?= str_repeat('☆', 5 - $myReview['diem']) ?>
                                </div>
                                <?php if ($myReview['noi_dung']): ?>
                                <p class="mb-1 small"><?= nl2br(htmlspecialchars($myReview['noi_dung'])) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($myReview['phan_hoi'])): ?>
                                <div class="border-start border-primary border-2 ps-2 mt-2">
                                    <small class="fw-bold text-primary">Phản hồi từ nhân viên:</small>
                                    <p class="mb-0 small"><?= nl2br(htmlspecialchars($myReview['phan_hoi'])) ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <span class="text-muted small">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$hasRows): ?>
            <tr>
                <td colspan="8" class="text-center text-muted py-4">
                    Bạn chưa có đơn đặt phòng nào.
                    <a href="/homestay/view/khachhang/index.php">Xem phòng ngay</a>
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
