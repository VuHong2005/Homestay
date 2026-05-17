<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireRole('admin');
require_once __DIR__ . "/../../models/User.php";

$userModel = new User();
$users     = $userModel->getAll();
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<h4 class="mb-3">Quản lý người dùng</h4>


<!-- Thêm người dùng -->
<div class="card mb-4">
    <div class="card-header fw-bold">Thêm người dùng mới</div>
    <div class="card-body">
        <form method="POST" action="/homestay/controller/AdminController.php" class="row g-2">
            <div class="col-md-2"><input name="username" class="form-control" placeholder="Tài khoản" required></div>
            <div class="col-md-2"><input name="password" type="password" class="form-control" placeholder="Mật khẩu" required></div>
            <div class="col-md-2"><input name="hoten" class="form-control" placeholder="Họ tên"></div>
            <div class="col-md-2"><input name="email" class="form-control" placeholder="Email"></div>
            <div class="col-md-1"><input name="sdt" class="form-control" placeholder="SĐT"></div>
            <div class="col-md-2">
                <select name="role" class="form-select">
                    <option value="khachhang">Khách hàng</option>
                    <option value="nhanvien">Nhân viên</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" name="add_user" class="btn btn-primary w-100">Thêm</button>
            </div>
        </form>
    </div>
</div>

<!-- Danh sách -->
<div class="card">
    <div class="card-header fw-bold">Danh sách người dùng (<?= $userModel->count() ?>)</div>
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr><th>ID</th><th>Tài khoản</th><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Vai trò</th><th>Hành động</th></tr>
            </thead>
            <tbody>
            <?php while ($u = $users->fetch_assoc()): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['hoten']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['sdt']) ?></td>
                <td>
                    <form method="POST" action="/homestay/controller/AdminController.php" class="d-flex gap-1 align-items-center">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <select name="role" class="form-select form-select-sm" style="width:120px">
                            <option value="khachhang" <?= $u['role']==='khachhang'?'selected':'' ?>>Khách hàng</option>
                            <option value="nhanvien"  <?= $u['role']==='nhanvien' ?'selected':'' ?>>Nhân viên</option>
                            <option value="admin"     <?= $u['role']==='admin'    ?'selected':'' ?>>Admin</option>
                        </select>
                        <button type="submit" name="update_role" class="btn btn-sm btn-warning">Lưu</button>
                    </form>
                </td>
                <td>
                    <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                    <a href="/homestay/controller/AdminController.php?delete_user=<?= $u['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Xóa người dùng này?')">Xóa</a>
                    <?php else: ?>
                    <span class="text-muted small">(bạn)</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
