
<?php
session_start();

require_once __DIR__ . "/config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chỉ quản trị viên và nhân viên được xác nhận thanh toán.
if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || !in_array(
        $_SESSION["vai_tro"],
        ["admin", "nhanvien"],
        true
    )
) {
    header("Location: login.php");
    exit;
}

$nhanVienId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_quan_ly_qr"])) {
    $_SESSION["csrf_quan_ly_qr"] =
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

$thongBao = $_SESSION["flash_quan_ly_qr"] ?? null;
unset($_SESSION["flash_quan_ly_qr"]);


// =====================================================
// XÁC NHẬN GIAO DỊCH SAU KHI KIỂM TRA TIỀN THỰC NHẬN
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {
        $token = $_POST["csrf_token"] ?? "";

        if (
            !is_string($token)
            || !hash_equals(
                $_SESSION["csrf_quan_ly_qr"],
                $token
            )
        ) {
            throw new Exception(
                "Phiên làm việc không hợp lệ. Hãy tải lại trang."
            );
        }

        $giaoDichId = filter_var(
            $_POST["giao_dich_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $maGiaoDichNganHang = trim(
            (string) ($_POST["ma_giao_dich_ngan_hang"] ?? "")
        );

        $daKiemTra = $_POST["xac_nhan_da_kiem_tra"] ?? "";

        if (!$giaoDichId || $giaoDichId <= 0) {
            throw new Exception(
                "Mã giao dịch QR không hợp lệ."
            );
        }

        if (
            $maGiaoDichNganHang === ""
            || mb_strlen($maGiaoDichNganHang, "UTF-8") > 100
        ) {
            throw new Exception(
                "Vui lòng nhập mã giao dịch ngân hàng hợp lệ."
            );
        }

        if ($daKiemTra !== "1") {
            throw new Exception(
                "Bạn phải xác nhận đã kiểm tra giao dịch thực tế."
            );
        }

        $conn->begin_transaction();

        // Khóa giao dịch QR để ngăn xác nhận trùng.
        $sqlGiaoDich = "
            SELECT
                id,
                hoa_don_id,
                so_tien,
                trang_thai
            FROM giao_dich_thanh_toan_qr
            WHERE id = ?
            FOR UPDATE
        ";

        $stmt = $conn->prepare($sqlGiaoDich);
        $stmt->bind_param("i", $giaoDichId);
        $stmt->execute();

        $giaoDich = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$giaoDich) {
            throw new Exception(
                "Không tìm thấy giao dịch QR."
            );
        }

        if ($giaoDich["trang_thai"] !== "cho_thanh_toan") {
            throw new Exception(
                "Giao dịch này không còn ở trạng thái chờ thanh toán."
            );
        }

        $hoaDonId = (int) $giaoDich["hoa_don_id"];
        $soTienGiaoDich = (float) $giaoDich["so_tien"];

        if ($soTienGiaoDich <= 0) {
            throw new Exception(
                "Số tiền giao dịch không hợp lệ."
            );
        }

        // Ma giao dich ngan hang khong duoc dung lai cho hoa don hoac boi thuong.
        // Bang giao_dich_boi_thuong_qr duoc tao boi migration truoc khi su dung trang nay.
        $sqlTrungMa = "
            SELECT id
            FROM giao_dich_thanh_toan_qr
            WHERE ma_giao_dich_ngan_hang = ?
            UNION ALL
            SELECT id
            FROM giao_dich_boi_thuong_qr
            WHERE ma_giao_dich_ngan_hang = ?
            LIMIT 1
        ";

        $stmtTrungMa = $conn->prepare($sqlTrungMa);
        $stmtTrungMa->bind_param(
            "ss",
            $maGiaoDichNganHang,
            $maGiaoDichNganHang
        );
        $stmtTrungMa->execute();

        $biTrung = $stmtTrungMa->get_result()->num_rows > 0;
        $stmtTrungMa->close();

        if ($biTrung) {
            throw new Exception(
                "Mã giao dịch ngân hàng đã được sử dụng cho một khoản thanh toán khác."
            );
        }

        // Khóa hóa đơn và đọc số tiền hiện tại.
        $sqlHoaDon = "
            SELECT
                id,
                tong_tien,
                thanh_toan,
                trang_thai
            FROM hoa_don
            WHERE id = ?
            FOR UPDATE
        ";

        $stmtHoaDon = $conn->prepare($sqlHoaDon);
        $stmtHoaDon->bind_param("i", $hoaDonId);
        $stmtHoaDon->execute();

        $hoaDon = $stmtHoaDon->get_result()->fetch_assoc();
        $stmtHoaDon->close();

        if (!$hoaDon) {
            throw new Exception(
                "Không tìm thấy hóa đơn của giao dịch."
            );
        }

        $tongTien = (float) $hoaDon["tong_tien"];
        $daThanhToanCu = (float) $hoaDon["thanh_toan"];

        $conPhaiTra = max(
            0,
            $tongTien - $daThanhToanCu
        );

        if (
            $hoaDon["trang_thai"] === "da_thanh_toan"
            || $conPhaiTra <= 0
        ) {
            throw new Exception(
                "Hóa đơn đã thanh toán đủ."
            );
        }

        if ($soTienGiaoDich > $conPhaiTra + 0.0001) {
            throw new Exception(
                "Số tiền của giao dịch QR lớn hơn số tiền hóa đơn còn phải trả."
            );
        }

        // Tính trạng thái hóa đơn sau khi cộng giao dịch.
        $daThanhToanMoi = round(
            $daThanhToanCu + $soTienGiaoDich,
            2
        );

        if ($daThanhToanMoi + 0.0001 >= $tongTien) {
            $trangThaiHoaDon = "da_thanh_toan";
        } elseif ($daThanhToanMoi > 0) {
            $trangThaiHoaDon = "thanh_toan_mot_phan";
        } else {
            $trangThaiHoaDon = "chua_thanh_toan";
        }

        // Ghi nhận số tiền đã thực nhận.
        $sqlCapNhatHoaDon = "
            UPDATE hoa_don
            SET thanh_toan = ?,
                trang_thai = ?
            WHERE id = ?
        ";

        $stmtCapNhatHoaDon = $conn->prepare(
            $sqlCapNhatHoaDon
        );

        $stmtCapNhatHoaDon->bind_param(
            "dsi",
            $daThanhToanMoi,
            $trangThaiHoaDon,
            $hoaDonId
        );

        $stmtCapNhatHoaDon->execute();
        $stmtCapNhatHoaDon->close();

        // Đánh dấu giao dịch QR đã được nhân viên xác nhận.
        $sqlCapNhatGiaoDich = "
            UPDATE giao_dich_thanh_toan_qr
            SET trang_thai = 'da_xac_nhan',
                ma_giao_dich_ngan_hang = ?,
                ngay_xac_nhan = NOW(),
                nguoi_xac_nhan = ?
            WHERE id = ?
              AND trang_thai = 'cho_thanh_toan'
        ";

        $stmtCapNhatGiaoDich = $conn->prepare(
            $sqlCapNhatGiaoDich
        );

        $stmtCapNhatGiaoDich->bind_param(
            "sii",
            $maGiaoDichNganHang,
            $nhanVienId,
            $giaoDichId
        );

        $stmtCapNhatGiaoDich->execute();

        if ($stmtCapNhatGiaoDich->affected_rows !== 1) {
            $stmtCapNhatGiaoDich->close();

            throw new Exception(
                "Không thể cập nhật giao dịch. Vui lòng thử lại."
            );
        }

        $stmtCapNhatGiaoDich->close();

        $conn->commit();

        $_SESSION["flash_quan_ly_qr"] = [
            "type" => "success",
            "message" =>
                "Đã xác nhận giao dịch và cập nhật hóa đơn thành công."
        ];

    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Bỏ qua nếu transaction đã kết thúc.
        }

        $_SESSION["flash_quan_ly_qr"] = [
            "type" => "error",
            "message" =>
                "Không thể xác nhận thanh toán: "
                . $e->getMessage()
        ];
    }

    header("Location: quan_ly_thanh_toan_qr.php");
    exit;
}


