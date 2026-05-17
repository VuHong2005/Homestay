<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole(['admin', 'nhanvien']);
require_once __DIR__ . "/../../models/ThuePhong.php";
require_once __DIR__ . "/../../models/KhachThue.php";
require_once __DIR__ . "/../../models/Phong.php";
require_once __DIR__ . "/../../models/HoaDon.php";

$thuePhongModel = new ThuePhong();
$khachModel     = new KhachThue();
$phongModel     = new Phong();
$hoaDonModel    = new HoaDon();

$tatCaPhong    = $phongModel->getAllForBooking();
$phongTrongArr = [];
$bookedByPhong = []; // booked ranges theo tung phong de truyen JS
while ($p = $tatCaPhong->fetch_assoc()) {
    $phongTrongArr[]             = $p;
    $bookedByPhong[$p['id']]     = $phongModel->getBookedRanges($p['id']);
}

$danhSach = $thuePhongModel->getAll();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Quản lý thuê phòng (Check-in / Check-out)</h4>


<!-- Form thuê phòng mới -->
<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<div class="card mb-4 border-primary">
    <div class="card-header bg-primary text-white fw-bold">Thuê phòng mới (Check-in trực tiếp)</div>
    <div class="card-body">
        <form method="POST" action="/homestay/controller/ThuePhongController.php" class="row g-3" id="formThueMoi">
            <!-- Thông tin khách -->
            <div class="col-12">
                <div class="row g-2 p-3 bg-light rounded">
                    <div class="col-12"><strong>Thông tin khách hàng</strong></div>
                    <div class="col-md-4">
                        <label class="form-label small">Chọn khách cũ (nếu có)</label>
                        <select name="khachhang_id" class="form-select form-select-sm" id="khachSelect">
                            <option value="">-- Nhập khách mới bên dưới --</option>
                            <?php
                            $khachList = $khachModel->getAll();
                            while ($k = $khachList->fetch_assoc()):
                            ?>
                            <option value="<?= $k['id'] ?>"
                                data-hoten="<?= htmlspecialchars($k['hoten']) ?>"
                                data-sdt="<?= htmlspecialchars($k['sodienthoai']) ?>"
                                data-diachi="<?= htmlspecialchars($k['diachi'] ?? '') ?>">
                                <?= htmlspecialchars($k['hoten']) ?> — <?= $k['sodienthoai'] ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Họ tên khách mới</label>
                        <input name="hoten_khach" class="form-control form-control-sm" placeholder="Họ tên" id="hotenKhach">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Số điện thoại</label>
                        <input name="sdt_khach" class="form-control form-control-sm" placeholder="SĐT">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Địa chỉ</label>
                        <input name="diachi_khach" class="form-control form-control-sm" placeholder="Địa chỉ">
                    </div>
                </div>
            </div>
            <!-- Chọn phòng TRƯỚC để Flatpickr biết ngày bị block -->
            <div class="col-md-5">
                <label class="form-label">Phòng <span class="text-danger">*</span></label>
                <select name="phong_id" id="phongSelect" class="form-select" required>
                    <option value="">-- Chọn phòng --</option>
                    <?php foreach ($phongTrongArr as $p): ?>
                    <option value="<?= $p['id'] ?>"
                        data-gia="<?= $p['gia'] ?>"
                        data-songuoi="<?= $p['songuoi'] ?>">
                        <?= htmlspecialchars($p['name']) ?>
                        <?= $p['loai_phong_name'] ? '(' . htmlspecialchars($p['loai_phong_name']) . ')' : '' ?>
                        — <?= number_format($p['gia']) ?>đ/đêm
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Ngày nhận / trả (chọn sau khi đã chọn phòng) -->
            <div class="col-md-3">
                <label class="form-label">Ngày nhận phòng <span class="text-danger">*</span></label>
                <input type="text" name="ngay_nhan" id="ngay_nhan" class="form-control"
                       placeholder="Chọn phòng trước" required
                       style="background:#eee;cursor:not-allowed;" readonly>
            </div>
            <div class="col-md-3">
                <label class="form-label">Ngày trả phòng <span class="text-danger">*</span></label>
                <input type="text" name="ngay_tra" id="ngay_tra" class="form-control"
                       placeholder="Chọn phòng trước" required
                       style="background:#eee;cursor:not-allowed;" readonly>
            </div>
            <div class="col-12">
                <div id="directWarning" class="alert alert-warning py-2 mb-0" style="display:none"></div>
                <div id="pricePreview" class="alert alert-success py-2 mb-0 mt-2" style="display:none"></div>
            </div>
            <div class="col-md-2">
                <label class="form-label">Số người <span class="text-danger">*</span></label>
                <input type="number" name="songuoi" id="songuoi" class="form-control"
                       value="1" min="1" max="99" required>
            </div>
            <div class="col-md-7">
                <label class="form-label">Ghi chú</label>
                <input name="ghi_chu" class="form-control" placeholder="Ghi chú thêm (tùy chọn)">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" name="thue_moi" class="btn btn-primary w-100">Check-in</button>
            </div>
        </form>
    </div>
