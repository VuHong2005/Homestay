CREATE DATABASE IF NOT EXISTS homestay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homestay;



-- Bảng người dùng hệ thống (admin, nhân viên, khách hàng)
CREATE TABLE users (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    hoten VARCHAR(100) DEFAULT '',
    email VARCHAR(100) DEFAULT '',
    sdt VARCHAR(20) DEFAULT '',
    role ENUM('admin','nhanvien','khachhang') DEFAULT 'khachhang',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng loại phòng
CREATE TABLE loai_phong (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    tinhtien TINYINT UNSIGNED DEFAULT 1 COMMENT 'Hệ số tính tiền (1=thường, 2=VIP, ...)',
    mo_ta TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng phòng
CREATE TABLE phong (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    loai_phong_id BIGINT,
    name VARCHAR(100) NOT NULL,
    gia INT NOT NULL DEFAULT 0,
    songuoi INT NOT NULL DEFAULT 1,
    mo_ta TEXT,
    trang_thai ENUM('trong','da_dat') DEFAULT 'trong',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loai_phong_id) REFERENCES loai_phong(id) ON DELETE SET NULL
);

-- Bảng khách thuê (khách vãng lai, không cần tài khoản)
-- Số lần thuê được đếm động từ bảng thue_phong (COUNT), không lưu tĩnh
CREATE TABLE khach_thue (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    hoten VARCHAR(100) NOT NULL,
    diachi VARCHAR(255) DEFAULT '',
    sodienthoai VARCHAR(20) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng đặt phòng trực tuyến (online booking)
-- status: 0=chờ xác nhận, 1=đã xác nhận, 2=đã hủy, 3=hoàn thành
CREATE TABLE book (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT DEFAULT NULL,
    phong_id BIGINT,
    hoten VARCHAR(100) NOT NULL,
    sodienthoai VARCHAR(20) DEFAULT '',
    songuoi INT DEFAULT 1,
    ngay_nhan DATE NOT NULL,
    ngay_tra DATE NOT NULL,
    tong_tien INT DEFAULT 0,
    status INT DEFAULT 0,
    ghi_chu TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (phong_id) REFERENCES phong(id) ON DELETE SET NULL
);

-- Bảng thuê phòng thực tế (check-in / check-out)
CREATE TABLE thue_phong (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    khachhang_id BIGINT,
    phong_id BIGINT,
    timeIn DATETIME,
    timeOut DATETIME,
    GhiChu VARCHAR(500) DEFAULT '',
    tong_tien INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (khachhang_id) REFERENCES khach_thue(id) ON DELETE SET NULL,
    FOREIGN KEY (phong_id) REFERENCES phong(id) ON DELETE SET NULL
);

-- Bảng hóa đơn (liên kết với thuê phòng trực tiếp hoặc đặt phòng online)
CREATE TABLE hoa_don (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    thue_phong_id BIGINT NULL DEFAULT NULL,
    book_id BIGINT NULL DEFAULT NULL,
    so_tien INT DEFAULT 0,
    phuong_thuc VARCHAR(50) DEFAULT 'tien_mat',
    trang_thai ENUM('chua_thanh_toan','da_thanh_toan') DEFAULT 'chua_thanh_toan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng đánh giá (khách hàng đánh giá sau khi hoàn thành)
CREATE TABLE danh_gia (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT,
    phong_id BIGINT,
    book_id BIGINT UNIQUE,
    diem INT DEFAULT 5,
    noi_dung TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (phong_id) REFERENCES phong(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES book(id) ON DELETE CASCADE
);

-- Dữ liệu mẫu: tài khoản
INSERT INTO users (username, password, hoten, email, sdt, role) VALUES
('admin',   'admin123', 'Quản trị viên', 'admin@homestay.com', '0900000001', 'admin'),
('nv01',    'nv123',    'Nhân viên 1',   'nv01@homestay.com',  '0900000002', 'nhanvien'),
('khach01', 'khach123', 'Nguyễn Văn A',  'nva@gmail.com',      '0912345678', 'khachhang');

-- Dữ liệu mẫu: loại phòng
INSERT INTO loai_phong (name, tinhtien, mo_ta) VALUES
('Phòng Thường', 1, 'Phòng tiêu chuẩn, tiện nghi cơ bản'),
('Phòng VIP',    2, 'Phòng cao cấp, đầy đủ tiện nghi'),
('Phòng Suite',  3, 'Phòng hạng sang, view đẹp');

-- Dữ liệu mẫu: phòng
INSERT INTO phong (loai_phong_id, name, gia, songuoi, mo_ta) VALUES
(1, 'Phòng 101',      300000,  2, 'Phòng đôi tiêu chuẩn tầng 1'),
(1, 'Phòng 102',      300000,  2, 'Phòng đôi tiêu chuẩn tầng 1'),
(2, 'Phòng 201',      600000,  3, 'Phòng VIP tầng 2 view sân vườn'),
(3, 'Phòng Suite 301',1200000, 4, 'Phòng Suite hạng sang tầng 3');

-- Dữ liệu mẫu: khách thuê
INSERT INTO khach_thue (hoten, diachi, sodienthoai) VALUES
('Trần Thị B', 'Hà Nội',  '0987654321'),
('Lê Văn C',   'TP. HCM', '0971234567');
