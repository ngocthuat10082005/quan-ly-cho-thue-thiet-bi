<?php
session_start();

require_once __DIR__ . "/config/database.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || !in_array($_SESSION["vai_tro"], ["admin", "nhanvien"], true)
) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
if (empty($_SESSION["csrf_qr_boi_thuong_xac_nhan"])) {
    $_SESSION["csrf_qr_boi_thuong_xac_nhan"] = bin2hex(random_bytes(32));
}

function hQuanLyQRBoiThuong($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
function tienQuanLyQRBoiThuong($value): string
{
    return number_format((float)$value, 0, ",", ".") . " d";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $token = $_POST["csrf_token"] ?? "";
        if (
            !is_string($token)
            || !hash_equals($_SESSION["csrf_qr_boi_thuong_xac_nhan"], $token)
        ) {
            throw new Exception("Phien lam viec khong hop le. Hay tai lai trang.");
        }

        $giaoDichId = filter_var($_POST["giao_dich_id"] ?? null, FILTER_VALIDATE_INT);
        $maNganHang = trim((string)($_POST["ma_giao_dich_ngan_hang"] ?? ""));
        $daKiemTra = $_POST["xac_nhan_da_kiem_tra"] ?? "";

        if (!$giaoDichId || $giaoDichId < 1) {
            throw new Exception("Ma giao dich QR khong hop le.");
        }
        if ($maNganHang === "" || mb_strlen($maNganHang, "UTF-8") > 100) {
            throw new Exception("Vui long nhap ma giao dich ngan hang hop le.");
        }
        if ($daKiemTra !== "1") {
            throw new Exception("Ban phai xac nhan da kiem tra giao dich thuc te.");
        }

        $conn->begin_transaction();

        // Khoa QR de ngan hai nguoi cung xac nhan mot giao dich.
        $stmt = $conn->prepare(
            "SELECT id, boi_thuong_id, so_tien, trang_thai
             FROM giao_dich_boi_thuong_qr
             WHERE id = ? FOR UPDATE"
        );
        $stmt->bind_param("i", $giaoDichId);
        $stmt->execute();
        $qr = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$qr) {
            throw new Exception("Khong tim thay giao dich QR boi thuong.");
        }
        if ($qr["trang_thai"] !== "cho_thanh_toan") {
            throw new Exception("Giao dich nay khong con o trang thai cho thanh toan.");
        }

        $boiThuongId = (int)$qr["boi_thuong_id"];
        $soTienQR = (float)$qr["so_tien"];

        // Kiem tra ma giao dich ngan hang khong bi dung lai o ca hai so QR.
        $stmt = $conn->prepare(
            "SELECT id FROM giao_dich_boi_thuong_qr
             WHERE ma_giao_dich_ngan_hang = ? LIMIT 1"
        );
        $stmt->bind_param("s", $maNganHang);
        $stmt->execute();
        $trungBoiThuong = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        $stmt = $conn->prepare(
            "SELECT id FROM giao_dich_thanh_toan_qr
             WHERE ma_giao_dich_ngan_hang = ? LIMIT 1"
        );
        $stmt->bind_param("s", $maNganHang);
        $stmt->execute();
        $trungHoaDon = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($trungBoiThuong || $trungHoaDon) {
            throw new Exception("Ma giao dich ngan hang da duoc su dung trong he thong.");
        }

        // Khoa ho so boi thuong va doi chieu lai so tien, trang thai.
        $stmt = $conn->prepare(
            "SELECT id, so_tien, trang_thai
             FROM boi_thuong
             WHERE id = ? FOR UPDATE"
        );
        $stmt->bind_param("i", $boiThuongId);
        $stmt->execute();
        $boiThuong = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$boiThuong) {
            throw new Exception("Khong tim thay ho so boi thuong.");
        }
        if ($boiThuong["trang_thai"] !== "chua_thu") {
            throw new Exception("Ho so boi thuong da duoc xu ly truoc do.");
        }
        if (abs((float)$boiThuong["so_tien"] - $soTienQR) > 0.009) {
            throw new Exception("So tien QR khong khop voi so tien boi thuong hien tai.");
        }
        if ($soTienQR <= 0) {
            throw new Exception("So tien giao dich khong hop le.");
        }

        $stmt = $conn->prepare(
            "UPDATE boi_thuong
             SET trang_thai = 'da_thu',
                 phuong_thuc_thu = 'chuyen_khoan',
                 ngay_thu = NOW(),
                 nhan_vien_thu = ?
             WHERE id = ? AND trang_thai = 'chua_thu'"
        );
        $stmt->bind_param("ii", $userId, $boiThuongId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            $stmt->close();
            throw new Exception("Khong cap nhat duoc ho so boi thuong.");
        }
        $stmt->close();

        $stmt = $conn->prepare(
            "UPDATE giao_dich_boi_thuong_qr
             SET trang_thai = 'da_xac_nhan',
                 ma_giao_dich_ngan_hang = ?,
                 ngay_xac_nhan = NOW(),
                 nguoi_xac_nhan = ?
             WHERE id = ? AND trang_thai = 'cho_thanh_toan'"
        );
        $stmt->bind_param("sii", $maNganHang, $userId, $giaoDichId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            $stmt->close();
            throw new Exception("Khong cap nhat duoc trang thai giao dich QR.");
        }
        $stmt->close();

        $conn->commit();
        $_SESSION["flash_qr_boi_thuong_quan_ly"] = [
            "type" => "success",
            "message" => "Da xac nhan giao dich QR va cap nhat ho so boi thuong thanh cong."
        ];

    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        error_log("Loi xac nhan QR boi thuong: " . $e->getMessage());
        $_SESSION["flash_qr_boi_thuong_quan_ly"] = [
            "type" => "error",
            "message" => $e->getMessage()
        ];
    }

    header("Location: quan_ly_thanh_toan_boi_thuong_qr.php");
    exit;
}

