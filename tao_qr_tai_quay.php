<?php
session_start();

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/cau_hinh_thanh_toan.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chỉ quản trị viên và nhân viên được tạo QR tại quầy.
if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || !in_array($_SESSION["vai_tro"], ["admin", "nhanvien"], true)
) {
    header("Location: login.php");
    exit;
}

$nguoiTaoId = (int) $_SESSION["user_id"];
$hoaDonId = filter_var(
    $_GET["hoa_don_id"] ?? $_POST["hoa_don_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$hoaDonId || $hoaDonId < 1) {
    http_response_code(400);
    exit("Mã hóa đơn không hợp lệ.");
}

if (empty($_SESSION["csrf_qr_tai_quay"])) {
    $_SESSION["csrf_qr_tai_quay"] = bin2hex(random_bytes(32));
}

function hQrQuay($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function tienQrQuay($value): string
{
    return number_format((float) $value, 0, ",", ".") . " đ";
}

$thongBao = $_SESSION["flash_qr_tai_quay"] ?? null;
unset($_SESSION["flash_qr_tai_quay"]);

// Tạo QR cho hóa đơn tại quầy. Không ghi nhận đã thanh toán ở bước này.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $token = $_POST["csrf_token"] ?? "";
        if (
            !is_string($token)
            || !hash_equals($_SESSION["csrf_qr_tai_quay"], $token)
        ) {
            throw new Exception("Phiên làm việc không hợp lệ. Hãy tải lại trang.");
        }

        if (($_POST["action"] ?? "") !== "tao_qr") {
            throw new Exception("Thao tác không hợp lệ.");
        }

        $soTaiKhoan = defined("BIDV_SO_TAI_KHOAN")
            ? trim((string) BIDV_SO_TAI_KHOAN)
            : "";
        $tenTaiKhoan = defined("BIDV_TEN_TAI_KHOAN")
            ? trim((string) BIDV_TEN_TAI_KHOAN)
            : "";
        $bankId = defined("BIDV_BANK_ID")
            ? trim((string) BIDV_BANK_ID)
            : "";

        if (
            $bankId === ""
            || !preg_match('/^\d{6,19}$/', $soTaiKhoan)
            || $tenTaiKhoan === ""
            || stripos($soTaiKhoan, "NHAP_") !== false
        ) {
            throw new Exception("Cấu hình tài khoản nhận tiền chưa hợp lệ. Hãy kiểm tra config/cau_hinh_thanh_toan.php.");
        }

        $conn->begin_transaction();

        // Khóa hóa đơn để tránh tạo QR theo số dư cũ khi có thao tác thanh toán đồng thời.
        $sqlHoaDonKhoa = "
            SELECT id, ma_hoa_don, tong_tien, thanh_toan, trang_thai
            FROM hoa_don
            WHERE id = ?
            FOR UPDATE
        ";
        $stmt = $conn->prepare($sqlHoaDonKhoa);
        $stmt->bind_param("i", $hoaDonId);
        $stmt->execute();
        $hoaDonKhoa = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$hoaDonKhoa) {
            throw new Exception("Không tìm thấy hóa đơn.");
        }

        $tongTienKhoa = (float) $hoaDonKhoa["tong_tien"];
        $daThanhToanKhoa = (float) $hoaDonKhoa["thanh_toan"];
        $conPhaiTra = max(0, $tongTienKhoa - $daThanhToanKhoa);

        if ($hoaDonKhoa["trang_thai"] === "da_thanh_toan" || $conPhaiTra <= 0) {
            throw new Exception("Hóa đơn đã thanh toán đủ, không cần tạo QR.");
        }

        $soTienQR = (int) round($conPhaiTra);
        if ($soTienQR <= 0) {
            throw new Exception("Số tiền cần thanh toán không hợp lệ.");
        }

        // Nếu đã có QR chờ cùng số tiền thì dùng lại, không tạo giao dịch trùng.
        // Nếu số tiền QR cũ khác số dư mới thì chặn tạo mới để tránh khách trả nhầm mã cũ.
        $sqlQRCho = "
            SELECT id, ma_tham_chieu, so_tien
            FROM giao_dich_thanh_toan_qr
            WHERE hoa_don_id = ?
              AND trang_thai = 'cho_thanh_toan'
            ORDER BY id DESC
            LIMIT 1
            FOR UPDATE
        ";
        $stmtQRCho = $conn->prepare($sqlQRCho);
        $stmtQRCho->bind_param("i", $hoaDonId);
        $stmtQRCho->execute();
        $qrCho = $stmtQRCho->get_result()->fetch_assoc();
        $stmtQRCho->close();

        if ($qrCho) {
            if ((int) round((float) $qrCho["so_tien"]) !== $soTienQR) {
                throw new Exception(
                    "Hóa đơn đang có một QR chờ thanh toán với số tiền "
                    . number_format((float) $qrCho["so_tien"], 0, ",", ".")
                    . " đ, khác số dư hiện tại. Hãy kiểm tra/xử lý yêu cầu QR cũ trước khi tạo mã mới."
                );
            }

            $conn->commit();
            $_SESSION["flash_qr_tai_quay"] = [
                "type" => "success",
                "message" => "Hóa đơn đã có QR đang chờ thanh toán. Hệ thống giữ nguyên mã hiện có để tránh tạo yêu cầu trùng."
            ];
        } else {
            $maThamChieu = "TTQ" . $hoaDonId . strtoupper(bin2hex(random_bytes(4)));
            $noiDung = $maThamChieu;

            $sqlTao = "
                INSERT INTO giao_dich_thanh_toan_qr
                    (hoa_don_id, ma_tham_chieu, so_tien, noi_dung_chuyen_khoan, phuong_thuc, trang_thai)
                VALUES (?, ?, ?, ?, 'qr_bidv', 'cho_thanh_toan')
            ";
            $stmtTao = $conn->prepare($sqlTao);
            $stmtTao->bind_param("isds", $hoaDonId, $maThamChieu, $soTienQR, $noiDung);
            $stmtTao->execute();
            $stmtTao->close();

            $conn->commit();
            $_SESSION["flash_qr_tai_quay"] = [
                "type" => "success",
                "message" => "Đã tạo yêu cầu QR cho hóa đơn " . $hoaDonKhoa["ma_hoa_don"] . ". Giao dịch đang chờ thanh toán; hóa đơn chưa được đánh dấu đã thu."
            ];
        }

        header("Location: tao_qr_tai_quay.php?hoa_don_id=" . $hoaDonId);
        exit;

    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Không cần xử lý thêm nếu transaction đã kết thúc.
        }

        error_log("Lỗi tạo QR tại quầy: " . $e->getMessage());
        $_SESSION["flash_qr_tai_quay"] = [
            "type" => "error",
            "message" => $e->getMessage()
        ];
        header("Location: tao_qr_tai_quay.php?hoa_don_id=" . $hoaDonId);
        exit;
    }
}

