<?php
session_start();

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/cau_hinh_thanh_toan.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chi quan tri vien va nhan vien duoc tao QR boi thuong.
if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || !in_array($_SESSION["vai_tro"], ["admin", "nhanvien"], true)
) {
    header("Location: login.php");
    exit;
}

$boiThuongId = filter_var(
    $_GET["boi_thuong_id"] ?? $_POST["boi_thuong_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$boiThuongId || $boiThuongId < 1) {
    http_response_code(400);
    exit("Ma khoan boi thuong khong hop le.");
}

if (empty($_SESSION["csrf_qr_boi_thuong"])) {
    $_SESSION["csrf_qr_boi_thuong"] = bin2hex(random_bytes(32));
}

function hQrBoiThuong($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tienQrBoiThuong($value): string
{
    return number_format((float)$value, 0, ",", ".") . " d";
}

// Tao yeu cau QR, khong danh dau da thu tien tai buoc nay.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $token = $_POST["csrf_token"] ?? "";
        if (
            !is_string($token)
            || !hash_equals($_SESSION["csrf_qr_boi_thuong"], $token)
        ) {
            throw new Exception("Phien lam viec khong hop le. Hay tai lai trang.");
        }

        if (($_POST["action"] ?? "") !== "tao_qr") {
            throw new Exception("Thao tac khong hop le.");
        }

        $bankId = defined("BIDV_BANK_ID") ? trim((string)BIDV_BANK_ID) : "";
        $soTaiKhoan = defined("BIDV_SO_TAI_KHOAN") ? trim((string)BIDV_SO_TAI_KHOAN) : "";
        $tenTaiKhoan = defined("BIDV_TEN_TAI_KHOAN") ? trim((string)BIDV_TEN_TAI_KHOAN) : "";

        if (
            $bankId === ""
            || !preg_match('/^\d{6,19}$/', $soTaiKhoan)
            || $tenTaiKhoan === ""
            || stripos($soTaiKhoan, "NHAP_") !== false
        ) {
            throw new Exception("Cau hinh tai khoan nhan tien chua hop le. Hay kiem tra config/cau_hinh_thanh_toan.php.");
        }

        $conn->begin_transaction();

        // Khoa khoan boi thuong de tranh tao QR neu da duoc thu/khau tru.
        $sqlBoiThuong = "
            SELECT id, so_tien, trang_thai
            FROM boi_thuong
            WHERE id = ?
            FOR UPDATE
        ";
        $stmt = $conn->prepare($sqlBoiThuong);
        $stmt->bind_param("i", $boiThuongId);
        $stmt->execute();
        $boiThuong = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$boiThuong) {
            throw new Exception("Khong tim thay khoan boi thuong.");
        }
        if ($boiThuong["trang_thai"] !== "chua_thu") {
            throw new Exception("Khoan boi thuong da duoc xu ly, khong the tao QR.");
        }

        $soTien = (float)$boiThuong["so_tien"];
        if ($soTien <= 0) {
            throw new Exception("So tien boi thuong phai lon hon 0.");
        }

        // Neu QR dang cho ton tai va so tien khop thi dung lai ma cu.
        $sqlQRCho = "
            SELECT id, so_tien
            FROM giao_dich_boi_thuong_qr
            WHERE boi_thuong_id = ?
              AND trang_thai = 'cho_thanh_toan'
            ORDER BY id DESC
            LIMIT 1
            FOR UPDATE
        ";
        $stmtQR = $conn->prepare($sqlQRCho);
        $stmtQR->bind_param("i", $boiThuongId);
        $stmtQR->execute();
        $qrCho = $stmtQR->get_result()->fetch_assoc();
        $stmtQR->close();

        if ($qrCho) {
            if (abs((float)$qrCho["so_tien"] - $soTien) > 0.009) {
                throw new Exception("Khoan boi thuong dang co QR cho voi so tien khac. Hay xu ly yeu cau QR cu truoc khi tao ma moi.");
            }
            $conn->commit();
            $_SESSION["flash_qr_boi_thuong"] = [
                "type" => "success",
                "message" => "Khoan boi thuong da co QR dang cho thanh toan. He thong giu ma hien co de tranh tao giao dich trung."
            ];
        } else {
            $maThamChieu = "BTQ" . $boiThuongId . strtoupper(bin2hex(random_bytes(4)));
            $noiDung = $maThamChieu;

            $sqlTao = "
                INSERT INTO giao_dich_boi_thuong_qr
                    (boi_thuong_id, ma_tham_chieu, so_tien, noi_dung_chuyen_khoan, phuong_thuc, trang_thai)
                VALUES (?, ?, ?, ?, 'qr_bidv', 'cho_thanh_toan')
            ";
            $stmtTao = $conn->prepare($sqlTao);
            $stmtTao->bind_param("isds", $boiThuongId, $maThamChieu, $soTien, $noiDung);
            $stmtTao->execute();
            $stmtTao->close();

            $conn->commit();
            $_SESSION["flash_qr_boi_thuong"] = [
                "type" => "success",
                "message" => "Da tao yeu cau QR cho khoan boi thuong. Giao dich dang cho thanh toan; ho so boi thuong chua duoc danh dau da thu."
            ];
        }

        header("Location: tao_qr_boi_thuong.php?boi_thuong_id=" . $boiThuongId);
        exit;

    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        error_log("Loi tao QR boi thuong: " . $e->getMessage());
        $_SESSION["flash_qr_boi_thuong"] = [
            "type" => "error",
            "message" => $e->getMessage()
        ];
        header("Location: tao_qr_boi_thuong.php?boi_thuong_id=" . $boiThuongId);
        exit;
    }
}

