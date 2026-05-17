<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('admin');
require_once __DIR__ . "/../../models/Phong.php";
require_once __DIR__ . "/../../models/LoaiPhong.php";

$phongModel      = new Phong();
$loaiPhongModel  = new LoaiPhong();
$editPhong       = null;
if (isset($_GET['edit'])) {
    $editPhong = $phongModel->getById((int)$_GET['edit']);
}
$phongs       = $phongModel->getAll();
$loaiPhongs   = $loaiPhongModel->getAll();
$loaiPhongArr = [];
while ($lp = $loaiPhongs->fetch_assoc()) $loaiPhongArr[] = $lp;
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Quản lý phòng</h4>
    <a href="/homestay/view/admin/loai_phong.php" class="btn btn-outline-secondary btn-sm">Quản lý loại phòng</a>
</div>


<!-- Form thêm / sửa -->
<div class="card mb-4">
    <div class="card-header fw-semibold">
        <?= $editPhong ? 'Sửa phòng: <span class="text-primary">' . htmlspecialchars($editPhong['name']) . '</span>' : 'Thêm phòng mới' ?>
    </div>
    <div class="card-body">

        <?php if ($editPhong): ?>
        <form method="POST" action="/homestay/controller/PhongController.php" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $editPhong['id'] ?>">
            <!-- Row 1 -->
            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Loại phòng</label>
                    <select name="loai_phong_id" class="form-select form-select-sm">
                        <option value="">-- Không xác định --</option>
                        <?php foreach ($loaiPhongArr as $lp): ?>
                        <option value="<?= $lp['id'] ?>" <?= $editPhong['loai_phong_id'] == $lp['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($lp['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tên phòng <span class="text-danger">*</span></label>
                    <input name="name" class="form-control form-control-sm" value="<?= htmlspecialchars($editPhong['name']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Giá/đêm (VNĐ) <span class="text-danger">*</span></label>
                    <input name="gia" type="number" class="form-control form-control-sm" value="<?= $editPhong['gia'] ?>" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">Số người <span class="text-danger">*</span></label>
                    <input name="songuoi" type="number" class="form-control form-control-sm" value="<?= $editPhong['songuoi'] ?>" min="1" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Trạng thái</label>
                    <select name="trang_thai" class="form-select form-select-sm">
                        <option value="trong"  <?= $editPhong['trang_thai']==='trong'  ? 'selected':'' ?>>Trống</option>
                        <option value="da_dat" <?= $editPhong['trang_thai']==='da_dat' ? 'selected':'' ?>>Đã đặt</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <input name="mota" class="form-control form-control-sm" value="<?= htmlspecialchars($editPhong['mo_ta'] ?? '') ?>">
                </div>
            </div>
            <!-- Row 2 -->
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Ảnh phòng</label>
                    <?php if (!empty($editPhong['anh'])): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <img src="/homestay/uploads/phong/<?= htmlspecialchars($editPhong['anh']) ?>"
                             style="height:52px;width:80px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6;">
                        <small class="text-muted">Chọn file mới để thay ảnh</small>
                    </div>
                    <?php endif; ?>
                    <input type="file" name="anh" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" name="update" class="btn btn-warning px-4">Lưu thay đổi</button>
                    <a href="/homestay/view/admin/phong.php" class="btn btn-outline-secondary">Hủy</a>
                </div>
            </div>
        </form>

        <?php else: ?>
        <form method="POST" action="/homestay/controller/PhongController.php" enctype="multipart/form-data">
            <!-- Row 1 -->
            <div class="row g-3 mb-3">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Loại phòng</label>
                    <select name="loai_phong_id" class="form-select form-select-sm">
                        <option value="">-- Không xác định --</option>
                        <?php foreach ($loaiPhongArr as $lp): ?>
                        <option value="<?= $lp['id'] ?>"><?= htmlspecialchars($lp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tên phòng <span class="text-danger">*</span></label>
                    <input name="name" class="form-control form-control-sm" placeholder="VD: Phòng 101" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Giá/đêm (VNĐ) <span class="text-danger">*</span></label>
                    <input name="gia" type="number" class="form-control form-control-sm" placeholder="300000" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">Số người <span class="text-danger">*</span></label>
                    <input name="songuoi" type="number" class="form-control form-control-sm" value="2" min="1" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <input name="mota" class="form-control form-control-sm" placeholder="Mô tả ngắn về phòng...">
                </div>
            </div>
            <!-- Row 2 -->
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Ảnh phòng</label>
                    <input type="file" name="anh" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add" class="btn btn-primary w-100">Thêm phòng</button>
                </div>
            </div>
        </form>
        <?php endif; ?>

    </div>
</div>

<!-- Danh sach phong -->
<div class="card">
    <div class="card-header fw-semibold">Danh sách phòng <span class="badge bg-secondary ms-1"><?= $phongModel->count() ?></span></div>
    <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0" style="table-layout:fixed;">
            <colgroup>
                <col style="width:50px">
                <col style="width:80px">
                <col style="width:130px">
                <col style="width:110px">
                <col style="width:110px">
                <col style="width:80px">
                <col><!-- mo ta: auto -->
                <col style="width:90px">
                <col style="width:110px">
            </colgroup>
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Ảnh</th>
                    <th>Loại phòng</th>
                    <th>Tên phòng</th>
                    <th>Giá/đêm</th>
                    <th>Sức chứa</th>
                    <th>Mô tả</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($p = $phongs->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $p['id'] ?></td>
                <td>
                    <?php if (!empty($p['anh'])): ?>
                    <img src="/homestay/uploads/phong/<?= htmlspecialchars($p['anh']) ?>"
                         style="width:68px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6;">
                    <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center bg-light rounded"
                         style="width:68px;height:48px;border:1px dashed #ced4da;color:#adb5bd;font-size:20px;">
                        🏠
                    </div>
                    <?php endif; ?>
                </td>
                <td>
                    <?= $p['loai_phong_name']
                        ? '<span class="badge" style="background:var(--c1-light);color:var(--c1);font-weight:500;">' . htmlspecialchars($p['loai_phong_name']) . '</span>'
                        : '<span class="text-muted small">—</span>' ?>
                </td>
                <td class="fw-semibold"><?= htmlspecialchars($p['name']) ?></td>
                <td class="fw-bold" style="color:var(--c1);"><?= number_format($p['gia']) ?>đ</td>
                <td class="text-center"><?= $p['songuoi'] ?> người</td>
                <td class="text-muted small" style="overflow:hidden;white-space:nowrap;text-overflow:ellipsis;" title="<?= htmlspecialchars($p['mo_ta'] ?? '') ?>">
                    <?= htmlspecialchars($p['mo_ta'] ?? '') ?: '<span class="text-muted">—</span>' ?>
                </td>
                <td>
                    <?php if ($p['trang_thai'] === 'trong'): ?>
                        <span class="badge bg-success">Trống</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Đã đặt</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-warning py-1 px-2">Sửa</a>
                        <a href="/homestay/controller/PhongController.php?delete=<?= $p['id'] ?>"
                           class="btn btn-sm btn-danger py-1 px-2"
                           onclick="return confirm('Xóa phòng này?')">Xóa</a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
