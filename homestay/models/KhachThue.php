<?php
require_once(__DIR__ . "/../config/database.php");

class KhachThue {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
    }

    // LayThongTin: lay thong tin khach theo id
    public function LayThongTin($id) {
        return $this->getById($id);
    }

    // GetSoLanThue: dem so phieu thue thuc te trong bang thue_phong
    public function GetSoLanThue($id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM thue_phong WHERE khachhang_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['c'];
    }

    // ThemMoi: them khach moi
    public function ThemMoi($hoten, $diachi, $sodienthoai) {
        $stmt = $this->conn->prepare("INSERT INTO khach_thue(hoten,diachi,sodienthoai) VALUES(?,?,?)");
        $stmt->bind_param("sss", $hoten, $diachi, $sodienthoai);
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT k.*, COUNT(tp.id) as solanthue
             FROM khach_thue k
             LEFT JOIN thue_phong tp ON tp.khachhang_id = k.id
             GROUP BY k.sodienthoai
             ORDER BY k.created_at DESC"
        );
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM khach_thue WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function search($keyword) {
        $kw = "%$keyword%";
        $stmt = $this->conn->prepare(
            "SELECT k.*, COUNT(tp.id) as solanthue
             FROM khach_thue k
             LEFT JOIN thue_phong tp ON tp.khachhang_id = k.id
             WHERE k.hoten LIKE ? OR k.sodienthoai LIKE ?
             GROUP BY k.id
             ORDER BY k.hoten ASC"
        );
        $stmt->bind_param("ss", $kw, $kw);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function update($id, $hoten, $diachi, $sodienthoai) {
        $stmt = $this->conn->prepare("UPDATE khach_thue SET hoten=?,diachi=?,sodienthoai=? WHERE id=?");
        $stmt->bind_param("sssi", $hoten, $diachi, $sodienthoai, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM khach_thue WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function tangSoLanThue($id) {
        $stmt = $this->conn->prepare("UPDATE khach_thue SET solanthue=solanthue+1 WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function count() {
        return $this->conn->query("SELECT COUNT(*) as c FROM khach_thue")->fetch_assoc()['c'];
    }
}
