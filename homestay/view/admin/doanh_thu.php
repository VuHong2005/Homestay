<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('admin');
require_once __DIR__ . "/../../models/Booking.php";
require_once __DIR__ . "/../../models/HoaDon.php";
require_once __DIR__ . "/../../models/ThuePhong.php";

$bookModel      = new Book();
$hoaDonModel    = new HoaDon();
$thuePhongModel = new ThuePhong();

// ── Tong hop toan thoi gian ──────────────────────────────
$tongDT_book    = $bookModel->tongDoanhThu();
$tongDT_hd      = $hoaDonModel->tongDoanhThu();
$tongDT_all     = $tongDT_hd + $tongDT_book;

$stats = [
    'cho_xac_nhan' => $bookModel->countByStatus(Book::STATUS_PENDING),
    'da_xac_nhan'  => $bookModel->countByStatus(Book::STATUS_CONFIRMED),
    'hoan_thanh'   => $bookModel->countByStatus(Book::STATUS_COMPLETED),
    'da_huy'       => $bookModel->countByStatus(Book::STATUS_CANCELLED),
];

$theoThang_hd   = $hoaDonModel->doanhThuTheoThang();
$theoThang_book = $bookModel->doanhThuTheoThang();
$thang_hd_rows   = [];
$thang_book_rows = [];
while ($r = $theoThang_hd->fetch_assoc())   $thang_hd_rows[]  = $r;
while ($r = $theoThang_book->fetch_assoc()) $thang_book_rows[] = $r;

// ── Lay tat ca du lieu ──────────────────────────────────
$allBookings  = [];
$res1 = $bookModel->getAll();
while ($b = $res1->fetch_assoc()) $allBookings[] = $b;

$allThuePhong = [];
$res2 = $thuePhongModel->getAll();
while ($tp = $res2->fetch_assoc()) $allThuePhong[] = $tp;

// ── Bo loc ngay ────────────────────────────────────────
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to']   ?? '';
$hasFilter = $dateFrom !== '' || $dateTo !== '';

function inDateRange(string $dateStr, string $from, string $to): bool {
    if ($dateStr === '') return true;
    $t = strtotime($dateStr);
    if ($from !== '' && $t < strtotime($from)) return false;
    if ($to   !== '' && $t > strtotime($to))   return false;
    return true;
}

// Loc theo ngay_nhan (online) va timeIn (truc tiep)
$filteredBookings = array_filter($allBookings, fn($b) =>
    inDateRange(substr($b['ngay_nhan'] ?? '', 0, 10), $dateFrom, $dateTo)
);
$filteredThuePhong = array_filter($allThuePhong, fn($tp) =>
    inDateRange(substr($tp['timeIn'] ?? '', 0, 10), $dateFrom, $dateTo)
);

// Tinh doanh thu trong khoang loc
$filteredDT_book = array_sum(array_column(
    array_filter($filteredBookings, fn($b) => $b['status'] == Book::STATUS_COMPLETED),
    'tong_tien'
));
$filteredDT_tp = array_sum(array_column(array_values($filteredThuePhong), 'tong_tien'));

// Stats trong khoang loc
$filteredStats = ['cho_xac_nhan'=>0,'da_xac_nhan'=>0,'hoan_thanh'=>0,'da_huy'=>0];
foreach ($filteredBookings as $b) {
    if ($b['status'] == Book::STATUS_PENDING)   $filteredStats['cho_xac_nhan']++;
    if ($b['status'] == Book::STATUS_CONFIRMED) $filteredStats['da_xac_nhan']++;
    if ($b['status'] == Book::STATUS_COMPLETED) $filteredStats['hoan_thanh']++;
    if ($b['status'] == Book::STATUS_CANCELLED) $filteredStats['da_huy']++;
}

// Su dung du lieu theo filter hoac toan bo
$showDT_all  = $hasFilter ? ($filteredDT_book + $filteredDT_tp) : $tongDT_all;
$showDT_hd   = $hasFilter ? $filteredDT_tp                      : $tongDT_hd;
$showDT_book = $hasFilter ? $filteredDT_book                    : $tongDT_book;
$showStats   = $hasFilter ? $filteredStats                      : $stats;