</div>

<!-- Danh sách thuê phòng -->
<div class="card">
    <div class="card-header fw-bold">Danh sách phiếu thuê phòng (<?= $thuePhongModel->count() ?>)</div>
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th style="width:45px">ID</th>
                    <th>Họ tên</th>
                    <th style="width:105px">SĐT</th>
                    <th>Phòng</th>
                    <th style="width:70px" class="text-center">Số người</th>
                    <th style="width:120px">Ngày nhận phòng</th>
                    <th style="width:120px">Ngày trả phòng theo hợp đồng</th>
                    <th style="width:130px">Ngày trả phòng thực tế</th>
                    <th style="width:115px">Tổng tiền</th>
                    <th style="width:110px">Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($tp = $danhSach->fetch_assoc()):
                $hd       = $hoaDonModel->getByThuePhong($tp['id']);
                $dangThue = !$tp['timeOut'];

                // Canh bao sap het han: ngay_tra la hom nay hoac da qua
                $soNgayConLai = null;
                if ($dangThue && !empty($tp['ngay_tra'])) {
                    $soNgayConLai = (int)ceil((strtotime($tp['ngay_tra']) - time()) / 86400);
                }
            ?>
            <tr class="<?= $dangThue ? 'table-warning' : '' ?>">
                <td class="text-muted small"><?= $tp['id'] ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($tp['khach_hoten']) ?></td>
                <td class="small"><?= htmlspecialchars($tp['sodienthoai']) ?></td>
                <td><?= htmlspecialchars($tp['phong_name']) ?></td>
                <td class="text-center"><?= $tp['songuoi'] ?? 1 ?></td>

                <!-- Ngay den (check-in thuc te) -->
                <td>
                    <?php if ($tp['timeIn']): ?>
                    <div class="fw-semibold small"><?= date('d/m/Y', strtotime($tp['timeIn'])) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= date('H:i', strtotime($tp['timeIn'])) ?></div>
                    <?php else: ?>—<?php endif; ?>
                </td>

                <!-- Ngay di du kien (ngay_tra) -->
                <td>
                    <?php if (!empty($tp['ngay_tra'])): ?>
                        <?php if ($dangThue && $soNgayConLai !== null && $soNgayConLai <= 0): ?>
                        <div class="fw-bold text-danger small"><?= date('d/m/Y', strtotime($tp['ngay_tra'])) ?></div>
                        <span class="badge bg-danger" style="font-size:.7rem;">Quá hạn</span>
                        <?php elseif ($dangThue && $soNgayConLai !== null && $soNgayConLai <= 1): ?>
                        <div class="fw-bold small" style="color:var(--c2);"><?= date('d/m/Y', strtotime($tp['ngay_tra'])) ?></div>
                        <span class="badge bg-warning text-dark" style="font-size:.7rem;">Hôm nay</span>
                        <?php else: ?>
                        <div class="small"><?= date('d/m/Y', strtotime($tp['ngay_tra'])) ?></div>
                        <?php if ($dangThue && $soNgayConLai !== null): ?>
                        <div class="text-muted" style="font-size:.72rem;">còn <?= $soNgayConLai ?> ngày</div>
                        <?php endif; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted small">—</span>
                    <?php endif; ?>
                </td>

                <!-- Ngay di thuc te (timeOut) -->
                <td>
                    <?php if ($tp['timeOut']): ?>
                    <div class="small"><?= date('d/m/Y', strtotime($tp['timeOut'])) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= date('H:i', strtotime($tp['timeOut'])) ?></div>
                    <?php else: ?>
                    <span class="badge bg-warning text-dark">Đang thuê</span>
                    <?php endif; ?>
                </td>

                <td class="fw-semibold"><?= $tp['tong_tien'] ? number_format($tp['tong_tien']) . 'đ' : '—' ?></td>
                <td>
                    <?php if ($dangThue): ?>
                        <a href="/homestay/controller/ThuePhongController.php?checkout=<?= $tp['id'] ?>"
                           class="btn btn-sm btn-danger py-1"
                           onclick="return confirm('Check-out khách này?')">Check-out</a>
                    <?php elseif ($hd && $hd['trang_thai'] === 'chua_thanh_toan'): ?>
                        <a href="/homestay/view/nhanvien/thanh_toan.php"
                           class="btn btn-sm btn-warning py-1">Xem hóa đơn</a>
                    <?php elseif ($hd && $hd['trang_thai'] === 'da_thanh_toan'): ?>
                        <span class="text-muted small">Hoàn tất</span>
                    <?php else: ?>
                        <span class="text-muted small">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const bookedByPhong = <?= json_encode($bookedByPhong) ?>;
