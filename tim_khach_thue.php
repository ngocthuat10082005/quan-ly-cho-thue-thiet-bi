
<?php
session_start();

require_once __DIR__ . "/config/database.php";

// =============================================
// KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
// =============================================

if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
) {
    header("Location: login.php");
    exit;
}

if (
    !in_array(
        $_SESSION["vai_tro"],
        ["admin", "nhanvien"],
        true
    )
) {
    http_response_code(403);
    exit("Bạn không có quyền truy cập chức năng này.");
}

// =============================================
// NHẬN SỐ ĐIỆN THOẠI CẦN TÌM
// =============================================

$soDienThoai = trim(
    (string) ($_GET["so_dien_thoai"] ?? "")
);

$daTim = isset($_GET["so_dien_thoai"]);
$khach = null;
$loi = "";

if ($daTim) {

    if ($soDienThoai === "") {

        $loi = "Vui lòng nhập số điện thoại cần tìm.";

    } elseif (strlen($soDienThoai) > 20) {

        $loi = "Số điện thoại không được vượt quá 20 ký tự.";

    } else {

        // =============================================
        // TÌM KHÁCH THUÊ THEO SỐ ĐIỆN THOẠI
        // =============================================

        $sql = "
            SELECT
                kt.id AS khach_thue_id,
                kt.user_id,
                kt.so_dien_thoai,
                kt.cmnd_cccd,
                kt.dia_chi,
                kt.ghi_chu,
                kt.ngay_tao,
                u.ho_ten

            FROM khach_thue AS kt

            INNER JOIN users AS u
                ON kt.user_id = u.id

            WHERE kt.so_dien_thoai = ?

            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {

            $loi = "Không thể chuẩn bị truy vấn tìm khách thuê.";

        } else {

            $stmt->bind_param("s", $soDienThoai);
            $stmt->execute();

            $khach = $stmt->get_result()->fetch_assoc();

            $stmt->close();
        }
    }
}

$conn->close();

function hKhach($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Tìm khách thuê</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #f3f6fb;
            color: #243047;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .header {
            margin-bottom: 24px;
        }

        .header h1 {
            margin-bottom: 8px;
            color: #173b70;
        }

        .muted {
            color: #64748b;
            line-height: 1.6;
        }

        .box {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 16px;
            margin-bottom: 14px;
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

        .error {
            padding: 13px;
            margin-top: 15px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 6px;
        }

        .success {
            padding: 13px;
            margin-bottom: 16px;
            background: #dcfce7;
            color: #166534;
            border-radius: 6px;
        }

        .not-found {
            padding: 13px;
            margin-top: 15px;
            background: #fff7ed;
            color: #9a3412;
            border-radius: 6px;
        }

        .info-row {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .info-label {
            color: #64748b;
        }

        .info-value {
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        @media (max-width: 560px) {
            body {
                padding: 12px;
            }

            .box {
                padding: 16px;
            }

            .info-row {
                grid-template-columns: 1fr;
                gap: 5px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="header">
        <h1>Tra cứu khách thuê</h1>

        <p class="muted">
            Tìm hồ sơ khách hàng bằng số điện thoại
            để phục vụ nghiệp vụ thuê thiết bị tại cửa hàng.
        </p>
    </header>

    <div class="box">

        <h2>Tìm khách hàng</h2>

        <form method="GET" action="tim_khach_thue.php">

            <label for="so_dien_thoai">
                Số điện thoại khách thuê
            </label>

            <input
                type="text"
                id="so_dien_thoai"
                name="so_dien_thoai"
                maxlength="20"
                value="<?php echo hKhach($soDienThoai); ?>"
                placeholder="Nhập số điện thoại khách cần tìm..."
                required
            >

            <button type="submit" class="btn">
                Tìm khách
            </button>

            <a
                href="tim_khach_thue.php"
                class="btn btn-secondary"
            >
                Xóa tìm kiếm
            </a>

        </form>

        <?php if ($loi !== ""): ?>

            <div class="error">
                <?php echo hKhach($loi); ?>
            </div>

        <?php elseif ($daTim && $khach): ?>

            <div class="success">
                Đã tìm thấy hồ sơ khách thuê.
            </div>

        <?php elseif ($daTim): ?>

            <div class="not-found">
                Không tìm thấy khách thuê có số điện thoại
                <strong><?php echo hKhach($soDienThoai); ?></strong>.
                Bạn có thể kiểm tra lại số điện thoại.
                Chức năng tạo khách hàng mới sẽ được bổ sung ở bước tiếp theo.
            </div>

        <?php endif; ?>

    </div>

    <?php if ($khach): ?>

        <div class="box">

            <h2>Thông tin khách thuê</h2>

            <div class="info-row">
                <div class="info-label">Mã khách thuê</div>
                <div class="info-value">
                    <?php echo (int) $khach["khach_thue_id"]; ?>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Họ và tên</div>
                <div class="info-value">
                    <?php echo hKhach($khach["ho_ten"]); ?>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Số điện thoại</div>
                <div class="info-value">
                    <?php echo hKhach($khach["so_dien_thoai"]); ?>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">CCCD</div>
                <div class="info-value">
                    <?php echo hKhach($khach["cmnd_cccd"]); ?>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Địa chỉ</div>
                <div class="info-value">
                    <?php
                    echo $khach["dia_chi"] !== null
                        && trim($khach["dia_chi"]) !== ""
                        ? nl2br(hKhach($khach["dia_chi"]))
                        : "Chưa cập nhật";
                    ?>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Ghi chú</div>
                <div class="info-value">
                    <?php
                    echo $khach["ghi_chu"] !== null
                        && trim($khach["ghi_chu"]) !== ""
                        ? nl2br(hKhach($khach["ghi_chu"]))
                        : "Không có ghi chú";
                    ?>
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Ngày tạo hồ sơ</div>
                <div class="info-value">
                    <?php echo hKhach($khach["ngay_tao"]); ?>
                </div>
            </div>

            <p class="muted">
                Đây là bước tra cứu thông tin.
                Chưa có thao tác tạo hợp đồng hoặc thay đổi tồn kho.
            </p>

        </div>

    <?php endif; ?>

    <p>
        <a href="nhanvien.php" class="btn btn-secondary">
            Quay lại trang nhân viên
        </a>
    </p>

</div>

</body>
</html>