$statusLabel = [
    Book::STATUS_PENDING   => ['color' => 'warning', 'label' => 'Chờ xác nhận'],
    Book::STATUS_CONFIRMED => ['color' => 'primary',  'label' => 'Đã xác nhận'],
    Book::STATUS_CANCELLED => ['color' => 'danger',   'label' => 'Đã hủy'],
    Book::STATUS_COMPLETED => ['color' => 'success',  'label' => 'Đã checkout'],
];
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="mb-0">Báo cáo doanh thu</h4>
    <?php if ($hasFilter): ?>
    <span class="badge px-3 py-2" style="background:var(--c1-light);color:var(--c1);font-size:.8rem">
        Đang lọc:
        <?= $dateFrom ? date('d/m/Y', strtotime($dateFrom)) : '...' ?>
        →
        <?= $dateTo   ? date('d/m/Y', strtotime($dateTo))   : '...' ?>
        &nbsp;<a href="?" style="color:var(--c2);text-decoration:none;font-weight:700">✕</a>
    </span>
    <?php else: ?>
    <span class="text-muted small">Toàn bộ thời gian</span>
    <?php endif; ?>
</div>

<!-- ── Summary cards ── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size:.7rem;letter-spacing:.5px">Tổng doanh thu</span>
                </div>
                <div class="fw-bold" style="font-size:1.3rem;color:var(--c1)"><?= number_format($showDT_all) ?>đ</div>
                <div class="text-muted" style="font-size:.75rem">Trực tiếp + Online</div>
            </div>
            <div style="height:4px;background:linear-gradient(90deg,var(--c1),#2a6fc7);border-radius:0 0 4px 4px"></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size:.7rem;letter-spacing:.5px">Hóa đơn trực tiếp</span>
                </div>
                <div class="fw-bold" style="font-size:1.3rem;color:var(--c1)"><?= number_format($showDT_hd) ?>đ</div>
                <div class="text-muted" style="font-size:.75rem">Từ phiếu thuê phòng</div>
            </div>
            <div style="height:4px;background:linear-gradient(90deg,#28a745,#5bc54a);border-radius:0 0 4px 4px"></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size:.7rem;letter-spacing:.5px">Đặt phòng online</span>
                </div>
                <div class="fw-bold" style="font-size:1.3rem;color:var(--c1)"><?= number_format($showDT_book) ?>đ</div>
                <div class="text-muted" style="font-size:.75rem">Từ đơn online đã checkout</div>
            </div>
            <div style="height:4px;background:linear-gradient(90deg,#17a2b8,#4dbfcf);border-radius:0 0 4px 4px"></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size:.7rem;letter-spacing:.5px">Đơn đặt phòng online</span>
                </div>
                <div class="d-flex gap-3">
                    <div>
                        <div class="fw-bold" style="font-size:1.1rem;color:#f5a623"><?= $showStats['cho_xac_nhan'] + $showStats['da_xac_nhan'] ?></div>
                        <div class="text-muted" style="font-size:.7rem">Đang xử lý</div>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1.1rem;color:var(--c1)"><?= $showStats['hoan_thanh'] ?></div>
                        <div class="text-muted" style="font-size:.7rem">Hoàn tất</div>
                    </div>
                    <div>
                        <div class="fw-bold" style="font-size:1.1rem;color:var(--c2)"><?= $showStats['da_huy'] ?></div>
                        <div class="text-muted" style="font-size:.7rem">Đã hủy</div>
                    </div>
                </div>
            </div>
            <div style="height:4px;background:linear-gradient(90deg,var(--c2),#f5834a);border-radius:0 0 4px 4px"></div>
        </div>
    </div>
</div>