// Dung gio dia phuong, tranh lech UTC
const now       = new Date();
const today     = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0') + '-' + String(now.getDate()).padStart(2,'0');
const farFuture = (now.getFullYear() + 2) + '-01-01';

function prevDay(d) {
    const dt = new Date(d + 'T00:00:00');
    dt.setDate(dt.getDate() - 1);
    return dt.getFullYear() + '-' + String(dt.getMonth()+1).padStart(2,'0') + '-' + String(dt.getDate()).padStart(2,'0');
}

function getDisabledRanges(phongId) {
    // Chi block online bookings (co ngay to xac dinh)
    // Direct rental (to=null) hien canh bao rieng, khong block calendar
    return (bookedByPhong[phongId] || [])
        .filter(r => r.to !== null && r.to !== undefined)
        .map(r => ({ from: r.from, to: prevDay(r.to) }));
}

// Khai bao truoc, gan sau — tranh TDZ voi const
let fpNhan, fpTra;

fpNhan = flatpickr('#ngay_nhan', {
    dateFormat: 'Y-m-d',
    minDate: today,
    disable: [],
    onChange: function(selectedDates, dateStr) {
        if (!dateStr) return;
        const nextDay = new Date(selectedDates[0]);
        nextDay.setDate(nextDay.getDate() + 1);
        fpTra.set('minDate', nextDay);
        const traVal = document.getElementById('ngay_tra').value;
        if (traVal && traVal <= dateStr) fpTra.clear();
        updateRoomList();
        updatePrice();
    }
});

fpTra = flatpickr('#ngay_tra', {
    dateFormat: 'Y-m-d',
    minDate: new Date(new Date().getTime() + 86400000),
    disable: [],
    onChange: function() { updateRoomList(); updatePrice(); }
});

function updateRoomList() {
    const nhan = document.getElementById('ngay_nhan').value;
    const tra  = document.getElementById('ngay_tra').value;
    const sel  = document.getElementById('phongSelect');
    if (!nhan || !tra) return;

    Array.from(sel.options).forEach(opt => {
        if (!opt.value) return;
        const blocked = (bookedByPhong[opt.value] || []).some(r =>
            r.from < tra && (r.to || farFuture) > nhan
        );
        opt.disabled       = blocked;
        opt.style.color    = blocked ? '#aaa' : '';
        // Strip prefix cu truoc khi them moi
        const cleanText    = opt.text.replace(/^[✓✗]\s/, '').replace(/\s\[Đang có khách\]$/, '');
        opt.text = (blocked ? '✗ ' : '✓ ') + cleanText + (blocked ? ' [Đang có khách]' : '');
    });

    if (sel.value && sel.options[sel.selectedIndex]?.disabled) {
        sel.value = '';
        document.getElementById('pricePreview').style.display = 'none';
    }
}