// Lấy hóa đơn và thông tin khách thuê để hiển thị.
$sqlThongTin = "
    SELECT
        hd.id,
        hd.ma_hoa_don,
        hd.ngay_lap,
        hd.tong_tien,
        hd.tien_dat_coc,
        hd.thanh_toan,
        hd.trang_thai,
        hp.ma_hop_dong,
        u.ho_ten AS ten_khach,
        kt.so_dien_thoai
    FROM hoa_don hd
    INNER JOIN hop_dong hp ON hd.hop_dong_id = hp.id
    INNER JOIN khach_thue kt ON hp.khach_thue_id = kt.id
    INNER JOIN users u ON kt.user_id = u.id
    WHERE hd.id = ?
    LIMIT 1
";
$stmt = $conn->prepare($sqlThongTin);
$stmt->bind_param("i", $hoaDonId);
$stmt->execute();
$hoaDon = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hoaDon) {
    $conn->close();
    http_response_code(404);
    exit("Không tìm thấy hóa đơn.");
}

$tongTien = (float) $hoaDon["tong_tien"];
$daThanhToan = (float) $hoaDon["thanh_toan"];
$conPhaiTra = max(0, $tongTien - $daThanhToan);

// Lấy giao dịch QR chờ mới nhất của hóa đơn.
$sqlQR = "
    SELECT id, ma_tham_chieu, so_tien, noi_dung_chuyen_khoan, trang_thai, ngay_tao
    FROM giao_dich_thanh_toan_qr
    WHERE hoa_don_id = ?
      AND trang_thai = 'cho_thanh_toan'
    ORDER BY id DESC
    LIMIT 1
