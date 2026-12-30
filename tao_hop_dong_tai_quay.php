
<?php
session_start();

require_once __DIR__ . "/config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chỉ admin và nhân viên được lập hợp đồng tại quầy.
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

if (empty($_SESSION["csrf_hop_dong_tai_quay"])) {
    $_SESSION["csrf_hop_dong_tai_quay"] =
        bin2hex(random_bytes(32));
}

// Lấy thông báo sau khi lập hợp đồng.
$thongBaoHopDong =
    $_SESSION["flash_hop_dong_tai_quay"] ?? null;

unset($_SESSION["flash_hop_dong_tai_quay"]);

function hTaiQuay($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$soDienThoai = trim(
    (string) ($_GET["so_dien_thoai"] ?? "")
);

$khach = null;
$loiTimKhach = "";
$cacThietBi = [];

// =============================================
// TÌM KHÁCH BẰNG SỐ ĐIỆN THOẠI
// =============================================

if ($soDienThoai !== "") {

    if (mb_strlen($soDienThoai, "UTF-8") > 20) {

        $loiTimKhach = "Số điện thoại không hợp lệ.";

    } else {

        $sqlKhach = "
            SELECT
                kt.id AS khach_thue_id,
                kt.so_dien_thoai,
                kt.cmnd_cccd,
                kt.dia_chi,
                u.ho_ten

            FROM khach_thue AS kt

            INNER JOIN users AS u
                ON u.id = kt.user_id

            WHERE kt.so_dien_thoai = ?

            LIMIT 2
        ";

        $stmtKhach = $conn->prepare($sqlKhach);
        $stmtKhach->bind_param("s", $soDienThoai);
        $stmtKhach->execute();

        $resultKhach = $stmtKhach->get_result();
        $cacKhachTimThay = [];

        while ($row = $resultKhach->fetch_assoc()) {
            $cacKhachTimThay[] = $row;
        }

        $stmtKhach->close();

        if (count($cacKhachTimThay) === 1) {

            $khach = $cacKhachTimThay[0];

        } elseif (count($cacKhachTimThay) > 1) {

            $loiTimKhach =
                "Có nhiều hồ sơ dùng số điện thoại này. "
                . "Vui lòng kiểm tra dữ liệu trước khi lập hợp đồng.";

        } else {

            $loiTimKhach =
                "Không tìm thấy khách thuê. "
                . "Vui lòng kiểm tra số điện thoại hoặc tạo hồ sơ khách mới.";
        }
    }
}

// =============================================
// LẤY DANH SÁCH THIẾT BỊ CÒN CÓ THỂ CHO THUÊ
// =============================================

$sqlThietBi = "
    SELECT
        id,
        ma_thiet_bi,
        ten_thiet_bi,
        gia_thue_ngay,
        so_luong_tong,
        so_luong_da_dat,
        so_luong_dang_thue,
        so_luong_hong,
        (
            so_luong_tong
            - so_luong_da_dat
            - so_luong_dang_thue
            - so_luong_hong
        ) AS so_luong_con

    FROM thiet_bi

    WHERE (
        so_luong_tong
        - so_luong_da_dat
        - so_luong_dang_thue
        - so_luong_hong
    ) > 0

    AND tinh_trang NOT IN ('hong', 'bao_tri')

    ORDER BY ten_thiet_bi ASC
";

$resultThietBi = $conn->query($sqlThietBi);

while ($item = $resultThietBi->fetch_assoc()) {
    $cacThietBi[] = $item;
}

$conn->close();

$ngayHomNay = date("Y-m-d");

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Lập hợp đồng tại quầy</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, sans-serif;
            color: #243047;
            background: #f3f6fb;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #173b70;
        }

        h2 {
            margin-top: 0;
            font-size: 20px;
        }

        .muted {
            color: #64748b;
            line-height: 1.6;
        }

        .box {
            padding: 22px;
            margin-top: 20px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            font-weight: bold;
            font-size: 14px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 11px;
            font-size: 15px;
            font-family: inherit;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: white;
        }

        textarea {
            min-height: 85px;
            resize: vertical;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: 0;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-secondary {
            background: #64748b;
        }

        .btn:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .notice {
            padding: 13px;
            margin-top: 15px;
            border-radius: 6px;
            background: #eff6ff;
            color: #1e40af;
            line-height: 1.6;
        }

.result-message {
    padding: 15px;
    margin: 18px 0;
    border-radius: 7px;
    line-height: 1.8;
    white-space: pre-line;
}

.result-message.success {
    background: #dcfce7;
    color: #166534;
}

.result-message.error {
    background: #fee2e2;
    color: #991b1b;
}

        .error {
            padding: 13px;
            margin-top: 15px;
            border-radius: 6px;
            background: #fee2e2;
            color: #991b1b;
            line-height: 1.6;
        }

        .customer-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .info-item {
            padding: 13px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            overflow-wrap: anywhere;
        }

        .info-label {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .info-value {
            font-weight: bold;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
        }

        .product {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
        }

        .product h3 {
            margin: 0 0 10px;
            font-size: 17px;
        }

        .price {
            margin: 10px 0;
            font-weight: bold;
            color: #173b70;
        }

        .available {
            color: #166534;
            font-size: 14px;
        }

        .product .form-group {
            margin-top: 12px;
        }

        @media (max-width: 850px) {
            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .box {
                padding: 16px;
            }

            .form-grid,
            .customer-info,
            .product-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Lập hợp đồng thuê tại cửa hàng</h1>

    <p class="muted">
        Tìm khách hàng đã có hồ sơ, chọn thiết bị,
        ngày thuê và thông tin thanh toán ban đầu.
    </p>

    <p>
        <a
            href="nhanvien.php"
            class="btn btn-secondary"
        >
            Quay lại trang nhân viên
        </a>

        <a
            href="tim_khach_thue.php"
            class="btn btn-secondary"
        >
            Tra cứu khách thuê
        </a>
    </p>

    <?php if ($thongBaoHopDong): ?>

    <div class="result-message <?php
        echo ($thongBaoHopDong["type"] ?? "") === "success"
            ? "success"
            : "error";
    ?>">
        <?php
        echo hTaiQuay(
            $thongBaoHopDong["message"] ?? ""
        );
        ?>
    </div>

<?php endif; ?>

    <!-- TÌM KHÁCH -->

    <div class="box">

        <h2>1. Tìm khách thuê</h2>

        <form
            action="tao_hop_dong_tai_quay.php"
            method="GET"
        >
            <div class="form-group">

                <label for="so_dien_thoai">
                    Số điện thoại khách thuê
                </label>

                <input
                    type="text"
                    id="so_dien_thoai"
                    name="so_dien_thoai"
                    maxlength="20"
                    value="<?php echo hTaiQuay($soDienThoai); ?>"
                    placeholder="Nhập số điện thoại khách..."
                    required
                >

            </div>

            <div class="actions">
                <button type="submit" class="btn">
                    Tìm và chọn khách
                </button>

                <a
                    href="tao_khach_tai_quay.php"
                    class="btn btn-secondary"
                >
                    Tạo khách mới
                </a>
            </div>

        </form>

        <?php if ($loiTimKhach !== ""): ?>

            <div class="error">
                <?php echo hTaiQuay($loiTimKhach); ?>
            </div>

        <?php endif; ?>

    </div>


    <?php if ($khach): ?>

        <!-- THÔNG TIN KHÁCH -->

        <div class="box">

            <h2>2. Xác nhận thông tin khách</h2>

            <div class="customer-info">

                <div class="info-item">
                    <div class="info-label">Mã khách thuê</div>
                    <div class="info-value">
                        <?php echo (int) $khach["khach_thue_id"]; ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Họ và tên</div>
                    <div class="info-value">
                        <?php echo hTaiQuay($khach["ho_ten"]); ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Số điện thoại</div>
                    <div class="info-value">
                        <?php echo hTaiQuay($khach["so_dien_thoai"]); ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">CMND/CCCD</div>
                    <div class="info-value">
                        <?php echo hTaiQuay($khach["cmnd_cccd"]); ?>
                    </div>
                </div>

            </div>

            <div class="notice">
                Kiểm tra thông tin khách trước khi lập hợp đồng.
                Khách cũ tiếp tục dùng hồ sơ này; không cần tạo tài khoản mới.
            </div>

        </div>


        <!-- THÔNG TIN THUÊ -->

        <div class="box">

            <h2>3. Thông tin thuê và thanh toán</h2>

            <form
                action="xu_ly_hop_dong_tai_quay.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                        echo hTaiQuay(
                            $_SESSION["csrf_hop_dong_tai_quay"]
                        );
                    ?>"
                >

                <input
                    type="hidden"
                    name="khach_thue_id"
                    value="<?php echo (int) $khach["khach_thue_id"]; ?>"
                >

                <div class="form-grid">

                    <div class="form-group">

                        <label for="ngay_bat_dau">
                            Ngày bắt đầu thuê
                        </label>

                        <input
                            type="date"
                            id="ngay_bat_dau"
                            name="ngay_bat_dau"
                            min="<?php echo $ngayHomNay; ?>"
                            value="<?php echo $ngayHomNay; ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="ngay_ket_thuc">
                            Ngày kết thúc thuê
                        </label>

                        <input
                            type="date"
                            id="ngay_ket_thuc"
                            name="ngay_ket_thuc"
                            min="<?php echo $ngayHomNay; ?>"
                            value="<?php echo $ngayHomNay; ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="tien_dat_coc">
                            Tiền đặt cọc đã thu (VNĐ)
                        </label>

                        <input
                            type="number"
                            id="tien_dat_coc"
                            name="tien_dat_coc"
                            min="0"
                            step="1000"
                            value="0"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="phuong_thuc_coc">
                            Phương thức nhận tiền cọc
                        </label>

                        <select
                            id="phuong_thuc_coc"
                            name="phuong_thuc_coc"
                            required
                        >
                            <option value="tien_mat">
                                Tiền mặt
                            </option>

                            <option value="chuyen_khoan">
                                Chuyển khoản
                            </option>
                        </select>

                    </div>

                    <div class="form-group full-width">

                        <label for="thanh_toan">
                            Tiền khách đã thanh toán (VNĐ)
                        </label>

                        <input
                            type="number"
                            id="thanh_toan"
                            name="thanh_toan"
                            min="0"
                            step="1000"
                            value="0"
                            required
                        >

                        <small class="muted">
                            Tiền đặt cọc được ghi nhận riêng.
                            Không cộng tiền đặt cọc vào ô thanh toán này.
                        </small>

                    </div>

                    <div class="form-group full-width">

                        <label for="ghi_chu">
                            Ghi chú hợp đồng
                        </label>

                        <textarea
                            id="ghi_chu"
                            name="ghi_chu"
                            maxlength="1000"
                            placeholder="Ghi chú tình trạng bàn giao hoặc yêu cầu của khách..."
                        ></textarea>

                    </div>

                </div>

                <h2 style="margin-top: 28px;">
                    4. Chọn thiết bị và số lượng
                </h2>

                <p class="muted">
                    Số lượng khả dụng đã trừ thiết bị đã đặt,
                    đang thuê và hỏng. Nhập 0 nếu không chọn thiết bị.
                </p>

                <?php if (count($cacThietBi) === 0): ?>

                    <div class="error">
                        Hiện không có thiết bị khả dụng để cho thuê.
                    </div>

                <?php else: ?>

                    <div class="product-grid">

                        <?php foreach ($cacThietBi as $item): ?>

                            <div class="product">

                                <h3>
                                    <?php
                                    echo hTaiQuay($item["ten_thiet_bi"]);
                                    ?>
                                </h3>

                                <p class="muted">
                                    Mã thiết bị:
                                    <strong>
                                        <?php
                                        echo hTaiQuay($item["ma_thiet_bi"]);
                                        ?>
                                    </strong>
                                </p>

                                <div class="price">
                                    <?php
                                    echo number_format(
                                        (float) $item["gia_thue_ngay"],
                                        0,
                                        ",",
                                        "."
                                    );
                                    ?> đ/ngày
                                </div>

                                <p class="available">
                                    Có thể cho thuê:
                                    <strong>
                                        <?php
                                        echo (int) $item["so_luong_con"];
                                        ?>
                                    </strong>
                                </p>

                                <div class="form-group">

                                    <label for="sl_<?php
                                        echo (int) $item["id"];
                                    ?>">
                                        Số lượng muốn thuê
                                    </label>

                                    <input
                                        type="number"
                                        id="sl_<?php
                                            echo (int) $item["id"];
                                        ?>"
                                        name="so_luong[<?php
                                            echo (int) $item["id"];
                                        ?>]"
                                        min="0"
                                        max="<?php
                                            echo (int) $item["so_luong_con"];
                                        ?>"
                                        step="1"
                                        value="0"
                                    >

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <div class="notice">
    Khi lập hợp đồng, hệ thống sẽ tạo hợp đồng và hóa đơn,
    ghi nhận tiền đặt cọc nếu có, đồng thời cập nhật số lượng
    thiết bị từ kho sang đang thuê. Hãy kiểm tra kỹ khách thuê,
    ngày thuê, thiết bị và số lượng trước khi xác nhận.
</div>

                <div class="actions">

                    <button
    type="submit"
    class="btn"
>
    Lập hợp đồng tại quầy
</button>

                    <a
                        href="tim_khach_thue.php?so_dien_thoai=<?php
                            echo rawurlencode($khach["so_dien_thoai"]);
                        ?>"
                        class="btn btn-secondary"
                    >
                        Xem hồ sơ khách
                    </a>

                </div>

            </form>

        </div>

    <?php endif; ?>

</div>

<script>
    const ngayBatDau = document.getElementById("ngay_bat_dau");
    const ngayKetThuc = document.getElementById("ngay_ket_thuc");

    if (ngayBatDau && ngayKetThuc) {
        ngayBatDau.addEventListener("change", function () {
            ngayKetThuc.min = ngayBatDau.value;

            if (
                ngayKetThuc.value
                && ngayKetThuc.value < ngayBatDau.value
            ) {
                ngayKetThuc.value = ngayBatDau.value;
            }
        });
    }
</script>

</body>
</html>
