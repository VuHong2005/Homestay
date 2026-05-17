<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole(['admin', 'nhanvien']);
require_once __DIR__ . "/../../models/DanhGia.php";

$dgModel = new DanhGia();
$reviews = $dgModel->getAll();
$rows    = [];
while ($r = $reviews->fetch_assoc()) $rows[] = $r;

// Danh dau tat ca danh gia hien tai la "da xem" — xoa badge thong bao nhanvien
$_SESSION['staff_seen_review_ids'] = array_column($rows, 'id');

$totalReviews  = count($rows);
$daPhanhoi     = count(array_filter($rows, fn($r) => !empty($r['phan_hoi'])));
$chuaPhanhoi   = $totalReviews - $daPhanhoi;
$avgDiem       = $totalReviews ? round(array_sum(array_column($rows, 'diem')) / $totalReviews, 1) : 0;
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Quản lý đánh giá</h4>
    <span class="text-muted small"><?= $totalReviews ?> đánh giá</span>
</div>


<?php if ($totalReviews > 0): ?>
<!-- Thong ke nhanh -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-center border-0" style="background:#fff8e1;">
            <div class="card-body py-3">
                <div class="fs-2 fw-bold" style="color:#e6a817;"><?= $avgDiem ?></div>
                <div style="color:#e6a817;"><?= str_repeat('★', round($avgDiem)) ?><?= str_repeat('☆', 5 - round($avgDiem)) ?></div>
                <small class="text-muted">Điểm trung bình</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border-0" style="background:var(--c1-light);">
            <div class="card-body py-3">
                <div class="fs-2 fw-bold" style="color:var(--c1);"><?= $totalReviews ?></div>
                <small class="text-muted">Tổng đánh giá</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border-0" style="background:var(--c1-light);">
            <div class="card-body py-3">
                <div class="fs-2 fw-bold" style="color:var(--c1);"><?= $daPhanhoi ?></div>
                <small class="text-muted">Đã phản hồi</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border-0" style="background:var(--c2-light);">
            <div class="card-body py-3">
                <div class="fs-2 fw-bold" style="color:var(--c2);"><?= $chuaPhanhoi ?></div>
                <small class="text-muted">Chờ phản hồi</small>
            </div>
        </div>
    </div>
</div>

<!-- Danh sach danh gia -->
<div class="row g-3">
<?php foreach ($rows as $r):
    $hasReply  = !empty($r['phan_hoi']);
    $starColor = 'text-warning';
    $tenHienThi = $r['hoten'] ?: $r['username'];
?>
<div class="col-lg-6">
    <div class="card h-100 shadow-sm border-0" style="border-left: 4px solid <?= $hasReply ? 'var(--c1)' : 'var(--c2)' ?>">
        <div class="card-body">

            <!-- Top: avatar + info + stars + actions -->
            <div class="d-flex gap-3 mb-3">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:42px;height:42px;font-size:18px;font-weight:bold;">
                    <?= mb_strtoupper(mb_substr($tenHienThi, 0, 1)) ?>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?= htmlspecialchars($tenHienThi) ?></div>
                            <div class="text-muted small">
                                <?= htmlspecialchars($r['phong_name']) ?>
                                &nbsp;·&nbsp;
                                <?= date('d/m/Y', strtotime($r['created_at'])) ?>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="<?= $starColor ?> fw-bold">
                                <?= str_repeat('★', $r['diem']) ?><?= str_repeat('☆', 5 - $r['diem']) ?>
                            </span>
                            <a href="/homestay/controller/DanhGiaController.php?delete=<?= $r['id'] ?>"
                               class="btn btn-sm btn-outline-danger py-0 px-1"
                               onclick="return confirm('Xóa đánh giá này?')" title="Xóa">✕</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Noi dung danh gia -->
            <?php if ($r['noi_dung']): ?>
            <p class="mb-3 ps-1 fst-italic text-secondary border-start border-2 border-secondary ps-3">
                "<?= nl2br(htmlspecialchars($r['noi_dung'])) ?>"
            </p>
            <?php else: ?>
            <p class="mb-3 text-muted fst-italic small">(Không có nhận xét)</p>
            <?php endif; ?>

            <!-- Phan hoi -->
            <?php if ($hasReply): ?>
            <div class="rounded p-3 mb-2" style="background:var(--c1-light);border-left:3px solid var(--c1);">
                <div class="d-flex justify-content-between mb-1">
                    <small class="fw-bold" style="color:var(--c1);">💬 Phản hồi của nhân viên</small>
                    <small class="text-muted"><?= date('d/m/Y H:i', strtotime($r['phan_hoi_at'])) ?></small>
                </div>
                <p class="mb-2 small"><?= nl2br(htmlspecialchars($r['phan_hoi'])) ?></p>
                <button class="btn btn-sm btn-outline-primary py-0" type="button"
                        data-bs-toggle="collapse" data-bs-target="#replyForm<?= $r['id'] ?>">
                    Chỉnh sửa phản hồi
                </button>
            </div>
            <div class="collapse" id="replyForm<?= $r['id'] ?>">
            <?php else: ?>
            <div id="replyForm<?= $r['id'] ?>">
                <span class="badge bg-warning text-dark mb-2">Chưa phản hồi</span>
            <?php endif; ?>
                <form method="POST" action="/homestay/controller/DanhGiaController.php">
                    <input type="hidden" name="dg_id" value="<?= $r['id'] ?>">
                    <textarea name="phan_hoi" class="form-control form-control-sm mb-2" rows="2"
                              placeholder="Viết phản hồi..." required><?= htmlspecialchars($r['phan_hoi'] ?? '') ?></textarea>
                    <button type="submit" name="reply" class="btn btn-sm btn-primary">
                        <?= $hasReply ? 'Cập nhật' : 'Gửi phản hồi' ?>
                    </button>
                </form>
            </div>

            <?php if ($hasReply): ?>
            <div class="mt-2"><span class="badge bg-success">Đã phản hồi</span></div>
            <?php endif; ?>

        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php else: ?>
<div class="text-center py-5 text-muted">
    <div style="font-size:3rem;">⭐</div>
    <p class="mt-2">Chưa có đánh giá nào.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
