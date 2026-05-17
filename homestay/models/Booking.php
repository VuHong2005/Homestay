<?php
require_once(__DIR__ . "/../config/database.php");

// Book: quan ly dat phong truc tuyen
// status: 0=cho_xac_nhan, 1=da_xac_nhan, 2=da_huy, 3=hoan_thanh
class Book {
    const STATUS_PENDING   = 0; // cho_xac_nhan
    const STATUS_CONFIRMED = 1; // da_xac_nhan
    const STATUS_CANCELLED = 2; // da_huy
    const STATUS_COMPLETED = 3; // hoan_thanh

    public static $statusLabel = [
        0 => ['color' => 'warning text-dark', 'label' => 'Chờ xác nhận'],
        1 => ['color' => 'primary',            'label' => 'Đã xác nhận'],
        2 => ['color' => 'danger',             'label' => 'Đã hủy'],
        3 => ['color' => 'success',            'label' => 'Đã checkout'],
    ];

    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
        // Migration: them tung cot rieng biet de tranh skip neu 1 cot da ton tai
        $r1 = $this->conn->query("SHOW COLUMNS FROM book LIKE 'dat_coc'");
        if ($r1 && $r1->num_rows === 0) {
            $this->conn->query("ALTER TABLE book ADD COLUMN dat_coc DECIMAL(15,2) NOT NULL DEFAULT 0");
        }
        $r2 = $this->conn->query("SHOW COLUMNS FROM book LIKE 'dat_coc_trang_thai'");
        if ($r2 && $r2->num_rows === 0) {
            $this->conn->query("ALTER TABLE book ADD COLUMN dat_coc_trang_thai VARCHAR(20) NOT NULL DEFAULT 'chua_dat'");
        }
    }

    // DatPhong: tao don dat phong moi
    public function DatPhong($user_id, $phong_id, $hoten, $sodienthoai, $ngay_nhan, $ngay_tra, $songuoi, $tong_tien, $ghi_chu = '') {
        return $this->create($user_id, $phong_id, $hoten, $sodienthoai, $ngay_nhan, $ngay_tra, $songuoi, $tong_tien, $ghi_chu);
    }

    // GetThongTin: lay thong tin mot don dat phong
    public function GetThongTin($id) {
        return $this->getById($id);
    }

    // HuyDatPhong: huy don dat phong
    public function HuyDatPhong($id) {
        return $this->updateStatus($id, self::STATUS_CANCELLED);
    }

    public function create($user_id, $phong_id, $hoten, $sodienthoai, $ngay_nhan, $ngay_tra, $songuoi, $tong_tien, $ghi_chu = '') {
        $dat_coc = round($tong_tien * 0.2, 2);
        $stmt = $this->conn->prepare(
            "INSERT INTO book(user_id,phong_id,hoten,sodienthoai,ngay_nhan,ngay_tra,songuoi,tong_tien,ghi_chu,dat_coc,dat_coc_trang_thai)
             VALUES(?,?,?,?,?,?,?,?,?,?,'chua_dat')"
        );
        if (!$stmt) return false; // prepare that failed — missing column or syntax error
        $stmt->bind_param("iissssiisd", $user_id, $phong_id, $hoten, $sodienthoai, $ngay_nhan, $ngay_tra, $songuoi, $tong_tien, $ghi_chu, $dat_coc);
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    public function markDepositPaid($id) {
        $stmt = $this->conn->prepare("UPDATE book SET dat_coc_trang_thai='da_dat' WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT b.*, p.name as phong_name, u.username,
                    hd.id as hoa_don_id, hd.trang_thai as hd_trang_thai, hd.phuong_thuc as hd_phuong_thuc
             FROM book b
             LEFT JOIN phong p  ON b.phong_id  = p.id
             LEFT JOIN users u  ON b.user_id   = u.id
             LEFT JOIN hoa_don hd ON hd.book_id = b.id
             ORDER BY b.created_at DESC"
        );
    }

    public function getByUser($user_id) {
        $stmt = $this->conn->prepare(
            "SELECT b.*, p.name as phong_name FROM book b
             LEFT JOIN phong p ON b.phong_id=p.id
             WHERE b.user_id=? ORDER BY b.created_at DESC"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getById($id) {
        $id = (int)$id;
        $result = $this->conn->query(
            "SELECT b.*, p.name as phong_name, p.gia FROM book b
             LEFT JOIN phong p ON b.phong_id=p.id WHERE b.id=$id"
        );
        return $result ? $result->fetch_assoc() : null;
    }

    public function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE book SET status=? WHERE id=?");
        $stmt->bind_param("ii", $status, $id);
        return $stmt->execute();
    }

    public function count() {
        return $this->conn->query("SELECT COUNT(*) as c FROM book")->fetch_assoc()['c'];
    }

    public function countByStatus($status) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM book WHERE status=?");
        $stmt->bind_param("i", $status);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['c'];
    }

    public function tongDoanhThu() {
        $row = $this->conn->query(
            "SELECT SUM(b.tong_tien) as total FROM book b
             JOIN hoa_don hd ON hd.book_id = b.id
             WHERE b.status=3 AND hd.trang_thai='da_thanh_toan'"
        )->fetch_assoc();
        return $row['total'] ?? 0;
    }

    public function doanhThuTheoThang() {
        return $this->conn->query(
            "SELECT MONTH(hd.created_at) as thang, YEAR(hd.created_at) as nam, SUM(b.tong_tien) as total
             FROM book b
             JOIN hoa_don hd ON hd.book_id = b.id
             WHERE b.status=3 AND hd.trang_thai='da_thanh_toan'
             GROUP BY nam,thang ORDER BY nam DESC, thang DESC LIMIT 12"
        );
    }
}

// Alias de tuong thich nguoc
class Booking extends Book {}
