<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole(['admin', 'nhanvien']);
require_once __DIR__ . "/../../models/Booking.php";
require_once __DIR__ . "/../../models/Phong.php";
require_once __DIR__ . "/../../models/HoaDon.php";

$bookModel   = new Book();
$phongModel  = new Phong();
$hoaDonModel = new HoaDon();

// Nhan vien da xem trang nay → xoa badge "cho xac nhan"
// Badge se tinh lai tu DB moi lan tai trang, nen khong can session tracking them
// Chi can xoa flash neu co
unset($_SESSION['staff_new_bookings']);

// Doc tat ca booking 1 lan, tu dong tao hoa don neu chua co
$rows = [];
$result = $bookModel->getAll();
while ($b = $result->fetch_assoc()) {
    if ($b['status'] == Book::STATUS_COMPLETED && empty($b['hoa_don_id'])) {
        $hoaDonModel->createForBook($b['id'], $b['tong_tien']);
        $hd = $hoaDonModel->getByBook($b['id']);
        $b['hoa_don_id']    = $hd['id']        ?? null;
        $b['hd_trang_thai'] = $hd['trang_thai'] ?? 'chua_thanh_toan';
    }
    $rows[] = $b;
}
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Quản lý đặt phòng trực tuyến</h4>


<!-- Lọc theo trạng thái -->
<?php
$filter       = $_GET['filter'] ?? null;
$filterStatus = is_numeric($filter) ? (int)$filter : null;
$statusLabel  = [
    Book::STATUS_PENDING   => ['color' => 'warning', 'label' => 'Chờ xác nhận'],
    Book::STATUS_CONFIRMED => ['color' => 'primary',  'label' => 'Đã xác nhận'],
    Book::STATUS_CANCELLED => ['color' => 'danger',   'label' => 'Đã hủy'],
    Book::STATUS_COMPLETED => ['color' => 'success',  'label' => 'Đã checkout'],
];
?>
<div class="mb-3 d-flex gap-2 flex-wrap">
    <a href="?" class="btn btn-sm <?= $filterStatus === null ? 'btn-dark' : 'btn-outline-dark' ?>">
        Tất cả (<?= $bookModel->count() ?>)
    </a>
    <?php foreach ($statusLabel as $val => $info): ?>
    <a href="?filter=<?= $val ?>" class="btn btn-sm <?= $filterStatus === $val ? 'btn-' . $info['color'] : 'btn-outline-' . $info['color'] ?>">
        <?= $info['label'] ?> (<?= $bookModel->countByStatus($val) ?>)
    </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-sm"
               style="font-size:.875rem; table-layout:fixed; width:100%">
            <colgroup>
                <col style="width:42px">
                <col style="width:175px">
                <col style="width:130px">
                <col style="width:90px">
                <col style="width:90px">
                <col style="width:165px">
                <col style="width:115px">
                <col style="width:115px">
            </colgroup>
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Khách hàng</th>
                    <th>Phòng</th>
                    <th>Nhận</th>
                    <th>Trả</th>
                    <th>Tiền &amp; Đặt cọc</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $b):
                if ($filterStatus !== null && $b['status'] != $filterStatus) continue;
                $sl = $statusLabel[$b['status']] ?? ['color'=>'secondary','label'=>'?'];
                $paid = ($b['hd_trang_thai'] ?? '') === 'da_thanh_toan';
                $datCocPaid = ($b['dat_coc_trang_thai'] ?? 'chua_dat') === 'da_dat';
                $datCocAmt  = isset($b['dat_coc']) && $b['dat_coc'] > 0 ? $b['dat_coc'] : round($b['tong_tien'] * 0.2);
            ?>
            <tr>
                <td class="text-muted"><?= $b['id'] ?></td>

                <!-- Khach hang: ho ten + sdt -->
                <td style="overflow:hidden">
                    <div class="fw-semibold text-truncate"><?= htmlspecialchars($b['hoten']) ?></div>
                    <div class="text-muted text-truncate" style="font-size:.8rem"><?= htmlspecialchars($b['sodienthoai']) ?></div>
                </td>

                <td class="text-truncate"><?= htmlspecialchars($b['phong_name']) ?></td>
                <td class="text-nowrap"><?= date('d/m/Y', strtotime($b['ngay_nhan'])) ?></td>
                <td class="text-nowrap"><?= date('d/m/Y', strtotime($b['ngay_tra'])) ?></td>

                <!-- Tien & Dat coc gop 1 o -->
                <td>
                    <div class="fw-bold"><?= number_format($b['tong_tien']) ?>đ</div>
                    <?php if ($b['status'] != Book::STATUS_CANCELLED): ?>
                        <?php if ($datCocPaid): ?>
                            <span class="badge bg-success" style="font-size:.7rem">
                                Cọc <?= number_format($datCocAmt) ?>đ ✓
                            </span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark" style="font-size:.7rem">
                                Cọc <?= number_format($datCocAmt) ?>đ ?
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>

                <td><span class="badge bg-<?= $sl['color'] ?>"><?= $sl['label'] ?></span></td>

                <!-- Hanh dong -->
                <td>
                    <?php if ($b['status'] == Book::STATUS_PENDING): ?>
                        <div class="d-flex flex-column gap-1">
                            <?php if ($datCocPaid): ?>
                            <a href="/homestay/controller/BookingController.php?confirm=<?= $b['id'] ?>"
                               class="btn btn-sm btn-primary py-0 px-2">Xác nhận</a>
                            <?php else: ?>
                            <button class="btn btn-sm btn-secondary py-0 px-2" disabled
                                    title="Khách chưa đặt cọc">Xác nhận</button>
                            <?php endif; ?>
                            <a href="/homestay/controller/BookingController.php?cancel=<?= $b['id'] ?>"
                               class="btn btn-sm btn-danger py-0 px-2"
                               onclick="return confirm('Hủy đơn này?')">Hủy</a>
                        </div>
                    <?php elseif ($b['status'] == Book::STATUS_CONFIRMED): ?>
                        <div class="d-flex flex-column gap-1">
                            <a href="/homestay/controller/BookingController.php?complete=<?= $b['id'] ?>"
                               class="btn btn-sm btn-success py-0 px-2"
                               onclick="return confirm('Xác nhận check-out?')">Check-out</a>
                            
                        </div>
                    <?php elseif ($b['status'] == Book::STATUS_COMPLETED && !$paid): ?>
                        <a href="/homestay/view/nhanvien/thanh_toan.php"
                           class="btn btn-sm btn-warning py-0 px-2">Xem hóa đơn</a>
                    <?php elseif ($b['status'] == Book::STATUS_COMPLETED && $paid): ?>
                        <span class="text-muted small">Hoàn tất</span>
                    <?php elseif ($b['status'] == Book::STATUS_CANCELLED): ?>
                        <span class="text-muted small">Đã hủy</span>
                    <?php else: ?>
                        <span class="text-muted small">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
