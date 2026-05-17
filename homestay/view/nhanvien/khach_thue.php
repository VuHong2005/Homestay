<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole(['admin', 'nhanvien']);
require_once __DIR__ . "/../../models/KhachThue.php";

$model    = new KhachThue();
$editItem = null;
if (isset($_GET['edit'])) {
    $editItem = $model->getById((int)$_GET['edit']);
}

$keyword = $_GET['search'] ?? '';
$list    = $keyword ? $model->search($keyword) : $model->getAll();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Quản lý khách thuê</h4>


<!-- Form thêm/sửa khách -->
<div class="card mb-4">
    <div class="card-header fw-bold"><?= $editItem ? 'Sửa thông tin khách: ' . htmlspecialchars($editItem['hoten']) : 'Thêm khách thuê mới' ?></div>
    <div class="card-body">
        <?php if ($editItem): ?>
        <form method="POST" action="/homestay/controller/KhachThueController.php" class="row g-2">
            <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
            <div class="col-md-3">
                <input name="hoten" class="form-control" placeholder="Họ tên" value="<?= htmlspecialchars($editItem['hoten']) ?>" required>
            </div>
            <div class="col-md-3">
                <input name="diachi" class="form-control" placeholder="Địa chỉ" value="<?= htmlspecialchars($editItem['diachi']) ?>">
            </div>
            <div class="col-md-3">
                <input name="sodienthoai" class="form-control" placeholder="Số điện thoại" value="<?= htmlspecialchars($editItem['sodienthoai']) ?>">
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" name="update" class="btn btn-warning flex-fill">Cập nhật</button>
                <a href="/homestay/view/nhanvien/khach_thue.php" class="btn btn-secondary">Hủy</a>
            </div>
        </form>
        <?php else: ?>
        <form method="POST" action="/homestay/controller/KhachThueController.php" class="row g-2">
            <div class="col-md-3">
                <input name="hoten" class="form-control" placeholder="Họ tên khách *" required>
            </div>
            <div class="col-md-3">
                <input name="diachi" class="form-control" placeholder="Địa chỉ">
            </div>
            <div class="col-md-3">
                <input name="sodienthoai" class="form-control" placeholder="Số điện thoại">
            </div>
            <div class="col-md-3">
                <button type="submit" name="add" class="btn btn-primary w-100">Thêm khách</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Tìm kiếm -->
<form method="GET" class="input-group mb-3" style="max-width:420px">
    <input name="search" type="text" class="form-control" placeholder="Tìm theo tên, SĐT..."
           value="<?= htmlspecialchars($keyword) ?>">
    <button class="btn btn-outline-secondary" type="submit">Tìm</button>
    <?php if ($keyword): ?>
    <a href="?" class="btn btn-outline-danger">Xóa</a>
    <?php endif; ?>
</form>

<div class="card">
    <div class="card-header fw-bold">Danh sách khách thuê (<?= $model->count() ?>)</div>
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr><th>ID</th><th>Họ tên</th><th>Địa chỉ</th><th>Số ĐT</th><th>Số lần thuê</th><th>Hành động</th></tr>
            </thead>
            <tbody>
            <?php $hasRows = false; while ($k = $list->fetch_assoc()): $hasRows = true; ?>
            <tr>
                <td><?= $k['id'] ?></td>
                <td class="fw-bold"><?= htmlspecialchars($k['hoten']) ?></td>
                <td><?= htmlspecialchars($k['diachi']) ?></td>
                <td><?= htmlspecialchars($k['sodienthoai']) ?></td>
                <td><span class="badge bg-secondary"><?= $k['solanthue'] ?> lần</span></td>
                <td>
                    <a href="?edit=<?= $k['id'] ?>" class="btn btn-sm btn-warning">Sửa</a>
                    <a href="/homestay/controller/KhachThueController.php?delete=<?= $k['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Xóa khách này?')">Xóa</a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$hasRows): ?>
            <tr><td colspan="6" class="text-center text-muted py-3">Không tìm thấy khách nào.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