";
$stmtQR = $conn->prepare($sqlQR);
$stmtQR->bind_param("i", $hoaDonId);
$stmtQR->execute();
$giaoDich = $stmtQR->get_result()->fetch_assoc();
$stmtQR->close();
$conn->close();

$qrHopLe = $giaoDich
    && (int) round((float) $giaoDich["so_tien"]) === (int) round($conPhaiTra)
    && $conPhaiTra > 0
    && $hoaDon["trang_thai"] !== "da_thanh_toan";

$qrUrl = "";
$bankId = defined("BIDV_BANK_ID") ? trim((string) BIDV_BANK_ID) : "";
$soTaiKhoan = defined("BIDV_SO_TAI_KHOAN") ? trim((string) BIDV_SO_TAI_KHOAN) : "";
$tenTaiKhoan = defined("BIDV_TEN_TAI_KHOAN") ? trim((string) BIDV_TEN_TAI_KHOAN) : "";

if ($qrHopLe && $bankId !== "" && $soTaiKhoan !== "" && $tenTaiKhoan !== "") {
    $duongDanQR = "https://img.vietqr.io/image/"
        . rawurlencode($bankId) . "-"
        . rawurlencode($soTaiKhoan) . "-compact2.svg";

    $thamSoQR = http_build_query(
        [
            "amount" => (int) $giaoDich["so_tien"],
            "addInfo" => $giaoDich["noi_dung_chuyen_khoan"],
            "accountName" => $tenTaiKhoan
        ],
        "",
        "&",
        PHP_QUERY_RFC3986
    );
    $qrUrl = $duongDanQR . "?" . $thamSoQR;
}

$daThanhToanHet = $hoaDon["trang_thai"] === "da_thanh_toan" || $conPhaiTra <= 0;
$thongBao = $thongBao ?? ($_SESSION["flash_qr_tai_quay"] ?? null);
unset($_SESSION["flash_qr_tai_quay"]);

