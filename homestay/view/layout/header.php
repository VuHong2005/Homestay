<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$currentUrl = $_SERVER['REQUEST_URI'];
function navActive(string $path): string {
    global $currentUrl;
    return str_contains($currentUrl, $path) ? 'active' : '';
}

// ── Notification counts ──────────────────────────────────────
$_notifPending        = 0;  // booking cho xac nhan            (staff → "Đặt phòng online")
$_notifCheckoutOnline = 0;  // online booking den han checkout  (staff → "Đặt phòng online")
$_notifReview         = 0;  // danh gia moi chua xem           (staff → "Đánh giá")
$_notifCheckoutDirect = 0;  // thue truc tiep den han tra       (staff → "Thuê phòng")
$_notifStaff          = 0;  // tong (hien tren dropdown toggle)

$_notifBooking = 0;   // booking doi trang thai          (khach → "Đơn đặt phòng")
$_notifReply   = 0;   // phan hoi moi tu NV              (khach → "Đơn đặt phòng")
$_notifKhach   = 0;   // tong

if (isset($_SESSION['user'])) {
    if (!class_exists('Database')) require_once __DIR__ . '/../../config/database.php';
    $_nconn = (new Database())->connect();
    $_nRole = $_SESSION['user']['role'];
    $_nUID  = (int)$_SESSION['user']['id'];

    if ($_nRole === 'admin' || $_nRole === 'nhanvien') {
        // 1. Booking dang cho xac nhan
        $r = $_nconn->query("SELECT COUNT(*) as c FROM book WHERE status=0");
        $_notifPending = (int)$r->fetch_assoc()['c'];

        // 2. Danh gia moi chua xem
        $seenRevIds = $_SESSION['staff_seen_review_ids'] ?? [];
        $r2 = $_nconn->query("SELECT id FROM danh_gia");
        while ($row = $r2->fetch_assoc()) {
            if (!in_array((int)$row['id'], $seenRevIds)) $_notifReview++;
        }

        // 3a. Online booking da xac nhan, den han checkout → badge "Đặt phòng online"
        $r3 = $_nconn->query(
            "SELECT COUNT(*) as c FROM book
             WHERE status=1 AND ngay_tra <= CURDATE()"
        );
        $_notifCheckoutOnline = (int)$r3->fetch_assoc()['c'];

        // 3b. Thue truc tiep den han tra chua checkout → badge "Thuê phòng"
        $r4 = $_nconn->query(
            "SELECT COUNT(*) as c FROM thue_phong
             WHERE timeOut IS NULL AND ngay_tra IS NOT NULL AND ngay_tra <= CURDATE()"
        );
        $_notifCheckoutDirect = (int)$r4->fetch_assoc()['c'];

        $_notifStaff = $_notifPending + $_notifCheckoutOnline + $_notifReview + $_notifCheckoutDirect;

    } elseif ($_nRole === 'khachhang') {
        // Booking co trang thai thay doi chua xem
        $seenStatuses = $_SESSION['seen_book_statuses'] ?? [];
        $r = $_nconn->query(
            "SELECT id, status FROM book WHERE user_id=$_nUID AND status IN (1,2,3)"
        );
        while ($b = $r->fetch_assoc()) {
            $bid = (string)$b['id'];
            if (!isset($seenStatuses[$bid]) || (int)$seenStatuses[$bid] !== (int)$b['status']) {
                $_notifBooking++;
            }
        }

        // Phan hoi moi tu nhan vien chua xem
        $seenReplyIds = $_SESSION['khach_seen_reply_ids'] ?? [];
        $r2 = $_nconn->query(
            "SELECT dg.id FROM danh_gia dg
             JOIN book b ON dg.book_id = b.id
             WHERE b.user_id=$_nUID AND dg.phan_hoi IS NOT NULL"
        );
        while ($row = $r2->fetch_assoc()) {
            if (!in_array((int)$row['id'], $seenReplyIds)) $_notifReply++;
        }

        $_notifKhach = $_notifBooking + $_notifReply;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Homestay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* ===== 2-COLOR SYSTEM ===== */
        /* C1 Navy  #0f3460 : hành động chính, xác nhận, lưu      */
        /* C2 Red   #e94560 : xóa, hủy, nguy hiểm                 */
        :root {
            --c1:       #0f3460;
            --c1-hover: #0a2545;
            --c1-light: #e8eef6;   /* nền sáng — chữ navy đọc được */
            --c2:       #e94560;
            --c2-hover: #c73652;
            --c2-light: #fceef1;   /* nền sáng — chữ đỏ đọc được  */
        }

        /* --- Buttons solid: nền đậm → chữ TRẮNG --- */
        .btn-primary, .btn-success, .btn-info, .btn-warning {
            background-color: var(--c1) !important;
            border-color:     var(--c1) !important;
            color: #fff !important;
        }
        .btn-primary:hover, .btn-success:hover,
        .btn-info:hover,    .btn-warning:hover {
            background-color: var(--c1-hover) !important;
            border-color:     var(--c1-hover) !important;
            color: #fff !important;
        }
        .btn-danger {
            background-color: var(--c2) !important;
            border-color:     var(--c2) !important;
            color: #fff !important;
        }
        .btn-danger:hover {
            background-color: var(--c2-hover) !important;
            border-color:     var(--c2-hover) !important;
            color: #fff !important;
        }
        /* secondary → navy outline */
        .btn-secondary {
            background-color: transparent !important;
            border-color: var(--c1) !important;
            color: var(--c1) !important;
        }
        .btn-secondary:hover {
            background-color: var(--c1) !important;
            color: #fff !important;
        }

        /* --- Buttons outline --- */
        .btn-outline-primary, .btn-outline-success,
        .btn-outline-info,    .btn-outline-warning,
        .btn-outline-dark,    .btn-outline-secondary {
            border-color: var(--c1) !important;
            color: var(--c1) !important;
            background: transparent !important;
        }
        .btn-outline-primary:hover, .btn-outline-success:hover,
        .btn-outline-info:hover,    .btn-outline-warning:hover,
        .btn-outline-dark:hover,    .btn-outline-secondary:hover {
            background-color: var(--c1) !important;
            color: #fff !important;
        }
        .btn-outline-danger {
            border-color: var(--c2) !important;
            color: var(--c2) !important;
            background: transparent !important;
        }
        .btn-outline-danger:hover {
            background-color: var(--c2) !important;
            color: #fff !important;
        }

        /* --- Badges: nền đậm → chữ TRẮNG, nền nhạt → chữ đậm --- */
        .badge.bg-primary, .badge.bg-success, .badge.bg-info {
            background-color: var(--c1) !important;
            color: #fff !important;
        }
        .badge.bg-danger, .badge.bg-secondary {
            background-color: var(--c2) !important;
            color: #fff !important;
        }
        /* warning badge: nền nhạt navy → chữ navy ĐẬM */
        .badge.bg-warning {
            background-color: var(--c1-light) !important;
            color: var(--c1) !important;
            border: 1px solid var(--c1) !important;
        }
        /* text-dark on warning badge (Bootstrap default) → override */
        .badge.bg-warning.text-dark { color: var(--c1) !important; }

        /* --- Alerts: nền trắng + viền trái đậm + icon strip --- */
        .alert-success, .alert-info, .alert-primary {
            background-color: #fff !important;
            border: 1px solid #d0dcea !important;
            border-left: 5px solid var(--c1) !important;
            color: var(--c1) !important;
            box-shadow: 0 2px 8px rgba(15,52,96,0.08);
        }
        .alert-danger, .alert-warning {
            background-color: #fff !important;
            border: 1px solid #f8d0d8 !important;
            border-left: 5px solid var(--c2) !important;
            color: var(--c2) !important;
            box-shadow: 0 2px 8px rgba(233,69,96,0.08);
        }
        /* btn-close màu theo alert */
        .alert-success .btn-close, .alert-info .btn-close, .alert-primary .btn-close {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath d='M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z' fill='%230f3460'/%3e%3c/svg%3e") !important;
            opacity: 0.7;
        }
        .alert-danger .btn-close, .alert-warning .btn-close {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath d='M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z' fill='%23e94560'/%3e%3c/svg%3e") !important;
            opacity: 0.7;
        }

        /* --- Table dark header: nền navy → chữ TRẮNG --- */
        .table-dark, .table-dark th, .table-dark td,
        thead.table-dark tr th {
            background-color: var(--c1) !important;
            color: #fff !important;
        }

        /* --- Text utilities --- */
        .text-primary { color: var(--c1) !important; }
        .text-success { color: var(--c1) !important; }
        .text-danger  { color: var(--c2) !important; }
        .text-info    { color: var(--c1) !important; }
        .border-primary { border-color: var(--c1) !important; }
        .border-danger  { border-color: var(--c2) !important; }

        /* Solid background utilities (không dùng bg-opacity) */
        .bg-primary:not([class*="opacity"]) { background-color: var(--c1) !important; color: #fff !important; }
        .bg-success:not([class*="opacity"]) { background-color: var(--c1) !important; color: #fff !important; }
        .bg-danger:not([class*="opacity"])  { background-color: var(--c2) !important; color: #fff !important; }

        /* text-bg-* cards (dashboard) — nền đặc → chữ TRẮNG */
        .text-bg-primary, .text-bg-success, .text-bg-info, .text-bg-warning {
            background-color: var(--c1) !important;
            color: #fff !important;
        }
        .text-bg-danger, .text-bg-secondary {
            background-color: var(--c2) !important;
            color: #fff !important;
        }

        /* Card header */
        .card-header.bg-primary { background-color: var(--c1) !important; color: #fff !important; }

        /* Focus ring */
        .form-control:focus, .form-select:focus {
            border-color: var(--c1) !important;
            box-shadow: 0 0 0 0.2rem rgba(15,52,96,0.2) !important;
        }
        a { color: var(--c1); }
        a:hover { color: var(--c1-hover); }

        body { background-color: #f0f2f5; }

        /* Navbar */
        .navbar-custom {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            box-shadow: 0 2px 20px rgba(0,0,0,0.3);
            padding: 0;
            min-height: 60px;
        }
        .navbar-custom .navbar-brand {
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff !important;
            letter-spacing: 0.5px;
            padding: 0 8px;
        }
        .navbar-custom .navbar-brand span {
            background: linear-gradient(90deg, #e94560, #f5a623);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Nav links */
        .navbar-custom .nav-link {
            color: rgba(255,255,255,0.75) !important;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 1rem 0.75rem !important;
            position: relative;
            transition: color 0.2s;
        }
        .navbar-custom .nav-link:hover {
            color: #fff !important;
        }
        .navbar-custom .nav-link.active {
            color: #fff !important;
            font-weight: 600;
        }
        .navbar-custom .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0.75rem; right: 0.75rem;
            height: 3px;
            background: linear-gradient(90deg, #e94560, #f5a623);
            border-radius: 3px 3px 0 0;
        }

        /* Dropdown */
        .navbar-custom .dropdown-menu {
            background: #16213e;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.4);
            padding: 6px;
            margin-top: 0 !important;
        }
        .navbar-custom .dropdown-item {
            color: rgba(255,255,255,0.75);
            font-size: 0.85rem;
            border-radius: 6px;
            padding: 7px 14px;
            transition: all 0.15s;
        }
        .navbar-custom .dropdown-item:hover,
        .navbar-custom .dropdown-item.active {
            background: rgba(255,255,255,0.1);
            color: #fff;
        }
        .navbar-custom .dropdown-divider {
            border-color: rgba(255,255,255,0.1);
        }

        /* User avatar badge */
        .nav-avatar {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e94560, #f5a623);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700; color: #fff;
            flex-shrink: 0;
        }
        .nav-username {
            max-width: 120px;
            overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        }

        /* Role badge */
        .role-badge {
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        /* Auth buttons */
        .btn-nav-login {
            border: 1px solid rgba(255,255,255,0.4);
            color: #fff !important;
            border-radius: 6px;
            padding: 5px 14px;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .btn-nav-login:hover {
            background: rgba(255,255,255,0.15);
            border-color: #fff;
        }
        .btn-nav-register {
            background: linear-gradient(135deg, #e94560, #c0392b);
            border: none;
            color: #fff !important;
            border-radius: 6px;
            padding: 5px 14px;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .btn-nav-register:hover { opacity: 0.9; }

        /* Page container */
        .page-container { padding-top: 1.5rem; padding-bottom: 2rem; }

        /* Notification badge */
        .notif-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 9px;
            background: #e94560;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            border: 1.5px solid #16213e;
            vertical-align: middle;
            margin-left: 4px;
            animation: notif-pop .25s ease;
        }
        @keyframes notif-pop {
            0%   { transform: scale(0); }
            70%  { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container">
        <a class="navbar-brand" href="/homestay/">
            🏠 <span>Homestay</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
                style="color:rgba(255,255,255,0.7)">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-center gap-1">

            <?php if (isset($_SESSION['user'])):
                $role = $_SESSION['user']['role'];
                $name = htmlspecialchars($_SESSION['user']['hoten'] ?: $_SESSION['user']['username']);
                $roleLabel = ['admin' => 'Admin', 'nhanvien' => 'Nhân viên', 'khachhang' => 'Khách hàng'];
                $roleColor = ['admin' => '#e94560', 'nhanvien' => '#f5a623', 'khachhang' => '#2ecc71'];
            ?>

                <?php if ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= navActive('/admin/index') ?>" href="/homestay/view/admin/index.php">Tổng quan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= navActive('/admin/users') ?>" href="/homestay/view/admin/users.php">Người dùng</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= navActive('/admin/loai_phong') ?: navActive('/admin/phong') ?>"
                           href="#" data-bs-toggle="dropdown">Phòng</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?= navActive('/admin/loai_phong') ?>" href="/homestay/view/admin/loai_phong.php">Loại phòng</a></li>
                            <li><a class="dropdown-item <?= navActive('/admin/phong') ?>" href="/homestay/view/admin/phong.php">Danh sách phòng</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= navActive('/nhanvien/dat_phong') ?: (navActive('/nhanvien/thue_phong') ?: (navActive('/nhanvien/khach_thue') ?: (navActive('/nhanvien/thanh_toan') ?: navActive('/nhanvien/danh_gia')))) ?>"
                           href="#" data-bs-toggle="dropdown">
                            Quản lý
                            <?php if ($_notifStaff > 0): ?>
                            <span class="notif-badge"><?= $_notifStaff > 99 ? '99+' : $_notifStaff ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?= navActive('/nhanvien/dat_phong') ?>" href="/homestay/view/nhanvien/dat_phong.php">
                                Đặt phòng online
                                <?php $_n = $_notifPending + $_notifCheckoutOnline; if ($_n > 0): ?>
                                <span class="notif-badge" style="border-color:#16213e;"><?= $_n > 99 ? '99+' : $_n ?></span>
                                <?php endif; ?>
                            </a></li>
                            <li><a class="dropdown-item <?= navActive('/nhanvien/thue_phong') ?>" href="/homestay/view/nhanvien/thue_phong.php">
                                Thuê phòng trực tiếp
                                <?php if ($_notifCheckoutDirect > 0): ?>
                                <span class="notif-badge" style="background:#e6a817;border-color:#16213e;"><?= $_notifCheckoutDirect > 99 ? '99+' : $_notifCheckoutDirect ?></span>
                                <?php endif; ?>
                            </a></li>
                            <li><a class="dropdown-item <?= navActive('/nhanvien/khach_thue') ?>" href="/homestay/view/nhanvien/khach_thue.php">Khách thuê trực tiếp</a></li>
                            <li><a class="dropdown-item <?= navActive('/nhanvien/thanh_toan') ?>" href="/homestay/view/nhanvien/thanh_toan.php">Hóa đơn (trực tiếp & online)</a></li>
                            <li><a class="dropdown-item <?= navActive('/nhanvien/danh_gia') ?>" href="/homestay/view/nhanvien/danh_gia.php">
                                Đánh giá
                                <?php if ($_notifReview > 0): ?>
                                <span class="notif-badge" style="border-color:#16213e;"><?= $_notifReview > 99 ? '99+' : $_notifReview ?></span>
                                <?php endif; ?>
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= navActive('/admin/doanh_thu') ?>" href="/homestay/view/admin/doanh_thu.php">Doanh thu</a>
                    </li>

                <?php elseif ($role === 'nhanvien'): ?>
                    <li class="nav-item"><a class="nav-link <?= navActive('/nhanvien/dat_phong') ?>" href="/homestay/view/nhanvien/dat_phong.php">
                        Đặt phòng online
                        <?php $_n = $_notifPending + $_notifCheckoutOnline; if ($_n > 0): ?>
                        <span class="notif-badge"><?= $_n > 99 ? '99+' : $_n ?></span>
                        <?php endif; ?>
                    </a></li>
                    <li class="nav-item"><a class="nav-link <?= navActive('/nhanvien/thue_phong') ?>" href="/homestay/view/nhanvien/thue_phong.php">
                        Thuê phòng
                        <?php if ($_notifCheckoutDirect > 0): ?>
                        <span class="notif-badge" style="background:#e6a817;"><?= $_notifCheckoutDirect > 99 ? '99+' : $_notifCheckoutDirect ?></span>
                        <?php endif; ?>
                    </a></li>
                    <li class="nav-item"><a class="nav-link <?= navActive('/nhanvien/khach_thue') ?>" href="/homestay/view/nhanvien/khach_thue.php">Khách thuê trực tiếp</a></li>
                    <li class="nav-item"><a class="nav-link <?= navActive('/nhanvien/thanh_toan') ?>" href="/homestay/view/nhanvien/thanh_toan.php">Hóa đơn (trực tiếp & online)</a></li>
                    <li class="nav-item"><a class="nav-link <?= navActive('/nhanvien/danh_gia') ?>" href="/homestay/view/nhanvien/danh_gia.php">
                        Đánh giá
                        <?php if ($_notifReview > 0): ?>
                        <span class="notif-badge"><?= $_notifReview > 99 ? '99+' : $_notifReview ?></span>
                        <?php endif; ?>
                    </a></li>

                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= navActive('/khachhang/index') ?>" href="/homestay/view/khachhang/index.php">Tìm phòng</a></li>
                    <li class="nav-item"><a class="nav-link <?= navActive('/khachhang/dat_phong') ?>" href="/homestay/view/khachhang/dat_phong.php">
                        Đơn đặt phòng
                        <?php if ($_notifKhach > 0): ?>
                        <span class="notif-badge"><?= $_notifKhach > 99 ? '99+' : $_notifKhach ?></span>
                        <?php endif; ?>
                    </a></li>
                <?php endif; ?>

                <!-- User dropdown -->
                <li class="nav-item dropdown ms-2">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 py-2" href="#" data-bs-toggle="dropdown">
                        <span class="nav-avatar"><?= mb_strtoupper(mb_substr($name, 0, 1)) ?></span>
                        <span class="nav-username"><?= $name ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width:200px">
                        <li class="px-3 py-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="nav-avatar"><?= mb_strtoupper(mb_substr($name, 0, 1)) ?></span>
                                <div>
                                    <div class="text-white fw-semibold small"><?= $name ?></div>
                                    <span class="role-badge" style="background:<?= $roleColor[$role] ?>22;color:<?= $roleColor[$role] ?>">
                                        <?= $roleLabel[$role] ?? $role ?>
                                    </span>
                                </div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="/homestay/view/khachhang/profile.php">
                                👤 &nbsp;Hồ sơ cá nhân
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" style="color:#e94560!important"
                               href="/homestay/controller/AuthController.php?logout=1">
                                🚪 &nbsp;Đăng xuất
                            </a>
                        </li>
                    </ul>
                </li>

            <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link btn-nav-login mx-1" href="/homestay/view/auth/login.php">Đăng nhập</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link btn-nav-register" href="/homestay/view/auth/register.php">Đăng ký</a>
                </li>
            <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

<div class="container page-container">
<?php
// ── Flash messages ────────────────────────────────────────────
foreach (['flash_success'=>'success','flash_error'=>'danger','flash_info'=>'info'] as $_fKey => $_fType):
    if (!empty($_SESSION[$_fKey])):
        $_fMsg = $_SESSION[$_fKey];
        unset($_SESSION[$_fKey]);
?>
<div class="alert alert-<?= $_fType ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_fMsg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php
    endif;
endforeach;
?>