// =====================================================
// LẤY CÁC GIAO DỊCH QR CẦN THEO DÕI
// =====================================================

$sqlDanhSach = "
    SELECT
        gd.id AS giao_dich_id,
        gd.hoa_don_id,
        gd.ma_tham_chieu,
        gd.so_tien,
        gd.noi_dung_chuyen_khoan,
        gd.trang_thai AS trang_thai_giao_dich,
        gd.ma_giao_dich_ngan_hang,
        gd.ngay_tao,
        gd.ngay_xac_nhan,

        hd.ma_hoa_don,
        hd.tong_tien,
        hd.thanh_toan,
        hd.trang_thai AS trang_thai_hoa_don

    FROM giao_dich_thanh_toan_qr AS gd

    INNER JOIN hoa_don AS hd
        ON gd.hoa_don_id = hd.id

    ORDER BY gd.id DESC
    LIMIT 100
";

$result = $conn->query($sqlDanhSach);

$cacGiaoDich = [];

while ($row = $result->fetch_assoc()) {
    $cacGiaoDich[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Quản lý thanh toán QR</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 24px;
            background: #f4f6f9;
            color: #243047;
        }

        .container {
            max-width: 1300px;
            margin: auto;
        }

        .box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            vertical-align: top;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            background: #f8fafc;
        }

        input[type="text"] {
            box-sizing: border-box;
            width: 100%;
            padding: 9px;
            margin: 6px 0 10px;
        }

        .btn {
    display: inline-block;
    padding: 10px 14px;
    background: #2563eb;
    color: white;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-weight: 600;
}