$thongBao = $_SESSION["flash_qr_boi_thuong_quan_ly"] ?? null;
unset($_SESSION["flash_qr_boi_thuong_quan_ly"]);

$sql = "
    SELECT
        q.id AS giao_dich_id,
        q.boi_thuong_id,
        q.ma_tham_chieu,
        q.so_tien AS so_tien_qr,
        q.noi_dung_chuyen_khoan,
        q.trang_thai AS trang_thai_qr,
        q.ma_giao_dich_ngan_hang,
        q.ngay_tao,
        q.ngay_xac_nhan,
        b.so_tien AS so_tien_boi_thuong,
        b.trang_thai AS trang_thai_boi_thuong,
        b.ly_do,
        h.ma_hop_dong,
        u.ho_ten AS ten_khach,
        kt.so_dien_thoai,
        nv.ho_ten AS ten_nguoi_xac_nhan
    FROM giao_dich_boi_thuong_qr q
    INNER JOIN boi_thuong b ON q.boi_thuong_id = b.id
    INNER JOIN tra_thiet_bi tt ON b.tra_thiet_bi_id = tt.id
    INNER JOIN hop_dong h ON tt.hop_dong_id = h.id
    INNER JOIN khach_thue kt ON h.khach_thue_id = kt.id
    INNER JOIN users u ON kt.user_id = u.id
    LEFT JOIN users nv ON q.nguoi_xac_nhan = nv.id
    ORDER BY q.id DESC
    LIMIT 100
