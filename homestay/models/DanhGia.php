<?php
require_once(__DIR__ . "/../config/database.php");

class DanhGia {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
        if ($this->conn->query("SHOW COLUMNS FROM danh_gia LIKE 'phan_hoi'")->num_rows === 0) {
            $this->conn->query("ALTER TABLE danh_gia ADD COLUMN phan_hoi TEXT NULL DEFAULT NULL");
            $this->conn->query("ALTER TABLE danh_gia ADD COLUMN phan_hoi_at DATETIME NULL DEFAULT NULL");
        }
    }

    public function create($user_id, $phong_id, $book_id, $diem, $noi_dung) {
        $stmt = $this->conn->prepare("INSERT INTO danh_gia(user_id,phong_id,book_id,diem,noi_dung) VALUES(?,?,?,?,?)");
        $stmt->bind_param("iiiis", $user_id, $phong_id, $book_id, $diem, $noi_dung);
        return $stmt->execute();
    }

    public function getAll() {
        return $this->conn->query(
            "SELECT dg.*, u.username, u.hoten, p.name as phong_name
             FROM danh_gia dg
             LEFT JOIN users u ON dg.user_id=u.id
             LEFT JOIN phong p ON dg.phong_id=p.id
             ORDER BY dg.created_at DESC"
        );
    }

    public function getByBook($book_id) {
        $stmt = $this->conn->prepare(
            "SELECT dg.*, u.username, p.name as phong_name
             FROM danh_gia dg
             LEFT JOIN users u ON dg.user_id=u.id
             LEFT JOIN phong p ON dg.phong_id=p.id
             WHERE dg.book_id=?"
        );
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function reply($id, $phan_hoi) {
        $now  = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare(
            "UPDATE danh_gia SET phan_hoi=?, phan_hoi_at=? WHERE id=?"
        );
        $stmt->bind_param("ssi", $phan_hoi, $now, $id);
        return $stmt->execute();
    }

    public function getByPhong($phong_id) {
        $stmt = $this->conn->prepare(
            "SELECT dg.*, u.username FROM danh_gia dg
             LEFT JOIN users u ON dg.user_id=u.id
             WHERE dg.phong_id=? ORDER BY dg.created_at DESC"
        );
        $stmt->bind_param("i", $phong_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getByUser($user_id) {
        $stmt = $this->conn->prepare(
            "SELECT dg.*, p.name as phong_name FROM danh_gia dg
             LEFT JOIN phong p ON dg.phong_id=p.id
             WHERE dg.user_id=? ORDER BY dg.created_at DESC"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function hasReviewed($book_id) {
        $stmt = $this->conn->prepare("SELECT id FROM danh_gia WHERE book_id=?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM danh_gia WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
