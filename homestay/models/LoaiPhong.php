<?php
require_once(__DIR__ . "/../config/database.php");

class LoaiPhong {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
    }

    // GetTinhTien: lay he so tinh tien theo id
    public function GetTinhTien($id) {
        $stmt = $this->conn->prepare("SELECT tinhtien FROM loai_phong WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['tinhtien'] : 1;
    }

    public function getAll() {
        return $this->conn->query("SELECT * FROM loai_phong ORDER BY tinhtien ASC");
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM loai_phong WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function create($name, $tinhtien, $mo_ta = '') {
        $stmt = $this->conn->prepare("INSERT INTO loai_phong(name,tinhtien,mo_ta) VALUES(?,?,?)");
        $stmt->bind_param("sis", $name, $tinhtien, $mo_ta);
        return $stmt->execute();
    }

    public function update($id, $name, $tinhtien, $mo_ta = '') {
        $stmt = $this->conn->prepare("UPDATE loai_phong SET name=?,tinhtien=?,mo_ta=? WHERE id=?");
        $stmt->bind_param("sisi", $name, $tinhtien, $mo_ta, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM loai_phong WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function count() {
        return $this->conn->query("SELECT COUNT(*) as c FROM loai_phong")->fetch_assoc()['c'];
    }
}
