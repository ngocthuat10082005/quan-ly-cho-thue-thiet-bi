<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quan_ly_cho_thue_thiet_bi";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

echo "Kết nối MySQL thành công!";

?>