.btn:hover {
    background: #1d4ed8;
    color: white;
}

.back-link {
    margin: 14px 0 18px;
}

        .status {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 5px;
            background: #fef3c7;
            color: #92400e;
        }

        .success {
            padding: 12px;
            border-radius: 6px;
            background: #dcfce7;
            color: #166534;
        }

        .error {
            padding: 12px;
            border-radius: 6px;
            background: #fee2e2;
            color: #991b1b;
        }

        .muted {
            color: #667085;
            line-height: 1.5;
        }

        label {
            font-size: 14px;
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Quản lý thanh toán QR BIDV</h1>

    <p class="muted">
        Chỉ xác nhận khi đã kiểm tra giao dịch thực tế
        và tiền đã được ghi có vào tài khoản nhận.
    </p>

   <p class="back-link">

    <?php if (($_SESSION["vai_tro"] ?? "") === "admin"): ?>

        <a href="admin.php" class="btn">
            Quay lại trang Admin
        </a>

    <?php else: ?>

        <a href="nhanvien.php" class="btn">
            Quay lại trang Nhân viên
        </a>

    <?php endif; ?>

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
        <h2>Danh sách giao dịch</h2>

        <p class="muted">
            Nhập mã giao dịch thực tế hiển thị trong lịch sử giao dịch
            BIDV sau khi đã kiểm tra số tiền, tài khoản nhận và nội dung.
            Không nhập mã tham chiếu QR thay cho mã giao dịch ngân hàng.
        </p>

        <?php if (count($cacGiaoDich) === 0): ?>

            <p>Chưa có yêu cầu thanh toán QR nào.</p>

        <?php else: ?>

            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Hóa đơn</th>
                        <th>Mã tham chiếu QR</th>
                        <th>Số tiền yêu cầu</th>
                        <th>Đã thanh toán hóa đơn</th>
                        <th>Trạng thái giao dịch</th>
                        <th>Ngày tạo</th>
                        <th>Ghi nhận thanh toán</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($cacGiaoDich as $gd): ?>

                    <tr>
                        <td>
                            <strong>
                                <?php echo h($gd["ma_hoa_don"]); ?>
                            </strong>

                            <br>
                            <span class="muted">
                                ID hóa đơn:
                                <?php echo (int) $gd["hoa_don_id"]; ?>
                            </span>
                        </td>

                        <td>
                            <?php echo h($gd["ma_tham_chieu"]); ?>

                            <br>

                            <span class="muted">
                                Nội dung CK:
                                <?php
                                echo h(
                                    $gd["noi_dung_chuyen_khoan"]
                                );
                                ?>
                            </span>
                        </td>

                        <td>
                            <strong>
                                <?php
                                echo number_format(
                                    (float) $gd["so_tien"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?> đ
                            </strong>
                        </td>

                        <td>
                            <?php
                            echo number_format(
                                (float) $gd["thanh_toan"],
                                0,
                                ",",
                                "."
                            );
                            ?> đ

                            <br>

                            <span class="muted">
                                Tổng hóa đơn:
                                <?php
                                echo number_format(
                                    (float) $gd["tong_tien"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?> đ
                            </span>
                        </td>

                        <td>
                            <span class="status">
                                <?php echo h(
                                    $gd["trang_thai_giao_dich"]
                                ); ?>
                            </span>

                            <?php if (!empty(
                                $gd["ma_giao_dich_ngan_hang"]
                            )): ?>
                                <br>
                                <span class="muted">
                                    Mã NH:
                                    <?php
                                    echo h(
                                        $gd["ma_giao_dich_ngan_hang"]
                                    );
                                    ?>
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php
                            echo h($gd["ngay_tao"]);
                            ?>
                        </td>

                        <td>
                            <?php if (
                                $gd["trang_thai_giao_dich"]
                                === "cho_thanh_toan"
                            ): ?>

                                <form
                                    method="POST"
                                    onsubmit="return confirm(
                                        'Chỉ xác nhận nếu bạn đã kiểm tra '
                                        + 'và xác minh tiền thực tế đã vào '
                                        + 'tài khoản BIDV. Tiếp tục?'
                                    );"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php
                                            echo h(
                                                $_SESSION[
                                                    "csrf_quan_ly_qr"
                                                ]
                                            );
                                        ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="giao_dich_id"
                                        value="<?php
                                            echo (int) $gd["giao_dich_id"];
                                        ?>"
                                    >

                                    <label>
                                        Mã giao dịch ngân hàng thực tế
                                    </label>

                                    <input
                                        type="text"
                                        name="ma_giao_dich_ngan_hang"
                                        maxlength="100"
                                        required
                                        placeholder="Nhập mã giao dịch BIDV"
                                    >

                                    <label>
                                        <input
                                            type="checkbox"
                                            name="xac_nhan_da_kiem_tra"
                                            value="1"
                                            required
                                        >

                                        Tôi đã kiểm tra số tiền và xác nhận
                                        tiền thực tế đã vào tài khoản.
                                    </label>

                                    <br><br>

                                    <button
                                        class="btn"
                                        type="submit"
                                    >
                                        Xác nhận đã nhận tiền
                                    </button>
                                </form>

                            <?php else: ?>

                                <span class="muted">
                                    Không thể xác nhận lại giao dịch này.
                                </span>

                                <?php if (!empty($gd["ngay_xac_nhan"])): ?>
                                    <br>
                                    <span class="muted">
                                        Ngày xác nhận:
                                        <?php
                                        echo h($gd["ngay_xac_nhan"]);
                                        ?>
                                    </span>
                                <?php endif; ?>

                            <?php endif; ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>
            </div>

        <?php endif; ?>
    </div>

</div>
</body>
</html>