// Lay thong tin khoan boi thuong, khach va hop dong.
$sqlThongTin = "
    SELECT
        b.id,
        b.ly_do,
        b.so_tien,
        b.trang_thai,
        b.ghi_chu,
        h.ma_hop_dong,
        u.ho_ten AS ten_khach,
        kt.so_dien_thoai,
        tb.ten_thiet_bi,
        tb.ma_thiet_bi
    FROM boi_thuong b
    INNER JOIN tra_thiet_bi tt ON b.tra_thiet_bi_id = tt.id
    INNER JOIN hop_dong h ON tt.hop_dong_id = h.id
    INNER JOIN khach_thue kt ON h.khach_thue_id = kt.id
    INNER JOIN users u ON kt.user_id = u.id
    INNER JOIN thiet_bi tb ON tt.thiet_bi_id = tb.id
    WHERE b.id = ?
    LIMIT 1
";
$stmt = $conn->prepare($sqlThongTin);
$stmt->bind_param("i", $boiThuongId);
$stmt->execute();
$boiThuong = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$boiThuong) {
    $conn->close();
    http_response_code(404);
    exit("Khong tim thay khoan boi thuong.");
}

// Lay yeu cau QR dang cho moi nhat.
$sqlQR = "
    SELECT id, ma_tham_chieu, so_tien, noi_dung_chuyen_khoan, trang_thai, ngay_tao
    FROM giao_dich_boi_thuong_qr
    WHERE boi_thuong_id = ?
      AND trang_thai = 'cho_thanh_toan'
    ORDER BY id DESC
    LIMIT 1
";
$stmtQR = $conn->prepare($sqlQR);
$stmtQR->bind_param("i", $boiThuongId);
$stmtQR->execute();
$giaoDich = $stmtQR->get_result()->fetch_assoc();
$stmtQR->close();
$conn->close();

$soTien = (float)$boiThuong["so_tien"];
$qrHopLe = $giaoDich
    && abs((float)$giaoDich["so_tien"] - $soTien) <= 0.009
    && $boiThuong["trang_thai"] === "chua_thu";

$bankId = defined("BIDV_BANK_ID") ? trim((string)BIDV_BANK_ID) : "";
$soTaiKhoan = defined("BIDV_SO_TAI_KHOAN") ? trim((string)BIDV_SO_TAI_KHOAN) : "";
$tenTaiKhoan = defined("BIDV_TEN_TAI_KHOAN") ? trim((string)BIDV_TEN_TAI_KHOAN) : "";
$qrUrl = "";

if ($qrHopLe && $bankId !== "" && $soTaiKhoan !== "" && $tenTaiKhoan !== "") {
    $duongDanQR = "https://img.vietqr.io/image/"
        . rawurlencode($bankId) . "-"
        . rawurlencode($soTaiKhoan) . "-compact2.svg";
    $thamSoQR = http_build_query(
        [
            "amount" => (int)round((float)$giaoDich["so_tien"]),
            "addInfo" => $giaoDich["noi_dung_chuyen_khoan"],
            "accountName" => $tenTaiKhoan
        ],
        "",
        "&",
        PHP_QUERY_RFC3986
    );
    $qrUrl = $duongDanQR . "?" . $thamSoQR;
}

$thongBao = $_SESSION["flash_qr_boi_thuong"] ?? null;
unset($_SESSION["flash_qr_boi_thuong"]);

