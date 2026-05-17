<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

class Database {
    private $host = "localhost";
    private $db_name = "homestay";
    private $username = "root";
    private $password = "";
    public $conn;

    public function connect() {
        $this->conn = new mysqli(
            $this->host,
            $this->username,
            $this->password,
            $this->db_name
        );

        if ($this->conn->connect_error) {
            die("Lỗi kết nối DB");
        }

        return $this->conn;
    }
}