<?php

session_start();

require_once "config/database.php";

// Chỉ cho phép gửi dữ liệu bằng POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

// Nhận dữ liệu từ form
$ten_dang_nhap = trim($_POST["ten_dang_nhap"] ?? "");
$mat_khau = $_POST["mat_khau"] ?? "";

// Kiểm tra dữ liệu
if ($ten_dang_nhap === "" || $mat_khau === "") {
    die("Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.");
}

// Tìm tài khoản
$sql = "SELECT id, ho_ten, ten_dang_nhap, mat_khau, email, vai_tro
        FROM users
        WHERE ten_dang_nhap = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Lỗi chuẩn bị câu lệnh SQL: " . $conn->error);
}

$stmt->bind_param("s", $ten_dang_nhap);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Tên đăng nhập hoặc mật khẩu không đúng.");
}

$user = $result->fetch_assoc();

// Kiểm tra mật khẩu đã mã hóa
if (!password_verify($mat_khau, $user["mat_khau"])) {
    die("Tên đăng nhập hoặc mật khẩu không đúng.");
}

// Lưu thông tin tài khoản vào session
$_SESSION["user_id"] = $user["id"];
$_SESSION["ho_ten"] = $user["ho_ten"];
$_SESSION["ten_dang_nhap"] = $user["ten_dang_nhap"];
$_SESSION["email"] = $user["email"];
$_SESSION["vai_tro"] = $user["vai_tro"];

// Đóng kết nối
$stmt->close();
$conn->close();

// Chuyển đến trang theo quyền
switch ($user["vai_tro"]) {

    case "admin":
        header("Location: admin.php");
        break;

    case "nhanvien":
        header("Location: nhanvien.php");
        break;

    case "khachthue":
        header("Location: khachthue.php");
        break;

    default:
        session_destroy();
        die("Vai trò tài khoản không hợp lệ.");
}

exit;