?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tạo QR thanh toán tại quầy</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;font-family:Arial,sans-serif;background:#f3f6fb;color:#243047}.container{max-width:850px;margin:auto}.card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:22px;margin-bottom:18px;box-shadow:0 3px 12px rgba(15,23,42,.04)}h1{margin-top:0;color:#173b70}.row{display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-bottom:1px solid #eef2f7}.row:last-child{border-bottom:0}.amount{font-size:25px;font-weight:bold;color:#14532d}.muted{color:#64748b;line-height:1.6}.btn{display:inline-block;padding:11px 16px;border:0;border-radius:7px;background:#2563eb;color:#fff;text-decoration:none;cursor:pointer;font-size:14px}.btn-secondary{background:#64748b}.success,.error,.warning{padding:13px 15px;border-radius:8px;margin:14px 0;line-height:1.5}.success{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}.warning{background:#fef3c7;color:#92400e}.qr{display:block;width:min(100%,360px);height:auto;margin:18px auto}.center{text-align:center}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}code{overflow-wrap:anywhere;background:#f1f5f9;padding:4px 7px;border-radius:5px}@media(max-width:600px){body{padding:12px}.row{align-items:flex-start}.row strong{text-align:right}}
</style>
</head>
<body>
<div class="container">
    <h1>Tạo QR thanh toán tại quầy</h1>
    <p class="muted">Nhân viên tạo mã QR theo số tiền hóa đơn còn phải thanh toán. Việc tạo QR chưa có nghĩa là khách đã thanh toán.</p>

    <?php if ($thongBao): ?>
        <div class="<?php echo ($thongBao["type"] ?? "") === "success" ? "success" : "error"; ?>">
            <?php echo hQrQuay($thongBao["message"] ?? ""); ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Thông tin hóa đơn</h2>
        <div class="row"><span>Mã hóa đơn</span><strong><?php echo hQrQuay($hoaDon["ma_hoa_don"]); ?></strong></div>
        <div class="row"><span>Mã hợp đồng</span><strong><?php echo hQrQuay($hoaDon["ma_hop_dong"]); ?></strong></div>
        <div class="row"><span>Khách thuê</span><strong><?php echo hQrQuay($hoaDon["ten_khach"]); ?></strong></div>
        <div class="row"><span>Số điện thoại</span><strong><?php echo hQrQuay($hoaDon["so_dien_thoai"]); ?></strong></div>
        <div class="row"><span>Tổng tiền hóa đơn</span><strong><?php echo tienQrQuay($tongTien); ?></strong></div>
        <div class="row"><span>Đã thanh toán</span><strong><?php echo tienQrQuay($daThanhToan); ?></strong></div>
        <div class="row"><span>Tiền còn phải thanh toán</span><strong class="amount"><?php echo tienQrQuay($conPhaiTra); ?></strong></div>
    </section>

    <section class="card">
        <h2>Mã QR chuyển khoản</h2>

        <?php if ($daThanhToanHet): ?>
            <div class="success">Hóa đơn đã thanh toán đủ. Không cần tạo QR mới.</div>
        <?php elseif ($giaoDich && !$qrHopLe): ?>
            <div class="warning">
                Hóa đơn đang có QR chờ thanh toán với số tiền <?php echo tienQrQuay($giaoDich["so_tien"]); ?>,
                khác số dư hiện tại <?php echo tienQrQuay($conPhaiTra); ?>.
                Hãy kiểm tra và xử lý yêu cầu QR cũ trên trang Quản lý thanh toán QR trước khi tạo mã mới.
            </div>
        <?php elseif ($qrHopLe && $qrUrl !== ""): ?>
            <div class="center">
                <p><strong>Khách quét mã QR bên dưới để thanh toán:</strong></p>
                <img class="qr" src="<?php echo hQrQuay($qrUrl); ?>" alt="Mã QR thanh toán BIDV">
                <p><strong>Số tiền:</strong> <?php echo tienQrQuay($giaoDich["so_tien"]); ?></p>
                <p><strong>Nội dung chuyển khoản:</strong><br><code><?php echo hQrQuay($giaoDich["noi_dung_chuyen_khoan"]); ?></code></p>
                <p><strong>Trạng thái:</strong> Chờ thanh toán</p>
                <p class="muted">Mã tham chiếu: <?php echo hQrQuay($giaoDich["ma_tham_chieu"]); ?></p>
            </div>
        <?php elseif (!$giaoDich && $conPhaiTra > 0): ?>
            <p class="muted">Chưa có yêu cầu QR đang chờ cho hóa đơn này.</p>
            <form method="POST" onsubmit="return confirm('Tạo mã QR cho số tiền còn phải thanh toán của hóa đơn này?');">
                <input type="hidden" name="hoa_don_id" value="<?php echo (int) $hoaDonId; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo hQrQuay($_SESSION["csrf_qr_tai_quay"]); ?>">
                <input type="hidden" name="action" value="tao_qr">
                <button class="btn" type="submit">Tạo mã QR thanh toán</button>
            </form>
        <?php else: ?>
            <div class="error">Không thể tạo ảnh QR. Hãy kiểm tra cấu hình nhận tiền trong config/cau_hinh_thanh_toan.php.</div>
        <?php endif; ?>

        <div class="warning">
            Chỉ xác nhận thanh toán sau khi đã kiểm tra giao dịch thực tế và tiền đã vào tài khoản.
            Nhân viên không được xác nhận chỉ dựa trên ảnh chụp màn hình do khách cung cấp.
        </div>
    </section>

    <div class="actions">
        <a class="btn" href="quan_ly_thanh_toan_qr.php">Mở quản lý xác nhận QR</a>
        <a class="btn btn-secondary" href="quan_ly_hoa_don.php">Quay lại danh sách hóa đơn</a>
        <?php if (($_SESSION["vai_tro"] ?? "") === "admin"): ?>
            <a class="btn btn-secondary" href="admin.php">Trang Admin</a>
        <?php else: ?>
            <a class="btn btn-secondary" href="nhanvien.php">Trang Nhân viên</a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
