<?php
require_once(__DIR__ . "/../config/database.php");

class HoaDon {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();

        // Migration 1: them cot book_id neu chua co
        if ($this->conn->query("SHOW COLUMNS FROM hoa_don LIKE 'book_id'")->num_rows === 0) {
            $this->conn->query("ALTER TABLE hoa_don ADD COLUMN book_id BIGINT NULL DEFAULT NULL");
        }

        // Migration 2: dam bao thue_phong_id cho phep NULL
        // Phai drop FOREIGN KEY truoc moi MODIFY duoc (neu co FK se fail im lang)
        $col = $this->conn->query("SHOW COLUMNS FROM hoa_don LIKE 'thue_phong_id'")->fetch_assoc();
        if ($col && $col['Null'] === 'NO') {
            // Tim va drop FK constraint tren cot thue_phong_id
            $fkRes = $this->conn->query(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME   = 'hoa_don'
                   AND COLUMN_NAME  = 'thue_phong_id'
                   AND REFERENCED_TABLE_NAME IS NOT NULL"
            );
            if ($fkRes && $fk = $fkRes->fetch_assoc()) {
                $this->conn->query("ALTER TABLE hoa_don DROP FOREIGN KEY `{$fk['CONSTRAINT_NAME']}`");
            }
            $this->conn->query("ALTER TABLE hoa_don MODIFY thue_phong_id BIGINT NULL DEFAULT NULL");
        }
    }

    // TraCuu: tra cuu hoa don theo thue_phong_id
    public function TraCuu($thue_phong_id) {
        return $this->getByThuePhong($thue_phong_id);
    }

    // ThanhTien: tinh tong tien cua hoa don
    public function ThanhTien($id) {
        $stmt = $this->conn->prepare("SELECT so_tien FROM hoa_don WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['so_tien'] : 0;
    }

    public function create($thue_phong_id, $so_tien) {
        $stmt = $this->conn->prepare("INSERT INTO hoa_don(thue_phong_id,so_tien) VALUES(?,?)");
        $stmt->bind_param("ii", $thue_phong_id, $so_tien);
        return $stmt->execute();
    }

    public function createForBook($book_id, $so_tien) {
        $stmt = $this->conn->prepare("INSERT INTO hoa_don(book_id,so_tien,trang_thai) VALUES(?,?,'chua_thanh_toan')");
        $stmt->bind_param("ii", $book_id, $so_tien);
        return $stmt->execute();
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT hd.*,
                    COALESCE(k.hoten, bk.hoten) as khach_hoten,
                    COALESCE(p.name, p2.name)   as phong_name,
                    IF(hd.book_id IS NOT NULL, 'online', 'direct') as loai,
                    bk.dat_coc                  as dat_coc,
                    bk.dat_coc_trang_thai        as dat_coc_trang_thai
             FROM hoa_don hd
             LEFT JOIN thue_phong tp ON hd.thue_phong_id = tp.id
             LEFT JOIN khach_thue k  ON tp.khachhang_id  = k.id
             LEFT JOIN phong p       ON tp.phong_id       = p.id
             LEFT JOIN book bk       ON hd.book_id        = bk.id
             LEFT JOIN phong p2      ON bk.phong_id       = p2.id
             ORDER BY hd.created_at DESC"
        );
    }

    public function getByThuePhong($thue_phong_id) {
        $stmt = $this->conn->prepare("SELECT * FROM hoa_don WHERE thue_phong_id=?");
        $stmt->bind_param("i", $thue_phong_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM hoa_don WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getByBook($book_id) {
        $stmt = $this->conn->prepare("SELECT * FROM hoa_don WHERE book_id=?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function markPaid($id, $phuong_thuc) {
        $stmt = $this->conn->prepare("UPDATE hoa_don SET trang_thai='da_thanh_toan',phuong_thuc=? WHERE id=?");
        $stmt->bind_param("si", $phuong_thuc, $id);
        return $stmt->execute();
    }

    // Chi tinh hoa don truc tiep (thue phong, khong tinh online)
    public function tongDoanhThu() {
        $row = $this->conn->query(
            "SELECT SUM(so_tien) as total FROM hoa_don
             WHERE trang_thai='da_thanh_toan' AND book_id IS NULL"
        )->fetch_assoc();
        return $row['total'] ?? 0;
    }

    public function doanhThuTheoThang() {
        return $this->conn->query(
            "SELECT MONTH(created_at) as thang, YEAR(created_at) as nam, SUM(so_tien) as total
             FROM hoa_don WHERE trang_thai='da_thanh_toan' AND book_id IS NULL
             GROUP BY nam,thang ORDER BY nam DESC, thang DESC LIMIT 12"
        );
    }
}
