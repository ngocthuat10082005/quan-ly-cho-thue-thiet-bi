
<?php
session_start();

require_once __DIR__ . "/config/database.php";

// =====================================================
// KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
// =====================================================

if (!isset($_SESSION["user_id"], $_SESSION["vai_tro"])) {
    header("Location: login.php");
    exit;
}

if (!in_array($_SESSION["vai_tro"], ["admin", "nhanvien"], true)) {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$tenNguoiDung = $_SESSION["ho_ten"] ?? "Người dùng";

// =====================================================
// HÀM HỖ TRỢ
// =====================================================

function hHoaDon($value): string {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function tienHoaDon($value): string {
    return number_format((float)$value, 0, ",", ".") . " đ";
}

// =====================================================
// NHẬN BỘ LỌC
// =====================================================

$tuKhoa = trim($_GET["q"] ?? "");
$trangThai = trim($_GET["trang_thai"] ?? "");

$cacTrangThai = [
    "chua_thanh_toan",
    "thanh_toan_mot_phan",
    "da_thanh_toan"
];

if (!in_array($trangThai, $cacTrangThai, true)) {
    $trangThai = "";
}

// =====================================================
// TRUY VẤN DANH SÁCH HÓA ĐƠN
// =====================================================

$danhSachHoaDon = [];
$loi = "";

$sql = "
    SELECT
        hd.id,
        hd.ma_hoa_don,
        hd.ngay_lap,
        hd.tong_tien,
        hd.tien_dat_coc,
        hd.tien_boi_thuong,
        hd.thanh_toan,
        hd.trang_thai,

        h.ma_hop_dong,
        u.ho_ten,
        kt.so_dien_thoai

    FROM hoa_don hd

    INNER JOIN hop_dong h
        ON hd.hop_dong_id = h.id

    INNER JOIN khach_thue kt
        ON h.khach_thue_id = kt.id

    INNER JOIN users u
        ON kt.user_id = u.id

    WHERE
        (
            ? = ''
            OR hd.ma_hoa_don LIKE CONCAT('%', ?, '%')
            OR h.ma_hop_dong LIKE CONCAT('%', ?, '%')
            OR u.ho_ten LIKE CONCAT('%', ?, '%')
            OR kt.so_dien_thoai LIKE CONCAT('%', ?, '%')
        )

        AND (
            ? = ''
            OR hd.trang_thai = ?
        )

    ORDER BY hd.ngay_lap DESC, hd.id DESC
";

try {
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception("Không thể chuẩn bị truy vấn hóa đơn.");
    }

    $stmt->bind_param(
        "sssssss",
        $tuKhoa,
        $tuKhoa,
        $tuKhoa,
        $tuKhoa,
        $tuKhoa,
        $trangThai,
        $trangThai
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $danhSachHoaDon[] = $row;
    }

    $stmt->close();

} catch (Throwable $e) {
    error_log("Lỗi quản lý hóa đơn: " . $e->getMessage());
    $loi = "Không thể tải danh sách hóa đơn. Vui lòng kiểm tra kết nối cơ sở dữ liệu.";
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý hóa đơn</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #243047;
        }

        .container {
            max-width: 1450px;
            margin: auto;
        }

        .header {
            background: #173b70;
            color: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 22px;
        }

        .header h1 {
            margin: 0 0 8px;
            font-size: 24px;
        }

        .header p {
            margin: 0;
            color: #dbeafe;
        }

        .filter-box,
        .table-box {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .filter-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        input,
        select {
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
        }

        input {
            flex: 1;
            min-width: 230px;
        }

        select {
            min-width: 210px;
        }

        button,
        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: none;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-reset {
            background: #64748b;
        }

        .btn-detail {
            padding: 8px 11px;
            background: #0f766e;
            white-space: nowrap;
        }

        .btn-detail:hover {
            background: #115e59;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1200px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 13px 12px;
            border: 1px solid #e2e8f0;
            text-align: left;
            vertical-align: middle;
            font-size: 14px;
        }

        th {
            background: #eef2f7;
            color: #243047;
        }

        tr:hover {
            background: #f8fafc;
        }

        .money {
            white-space: nowrap;
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .pending {
            background: #fef3c7;
            color: #92400e;
        }

        .partial {
            background: #dbeafe;
            color: #1e40af;
        }

        .paid {
            background: #d1fae5;
            color: #065f46;
        }

        .error {
            padding: 14px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
        }

        @media(max-width: 650px) {
            body {
                padding: 12px;
            }

            .filter-form {
                flex-direction: column;
            }

            input,
            select {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Quản lý hóa đơn</h1>
        <p>
            Người sử dụng:
            <strong><?php echo hHoaDon($tenNguoiDung); ?></strong>
        </p>
        <p>Theo dõi hóa đơn thuê thiết bị và tình trạng thanh toán.</p>
    </div>

    <div class="filter-box">

        <h3>Tìm kiếm và lọc hóa đơn</h3>

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="q"
                placeholder="Mã hóa đơn, mã hợp đồng, tên hoặc số điện thoại..."
                value="<?php echo hHoaDon($tuKhoa); ?>"
            >

            <select name="trang_thai">
                <option value="">Tất cả trạng thái</option>

                <option value="chua_thanh_toan"
                    <?php echo $trangThai === "chua_thanh_toan" ? "selected" : ""; ?>>
                    Chưa thanh toán
                </option>

                <option value="thanh_toan_mot_phan"
                    <?php echo $trangThai === "thanh_toan_mot_phan" ? "selected" : ""; ?>>
                    Thanh toán một phần
                </option>

                <option value="da_thanh_toan"
                    <?php echo $trangThai === "da_thanh_toan" ? "selected" : ""; ?>>
                    Đã thanh toán
                </option>
            </select>

            <button type="submit">Tìm kiếm</button>

            <a href="quan_ly_hoa_don.php" class="btn btn-reset">
                Xóa bộ lọc
            </a>

        </form>

    </div>

    <div class="table-box">

        <h3>
            Danh sách hóa đơn
            (<?php echo count($danhSachHoaDon); ?> hóa đơn)
        </h3>

        <?php if ($loi !== ""): ?>

            <div class="error">
                <?php echo hHoaDon($loi); ?>
            </div>

        <?php elseif (count($danhSachHoaDon) > 0): ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Mã hóa đơn</th>
                            <th>Ngày lập</th>
                            <th>Khách thuê</th>
                            <th>Hợp đồng</th>
                            <th>Tổng tiền</th>
                            <th>Tiền đặt cọc</th>
                            <th>Đã thanh toán</th>
                            <th>Còn phải thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($danhSachHoaDon as $hd): ?>

                        <?php
                            $tongTien = (float)$hd["tong_tien"];
                            $daThanhToan = (float)$hd["thanh_toan"];
                            $tienCoc = (float)$hd["tien_dat_coc"];

                            // Tiền đặt cọc được ghi nhận riêng.
                            $conPhaiThanhToan = max(
                                0,
                                $tongTien - $daThanhToan
                            );

                            $trangThaiHienThi = "Chưa xác định";
                            $classTrangThai = "pending";

                            if ($hd["trang_thai"] === "chua_thanh_toan") {
                                $trangThaiHienThi = "Chưa thanh toán";
                                $classTrangThai = "pending";

                            } elseif ($hd["trang_thai"] === "thanh_toan_mot_phan") {
                                $trangThaiHienThi = "Thanh toán một phần";
                                $classTrangThai = "partial";

                            } elseif ($hd["trang_thai"] === "da_thanh_toan") {
                                $trangThaiHienThi = "Đã thanh toán";
                                $classTrangThai = "paid";
                            }
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php echo hHoaDon($hd["ma_hoa_don"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo hHoaDon($hd["ngay_lap"]); ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo hHoaDon($hd["ho_ten"]); ?>
                                </strong>
                                <br>
                                <small>
                                    SĐT:
                                    <?php echo hHoaDon($hd["so_dien_thoai"]); ?>
                                </small>
                            </td>

                            <td>
                                <?php echo hHoaDon($hd["ma_hop_dong"]); ?>
                            </td>

                            <td class="money">
                                <?php echo tienHoaDon($tongTien); ?>
                            </td>

                            <td>
                                <?php echo tienHoaDon($tienCoc); ?>
                            </td>

                            <td>
                                <?php echo tienHoaDon($daThanhToan); ?>
                            </td>

                            <td class="money">
                                <?php echo tienHoaDon($conPhaiThanhToan); ?>
                            </td>

                            <td>
                                <span class="badge <?php echo $classTrangThai; ?>">
                                    <?php echo hHoaDon($trangThaiHienThi); ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    class="btn btn-detail"
                                    href="chi_tiet_hoa_don.php?id=<?php echo (int)$hd['id']; ?>"
                                >
                                    Xem chi tiết
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                Không tìm thấy hóa đơn phù hợp.
            </div>

        <?php endif; ?>

    </div>

    <div class="footer">
        <?php if (($_SESSION["vai_tro"] ?? "") === "admin"): ?>
            <a href="admin.php" class="btn btn-reset">Quay lại trang Admin</a>
        <?php else: ?>
            <a href="nhanvien.php" class="btn btn-reset">Quay lại trang Nhân viên</a>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
