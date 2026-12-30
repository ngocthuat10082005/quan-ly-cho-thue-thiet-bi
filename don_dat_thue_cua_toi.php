<?php
session_start();

require_once __DIR__ . "/config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chỉ khách thuê đã đăng nhập mới được truy cập trang này.
if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || $_SESSION["vai_tro"] !== "khachthue"
) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_xac_nhan_nhan_hang"])) {
    $_SESSION["csrf_xac_nhan_nhan_hang"] =
        bin2hex(random_bytes(32));
}

// Lấy thông báo sau khi xử lý biểu mẫu.
$thongBao = $_SESSION["flash_nhan_hang"] ?? null;
unset($_SESSION["flash_nhan_hang"]);

// Lấy hồ sơ khách thuê của tài khoản đang đăng nhập.
$stmtKhach = $conn->prepare(
    "SELECT id
     FROM khach_thue
     WHERE user_id = ?
     LIMIT 1"
);

$stmtKhach->bind_param("i", $userId);
$stmtKhach->execute();

$hoSoKhach = $stmtKhach->get_result()->fetch_assoc();
$stmtKhach->close();

$khachThueId = $hoSoKhach
    ? (int) $hoSoKhach["id"]
    : 0;


// =====================================================
// XỬ LÝ KHÁCH XÁC NHẬN ĐÃ NHẬN HÀNG
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {
        $token = $_POST["csrf_token"] ?? "";

        if (
            !is_string($token)
            || !hash_equals(
                $_SESSION["csrf_xac_nhan_nhan_hang"],
                $token
            )
        ) {
            throw new Exception(
                "Phiên làm việc không hợp lệ. "
                . "Vui lòng tải lại trang và thử lại."
            );
        }

        if (!$khachThueId) {
            throw new Exception(
                "Tài khoản chưa có hồ sơ khách thuê."
            );
        }

        $action = $_POST["action"] ?? "";
        $donId = filter_var(
            $_POST["don_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($action !== "xac_nhan_da_nhan") {
            throw new Exception("Thao tác không hợp lệ.");
        }

        if (!$donId || $donId <= 0) {
            throw new Exception("Mã đơn không hợp lệ.");
        }

        $conn->begin_transaction();

        // Chỉ lấy đơn thuộc khách đang đăng nhập.
        // Khóa dòng để tránh xác nhận trùng.
        $sqlDon = "
            SELECT
                id,
                ma_dat_thue,
                phuong_thuc_nhan,
                trang_thai,
                trang_thai_giao_hang
            FROM dat_thue
            WHERE id = ?
              AND khach_thue_id = ?
            FOR UPDATE
        ";

        $stmtDon = $conn->prepare($sqlDon);
        $stmtDon->bind_param(
            "ii",
            $donId,
            $khachThueId
        );

        $stmtDon->execute();

        $don = $stmtDon->get_result()->fetch_assoc();
        $stmtDon->close();

        if (!$don) {
            throw new Exception(
                "Không tìm thấy đơn thuộc tài khoản của bạn."
            );
        }

        if ($don["phuong_thuc_nhan"] !== "giao_tan_nha") {
            throw new Exception(
                "Đơn này không sử dụng hình thức giao tận nhà."
            );
        }

        if ($don["trang_thai"] !== "da_xac_nhan") {
            throw new Exception(
                "Đơn chưa được cửa hàng xác nhận hoặc "
                . "không còn ở trạng thái phù hợp."
            );
        }

        if ($don["trang_thai_giao_hang"] !== "dang_giao") {
            throw new Exception(
                "Chỉ có thể xác nhận khi thiết bị đang được giao."
            );
        }

        // Chỉ đổi trạng thái giao hàng.
        // Không thay đổi số lượng tồn kho ở bước này.
        $sqlCapNhat = "
            UPDATE dat_thue
            SET trang_thai_giao_hang = 'da_giao'
            WHERE id = ?
              AND khach_thue_id = ?
              AND phuong_thuc_nhan = 'giao_tan_nha'
              AND trang_thai = 'da_xac_nhan'
              AND trang_thai_giao_hang = 'dang_giao'
        ";

        $stmtCapNhat = $conn->prepare($sqlCapNhat);
        $stmtCapNhat->bind_param(
            "ii",
            $donId,
            $khachThueId
        );

        $stmtCapNhat->execute();

        if ($stmtCapNhat->affected_rows !== 1) {
            $stmtCapNhat->close();

            throw new Exception(
                "Không thể cập nhật trạng thái. "
                . "Vui lòng tải lại trang để kiểm tra."
            );
        }

        $stmtCapNhat->close();

        $conn->commit();

        $_SESSION["flash_nhan_hang"] = [
            "type" => "success",
            "message" => "Bạn đã xác nhận nhận hàng thành công "
                . "cho đơn " . $don["ma_dat_thue"] . "."
        ];

    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Không cần xử lý thêm nếu transaction đã kết thúc.
        }

        $_SESSION["flash_nhan_hang"] = [
            "type" => "error",
            "message" => $e->getMessage()
        ];
    }

    header("Location: don_dat_thue_cua_toi.php");
    exit;
}


