<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole(['admin', 'nhanvien']);
require_once __DIR__ . "/../../models/HoaDon.php";

$hoaDonModel = new HoaDon();
$hoaDons     = $hoaDonModel->getAll();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Quản lý hóa đơn</h4>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0" style="font-size:.875rem">
            <thead class="table-dark">
                <tr>
                    <th style="width:45px">ID</th>
                    <th>Khách hàng</th>
                    <th>Phòng</th>
                    <th style="width:60px">Loại</th>
                    <th style="width:115px">Tổng tiền</th>
                    <th style="width:130px">Đặt cọc</th>
                    <th style="width:120px">Còn lại</th>
                    <th style="width:110px">Trạng thái</th>
                    <th style="width:175px">Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($hd = $hoaDons->fetch_assoc()):
                $isOnline  = ($hd['loai'] === 'online');
                $datCoc    = $isOnline ? (float)($hd['dat_coc'] ?? 0) : 0;
                $dacCoc    = $isOnline && ($hd['dat_coc_trang_thai'] ?? '') === 'da_dat';
                $conLai    = $isOnline && $dacCoc ? max(0, $hd['so_tien'] - $datCoc) : $hd['so_tien'];
                $isPaid    = $hd['trang_thai'] === 'da_thanh_toan';
            ?>
            <tr>
                <td class="text-muted"><?= $hd['id'] ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($hd['khach_hoten'] ?? '') ?></td>
                <td><?= htmlspecialchars($hd['phong_name'] ?? '') ?></td>
                <td>
                    <?php if ($isOnline): ?>
                        <span class="badge bg-info text-dark">Online</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Trực tiếp</span>
                    <?php endif; ?>
                </td>

                <!-- Tong tien -->
                <td class="fw-bold"><?= number_format($hd['so_tien']) ?>đ</td>

                <!-- Dat coc (chi online) -->
                <td>
                    <?php if ($isOnline): ?>
                        <?php if ($dacCoc): ?>
                            <span class="text-success fw-semibold"><?= number_format($datCoc) ?>đ</span>
                            <div class="text-muted" style="font-size:.75rem">✓ Đã nhận cọc</div>
                        <?php elseif ($datCoc > 0): ?>
                            <span class="text-warning fw-semibold"><?= number_format($datCoc) ?>đ</span>
                            <div class="text-muted" style="font-size:.75rem">⏳ Chưa nhận cọc</div>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>

                <!-- Con lai phai tra -->
                <td>
                    <?php if ($isPaid): ?>
                        <span class="text-success fw-semibold">0đ</span>
                        <div class="text-muted" style="font-size:.75rem">Đã thanh toán đủ</div>
                    <?php elseif ($isOnline && $dacCoc): ?>
                        <span class="fw-bold" style="color:var(--c2)"><?= number_format($conLai) ?>đ</span>
                        <div class="text-muted" style="font-size:.75rem">Phải thu khi checkout</div>
                    <?php else: ?>
                        <span class="fw-bold"><?= number_format($hd['so_tien']) ?>đ</span>
                    <?php endif; ?>
                </td>

                <!-- Trang thai -->
                <td>
                    <?php if ($isPaid): ?>
                        <span class="badge bg-success">Đã thanh toán</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Chưa thanh toán</span>
                    <?php endif; ?>
                </td>

                <!-- Hanh dong -->
                <td>
                    <?php if (!$isPaid): ?>
                    <form method="POST" action="/homestay/controller/ThanhToanController.php"
                          class="d-flex gap-1 align-items-center flex-wrap">
                        <input type="hidden" name="hd_id" value="<?= $hd['id'] ?>">
                        <select name="phuong_thuc" class="form-select form-select-sm" style="width:120px;font-size:.8rem">
                            <option value="tien_mat">Tiền mặt</option>
                            <option value="chuyen_khoan">Chuyển khoản</option>
                            <option value="the">Thẻ ngân hàng</option>
                        </select>
                        <button type="submit" name="pay" class="btn btn-sm btn-success text-nowrap">
                            Thu <?= number_format($isPaid ? 0 : $conLai) ?>đ
                        </button>
                    </form>
                    <?php else: ?>
                        <div class="text-muted small">
                            <?= $hd['phuong_thuc'] ? ucfirst(str_replace('_', ' ', $hd['phuong_thuc'])) : '' ?>
                            <br><?= $hd['created_at'] ? date('d/m/Y', strtotime($hd['created_at'])) : '' ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
