<?php session_start(); ?>
<?php require_once __DIR__ . "/../layout/header.php"; ?>

<div class="row justify-content-center mt-5">
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-body p-4">
                <h4 class="card-title mb-4 text-center">Đăng nhập</h4>
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">Sai tài khoản hoặc mật khẩu!</div>
                <?php endif; ?>
                <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success">Đăng ký thành công! Hãy đăng nhập.</div>
                <?php endif; ?>
                <form method="POST" action="/homestay/controller/AuthController.php">
                    <div class="mb-3">
                        <label class="form-label">Tài khoản</label>
                        <input type="text" name="username" class="form-control" placeholder="Nhập tài khoản" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary w-100">Đăng nhập</button>
                </form>
                <hr>
                <p class="text-center mb-0">Chưa có tài khoản? <a href="/homestay/view/auth/register.php">Đăng ký ngay</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . "/../layout/footer.php"; ?>
