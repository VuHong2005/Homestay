<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('khachhang');
require_once __DIR__ . "/../../models/Phong.php";
require_once __DIR__ . "/../../models/DanhGia.php";

$phongModel = new Phong();
$dgModel    = new DanhGia();
$songuoi    = isset($_GET['songuoi']) && $_GET['songuoi'] > 0 ? (int)$_GET['songuoi'] : null;
$ngay_nhan  = isset($_GET['ngay_nhan']) && $_GET['ngay_nhan'] ? $_GET['ngay_nhan'] : null;
$ngay_tra   = isset($_GET['ngay_tra'])  && $_GET['ngay_tra']  ? $_GET['ngay_tra']   : null;

$phongs = $phongModel->getAllForBooking($songuoi);
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<?php if (isset($_GET['notavailable'])): ?>
<div class="alert alert-warning alert-dismissible fade show">
    Phòng này đã có người đặt trong khoảng thời gian bạn chọn. Vui lòng chọn phòng khác hoặc thay đổi ngày.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php
$soNgay = ($ngay_nhan && $ngay_tra) ? max(0, (int)((strtotime($ngay_tra) - strtotime($ngay_nhan)) / 86400)) : 0;
?>

<!-- Search card -->
<div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
    <div class="card-body p-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <div style="width:4px;height:22px;background:var(--c1);border-radius:2px;"></div>
            <h5 class="mb-0 fw-bold" style="color:var(--c1);">Tìm phòng</h5>
        </div>
        <form method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">📅 Ngày nhận phòng</label>
                    <input type="date" name="ngay_nhan" class="form-control"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($ngay_nhan ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small mb-1">📅 Ngày trả phòng</label>
                    <input type="date" name="ngay_tra" class="form-control"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                           value="<?= htmlspecialchars($ngay_tra ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small mb-1">👥 Số người</label>
                    <input type="number" name="songuoi" class="form-control"
                           placeholder="VD: 2" min="1"
                           value="<?= htmlspecialchars($_GET['songuoi'] ?? '') ?>">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn fw-semibold px-4"
                            style="background:var(--c1);color:#fff;">Tìm kiếm</button>
                    <?php if ($ngay_nhan || $ngay_tra || $songuoi): ?>
                    <a href="?" class="btn btn-outline-secondary">Xóa bộ lọc</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($soNgay > 0): ?>
            <div class="mt-3 pt-3" style="border-top:1px solid #f0f2f5;">
                <span class="small text-muted">Kết quả cho:</span>
                <span class="badge ms-1 fw-normal px-2 py-1" style="background:var(--c1-light);color:var(--c1);">
                    <?= date('d/m/Y', strtotime($ngay_nhan)) ?> → <?= date('d/m/Y', strtotime($ngay_tra)) ?>
                </span>
                <span class="badge ms-1 fw-normal px-2 py-1" style="background:var(--c1-light);color:var(--c1);">
                    <?= $soNgay ?> đêm
                </span>
                <?php if ($songuoi): ?>
                <span class="badge ms-1 fw-normal px-2 py-1" style="background:var(--c1-light);color:var(--c1);">
                    <?= $songuoi ?> người
                </span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Room cards header -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0 fw-semibold" style="color:var(--c1);">Danh sách phòng</h6>
</div>

<!-- Room cards -->
<div class="row g-4">
<?php
$count = 0;
while ($p = $phongs->fetch_assoc()):
    $count++;
    $reviews    = $dgModel->getByPhong($p['id']);
    $total      = 0; $numReviews = 0;
    while ($r = $reviews->fetch_assoc()) { $total += $r['diem']; $numReviews++; }
    $avg = $numReviews > 0 ? round($total / $numReviews, 1) : null;

    if ($ngay_nhan && $ngay_tra && $ngay_tra > $ngay_nhan) {
        $available = $phongModel->isAvailableForDates($p['id'], $ngay_nhan, $ngay_tra);
    } else {
        $today     = date('Y-m-d');
        $tomorrow  = date('Y-m-d', strtotime('+1 day'));
        $available = $phongModel->isAvailableForDates($p['id'], $today, $tomorrow);
    }

    $bookUrl = '/homestay/view/khachhang/form_dat_phong.php?phong_id=' . $p['id'];
    if ($ngay_nhan) $bookUrl .= '&ngay_nhan=' . urlencode($ngay_nhan);
    if ($ngay_tra)  $bookUrl .= '&ngay_tra='  . urlencode($ngay_tra);
?>
<div class="col-md-4">
    <div class="card h-100 border-0 shadow-sm" style="border-radius:12px;overflow:hidden;transition:transform .15s,box-shadow .15s;"
         onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(15,52,96,.15)'"
         onmouseout="this.style.transform='';this.style.boxShadow=''">

        <!-- Ảnh -->
        <div style="position:relative;height:190px;overflow:hidden;background:#e8eef6;">
            <?php if (!empty($p['anh'])): ?>
            <img src="/homestay/uploads/phong/<?= htmlspecialchars($p['anh']) ?>"
                 style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
            <div class="d-flex align-items-center justify-content-center h-100"
                 style="font-size:3rem;color:#b0bec5;">🏠</div>
            <?php endif; ?>

            <!-- Overlay badges -->
            <div style="position:absolute;top:10px;left:10px;right:10px;display:flex;justify-content:space-between;align-items:flex-start;">
                <?php if ($p['loai_phong_name']): ?>
                <span class="badge px-2 py-1" style="background:rgba(15,52,96,.85);color:#fff;font-size:.75rem;backdrop-filter:blur(4px);">
                    <?= htmlspecialchars($p['loai_phong_name']) ?>
                </span>
                <?php else: ?>
                <span></span>
                <?php endif; ?>
                <?php if ($available): ?>
                <span class="badge px-2 py-1" style="background:rgba(25,135,84,.9);font-size:.75rem;">Còn trống</span>
                <?php else: ?>
                <span class="badge px-2 py-1" style="background:rgba(220,53,69,.9);font-size:.75rem;">Đã có người đặt</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Body -->
        <div class="card-body d-flex flex-column px-3 pt-3 pb-3">
            <h6 class="fw-bold mb-1" style="font-size:1rem;"><?= htmlspecialchars($p['name']) ?></h6>

            <?php if ($p['mo_ta']): ?>
            <p class="text-muted mb-2" style="font-size:.8rem;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                <?= htmlspecialchars($p['mo_ta']) ?>
            </p>
            <?php endif; ?>

            <!-- Info row -->
            <div class="d-flex gap-3 mb-3" style="font-size:.8rem;color:#6c757d;">
                <span>👥 <?= $p['songuoi'] ?> người</span>
                <span>
                    <?php if ($avg): ?>
                    <span style="color:#e6a817;">★</span> <?= $avg ?>/5
                    <span class="ms-1">(<?= $numReviews ?>)</span>
                    <?php else: ?>
                    Chưa có đánh giá
                    <?php endif; ?>
                </span>
            </div>

            <!-- Price + button -->
            <div class="d-flex justify-content-between align-items-center mt-auto">
                <div>
                    <span class="fw-bold" style="font-size:1.1rem;color:var(--c2);"><?= number_format($p['gia']) ?>đ</span>
                    <span class="text-muted" style="font-size:.78rem;">/đêm</span>
                </div>
                <?php if ($available): ?>
                <a href="<?= $bookUrl ?>" class="btn btn-sm fw-semibold px-3"
                   style="background:var(--c1);color:#fff;border-radius:8px;">Đặt ngay</a>
                <?php else: ?>
                <a href="<?= $bookUrl ?>" class="btn btn-sm px-3"
                   style="background:transparent;border:1px solid var(--c1);color:var(--c1);border-radius:8px;">Chọn ngày khác</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endwhile; ?>

<?php if ($count === 0): ?>
<div class="col-12">
    <div class="text-center py-5 text-muted">
        <div style="font-size:3rem;">🔍</div>
        <p class="mt-2 mb-0">Không có phòng nào phù hợp.</p>
        <a href="?" class="btn btn-sm btn-outline-secondary mt-3">Xem tất cả phòng</a>
    </div>
</div>
<?php endif; ?>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
