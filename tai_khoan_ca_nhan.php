<?php
session_start();

require_once __DIR__ . "/config/database.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["vai_tro"] ?? "") !== "khachthue") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang này.");
}

$userId = (int) $_SESSION["user_id"];

function hTaiKhoanKhach($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

if (empty($_SESSION["csrf_tai_khoan_ca_nhan"])) {
    $_SESSION["csrf_tai_khoan_ca_nhan"] = bin2hex(random_bytes(32));
}

$thongBao = "";
$loaiThongBao = "";
$khach = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $token = $_POST["csrf_token"] ?? "";
        if (!is_string($token) || !hash_equals($_SESSION["csrf_tai_khoan_ca_nhan"], $token)) {
            throw new Exception("Phiên làm việc không hợp lệ. Vui lòng tải lại trang.");
        }

        $hoTen = trim((string) ($_POST["ho_ten"] ?? ""));
        $email = trim((string) ($_POST["email"] ?? ""));
        $soDienThoai = trim((string) ($_POST["so_dien_thoai"] ?? ""));
        $cmndCccd = trim((string) ($_POST["cmnd_cccd"] ?? ""));
        $diaChi = trim((string) ($_POST["dia_chi"] ?? ""));

        if ($hoTen === "" || mb_strlen($hoTen, "UTF-8") > 150) {
            throw new Exception("Họ tên không được để trống và không vượt quá 150 ký tự.");
        }
        if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Vui lòng nhập địa chỉ email hợp lệ.");
        }
        if (mb_strlen($email, "UTF-8") > 190) {
            throw new Exception("Email quá dài.");
        }
        if (mb_strlen($soDienThoai, "UTF-8") > 30 || mb_strlen($cmndCccd, "UTF-8") > 30 || mb_strlen($diaChi, "UTF-8") > 500) {
            throw new Exception("Số điện thoại, CCCD hoặc địa chỉ vượt quá độ dài cho phép.");
        }

        $conn->begin_transaction();

        // Chỉ cập nhật tài khoản khớp với user_id trong session.
        $stmt = $conn->prepare("UPDATE users SET ho_ten = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $hoTen, $email, $userId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("UPDATE khach_thue SET so_dien_thoai = ?, cmnd_cccd = ?, dia_chi = ? WHERE user_id = ?");
        $stmt->bind_param("sssi", $soDienThoai, $cmndCccd, $diaChi, $userId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // Nếu không đổi dữ liệu thì affected_rows có thể bằng 0; kiểm tra bản ghi có tồn tại.
        $stmt = $conn->prepare("SELECT id FROM khach_thue WHERE user_id = ? LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $coHoSo = $stmt->get_result()->num_rows === 1;
        $stmt->close();

        if (!$coHoSo) {
            throw new Exception("Không tìm thấy hồ sơ khách thuê liên kết với tài khoản này.");
        }

        $conn->commit();
        $_SESSION["ho_ten"] = $hoTen;
        $_SESSION["csrf_tai_khoan_ca_nhan"] = bin2hex(random_bytes(32));
        $thongBao = "Cập nhật thông tin tài khoản thành công.";
        $loaiThongBao = "success";
    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        error_log("Lỗi cập nhật tài khoản khách thuê: " . $e->getMessage());
        $thongBao = $e instanceof mysqli_sql_exception && (int) $e->getCode() === 1062
            ? "Email này đã được tài khoản khác sử dụng. Vui lòng dùng email khác."
            : $e->getMessage();
        $loaiThongBao = "error";
    }
}

try {
    $sql = "
        SELECT
            u.id AS user_id,
            u.ho_ten,
            u.email,
            kt.so_dien_thoai,
            kt.cmnd_cccd,
            kt.dia_chi
        FROM users u
        INNER JOIN khach_thue kt ON kt.user_id = u.id
        WHERE u.id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $khach = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$khach) {
        throw new Exception("Tài khoản chưa có hồ sơ khách thuê. Vui lòng liên hệ cửa hàng để kiểm tra.");
    }
} catch (Throwable $e) {
    error_log("Lỗi tải tài khoản khách thuê: " . $e->getMessage());
    if ($thongBao === "") {
        $thongBao = $e->getMessage();
        $loaiThongBao = "error";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tài khoản cá nhân</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px;font-family:Arial,sans-serif;background:#f4f7f5;color:#26332c}
        .container{max-width:850px;margin:0 auto}.topbar{background:#087b49;color:#fff;padding:22px 26px;border-radius:12px;margin-bottom:20px}
        .topbar h1{margin:0 0 7px;font-size:25px}.topbar p{margin:0;color:#e3f5ea}.card{background:#fff;padding:24px;border-radius:12px;border:1px solid #e3eae5;box-shadow:0 3px 12px rgba(0,0,0,.04)}
        .actions{margin:18px 0}.btn{display:inline-block;padding:10px 15px;background:#087b49;color:#fff;text-decoration:none;border-radius:7px;border:0;font-weight:600;cursor:pointer}.btn-secondary{background:#64748b}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.field{display:flex;flex-direction:column;gap:7px}.field.full{grid-column:1/-1}label{font-weight:600;font-size:14px}
        input,textarea{width:100%;padding:11px 12px;border:1px solid #cbd5d0;border-radius:7px;font:inherit;background:#fff}textarea{min-height:90px;resize:vertical}.hint{font-size:13px;color:#68766e;line-height:1.5}
        .notice{padding:12px 14px;border-radius:7px;margin-bottom:16px}.success{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}
        .form-actions{margin-top:20px;display:flex;gap:10px;flex-wrap:wrap}.security-note{margin-top:18px;padding:13px;background:#f1f7f2;border-radius:8px;color:#45604e;line-height:1.6;font-size:13px}
        @media(max-width:650px){body{padding:14px}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.card{padding:17px}}
    </style>
</head>
<body>
<main class="container">
    <header class="topbar">
        <h1>Tài khoản cá nhân</h1>
        <p>Xem và cập nhật thông tin liên hệ của tài khoản khách thuê.</p>
    </header>
    <div class="actions"><a class="btn btn-secondary" href="khachthue.php">← Quay lại trang chủ</a></div>
    <section class="card">
        <h2>Thông tin cá nhân</h2>
        <?php if ($thongBao !== ""): ?>
            <div class="notice <?php echo $loaiThongBao === "success" ? "success" : "error"; ?>"><?php echo hTaiKhoanKhach($thongBao); ?></div>
        <?php endif; ?>

        <?php if ($khach): ?>
            <form method="POST" action="tai_khoan_ca_nhan.php">
                <input type="hidden" name="csrf_token" value="<?php echo hTaiKhoanKhach($_SESSION["csrf_tai_khoan_ca_nhan"]); ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="ho_ten">Họ và tên</label>
                        <input id="ho_ten" name="ho_ten" type="text" maxlength="150" required value="<?php echo hTaiKhoanKhach($khach["ho_ten"]); ?>">
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" maxlength="190" required value="<?php echo hTaiKhoanKhach($khach["email"]); ?>">
                    </div>
                    <div class="field">
                        <label for="so_dien_thoai">Số điện thoại</label>
                        <input id="so_dien_thoai" name="so_dien_thoai" type="tel" maxlength="30" value="<?php echo hTaiKhoanKhach($khach["so_dien_thoai"]); ?>">
                    </div>
                    <div class="field">
                        <label for="cmnd_cccd">CMND/CCCD</label>
                        <input id="cmnd_cccd" name="cmnd_cccd" type="text" maxlength="30" value="<?php echo hTaiKhoanKhach($khach["cmnd_cccd"]); ?>">
                    </div>
                    <div class="field full">
                        <label for="dia_chi">Địa chỉ</label>
                        <textarea id="dia_chi" name="dia_chi" maxlength="500"><?php echo hTaiKhoanKhach($khach["dia_chi"]); ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn">Lưu thay đổi</button>
                    <a href="khachthue.php" class="btn btn-secondary">Hủy</a>
                </div>
            </form>
            <div class="security-note">
                Vì an toàn, trang này chỉ cập nhật thông tin hồ sơ của tài khoản đang đăng nhập. Mật khẩu không được hiển thị hoặc thay đổi tại đây.
            </div>
        <?php else: ?>
            <p class="hint">Không thể hiển thị biểu mẫu khi chưa tải được hồ sơ khách thuê.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