<!-- ── Monthly tables ── -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header border-0 pb-0" style="background:transparent">
                <h6 class="mb-0 fw-bold" style="color:var(--c1)">Hóa đơn trực tiếp theo tháng</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($thang_hd_rows)): ?>
                <div class="text-center text-muted py-4" style="font-size:.875rem">Chưa có dữ liệu</div>
                <?php else: ?>
                <table class="table table-hover align-middle mb-0" style="font-size:.875rem">
                    <thead class="table-dark"><tr><th>Tháng / Năm</th><th class="text-end">Doanh thu</th></tr></thead>
                    <tbody>
                    <?php foreach ($thang_hd_rows as $row): ?>
                    <tr>
                        <td><span class="badge" style="background:var(--c1-light);color:var(--c1);font-size:.8rem">T<?= $row['thang'] ?>/<?= $row['nam'] ?></span></td>
                        <td class="text-end fw-bold" style="color:var(--c1)"><?= number_format($row['total']) ?>đ</td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header border-0 pb-0" style="background:transparent">
                <h6 class="mb-0 fw-bold" style="color:var(--c1)">Đặt phòng online theo tháng</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($thang_book_rows)): ?>
                <div class="text-center text-muted py-4" style="font-size:.875rem">Chưa có dữ liệu</div>
                <?php else: ?>
                <table class="table table-hover align-middle mb-0" style="font-size:.875rem">
                    <thead class="table-dark"><tr><th>Tháng / Năm</th><th class="text-end">Doanh thu</th></tr></thead>
                    <tbody>
                    <?php foreach ($thang_book_rows as $row): ?>
                    <tr>
                        <td><span class="badge" style="background:var(--c1-light);color:var(--c1);font-size:.8rem">T<?= $row['thang'] ?>/<?= $row['nam'] ?></span></td>
                        <td class="text-end fw-bold" style="color:var(--c1)"><?= number_format($row['total']) ?>đ</td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ── Bo loc ngay ── -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1 fw-semibold" style="font-size:.8rem;color:var(--c1)">Từ ngày</label>
                <input type="date" name="date_from" class="form-control form-control-sm"
                       style="font-size:.875rem" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            <div class="col-auto">
                <label class="form-label mb-1 fw-semibold" style="font-size:.8rem;color:var(--c1)">Đến ngày</label>
                <input type="date" name="date_to" class="form-control form-control-sm"
                       style="font-size:.875rem" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary px-3">Lọc</button>
                <?php if ($hasFilter): ?>
                <a href="?" class="btn btn-sm btn-outline-secondary px-3">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ── Bookings table ── -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-0 d-flex align-items-center justify-content-between" style="background:transparent">
        <h6 class="mb-0 fw-bold" style="color:var(--c1)">
            Đơn đặt phòng online
            <?php if ($hasFilter): ?>
            <span class="text-muted fw-normal" style="font-size:.8rem">
                — <?= $dateFrom ? date('d/m/Y', strtotime($dateFrom)) : '...' ?>
                → <?= $dateTo   ? date('d/m/Y', strtotime($dateTo))   : '...' ?>
            </span>
            <?php endif; ?>
        </h6>
        <span class="badge" style="background:var(--c1-light);color:var(--c1)"><?= count($filteredBookings) ?> đơn</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-sm"
               style="font-size:.875rem;table-layout:fixed;width:100%">
            <colgroup>
                <col style="width:48px">
                <col style="width:170px">
                <col style="width:130px">
                <col style="width:95px">
                <col style="width:95px">
                <col style="width:130px">
                <col style="width:110px">
                <col style="width:105px">
            </colgroup>
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Khách hàng</th>
                    <th>Phòng</th>
                    <th>Nhận</th>
                    <th>Trả</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-center">Đặt cọc</th>
                    <th class="text-center">Trạng thái</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($filteredBookings)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Không có đơn nào</td></tr>
            <?php endif; ?>
            <?php foreach ($filteredBookings as $b):
                $sl = $statusLabel[$b['status']] ?? ['color'=>'secondary','label'=>'?'];
                $datCocPaid = ($b['dat_coc_trang_thai'] ?? 'chua_dat') === 'da_dat';
            ?>
            <tr>
                <td class="text-muted"><?= $b['id'] ?></td>
                <td style="overflow:hidden">
                    <div class="fw-semibold text-truncate"><?= htmlspecialchars($b['hoten']) ?></div>
                    <div class="text-muted text-truncate" style="font-size:.78rem"><?= htmlspecialchars($b['sodienthoai']) ?></div>
                </td>
                <td class="text-truncate"><?= htmlspecialchars($b['phong_name'] ?? '—') ?></td>
                <td class="text-nowrap"><?= date('d/m/Y', strtotime($b['ngay_nhan'])) ?></td>
                <td class="text-nowrap"><?= date('d/m/Y', strtotime($b['ngay_tra'])) ?></td>
                <td class="text-end fw-bold"><?= number_format($b['tong_tien']) ?>đ</td>
                <td class="text-center">
                    <?php if ($b['status'] != Book::STATUS_CANCELLED): ?>
                        <?php if ($datCocPaid): ?>
                            <span class="badge bg-success" style="font-size:.72rem">✓ Đã cọc</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark" style="font-size:.72rem">Chưa cọc</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <span class="badge bg-<?= $sl['color'] ?>"><?= $sl['label'] ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Direct rentals table ── -->