$daXuLy = $boiThuong["trang_thai"] !== "chua_thu";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>QR bồi thường</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;font-family:Arial,sans-serif;background:#f3f6fb;color:#243047}.container{max-width:850px;margin:auto}.card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:22px;margin-bottom:18px;box-shadow:0 3px 12px rgba(15,23,42,.04)}h1{margin-top:0;color:#173b70}.row{display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-bottom:1px solid #eef2f7}.row:last-child{border-bottom:0}.amount{font-size:25px;font-weight:bold;color:#14532d}.muted{color:#64748b;line-height:1.6}.btn{display:inline-block;padding:11px 16px;border:0;border-radius:7px;background:#2563eb;color:#fff;text-decoration:none;cursor:pointer;font-size:14px}.btn-secondary{background:#64748b}.success,.error,.warning{padding:13px 15px;border-radius:8px;margin:14px 0;line-height:1.5}.success{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}.warning{background:#fef3c7;color:#92400e}.qr{display:block;width:min(100%,360px);height:auto;margin:18px auto}.center{text-align:center}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}code{overflow-wrap:anywhere;background:#f1f5f9;padding:4px 7px;border-radius:5px}@media(max-width:600px){body{padding:12px}.row{align-items:flex-start}.row strong{text-align:right}}
</style>
</head>
<body>
<div class="container">
    <h1>Tạo QR thanh toán bồi thường</h1>
    <p class="muted">Mã QR này chỉ dùng để thu khoản bồi thường. Tạo hoặc quét QR chưa có nghĩa là khoản bồi thường đã được thanh toán.</p>

    <?php if ($thongBao): ?>
        <div class="<?php echo ($thongBao["type"] ?? "") === "success" ? "success" : "error"; ?>">
            <?php echo hQrBoiThuong($thongBao["message"] ?? ""); ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Thông tin khoản bồi thường</h2>
        <div class="row"><span>ID bồi thường</span><strong><?php echo (int)$boiThuong["id"]; ?></strong></div>
        <div class="row"><span>Khách thuê</span><strong><?php echo hQrBoiThuong($boiThuong["ten_khach"]); ?></strong></div>
        <div class="row"><span>Số điện thoại</span><strong><?php echo hQrBoiThuong($boiThuong["so_dien_thoai"]); ?></strong></div>
        <div class="row"><span>Hợp đồng</span><strong><?php echo hQrBoiThuong($boiThuong["ma_hop_dong"]); ?></strong></div>
        <div class="row"><span>Thiết bị</span><strong><?php echo hQrBoiThuong($boiThuong["ten_thiet_bi"] . " (" . $boiThuong["ma_thiet_bi"] . ")"); ?></strong></div>
        <div class="row"><span>Lý do</span><strong><?php echo nl2br(hQrBoiThuong($boiThuong["ly_do"])); ?></strong></div>
        <div class="row"><span>Trạng thái hồ sơ</span><strong><?php echo $daXuLy ? "Đã xử lý" : "Chưa thu"; ?></strong></div>
        <div class="row"><span>Số tiền cần bồi thường</span><strong class="amount"><?php echo tienQrBoiThuong($soTien); ?></strong></div>
    </section>

    <section class="card">
        <h2>Mã QR chuyển khoản</h2>
        <?php if ($daXuLy): ?>
            <div class="success">Khoản bồi thường đã được xử lý. Không thể tạo QR mới.</div>
        <?php elseif ($qrHopLe && $qrUrl !== ""): ?>
            <div class="center">
                <p><strong>Khách quét mã QR bên dưới để thanh toán:</strong></p>
                <img class="qr" src="<?php echo hQrBoiThuong($qrUrl); ?>" alt="Mã QR thanh toán bồi thường BIDV">
                <p><strong>Số tiền:</strong> <?php echo tienQrBoiThuong($giaoDich["so_tien"]); ?></p>
                <p><strong>Nội dung chuyển khoản:</strong><br><code><?php echo hQrBoiThuong($giaoDich["noi_dung_chuyen_khoan"]); ?></code></p>
                <p><strong>Trạng thái yêu cầu:</strong> Chờ thanh toán</p>
                <p class="muted">Mã tham chiếu: <?php echo hQrBoiThuong($giaoDich["ma_tham_chieu"]); ?></p>
            </div>
        <?php elseif ($giaoDich && !$qrHopLe): ?>
            <div class="warning">Có yêu cầu QR cũ không khớp số tiền hiện tại. Hãy kiểm tra và xử lý yêu cầu cũ trước khi tạo mã khác.</div>
        <?php else: ?>
            <p class="muted">Chưa có yêu cầu QR đang chờ cho khoản bồi thường này.</p>
            <?php if (!$daXuLy && $soTien > 0): ?>
                <form method="POST" onsubmit="return confirm('Tạo QR cho khoản bồi thường này? Hồ sơ vẫn giữ trạng thái chưa thu cho đến khi nhân viên xác nhận.');">
                    <input type="hidden" name="boi_thuong_id" value="<?php echo (int)$boiThuongId; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo hQrBoiThuong($_SESSION["csrf_qr_boi_thuong"]); ?>">
                    <input type="hidden" name="action" value="tao_qr">
                    <button type="submit" class="btn">Tạo mã QR bồi thường</button>
                </form>
            <?php else: ?>
                <div class="warning">Số tiền bồi thường bằng 0 hoặc hồ sơ đã được xử lý.</div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="warning">Chỉ xác nhận sau khi kiểm tra giao dịch thực tế và tiền đã vào tài khoản. Không xác nhận chỉ dựa trên ảnh chụp màn hình do khách cung cấp.</div>
    </section>

    <div class="actions">
        <a class="btn" href="quan_ly_thanh_toan_boi_thuong_qr.php">Mở trang xác nhận QR bồi thường</a>
        <a class="btn btn-secondary" href="quan_ly_boi_thuong.php">Quay lại quản lý bồi thường</a>
    </div>
</div>
</body>
</html>