function updatePrice() {
    const nhan = document.getElementById('ngay_nhan').value;
    const tra  = document.getElementById('ngay_tra').value;
    const sel  = document.getElementById('phongSelect');
    const prev = document.getElementById('pricePreview');
    if (!nhan || !tra || !sel.value) { prev.style.display = 'none'; return; }
    const diff = Math.ceil((new Date(tra) - new Date(nhan)) / 86400000);
    if (diff <= 0) { prev.style.display = 'none'; return; }
    const gia = parseInt(sel.options[sel.selectedIndex].dataset.gia);
    prev.textContent = '💰 Dự tính: ' + diff + ' đêm × ' + gia.toLocaleString('vi-VN') + 'đ = ' + (diff * gia).toLocaleString('vi-VN') + 'đ';
    prev.style.display = 'block';
}

document.getElementById('phongSelect').addEventListener('change', function() {
    // Cap nhat max so nguoi theo suc chua phong
    const songuoiInput = document.getElementById('songuoi');
    const maxNguoi = this.value ? parseInt(this.options[this.selectedIndex].dataset.songuoi) || 99 : 99;
    songuoiInput.max = maxNguoi;
    songuoiInput.title = this.value ? 'Tối đa ' + maxNguoi + ' người' : '';
    if (parseInt(songuoiInput.value) > maxNguoi) songuoiInput.value = maxNguoi;

    const dis = getDisabledRanges(this.value);
    fpNhan.set('disable', dis);
    fpTra.set('disable', dis);

    const hasPhong = !!this.value;
    if (!hasPhong) { fpNhan.clear(); fpTra.clear(); }

    ['ngay_nhan', 'ngay_tra'].forEach(id => {
        const el = document.getElementById(id);
        el.style.background = hasPhong ? '#fff' : '#eee';
        el.style.cursor     = hasPhong ? 'pointer' : 'not-allowed';
        el.readOnly         = true;
    });
    document.getElementById('ngay_nhan').placeholder = hasPhong ? 'Chọn ngày nhận' : 'Chọn phòng trước';
    document.getElementById('ngay_tra').placeholder  = hasPhong ? 'Chọn ngày trả'  : 'Chọn phòng trước';

    // Hien canh bao neu phong dang co khach truc tiep
    const directRentals = (bookedByPhong[this.value] || []).filter(r => r.type === 'direct');
    const warn = document.getElementById('directWarning');
    if (directRentals.length > 0) {
        warn.textContent = '⚠ Phòng này đang có khách trực tiếp (check-in từ ' + directRentals[0].from + ', chưa trả phòng). Vẫn có thể đặt trước cho ngày khác.';
        warn.style.display = 'block';
    } else {
        warn.style.display = 'none';
    }
    updatePrice();
});

// Auto-fill khach cu
document.getElementById('khachSelect').addEventListener('change', function() {
    const opt   = this.options[this.selectedIndex];
    const isNew = (this.value === '');
    document.querySelector('[name=hoten_khach]').value  = isNew ? '' : opt.dataset.hoten;
    document.querySelector('[name=sdt_khach]').value    = isNew ? '' : opt.dataset.sdt;
    document.querySelector('[name=diachi_khach]').value = isNew ? '' : opt.dataset.diachi;
    document.querySelector('[name=hoten_khach]').required = isNew;
    ['hoten_khach','sdt_khach','diachi_khach'].forEach(n => {
        const el = document.querySelector('[name=' + n + ']');
        el.readOnly = !isNew;
        el.style.background = isNew ? '' : '#e9ecef';
    });
});
</script>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
