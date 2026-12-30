<?php

require_once "config/database.php";

// Chỉ cho phép gửi form bằng POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dang_ky.php");
    exit;
}

// Nhận dữ liệu
$ho_ten = trim($_POST["ho_ten"] ?? "");
$ten_dang_nhap = trim($_POST["ten_dang_nhap"] ?? "");
$mat_khau = $_POST["mat_khau"] ?? "";
$xac_nhan_mat_khau = $_POST["xac_nhan_mat_khau"] ?? "";
$email = trim($_POST["email"] ?? "");
$so_dien_thoai = trim($_POST["so_dien_thoai"] ?? "");
$cmnd_cccd = trim($_POST["cmnd_cccd"] ?? "");
$dia_chi = trim($_POST["dia_chi"] ?? "");

// Kiểm tra dữ liệu bắt buộc
if (
    $ho_ten === "" ||
    $ten_dang_nhap === "" ||
    $mat_khau === "" ||
    $xac_nhan_mat_khau === "" ||
    $email === "" ||
    $so_dien_thoai === "" ||
    $cmnd_cccd === ""
) {
    die("Vui lòng nhập đầy đủ thông tin bắt buộc.");
}

// Kiểm tra mật khẩu
if (strlen($mat_khau) < 6) {
    die("Mật khẩu phải có ít nhất 6 ký tự.");
}

// Kiểm tra xác nhận mật khẩu
if ($mat_khau !== $xac_nhan_mat_khau) {
    die("Mật khẩu xác nhận không khớp.");
}

// Kiểm tra email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Email không hợp lệ.");
}

// Kiểm tra tên đăng nhập đã tồn tại
$sql_check_username = "
    SELECT id
    FROM users
    WHERE ten_dang_nhap = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql_check_username);

if (!$stmt) {
    die("Lỗi SQL: " . $conn->error);
}

$stmt->bind_param("s", $ten_dang_nhap);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    $conn->close();

    die("Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.");
}

$stmt->close();


// Kiểm tra CCCD đã tồn tại
$sql_check_cccd = "
    SELECT id
    FROM khach_thue
    WHERE cmnd_cccd = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql_check_cccd);

if (!$stmt) {
    die("Lỗi SQL: " . $conn->error);
}

$stmt->bind_param("s", $cmnd_cccd);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    $conn->close();

    die("Số CMND/CCCD này đã được đăng ký.");
}

$stmt->close();


// Mã hóa mật khẩu
$mat_khau_ma_hoa = password_hash($mat_khau, PASSWORD_DEFAULT);


// Bắt đầu transaction
$conn->begin_transaction();

try {

    // =================================================
    // THÊM TÀI KHOẢN
    // =================================================

    $sql_user = "
        INSERT INTO users
        (
            ho_ten,
            ten_dang_nhap,
            mat_khau,
            email,
            vai_tro
        )
        VALUES (?, ?, ?, ?, 'khachthue')
    ";

    $stmt_user = $conn->prepare($sql_user);

    if (!$stmt_user) {
        throw new Exception("Không thể tạo tài khoản.");
    }

    $stmt_user->bind_param(
        "ssss",
        $ho_ten,
        $ten_dang_nhap,
        $mat_khau_ma_hoa,
        $email
    );

    if (!$stmt_user->execute()) {
        throw new Exception("Không thể thêm tài khoản.");
    }

    // Lấy ID tài khoản vừa tạo
    $user_id = $conn->insert_id;

    $stmt_user->close();


    // =================================================
    // THÊM THÔNG TIN KHÁCH THUÊ
    // =================================================

    $sql_customer = "
        INSERT INTO khach_thue
        (
            user_id,
            so_dien_thoai,
            cmnd_cccd,
            dia_chi
        )
        VALUES (?, ?, ?, ?)
    ";

    $stmt_customer = $conn->prepare($sql_customer);

    if (!$stmt_customer) {
        throw new Exception("Không thể tạo thông tin khách thuê.");
    }

    $stmt_customer->bind_param(
        "isss",
        $user_id,
        $so_dien_thoai,
        $cmnd_cccd,
        $dia_chi
    );

    if (!$stmt_customer->execute()) {
        throw new Exception("Không thể thêm thông tin khách thuê.");
    }

    $stmt_customer->close();


    // Hoàn tất transaction
    $conn->commit();

    $conn->close();

    echo "<h2>Đăng ký tài khoản thành công!</h2>";
    echo "<p>Tài khoản của bạn đã được tạo với quyền <strong>Khách thuê</strong>.</p>";
    echo "<p>Bạn có thể đăng nhập ngay bây giờ.</p>";
    echo '<p><a href="login.php">Đi tới trang đăng nhập</a></p>';

} catch (Exception $e) {

    // Nếu có lỗi thì hoàn tác
    $conn->rollback();

    $conn->close();

    die("Đăng ký thất bại: " . $e->getMessage());
}