<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quan_ly_cho_thue_thiet_bi";

// Tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối cơ sở dữ liệu thất bại: " . $conn->connect_error);
}

// Thiết lập bộ mã tiếng Việt
$conn->set_charset("utf8mb4");

?>