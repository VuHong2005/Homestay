<?php
require_once(__DIR__ . "/../config/database.php");

class ThuePhong {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
        if ($this->conn->query("SHOW COLUMNS FROM thue_phong LIKE 'ngay_tra'")->num_rows === 0) {
            $this->conn->query("ALTER TABLE thue_phong ADD COLUMN ngay_tra DATE DEFAULT NULL");
        }
        if ($this->conn->query("SHOW COLUMNS FROM thue_phong LIKE 'songuoi'")->num_rows === 0) {
            $this->conn->query("ALTER TABLE thue_phong ADD COLUMN songuoi INT DEFAULT 1");
        }
    }

    // ThuePhongMoi: tao phieu thue phong moi
    public function ThuePhongMoi($khachhang_id, $phong_id, $timeIn, $timeOut, $ghiChu, $tong_tien, $ngay_tra = null, $songuoi = 1) {
        $stmt = $this->conn->prepare(
            "INSERT INTO thue_phong(khachhang_id,phong_id,timeIn,timeOut,GhiChu,tong_tien,ngay_tra,songuoi) VALUES(?,?,?,?,?,?,?,?)"
        );
        $stmt->bind_param("iisssisi", $khachhang_id, $phong_id, $timeIn, $timeOut, $ghiChu, $tong_tien, $ngay_tra, $songuoi);
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    // CheckIn: cap nhat gio check-in
    public function CheckIn($id) {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare("UPDATE thue_phong SET timeIn=? WHERE id=?");
        $stmt->bind_param("si", $now, $id);
        return $stmt->execute();
    }

    // CheckOut: cap nhat gio check-out
    public function CheckOut($id) {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare("UPDATE thue_phong SET timeOut=? WHERE id=?");
        $stmt->bind_param("si", $now, $id);
        return $stmt->execute();
    }

    // ThongTinDangThue: lay danh sach phong dang duoc thue
    public function ThongTinDangThue() {
        return $this->conn->query(
            "SELECT tp.*, k.hoten as khach_hoten, k.sodienthoai, p.name as phong_name
             FROM thue_phong tp
             LEFT JOIN khach_thue k ON tp.khachhang_id=k.id
             LEFT JOIN phong p ON tp.phong_id=p.id
             WHERE tp.timeOut IS NULL
             ORDER BY tp.timeIn DESC"
        );
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT tp.*, k.hoten as khach_hoten, k.sodienthoai, p.name as phong_name
             FROM thue_phong tp
             LEFT JOIN khach_thue k ON tp.khachhang_id=k.id
             LEFT JOIN phong p ON tp.phong_id=p.id
             ORDER BY tp.created_at DESC"
        );
    }

    public function getById($id) {
        $stmt = $this->conn->prepare(
            "SELECT tp.*, k.hoten as khach_hoten, k.sodienthoai, k.diachi, p.name as phong_name, p.gia
             FROM thue_phong tp
             LEFT JOIN khach_thue k ON tp.khachhang_id=k.id
             LEFT JOIN phong p ON tp.phong_id=p.id
             WHERE tp.id=?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function tongDoanhThu() {
        $row = $this->conn->query(
            "SELECT SUM(hd.so_tien) as total FROM hoa_don hd WHERE hd.trang_thai='da_thanh_toan'"
        )->fetch_assoc();
        return $row['total'] ?? 0;
    }

    public function doanhThuTheoThang() {
        return $this->conn->query(
            "SELECT MONTH(hd.created_at) as thang, YEAR(hd.created_at) as nam, SUM(hd.so_tien) as total
             FROM hoa_don hd WHERE hd.trang_thai='da_thanh_toan'
             GROUP BY nam,thang ORDER BY nam DESC, thang DESC LIMIT 12"
        );
    }

    public function count() {
        return $this->conn->query("SELECT COUNT(*) as c FROM thue_phong")->fetch_assoc()['c'];
    }

    public function countDangThue() {
        return $this->conn->query("SELECT COUNT(*) as c FROM thue_phong WHERE timeOut IS NULL")->fetch_assoc()['c'];
    }
}
