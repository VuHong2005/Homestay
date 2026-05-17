<?php session_start(); ?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="row justify-content-center mt-4">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-body p-4">
                <h4 class="card-title mb-4 text-center">Đăng ký tài khoản</h4>
                <form method="POST" action="/homestay/controller/AuthController.php">
                    <div class="mb-3">
                        <label class="form-label">Tài khoản <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Họ tên</label>
                        <input type="text" name="hoten" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="sdt" class="form-control">
                    </div>
                    <button type="submit" name="register" class="btn btn-success w-100">Đăng ký</button>
                </form>
                <hr>
                <p class="text-center mb-0">Đã có tài khoản? <a href="/homestay/view/auth/login.php">Đăng nhập</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
