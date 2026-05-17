<?php
session_start();
require_once __DIR__ . "/../../config/auth.php";
requireLogin();
$user = $_SESSION['user'];
?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header">
                <h5 class="mb-0">Hồ sơ cá nhân</h5>
            </div>
            <div class="card-body">

                <!-- Tab -->
                <ul class="nav nav-tabs mb-3" id="profileTab">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabHoSo">Hồ sơ</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMatKhau">Đổi mật khẩu</button></li>
                </ul>

                <div class="tab-content">
                    <!-- Tab hồ sơ -->
                    <div class="tab-pane fade show active" id="tabHoSo">
                        <form method="POST" action="/homestay/controller/ProfileController.php">
                            <div class="mb-3">
                                <label class="form-label">Tài khoản</label>
                                <input class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Vai trò</label>
                                <input class="form-control" value="<?php
                                    $roleMap = ['admin'=>'Quản trị viên','nhanvien'=>'Nhân viên','khachhang'=>'Khách hàng'];
                                    echo $roleMap[$user['role']] ?? $user['role'];
                                ?>" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Họ tên</label>
                                <input name="hoten" class="form-control" value="<?= htmlspecialchars($user['hoten'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Số điện thoại</label>
                                <input name="sdt" class="form-control" value="<?= htmlspecialchars($user['sdt'] ?? '') ?>">
                            </div>
                            <button type="submit" name="update" class="btn btn-primary w-100">Cập nhật hồ sơ</button>
                        </form>
                    </div>

                    <!-- Tab đổi mật khẩu -->
                    <div class="tab-pane fade" id="tabMatKhau">
                        <form method="POST" action="/homestay/controller/ProfileController.php">
                            <div class="mb-3">
                                <label class="form-label">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                                <input type="password" name="mat_khau_cu" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mật khẩu mới <span class="text-danger">*</span></label>
                                <input type="password" name="mat_khau_moi" class="form-control" required minlength="6">
                                <div class="form-text">Tối thiểu 6 ký tự</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                                <input type="password" name="xac_nhan_mk" class="form-control" required>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning w-100">Đổi mật khẩu</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