<div class="card border-0 shadow-sm">
    <div class="card-header border-0 d-flex align-items-center justify-content-between" style="background:transparent">
        <h6 class="mb-0 fw-bold" style="color:var(--c1)">
            Đơn thuê phòng trực tiếp
            <?php if ($hasFilter): ?>
            <span class="text-muted fw-normal" style="font-size:.8rem">
                — <?= $dateFrom ? date('d/m/Y', strtotime($dateFrom)) : '...' ?>
                → <?= $dateTo   ? date('d/m/Y', strtotime($dateTo))   : '...' ?>
            </span>
            <?php endif; ?>
        </h6>
        <span class="badge" style="background:var(--c1-light);color:var(--c1)"><?= count($filteredThuePhong) ?> đơn</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-sm"
               style="font-size:.875rem;table-layout:fixed;width:100%">
            <colgroup>
                <col style="width:48px">
                <col style="width:160px">
                <col style="width:130px">
                <col style="width:100px">
                <col style="width:110px">
                <col style="width:100px">
                <col style="width:130px">
                <col style="width:100px">
            </colgroup>
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Khách thuê</th>
                    <th>Phòng</th>
                    <th>Ngày nhận</th>
                    <th>Ngày trả (dự kiến)</th>
                    <th>Check-out</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-center">Tình trạng</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($filteredThuePhong)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Không có đơn nào</td></tr>
            <?php endif; ?>
            <?php foreach ($filteredThuePhong as $tp):
                $checkedOut = !empty($tp['timeOut']);
                $overdue    = !$checkedOut && !empty($tp['ngay_tra'])
                              && strtotime($tp['ngay_tra']) < strtotime('today');
            ?>
            <tr>
                <td class="text-muted"><?= $tp['id'] ?></td>
                <td style="overflow:hidden">
                    <div class="fw-semibold text-truncate"><?= htmlspecialchars($tp['khach_hoten'] ?? '—') ?></div>
                    <div class="text-muted text-truncate" style="font-size:.78rem"><?= htmlspecialchars($tp['sodienthoai'] ?? '') ?></div>
                </td>
                <td class="text-truncate"><?= htmlspecialchars($tp['phong_name'] ?? '—') ?></td>
                <td class="text-nowrap"><?= $tp['timeIn'] ? date('d/m/Y', strtotime($tp['timeIn'])) : '—' ?></td>
                <td class="text-nowrap">
                    <?= !empty($tp['ngay_tra']) ? date('d/m/Y', strtotime($tp['ngay_tra'])) : '—' ?>
                    <?php if ($overdue): ?>
                        <span class="badge bg-danger ms-1" style="font-size:.65rem">Quá hạn</span>
                    <?php endif; ?>
                </td>
                <td class="text-nowrap"><?= $tp['timeOut'] ? date('d/m/Y', strtotime($tp['timeOut'])) : '—' ?></td>
                <td class="text-end fw-bold"><?= number_format($tp['tong_tien'] ?? 0) ?>đ</td>
                <td class="text-center">
                    <?php if ($checkedOut): ?>
                        <span class="badge bg-success" style="font-size:.72rem">Đã trả</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark" style="font-size:.72rem">Đang thuê</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
