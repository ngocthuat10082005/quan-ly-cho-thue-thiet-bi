<?php

// ======================================================
// HIỂN THỊ LỖI PHP ĐỂ KHÔNG BỊ TRANG TRẮNG
// ======================================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

require_once "config/database.php";


// ======================================================
// KIỂM TRA ĐĂNG NHẬP
// ======================================================

if (!isset($_SESSION["user_id"])) {
    die("Bạn chưa đăng nhập.");
}


// ======================================================
// CHỈ ADMIN ĐƯỢC TẠO TÀI KHOẢN
// ======================================================

if ($_SESSION["vai_tro"] !== "admin") {
    die("Bạn không có quyền tạo tài khoản.");
}


// ======================================================
// CHỈ NHẬN DỮ LIỆU POST
// ======================================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Phương thức gửi dữ liệu không hợp lệ.");
}


// ======================================================
// NHẬN DỮ LIỆU
// ======================================================

$ho_ten = trim($_POST["ho_ten"] ?? "");

$ten_dang_nhap = trim($_POST["ten_dang_nhap"] ?? "");

$mat_khau = $_POST["mat_khau"] ?? "";

$email = trim($_POST["email"] ?? "");

$vai_tro = $_POST["vai_tro"] ?? "";


// ======================================================
// KIỂM TRA DỮ LIỆU
// ======================================================

if ($ho_ten === "") {
    die("Lỗi: Họ và tên đang bị bỏ trống.");
}

if ($ten_dang_nhap === "") {
    die("Lỗi: Tên đăng nhập đang bị bỏ trống.");
}

if ($mat_khau === "") {
    die("Lỗi: Mật khẩu đang bị bỏ trống.");
}

if ($email === "") {
    die("Lỗi: Email đang bị bỏ trống.");
}

if ($vai_tro === "") {
    die("Lỗi: Chưa chọn vai trò.");
}


// ======================================================
// KIỂM TRA VAI TRÒ
// ======================================================

if (
    $vai_tro !== "admin" &&
    $vai_tro !== "nhanvien"
) {
    die("Lỗi: Vai trò không hợp lệ.");
}


// ======================================================
// KIỂM TRA ĐỘ DÀI MẬT KHẨU
// ======================================================

if (strlen($mat_khau) < 6) {
    die("Lỗi: Mật khẩu phải có ít nhất 6 ký tự.");
}


// ======================================================
// KIỂM TRA EMAIL
// ======================================================

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Lỗi: Email không hợp lệ.");
}


// ======================================================
// KIỂM TRA KẾT NỐI DATABASE
// ======================================================

if ($conn->connect_error) {
    die(
        "Lỗi kết nối database: "
        . $conn->connect_error
    );
}


// ======================================================
// KIỂM TRA TÊN ĐĂNG NHẬP ĐÃ TỒN TẠI
// ======================================================

$sql_check = "
    SELECT id
    FROM users
    WHERE ten_dang_nhap = ?
    LIMIT 1
";

$stmt_check = $conn->prepare($sql_check);

if (!$stmt_check) {
    die(
        "Lỗi prepare SQL kiểm tra tài khoản: "
        . $conn->error
    );
}

$stmt_check->bind_param(
    "s",
    $ten_dang_nhap
);

$stmt_check->execute();

$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {

    $stmt_check->close();
    $conn->close();

    die(
        "Tên đăng nhập <strong>"
        . htmlspecialchars($ten_dang_nhap)
        . "</strong> đã tồn tại."
    );
}

$stmt_check->close();


// ======================================================
// MÃ HÓA MẬT KHẨU
// ======================================================

$mat_khau_ma_hoa = password_hash(
    $mat_khau,
    PASSWORD_DEFAULT
);

if ($mat_khau_ma_hoa === false) {
    die("Lỗi: Không thể mã hóa mật khẩu.");
}


// ======================================================
// THÊM TÀI KHOẢN
// ======================================================

$sql_insert = "
    INSERT INTO users
    (
        ho_ten,
        ten_dang_nhap,
        mat_khau,
        email,
        vai_tro
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?
    )
";

$stmt_insert = $conn->prepare($sql_insert);

if (!$stmt_insert) {
    die(
        "Lỗi prepare SQL thêm tài khoản: "
        . $conn->error
    );
}


// ======================================================
// GẮN DỮ LIỆU VÀO SQL
// ======================================================

$stmt_insert->bind_param(
    "sssss",
    $ho_ten,
    $ten_dang_nhap,
    $mat_khau_ma_hoa,
    $email,
    $vai_tro
);


// ======================================================
// THỰC HIỆN INSERT
// ======================================================

if (!$stmt_insert->execute()) {

    $error_message = $stmt_insert->error;

    $stmt_insert->close();
    $conn->close();

    die(
        "Không thể tạo tài khoản.<br><br>"
        . "Chi tiết lỗi MySQL:<br>"
        . htmlspecialchars($error_message)
    );
}


// ======================================================
// LẤY ID TÀI KHOẢN VỪA TẠO
// ======================================================

$new_user_id = $conn->insert_id;


// ======================================================
// ĐÓNG KẾT NỐI
// ======================================================

$stmt_insert->close();

$conn->close();


// ======================================================
// HIỂN THỊ KẾT QUẢ
// ======================================================

?>

<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <title>Tạo tài khoản thành công</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            padding: 50px;
        }

        .box {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #198754;
        }

        .info {
            line-height: 1.8;
        }

        .btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .btn:hover {
            background: #0056b3;
        }

    </style>

</head>

<body>

<div class="box">

    <h1>Tạo tài khoản thành công!</h1>

    <div class="info">

        <p>
            <strong>ID:</strong>
            <?php echo $new_user_id; ?>
        </p>

        <p>
            <strong>Họ tên:</strong>
            <?php echo htmlspecialchars($ho_ten); ?>
        </p>

        <p>
            <strong>Tên đăng nhập:</strong>
            <?php echo htmlspecialchars($ten_dang_nhap); ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?php echo htmlspecialchars($email); ?>
        </p>

        <p>
            <strong>Vai trò:</strong>

            <?php

            if ($vai_tro === "admin") {
                echo "Admin";
            } else {
                echo "Nhân viên";
            }

            ?>

        </p>

    </div>

    <a
        href="quan_ly_tai_khoan.php"
        class="btn"
    >
        Quay lại quản lý tài khoản
    </a>

</div>

</body>

</html>