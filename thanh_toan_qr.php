
<?php
session_start();

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/cau_hinh_thanh_toan.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chỉ khách thuê đã đăng nhập mới được thanh toán hóa đơn.
if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || $_SESSION["vai_tro"] !== "khachthue"
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_thanh_toan_qr"])) {
    $_SESSION["csrf_thanh_toan_qr"] =
        bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

$hoaDonId = filter_var(
    $_GET["hoa_don_id"] ?? $_POST["hoa_don_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$hoaDonId || $hoaDonId <= 0) {
    http_response_code(400);
    exit("Mã hóa đơn không hợp lệ.");
}

// =====================================================
// 1. KIỂM TRA HÓA ĐƠN THUỘC KHÁCH ĐANG ĐĂNG NHẬP
// =====================================================

$sqlHoaDon = "
    SELECT
        hd.id,
        hd.ma_hoa_don,
        hd.hop_dong_id,
        hd.tong_tien,
        hd.thanh_toan,
        hd.trang_thai
    FROM hoa_don AS hd

    INNER JOIN hop_dong AS hp
        ON hd.hop_dong_id = hp.id

    INNER JOIN khach_thue AS kt
        ON hp.khach_thue_id = kt.id

    WHERE hd.id = ?
      AND kt.user_id = ?

    LIMIT 1
";

$stmtHoaDon = $conn->prepare($sqlHoaDon);
$stmtHoaDon->bind_param("ii", $hoaDonId, $userId);
$stmtHoaDon->execute();

$hoaDon = $stmtHoaDon->get_result()->fetch_assoc();
$stmtHoaDon->close();

if (!$hoaDon) {
    http_response_code(404);
    $conn->close();
    exit("Không tìm thấy hóa đơn thuộc tài khoản của bạn.");
}

// Số tiền còn phải trả, không tính tiền đặt cọc riêng.
$tongTienHoaDon = (float) $hoaDon["tong_tien"];
$daThanhToan = (float) $hoaDon["thanh_toan"];

$soTienConLai = max(
    0,
    $tongTienHoaDon - $daThanhToan
);

$thongBao = $_SESSION["flash_thanh_toan_qr"] ?? null;
unset($_SESSION["flash_thanh_toan_qr"]);

// =====================================================
// 2. XỬ LÝ YÊU CẦU TẠO QR
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {
        $token = $_POST["csrf_token"] ?? "";

        if (
            !is_string($token)
            || !hash_equals(
                $_SESSION["csrf_thanh_toan_qr"],
                $token
            )
        ) {
            throw new Exception(
                "Phiên làm việc không hợp lệ. Hãy tải lại trang."
            );
        }

        if (($_POST["action"] ?? "") !== "tao_qr") {
            throw new Exception("Thao tác không hợp lệ.");
        }

        // Kiểm tra cấu hình BIDV đã được điền đầy đủ.
        if (
            !defined("BIDV_BANK_ID")
            || !defined("BIDV_SO_TAI_KHOAN")
            || !defined("BIDV_TEN_TAI_KHOAN")
            || !preg_match(
                '/^\d{6,19}$/',
                (string) BIDV_SO_TAI_KHOAN
            )
            || trim((string) BIDV_TEN_TAI_KHOAN) === ""
            || str_contains(
                (string) BIDV_SO_TAI_KHOAN,
                "NHAP_SO_TAI_KHOAN"
            )
        ) {
            throw new Exception(
                "Cấu hình tài khoản nhận tiền chưa hợp lệ."
            );
        }

        $conn->begin_transaction();

        // Đọc lại và khóa hóa đơn để tính số tiền mới nhất.
        $sqlKhoaHoaDon = "
            SELECT
                hd.tong_tien,
                hd.thanh_toan,
                hd.trang_thai
            FROM hoa_don AS hd

            INNER JOIN hop_dong AS hp
                ON hd.hop_dong_id = hp.id

            INNER JOIN khach_thue AS kt
                ON hp.khach_thue_id = kt.id

            WHERE hd.id = ?
              AND kt.user_id = ?

            FOR UPDATE
        ";

        $stmtKhoa = $conn->prepare($sqlKhoaHoaDon);
        $stmtKhoa->bind_param("ii", $hoaDonId, $userId);
        $stmtKhoa->execute();

        $hoaDonMoi = $stmtKhoa->get_result()->fetch_assoc();
        $stmtKhoa->close();

        if (!$hoaDonMoi) {
            throw new Exception("Không tìm thấy hóa đơn.");
        }

        $soTienConLaiMoi = max(
            0,
            (float) $hoaDonMoi["tong_tien"]
            - (float) $hoaDonMoi["thanh_toan"]
        );

        if (
            $hoaDonMoi["trang_thai"] === "da_thanh_toan"
            || $soTienConLaiMoi <= 0
        ) {
            throw new Exception(
                "Hóa đơn không còn số tiền cần thanh toán."
            );
        }

        // QR chỉ mang số tiền phải trả bằng VND.
        $soTienQR = (int) round($soTienConLaiMoi);

        if ($soTienQR <= 0) {
            throw new Exception("Số tiền QR không hợp lệ.");
        }

        // Mã tham chiếu dùng làm nội dung chuyển khoản.
        $maThamChieu = "TT"
            . $hoaDonId
            . strtoupper(bin2hex(random_bytes(3)));

        $noiDung = $maThamChieu;

        // Hủy hiệu lực các QR cũ chưa được xác nhận
        // của hóa đơn này trước khi tạo QR mới.
        $sqlHetHan = "
            UPDATE giao_dich_thanh_toan_qr
            SET trang_thai = 'het_han'
            WHERE hoa_don_id = ?
              AND trang_thai = 'cho_thanh_toan'
        ";

        $stmtHetHan = $conn->prepare($sqlHetHan);
        $stmtHetHan->bind_param("i", $hoaDonId);
        $stmtHetHan->execute();
        $stmtHetHan->close();

        // Chỉ tạo giao dịch chờ thanh toán.
        // Chưa cập nhật hóa đơn thành đã thanh toán.
        $sqlTaoGiaoDich = "
            INSERT INTO giao_dich_thanh_toan_qr
            (
                hoa_don_id,
                ma_tham_chieu,
                so_tien,
                noi_dung_chuyen_khoan,
                phuong_thuc,
                trang_thai
            )
            VALUES (?, ?, ?, ?, 'qr_bidv', 'cho_thanh_toan')
        ";

        $stmtTao = $conn->prepare($sqlTaoGiaoDich);

        $stmtTao->bind_param(
            "isds",
            $hoaDonId,
            $maThamChieu,
            $soTienQR,
            $noiDung
        );

        $stmtTao->execute();
        $stmtTao->close();

        $conn->commit();

        $_SESSION["flash_thanh_toan_qr"] = [
            "type" => "success",
            "message" =>
                "Đã tạo mã QR cho hóa đơn "
                . $hoaDon["ma_hoa_don"]
                . ". Giao dịch đang chờ thanh toán."
        ];

        header(
            "Location: thanh_toan_qr.php?hoa_don_id="
            . $hoaDonId
        );
        exit;

    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Không cần làm gì nếu transaction đã kết thúc.
        }

        $_SESSION["flash_thanh_toan_qr"] = [
            "type" => "error",
            "message" => $e->getMessage()
        ];

        header(
            "Location: thanh_toan_qr.php?hoa_don_id="
            . $hoaDonId
        );
        exit;
    }
}

