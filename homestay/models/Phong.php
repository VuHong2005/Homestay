<?php
require_once(__DIR__ . "/../config/database.php");

class Phong {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
        if ($this->conn->query("SHOW COLUMNS FROM phong LIKE 'anh'")->num_rows === 0) {
            $this->conn->query("ALTER TABLE phong ADD COLUMN anh VARCHAR(255) NULL DEFAULT NULL");
        }
    }

    // GetPhong: lay danh sach tat ca phong
    public function GetPhong() {
        return $this->getAll();
    }

    // GetSoNguoi: lay suc chua cua phong
    public function GetSoNguoi($id) {
        $p = $this->getById($id);
        return $p ? $p['songuoi'] : 0;
    }

    // GetGia: lay gia cua phong
    public function GetGia($id) {
        $p = $this->getById($id);
        return $p ? $p['gia'] : 0;
    }

    // ThemPhong: them phong moi
    public function ThemPhong($loai_phong_id, $name, $gia, $songuoi, $mota = '') {
        return $this->create($loai_phong_id, $name, $gia, $songuoi, $mota);
    }

    // LayTenLoaiPhong: lay ten loai phong
    public function LayTenLoaiPhong($loai_phong_id) {
        if (!$loai_phong_id) return 'Khong xac dinh';
        $stmt = $this->conn->prepare("SELECT name FROM loai_phong WHERE id=?");
        $stmt->bind_param("i", $loai_phong_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['name'] : 'Khong xac dinh';
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT p.*, lp.name as loai_phong_name, lp.tinhtien
             FROM phong p
             LEFT JOIN loai_phong lp ON p.loai_phong_id=lp.id
             ORDER BY p.created_at DESC"
        );
    }

    public function getTrong($songuoi = null) {
        $sql = "SELECT p.*, lp.name as loai_phong_name
                FROM phong p LEFT JOIN loai_phong lp ON p.loai_phong_id=lp.id
                WHERE p.trang_thai='trong'";
        if ($songuoi) $sql .= " AND p.songuoi >= " . (int)$songuoi;
        $sql .= " ORDER BY p.gia ASC";
        return $this->conn->query($sql);
    }

    // Lay tat ca phong (ke ca da dat) de hien thi voi trang thai theo ngay
    public function getAllForBooking($songuoi = null) {
        $sql = "SELECT p.*, lp.name as loai_phong_name
                FROM phong p LEFT JOIN loai_phong lp ON p.loai_phong_id=lp.id
                WHERE 1=1";
        if ($songuoi) $sql .= " AND p.songuoi >= " . (int)$songuoi;
        $sql .= " ORDER BY p.gia ASC";
        return $this->conn->query($sql);
    }

    // Lay danh sach cac khoang ngay da dat (online + truc tiep) cua mot phong
    public function getBookedRanges($phong_id) {
        $ranges = [];

        // Booking online: pending(0) + confirmed(1), ngay_tra >= hom nay (giu nguyen ngay checkout)
        $stmt = $this->conn->prepare(
            "SELECT DISTINCT ngay_nhan as `from`, ngay_tra as `to` FROM book
             WHERE phong_id=? AND status IN (0,1) AND ngay_tra >= CURDATE()
             ORDER BY ngay_nhan ASC"
        );
        $stmt->bind_param("i", $phong_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $ranges[] = ['from' => $row['from'], 'to' => $row['to']];
        }

        // Thue truc tiep (chua checkout) - dung ngay_tra du kien neu co
        $stmt2 = $this->conn->prepare(
            "SELECT DATE(timeIn) as timeIn, ngay_tra FROM thue_phong
             WHERE phong_id=? AND timeOut IS NULL"
        );
        $stmt2->bind_param("i", $phong_id);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        while ($row = $result2->fetch_assoc()) {
            $ranges[] = [
                'from' => $row['timeIn'],
                'to'   => $row['ngay_tra'] ?: null,
                'type' => 'direct'
            ];
        }

        return $ranges;
    }

    // Kiem tra phong co trong trong khoang ngay khong (ca booking online + thue truc tiep)
    public function isAvailableForDates($phong_id, $ngay_nhan, $ngay_tra) {
        // Kiem tra booking online: pending(0) + confirmed(1)
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) as c FROM book
             WHERE phong_id=? AND status IN (0,1)
             AND ngay_nhan < ? AND ngay_tra > ?"
        );
        $stmt->bind_param("iss", $phong_id, $ngay_tra, $ngay_nhan);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()['c'] > 0) return false;

        // Kiem tra thue truc tiep (khach chua checkout)
        // Co ngay_tra: kiem tra overlap chinh xac
        // Khong co ngay_tra: van dang o -> block
        $stmt2 = $this->conn->prepare(
            "SELECT COUNT(*) as c FROM thue_phong
             WHERE phong_id=? AND timeOut IS NULL
             AND DATE(timeIn) < ?
             AND (ngay_tra IS NULL OR ngay_tra > ?)"
        );
        $stmt2->bind_param("iss", $phong_id, $ngay_tra, $ngay_nhan);
        $stmt2->execute();
        if ($stmt2->get_result()->fetch_assoc()['c'] > 0) return false;

        return true;
    }

    public function getById($id) {
        $stmt = $this->conn->prepare(
            "SELECT p.*, lp.name as loai_phong_name, lp.tinhtien
             FROM phong p LEFT JOIN loai_phong lp ON p.loai_phong_id=lp.id
             WHERE p.id=?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function create($loai_phong_id, $name, $gia, $songuoi, $mota = '', $anh = null) {
        $stmt = $this->conn->prepare("INSERT INTO phong(loai_phong_id,name,gia,songuoi,mo_ta,anh) VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("isiiss", $loai_phong_id, $name, $gia, $songuoi, $mota, $anh);
        return $stmt->execute();
    }

    public function update($id, $loai_phong_id, $name, $gia, $songuoi, $mota, $trang_thai, $anh = null) {
        if ($anh !== null) {
            $stmt = $this->conn->prepare(
                "UPDATE phong SET loai_phong_id=?,name=?,gia=?,songuoi=?,mo_ta=?,trang_thai=?,anh=? WHERE id=?"
            );
            $stmt->bind_param("isiisssi", $loai_phong_id, $name, $gia, $songuoi, $mota, $trang_thai, $anh, $id);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE phong SET loai_phong_id=?,name=?,gia=?,songuoi=?,mo_ta=?,trang_thai=? WHERE id=?"
            );
            $stmt->bind_param("isiissi", $loai_phong_id, $name, $gia, $songuoi, $mota, $trang_thai, $id);
        }
        return $stmt->execute();
    }

    public function updateStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE phong SET trang_thai=? WHERE id=?");
        $stmt->bind_param("si", $status, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM phong WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Tu dong giai phong phong khi booking da qua han ma chua checkout
    public function autoReleaseOverdue() {
        $this->conn->query(
            "UPDATE phong SET trang_thai='trong'
             WHERE id IN (
                 SELECT phong_id FROM book
                 WHERE status=1 AND ngay_tra < CURDATE()
             ) AND trang_thai='da_dat'"
        );
        // Dong thoi chuyen booking qua han thanh hoan_thanh
        $this->conn->query(
            "UPDATE book SET status=3
             WHERE status=1 AND ngay_tra < CURDATE()"
        );
    }

    public function count() {
        return $this->conn->query("SELECT COUNT(*) as c FROM phong")->fetch_assoc()['c'];
    }

    public function countTrong() {
        return $this->conn->query("SELECT COUNT(*) as c FROM phong WHERE trang_thai='trong'")->fetch_assoc()['c'];
    }
}
