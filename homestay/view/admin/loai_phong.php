<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('admin');
require_once __DIR__ . "/../../models/LoaiPhong.php";

$model    = new LoaiPhong();
$editItem = null;
if (isset($_GET['edit'])) {
    $editItem = $model->getById((int)$_GET['edit']);
}
$list = $model->getAll();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Quản lý loại phòng</h4>


<div class="card mb-4">
    <div class="card-header fw-bold"><?= $editItem ? 'Sửa loại phòng: ' . htmlspecialchars($editItem['name']) : 'Thêm loại phòng mới' ?></div>
    <div class="card-body">
        <?php if ($editItem): ?>
        <form method="POST" action="/homestay/controller/AdminController.php" class="row g-2">
            <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
            <div class="col-md-4">
                <input name="name" class="form-control" placeholder="Tên loại phòng" value="<?= htmlspecialchars($editItem['name']) ?>" required>
            </div>
            <div class="col-md-2">
                <input name="tinhtien" type="number" min="1" max="10" class="form-control" placeholder="Hệ số (1-10)" value="<?= $editItem['tinhtien'] ?>" required>
                <div class="form-text">Hệ số tính tiền</div>
            </div>
            <div class="col-md-4">
                <input name="mo_ta" class="form-control" placeholder="Mô tả" value="<?= htmlspecialchars($editItem['mo_ta'] ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" name="update_loai" class="btn btn-warning flex-fill">Cập nhật</button>
                <a href="/homestay/view/admin/loai_phong.php" class="btn btn-secondary">Hủy</a>
            </div>
        </form>
        <?php else: ?>
        <form method="POST" action="/homestay/controller/AdminController.php" class="row g-2">
            <div class="col-md-4">
                <input name="name" class="form-control" placeholder="Tên loại phòng (VD: Phòng VIP)" required>
            </div>
            <div class="col-md-2">
                <input name="tinhtien" type="number" min="1" max="10" class="form-control" placeholder="Hệ số" value="1" required>
                <div class="form-text">Hệ số tính tiền (1=Thường, 2=VIP...)</div>
            </div>
            <div class="col-md-4">
                <input name="mo_ta" class="form-control" placeholder="Mô tả loại phòng">
            </div>
            <div class="col-md-2">
                <button type="submit" name="add_loai" class="btn btn-primary w-100">Thêm</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header fw-bold">Danh sách loại phòng (<?= $model->count() ?>)</div>
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr><th>ID</th><th>Tên loại phòng</th><th>Hệ số tính tiền</th><th>Mô tả</th><th>Hành động</th></tr>
            </thead>
            <tbody>
            <?php while ($lp = $list->fetch_assoc()): ?>
            <tr>
                <td><?= $lp['id'] ?></td>
                <td class="fw-bold"><?= htmlspecialchars($lp['name']) ?></td>
                <td><span class="badge bg-info text-dark">x<?= $lp['tinhtien'] ?></span></td>
                <td class="text-muted"><?= htmlspecialchars($lp['mo_ta'] ?? '') ?></td>
                <td>
                    <a href="?edit=<?= $lp['id'] ?>" class="btn btn-sm btn-warning">Sửa</a>
                    <a href="/homestay/controller/AdminController.php?delete_loai=<?= $lp['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Xóa loại phòng này?')">Xóa</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