";
$result = $conn->query($sql);
$giaoDich = [];
while ($row = $result->fetch_assoc()) {
    $giaoDich[] = $row;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản lý QR bồi thường</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:24px;font-family:Arial,sans-serif;background:#f3f6fb;color:#243047}.container{max-width:1450px;margin:auto}h1{color:#173b70}.card{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:20px;margin:18px 0;box-shadow:0 3px 12px rgba(15,23,42,.04)}.muted{color:#64748b;line-height:1.5}.table-wrap{overflow-x:auto}table{width:100%;min-width:1250px;border-collapse:collapse}th,td{padding:12px;border:1px solid #e2e8f0;text-align:left;vertical-align:top;font-size:14px}th{background:#eef2f7}input[type=text]{width:100%;padding:9px;margin:6px 0 10px;border:1px solid #cbd5e1;border-radius:6px}.btn{display:inline-block;padding:10px 14px;background:#2563eb;color:#fff;border:0;border-radius:6px;text-decoration:none;cursor:pointer}.btn-secondary{background:#64748b}.status{display:inline-block;padding:5px 8px;border-radius:5px;background:#fef3c7;color:#92400e}.done{background:#d1fae5;color:#065f46}.success,.error,.warning{padding:12px;border-radius:7px;margin:14px 0}.success{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}.warning{background:#fef3c7;color:#92400e}label{font-size:13px}.amount{white-space:nowrap;font-weight:bold}.empty{text-align:center;padding:24px;color:#64748b}
</style>
</head>
<body>
<div class="container">
    <h1>Quản lý thanh toán QR bồi thường</h1>
    <p class="muted">Chỉ xác nhận sau khi đã kiểm tra giao dịch thực tế, đúng số tiền và nội dung chuyển khoản. Trang này quản lý riêng khoản bồi thường, không cập nhật hóa đơn thuê.</p>
    <p>
        <a class="btn btn-secondary" href="quan_ly_boi_thuong.php">Quay lại quản lý bồi thường</a>
        <a class="btn btn-secondary" href="nhanvien.php">Trang nhân viên</a>
        <a class="btn btn-secondary" href="admin.php">Trang quản trị</a>
    </p>

    <?php if ($thongBao): ?>
        <div class="<?php echo ($thongBao["type"] ?? "") === "success" ? "success" : "error"; ?>">
            <?php echo hQuanLyQRBoiThuong($thongBao["message"] ?? ""); ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Danh sách yêu cầu QR bồi thường</h2>
        <?php if (!$giaoDich): ?>
            <div class="empty">Chưa có yêu cầu QR bồi thường nào.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Khách thuê / Hợp đồng</th>
                        <th>Khoản bồi thường</th>
                        <th>Mã tham chiếu</th>
                        <th>Số tiền QR</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo / xác nhận</th>
                        <th>Ghi nhận xác nhận</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($giaoDich as $gd): ?>
                        <tr>
                            <td>
                                <strong><?php echo hQuanLyQRBoiThuong($gd["ten_khach"]); ?></strong><br>
                                SĐT: <?php echo hQuanLyQRBoiThuong($gd["so_dien_thoai"]); ?><br>
                                Hợp đồng: <?php echo hQuanLyQRBoiThuong($gd["ma_hop_dong"]); ?><br>
                                <span class="muted">ID bồi thường: <?php echo (int)$gd["boi_thuong_id"]; ?></span>
                            </td>
                            <td>
                                <?php echo nl2br(hQuanLyQRBoiThuong($gd["ly_do"])); ?><br>
                                <span class="muted">Hồ sơ: <?php echo hQuanLyQRBoiThuong($gd["trang_thai_boi_thuong"]); ?></span>
                            </td>
                            <td>
                                <strong><?php echo hQuanLyQRBoiThuong($gd["ma_tham_chieu"]); ?></strong><br>
                                <span class="muted"><?php echo hQuanLyQRBoiThuong($gd["noi_dung_chuyen_khoan"]); ?></span>
                            </td>
                            <td class="amount"><?php echo tienQuanLyQRBoiThuong($gd["so_tien_qr"]); ?></td>
                            <td>
                                <?php if ($gd["trang_thai_qr"] === "da_xac_nhan"): ?>
                                    <span class="status done">Đã xác nhận</span>
                                <?php elseif ($gd["trang_thai_qr"] === "cho_thanh_toan"): ?>
                                    <span class="status">Chờ thanh toán</span>
                                <?php else: ?>
                                    <span class="status"><?php echo hQuanLyQRBoiThuong($gd["trang_thai_qr"]); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($gd["ma_giao_dich_ngan_hang"])): ?>
                                    <br><span class="muted">Mã NH: <?php echo hQuanLyQRBoiThuong($gd["ma_giao_dich_ngan_hang"]); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                Tạo: <?php echo hQuanLyQRBoiThuong($gd["ngay_tao"]); ?><br>
                                Xác nhận: <?php echo hQuanLyQRBoiThuong($gd["ngay_xac_nhan"] ?: "Chưa xác nhận"); ?>
                                <?php if (!empty($gd["ten_nguoi_xac_nhan"])): ?>
                                    <br>Người xác nhận: <?php echo hQuanLyQRBoiThuong($gd["ten_nguoi_xac_nhan"]); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($gd["trang_thai_qr"] === "cho_thanh_toan" && $gd["trang_thai_boi_thuong"] === "chua_thu" && abs((float)$gd["so_tien_qr"] - (float)$gd["so_tien_boi_thuong"]) <= 0.009): ?>
                                    <form method="POST" onsubmit="return confirm('Chỉ xác nhận nếu đã kiểm tra tiền thực tế vào tài khoản. Bạn chắc chắn tiếp tục?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo hQuanLyQRBoiThuong($_SESSION["csrf_qr_boi_thuong_xac_nhan"]); ?>">
                                        <input type="hidden" name="giao_dich_id" value="<?php echo (int)$gd["giao_dich_id"]; ?>">
                                        <label>Mã giao dịch ngân hàng thực tế</label>
                                        <input type="text" name="ma_giao_dich_ngan_hang" maxlength="100" required placeholder="Nhập mã giao dịch ngân hàng">
                                        <label><input type="checkbox" name="xac_nhan_da_kiem_tra" value="1" required> Tôi đã kiểm tra đúng số tiền và tiền đã vào tài khoản.</label><br><br>
                                        <button class="btn" type="submit">Xác nhận đã nhận tiền</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">Không thể xác nhận lại giao dịch này.</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
</body>
</html>
