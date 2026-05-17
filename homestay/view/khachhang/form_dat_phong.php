<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('khachhang');
require_once __DIR__ . "/../../models/Phong.php";

if (!isset($_GET['phong_id'])) {
    header("Location: /homestay/view/khachhang/index.php");
    exit;
}

$phongModel  = new Phong();
$phong       = $phongModel->getById((int)$_GET['phong_id']);

if (!$phong) {
    header("Location: /homestay/view/khachhang/index.php");
    exit;
}

$preNgayNhan  = isset($_GET['ngay_nhan']) ? $_GET['ngay_nhan'] : '';
$preNgayTra   = isset($_GET['ngay_tra'])  ? $_GET['ngay_tra']  : '';
$bookedRanges = $phongModel->getBookedRanges($phong['id']);

$user = $_SESSION['user'];
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header">
                <h5 class="mb-0">Đặt phòng: <?= htmlspecialchars($phong['name']) ?></h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-4">
                    <?php if ($phong['loai_phong_name']): ?>
                    <span class="badge bg-info text-dark me-2"><?= htmlspecialchars($phong['loai_phong_name']) ?></span>
                    <?php endif; ?>
                    <strong>Giá:</strong> <?= number_format($phong['gia']) ?>đ / đêm &nbsp;|&nbsp;
                    <strong>Sức chứa:</strong> <?= $phong['songuoi'] ?> người
                    <?php if ($phong['mo_ta']): ?><br><small><?= htmlspecialchars($phong['mo_ta']) ?></small><?php endif; ?>
                </div>

                <?php if (!empty($bookedRanges)): ?>
                <div class="alert alert-warning mb-4">
                    <strong>Các ngày đã có người đặt:</strong>
                    <ul class="mb-0 mt-1">
                    <?php foreach ($bookedRanges as $r): ?>
                        <?php if (($r['type'] ?? '') === 'direct'): ?>
                            <li>Từ <?= htmlspecialchars($r['from']) ?> — <em>đang có khách (chưa trả phòng)</em></li>
                        <?php else: ?>
                            <li><?= htmlspecialchars($r['from']) ?> → <?= htmlspecialchars($r['to']) ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>


                <form method="POST" action="/homestay/controller/BookingController.php" id="bookingForm">
                    <input type="hidden" name="phong_id" value="<?= $phong['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Họ tên <span class="text-danger">*</span></label>
                        <input name="hoten" class="form-control" value="<?= htmlspecialchars($user['hoten'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                        <input name="sodienthoai" class="form-control" value="<?= htmlspecialchars($user['sdt'] ?? '') ?>" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label">Ngày nhận phòng <span class="text-danger">*</span></label>
                            <input type="text" name="ngay_nhan" id="ngay_nhan" class="form-control"
                                   placeholder="Chọn ngày nhận"
                                   value="<?= htmlspecialchars($preNgayNhan) ?>" required
                                   style="background:#fff;cursor:pointer;" readonly>
                        </div>
                        <div class="col">
                            <label class="form-label">Ngày trả phòng <span class="text-danger">*</span></label>
                            <input type="text" name="ngay_tra" id="ngay_tra" class="form-control"
                                   placeholder="Chọn ngày trả"
                                   value="<?= htmlspecialchars($preNgayTra) ?>" required
                                   style="background:#fff;cursor:pointer;" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số người <span class="text-danger">*</span></label>
                        <input type="number" name="songuoi" class="form-control" min="1"
                               max="<?= $phong['songuoi'] ?>" value="1" required>
                        <div class="form-text">Tối đa <?= $phong['songuoi'] ?> người</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ghi chú</label>
                        <textarea name="ghi_chu" class="form-control" rows="2"
                                  placeholder="Yêu cầu thêm (tùy chọn)..."></textarea>
                    </div>
                    <div class="mb-3 p-3 bg-light rounded" id="pricePreview" style="display:none">
                        <div><strong>Tổng tiền: </strong><span id="priceText"></span></div>
                        <div class="mt-1 text-danger fw-semibold">Đặt cọc ngay (20%): <span id="depositText"></span></div>
                        <div class="small text-muted">Số tiền còn lại thanh toán khi checkout: <span id="remainText"></span></div>
                    </div>
                    <button type="submit" name="book" class="btn btn-primary w-100">Xác nhận đặt phòng</button>
                    <a href="/homestay/view/khachhang/index.php" class="btn btn-outline-secondary w-100 mt-2">Quay lại</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const gia          = <?= $phong['gia'] ?>;
const bookedRanges = <?= json_encode($bookedRanges) ?>;
const today        = new Date().toISOString().split('T')[0];

// Chuyen cac khoang bi block thanh mang disable cho Flatpickr
// Ngay "to" la ngay tra phong => phong trong tu ngay do => chi block den (to - 1 ngay)
const farFuture = new Date(new Date().getFullYear() + 2, 0, 1).toISOString().split('T')[0];
function prevDay(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    d.setDate(d.getDate() - 1);
    return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
}
const disabledRanges = bookedRanges.map(r =>
    r.to ? { from: r.from, to: prevDay(r.to) } : { from: r.from, to: farFuture }
);

function updatePrice() {
    const nhan = document.getElementById('ngay_nhan').value;
    const tra  = document.getElementById('ngay_tra').value;
    if (!nhan || !tra) return;
    const diff = Math.ceil((new Date(tra) - new Date(nhan)) / 86400000);
    if (diff <= 0) return;
    const total   = diff * gia;
    const deposit = Math.round(total * 0.2);
    const remain  = total - deposit;
    document.getElementById('priceText').textContent =
        diff + ' đêm × ' + gia.toLocaleString('vi-VN') + 'đ = ' + total.toLocaleString('vi-VN') + 'đ';
    document.getElementById('depositText').textContent = deposit.toLocaleString('vi-VN') + 'đ';
    document.getElementById('remainText').textContent  = remain.toLocaleString('vi-VN') + 'đ';
    document.getElementById('pricePreview').style.display = 'block';
}

// Flatpickr ngay nhan
const fpNhan = flatpickr('#ngay_nhan', {
    dateFormat: 'Y-m-d',
    minDate: today,
    disable: disabledRanges,
    defaultDate: <?= $preNgayNhan ? json_encode($preNgayNhan) : 'null' ?>,
    onChange: function(selectedDates, dateStr) {
        if (!dateStr) return;
        // Cap nhat minDate cho ngay tra
        const nextDay = new Date(selectedDates[0]);
        nextDay.setDate(nextDay.getDate() + 1);
        fpTra.set('minDate', nextDay);
        // Neu ngay tra hien tai <= ngay nhan moi chon thi reset
        const traVal = document.getElementById('ngay_tra').value;
        if (traVal && traVal <= dateStr) {
            fpTra.clear();
        }
        updatePrice();
    }
});

// Flatpickr ngay tra
const fpTra = flatpickr('#ngay_tra', {
    dateFormat: 'Y-m-d',
    minDate: new Date(new Date().getTime() + 86400000),
    disable: disabledRanges,
    defaultDate: <?= $preNgayTra ? json_encode($preNgayTra) : 'null' ?>,
    onChange: function() { updatePrice(); }
});

// Goi updatePrice ngay neu da co gia tri pre-fill
if (<?= $preNgayNhan && $preNgayTra ? 'true' : 'false' ?>) updatePrice();
</script>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