// =====================================================
// 3. LẤY QR ĐANG CHỜ THANH TOÁN
// =====================================================

$sqlGiaoDich = "
    SELECT
        id,
        ma_tham_chieu,
        so_tien,
        noi_dung_chuyen_khoan,
        trang_thai
    FROM giao_dich_thanh_toan_qr
    WHERE hoa_don_id = ?
      AND trang_thai = 'cho_thanh_toan'
    ORDER BY id DESC
    LIMIT 1
";

$stmtGiaoDich = $conn->prepare($sqlGiaoDich);
$stmtGiaoDich->bind_param("i", $hoaDonId);
$stmtGiaoDich->execute();

$giaoDich = $stmtGiaoDich->get_result()->fetch_assoc();
$stmtGiaoDich->close();

$conn->close();

// Chỉ hiển thị QR nếu số tiền của giao dịch vẫn bằng
// số tiền còn phải thanh toán trên hóa đơn.
$coQRHopLe = (
    $giaoDich
    && (int) $giaoDich["so_tien"] === (int) round($soTienConLai)
    && $hoaDon["trang_thai"] !== "da_thanh_toan"
    && $soTienConLai > 0
);

$qrUrl = "";

if ($coQRHopLe) {
    $duongDanQR = "https://img.vietqr.io/image/"
        . rawurlencode(BIDV_BANK_ID)
        . "-"
        . rawurlencode(BIDV_SO_TAI_KHOAN)
        . "-compact2.svg";

    $thamSoQR = http_build_query(
        [
            "amount" => (int) $giaoDich["so_tien"],
            "addInfo" => $giaoDich["noi_dung_chuyen_khoan"],
            "accountName" => BIDV_TEN_TAI_KHOAN
        ],
        "",
        "&",
        PHP_QUERY_RFC3986
    );

    $qrUrl = $duongDanQR . "?" . $thamSoQR;
}

