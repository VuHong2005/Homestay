<?php
require_once(__DIR__ . "/../config/database.php");

class User {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->connect();
    }

    // DangNhap: xac thuc dang nhap
    public function DangNhap($username, $password) {
        return $this->login($username, $password);
    }

    // DoiMatKhau: cap nhat mat khau moi
    public function DoiMatKhau($id, $mat_khau_moi) {
        $stmt = $this->conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $mat_khau_moi, $id);
        return $stmt->execute();
    }

    public function login($username, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username=? AND password=?");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function register($username, $password, $hoten = '', $email = '', $sdt = '', $role = 'khachhang') {
        $stmt = $this->conn->prepare("INSERT INTO users(username,password,hoten,email,sdt,role) VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("ssssss", $username, $password, $hoten, $email, $sdt, $role);
        return $stmt->execute();
    }

    public function getAll() {
        return $this->conn->query("SELECT * FROM users ORDER BY created_at DESC");
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function update($id, $hoten, $email, $sdt) {
        $stmt = $this->conn->prepare("UPDATE users SET hoten=?,email=?,sdt=? WHERE id=?");
        $stmt->bind_param("sssi", $hoten, $email, $sdt, $id);
        return $stmt->execute();
    }

    public function updateRole($id, $role) {
        $stmt = $this->conn->prepare("UPDATE users SET role=? WHERE id=?");
        $stmt->bind_param("si", $role, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function count() {
        return $this->conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
    }

    public function countByRole($role) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM users WHERE role=?");
        $stmt->bind_param("s", $role);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['c'];
    }
}