// =====================================================
// LẤY DANH SÁCH ĐƠN CỦA KHÁCH ĐANG ĐĂNG NHẬP
// =====================================================

$cacDon = [];

if ($khachThueId > 0) {

    $sqlDanhSach = "
        SELECT
            id,
            ma_dat_thue,
            ngay_dat,
            ngay_nhan_du_kien,
            ngay_tra_du_kien,
            phuong_thuc_nhan,
            dia_chi_giao_hang,
            phi_giao_hang,
            trang_thai,
            trang_thai_giao_hang
        FROM dat_thue
        WHERE khach_thue_id = ?
        ORDER BY id DESC
    ";

    $stmtDanhSach = $conn->prepare($sqlDanhSach);
    $stmtDanhSach->bind_param("i", $khachThueId);
    $stmtDanhSach->execute();

    $resultDanhSach = $stmtDanhSach->get_result();

    while ($row = $resultDanhSach->fetch_assoc()) {
        $cacDon[] = $row;
    }

    $stmtDanhSach->close();
}

$conn->close();

function h(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

$tenTrangThaiDon = [
    "cho_xac_nhan" => "Chờ xác nhận",
    "da_xac_nhan" => "Đã xác nhận",
    "da_huy" => "Đã hủy",
    "da_chuyen_hop_dong" => "Đã chuyển thành hợp đồng"
];

$tenTrangThaiGiao = [
    "khong_can_giao" => "Không cần giao",
    "cho_giao" => "Chờ giao hàng",
    "dang_giao" => "Đang giao hàng",
    "da_giao" => "Đã giao hàng"
];

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Đơn đặt thuê của tôi</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 24px;
            color: #243047;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            margin-bottom: 8px;
        }

        .muted {
            color: #667085;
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
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f8fafc;
        }

        .status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 6px;
            background: #eef2ff;
            margin: 3px 0;
        }

        .success {
            color: #166534;
            background: #dcfce7;
            padding: 12px;
            border-radius: 6px;
        }

        .error {
            color: #991b1b;
            background: #fee2e2;
            padding: 12px;
            border-radius: 6px;
        }

        .btn {
            display: inline-block;
            border: 0;
            border-radius: 6px;
            padding: 10px 13px;
            background: #2563eb;
            color: white;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-secondary {
            background: #64748b;
        }

        form {
            margin-top: 8px;
        }

        @media (max-width: 700px) {
            body {
                padding: 10px;
            }

            .box {
                padding: 12px;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Đơn đặt thuê của tôi</h1>

    <p class="muted">
        Theo dõi tình trạng đơn thuê và giao nhận thiết bị.
    </p>

    <p>
        <a
            class="btn btn-secondary"
            href="khachthue.php"
        >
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

    <?php if (!$khachThueId): ?>

        <div class="box">
            Tài khoản chưa có hồ sơ khách thuê.
            Vui lòng liên hệ cửa hàng để kiểm tra tài khoản.
        </div>

    <?php elseif (count($cacDon) === 0): ?>

        <div class="box">
            Bạn chưa có đơn đặt thuê nào.
        </div>

    <?php else: ?>

        <div class="box table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày thuê</th>
                        <th>Hình thức nhận</th>
                        <th>Phí giao hàng</th>
                        <th>Trạng thái đơn</th>
                        <th>Trạng thái giao hàng</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($cacDon as $don): ?>

                    <tr>

                        <td>
                            <strong>
                                <?php
                                echo h($don["ma_dat_thue"]);
                                ?>
                            </strong>

                            <br>

                            <span class="muted">
                                <?php
                                echo date(
                                    "d/m/Y H:i",
                                    strtotime($don["ngay_dat"])
                                );
                                ?>
                            </span>
                        </td>

                        <td>
                            Nhận:
                            <?php
                            echo date(
                                "d/m/Y",
                                strtotime($don["ngay_nhan_du_kien"])
                            );
                            ?>

                            <br>

                            Trả:
                            <?php
                            echo date(
                                "d/m/Y",
                                strtotime($don["ngay_tra_du_kien"])
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo $don["phuong_thuc_nhan"] === "giao_tan_nha"
                                ? "Giao tận nhà"
                                : "Nhận tại cửa hàng";
                            ?>

                            <?php if (!empty($don["dia_chi_giao_hang"])): ?>
                                <br>
                                <span class="muted">
                                    <?php
                                    echo h($don["dia_chi_giao_hang"]);
                                    ?>
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php
                            echo number_format(
                                (float) $don["phi_giao_hang"],
                                0,
                                ",",
                                "."
                            );
                            ?>
                            đ
                        </td>

                        <td>
                            <span class="status">
                                <?php
                                echo h(
                                    $tenTrangThaiDon[$don["trang_thai"]]
                                    ?? $don["trang_thai"]
                                );
                                ?>
                            </span>
                        </td>

                        <td>
                            <span class="status">
                                <?php
                                echo h(
                                    $tenTrangThaiGiao[
                                        $don["trang_thai_giao_hang"]
                                    ] ?? $don["trang_thai_giao_hang"]
                                );
                                ?>
                            </span>
                        </td>

                        <td>

                            <?php if (
                                $don["phuong_thuc_nhan"] === "giao_tan_nha"
                                && $don["trang_thai"] === "da_xac_nhan"
                                && $don["trang_thai_giao_hang"] === "dang_giao"
                            ): ?>

                                <form
                                    method="POST"
                                    onsubmit="return confirm(
                                        'Bạn xác nhận đã nhận được thiết bị?'
                                    );"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php
                                        echo h(
                                            $_SESSION[
                                                "csrf_xac_nhan_nhan_hang"
                                            ]
                                        );
                                        ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="don_id"
                                        value="<?php
                                        echo (int) $don["id"];
                                        ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="xac_nhan_da_nhan"
                                    >

                                    <button
                                        type="submit"
                                        class="btn"
                                    >
                                        Đã nhận hàng
                                    </button>

                                </form>

                            <?php elseif (
                                $don["trang_thai_giao_hang"] === "da_giao"
                            ): ?>

                                <span class="status">
                                    Đã xác nhận nhận hàng
                                </span>

                            <?php else: ?>

                                <span class="muted">
                                    Chưa có thao tác
                                    <?php
                                    echo $don["trang_thai_giao_hang"]
                                        === "cho_giao"
                                        ? " — đang chờ cửa hàng giao."
                                        : ".";
                                    ?>
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>

        </div>

    <?php endif; ?>

</div>
</body>
</html>