$daThanhToanHet = (
    $hoaDon["trang_thai"] === "da_thanh_toan"
    || $soTienConLai <= 0
);

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Thanh toán QR BIDV</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #243047;
            margin: 0;
            padding: 24px;
        }

        .container {
            max-width: 760px;
            margin: auto;
        }

        .box {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            margin-top: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .line {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .amount {
            color: #14532d;
            font-size: 24px;
            font-weight: bold;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: 0;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-back {
            background: #64748b;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 6px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
        }

        .muted {
            color: #667085;
            line-height: 1.6;
        }

        .qr {
            display: block;
            width: min(100%, 360px);
            height: auto;
            margin: 20px auto;
        }

        .center {
            text-align: center;
        }

        code {
            overflow-wrap: anywhere;
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Thanh toán bằng QR BIDV</h1>

    <p class="muted">
        Mã QR được tạo theo số tiền còn phải trả trên hóa đơn.
    </p>

    <p>
        <a class="btn btn-back" href="khachthue.php">
            Quay về trang khách thuê
        </a>
    </p>

    <?php if ($thongBao): ?>
        <div class="<?php
            echo $thongBao["type"] === "success"
                ? "success"
                : "error";
        ?>">
            <?php echo h($thongBao["message"]); ?>
        </div>
    <?php endif; ?>

    <div class="box">

        <h2>Thông tin hóa đơn</h2>

        <div class="line">
            <span>Mã hóa đơn</span>
            <strong><?php echo h($hoaDon["ma_hoa_don"]); ?></strong>
        </div>

        <div class="line">
            <span>Tổng tiền hóa đơn</span>
            <strong>
                <?php
                echo number_format(
                    (float) $hoaDon["tong_tien"],
                    0,
                    ",",
                    "."
                );
                ?> đ
            </strong>
        </div>

        <div class="line">
            <span>Đã thanh toán</span>
            <strong>
                <?php
                echo number_format(
                    $daThanhToan,
                    0,
                    ",",
                    "."
                );
                ?> đ
            </strong>
        </div>

        <div class="line">
            <span>Còn phải thanh toán</span>
            <span class="amount">
                <?php
                echo number_format(
                    $soTienConLai,
                    0,
                    ",",
                    "."
                );
                ?> đ
            </span>
        </div>

        <?php if ($daThanhToanHet): ?>

            <p class="success">
                Hóa đơn không còn số tiền cần thanh toán.
            </p>

        <?php elseif ($coQRHopLe): ?>

            <div class="center">
                <h2>Quét mã QR để chuyển khoản</h2>

                <img
                    class="qr"
                    src="<?php echo h($qrUrl); ?>"
                    alt="Mã QR thanh toán BIDV"
                >

                <p>
                    <strong>Số tiền:</strong>
                    <?php
                    echo number_format(
                        (float) $giaoDich["so_tien"],
                        0,
                        ",",
                        "."
                    );
                    ?> đ
                </p>

                <p>
                    <strong>Nội dung chuyển khoản:</strong><br>
                    <code><?php
                        echo h(
                            $giaoDich["noi_dung_chuyen_khoan"]
                        );
                    ?></code>
                </p>

                <p>
                    <strong>Trạng thái yêu cầu:</strong>
                    Chờ thanh toán
                </p>
            </div>

        <?php else: ?>

            <p class="muted">
                Chưa có mã QR đang hiệu lực cho số tiền còn phải trả.
                Nhấn nút bên dưới để tạo mã mới.
            </p>

        <?php endif; ?>

        <?php if (!$daThanhToanHet): ?>

            <form method="POST">
                <input
                    type="hidden"
                    name="hoa_don_id"
                    value="<?php echo (int) $hoaDonId; ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                        echo h($_SESSION["csrf_thanh_toan_qr"]);
                    ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="tao_qr"
                >

                <button type="submit" class="btn">
                    <?php
                    echo $coQRHopLe
                        ? "Tạo mã QR mới"
                        : "Tạo mã QR thanh toán";
                    ?>
                </button>
            </form>

            <?php if ($coQRHopLe): ?>
                <p class="muted">
                    Khi tạo mã mới, mã QR đang chờ thanh toán trước đó
                    sẽ được chuyển sang trạng thái hết hạn.
                </p>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <div class="box">
        <h3>Lưu ý về xác minh thanh toán</h3>

        <p class="muted">
            Tạo hoặc quét mã QR chưa có nghĩa là tiền đã vào tài khoản.
            Hãy kiểm tra giao dịch thực tế. Hiện tại hệ thống chưa tự
            xác minh biến động số dư từ ngân hàng, vì vậy yêu cầu thanh
            toán vẫn ở trạng thái chờ xác nhận.
        </p>
    </div>

</div>
</body>
</html>
