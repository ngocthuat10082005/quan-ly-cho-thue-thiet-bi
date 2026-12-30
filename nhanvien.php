
<?php
session_start();

require_once __DIR__ . "/config/database.php";

// =====================================================
// KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
// =====================================================

if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["vai_tro"] !== "nhanvien") {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$tenNhanVien = $_SESSION["ho_ten"] ?? "Nhân viên";

// =====================================================
// HÀM ĐẾM SỐ CÔNG VIỆC CẦN XỬ LÝ
// =====================================================

function demCongViec(mysqli $conn, string $sql): int
{
    try {
        $result = $conn->query($sql);

        if ($result) {
            $row = $result->fetch_assoc();
            return (int) ($row["tong"] ?? 0);
        }
    } catch (Throwable $e) {
        error_log("Lỗi thống kê trang nhân viên: " . $e->getMessage());
    }

    return 0;
}

// Các số liệu được lấy trực tiếp từ cơ sở dữ liệu.
$donChoXacNhan = demCongViec(
    $conn,
    "SELECT COUNT(*) AS tong
     FROM dat_thue
     WHERE trang_thai = 'cho_xac_nhan'"
);

$donChoGiao = demCongViec(
    $conn,
    "SELECT COUNT(*) AS tong
     FROM dat_thue
     WHERE phuong_thuc_nhan = 'giao_tan_nha'
       AND trang_thai = 'da_xac_nhan'
       AND trang_thai_giao_hang = 'cho_giao'"
);

$donDangGiao = demCongViec(
    $conn,
    "SELECT COUNT(*) AS tong
     FROM dat_thue
     WHERE phuong_thuc_nhan = 'giao_tan_nha'
       AND trang_thai_giao_hang = 'dang_giao'"
);

$hopDongDangThue = demCongViec(
    $conn,
    "SELECT COUNT(*) AS tong
     FROM hop_dong
     WHERE trang_thai = 'dang_thue'"
);

$boiThuongChuaThu = demCongViec(
    $conn,
    "SELECT COUNT(*) AS tong
     FROM boi_thuong
     WHERE trang_thai = 'chua_thu'"
);

$qrChoThanhToan = demCongViec(
    $conn,
    "SELECT COUNT(*) AS tong
     FROM giao_dich_thanh_toan_qr
     WHERE trang_thai = 'cho_thanh_toan'"
);

$conn->close();

function hNhanVien($value): string
{
    return htmlspecialchars(
        (string) $value,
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

    <title>Bảng điều khiển nhân viên</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #243047;
            background: #f3f6fb;
        }

        .topbar {
            background: #173b70;
            color: white;
            padding: 20px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .brand h1 {
            margin: 0 0 7px;
            font-size: 23px;
        }

        .brand p {
            margin: 0;
            color: #dbeafe;
            font-size: 14px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .user-label {
            padding: 9px 12px;
            border-radius: 7px;
            background: rgba(255, 255, 255, 0.13);
            font-size: 14px;
        }

        .logout {
            display: inline-block;
            padding: 10px 14px;
            border-radius: 7px;
            color: white;
            background: #b42318;
            text-decoration: none;
            font-size: 14px;
        }

        .container {
            max-width: 1250px;
            margin: 0 auto;
            padding: 28px 20px 40px;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h2 {
            margin: 0 0 8px;
            font-size: 25px;
        }

        .muted {
            color: #64748b;
            line-height: 1.6;
        }

        .section-title {
            margin: 30px 0 15px;
            font-size: 20px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .summary-card {
            background: white;
            padding: 19px;
            border-radius: 11px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .summary-card .label {
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
        }

        .summary-card .number {
            margin-top: 10px;
            color: #173b70;
            font-size: 30px;
            font-weight: bold;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .menu-card {
            display: flex;
            flex-direction: column;
            background: white;
            padding: 22px;
            border-radius: 11px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .menu-card h3 {
            margin: 0 0 11px;
            font-size: 18px;
            color: #173b70;
        }

        .menu-card p {
            margin: 0 0 18px;
            color: #64748b;
            line-height: 1.65;
            font-size: 14px;
            flex: 1;
        }

        .btn {
            display: inline-block;
            width: fit-content;
            padding: 11px 15px;
            border: none;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .btn:hover {
            background: #1d4ed8;
        }

        .note {
            margin-top: 28px;
            padding: 15px 17px;
            background: #eff6ff;
            color: #1e40af;
            border-radius: 8px;
            line-height: 1.6;
            font-size: 14px;
        }

        .footer {
            margin-top: 28px;
            border-top: 1px solid #dbe2ea;
            padding-top: 18px;
            color: #64748b;
            font-size: 13px;
            text-align: center;
        }

        @media (max-width: 900px) {
            .summary-grid,
            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 580px) {
            .summary-grid,
            .menu-grid {
                grid-template-columns: 1fr;
            }

            .topbar {
                padding: 18px;
            }

            .container {
                padding: 20px 14px;
            }
        }
    </style>
    <link rel="stylesheet" href="dashboard_menu.css">
</head>

<body>

<header class="topbar">

    <div class="brand">
        <h1>Quản lý cửa hàng cho thuê thiết bị</h1>
        <p>Bảng điều khiển nghiệp vụ nhân viên</p>
    </div>

    <div class="topbar-right">

        <div class="user-label">
            Nhân viên:
            <strong><?php echo hNhanVien($tenNhanVien); ?></strong>
        </div>

        <a href="logout.php" class="logout">
            Đăng xuất
        </a>

    </div>

</header>

<main class="container">

    <section class="welcome">

        <h2>Xin chào, <?php echo hNhanVien($tenNhanVien); ?>!</h2>

        <p class="muted">
            Theo dõi công việc hằng ngày, xử lý đơn thuê,
            giao nhận thiết bị và thanh toán tại đây.
        </p>

    </section>


    <!-- THỐNG KÊ NGHIỆP VỤ -->

    <h2 class="section-title">Tổng quan công việc</h2>

    <section class="summary-grid">

        <div class="summary-card">
            <div class="label">Đơn đặt thuê chờ xác nhận</div>
            <div class="number">
                <?php echo $donChoXacNhan; ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="label">Đơn giao tận nhà chờ giao</div>
            <div class="number">
                <?php echo $donChoGiao; ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="label">Đơn đang giao tận nhà</div>
            <div class="number">
                <?php echo $donDangGiao; ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="label">Hợp đồng đang thuê</div>
            <div class="number">
                <?php echo $hopDongDangThue; ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="label">Khoản bồi thường chưa thu</div>
            <div class="number">
                <?php echo $boiThuongChuaThu; ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="label">Giao dịch QR chờ xác nhận</div>
            <div class="number">
                <?php echo $qrChoThanhToan; ?>
            </div>
        </div>

    </section>


    <!-- CÁC CHỨC NĂNG NGHIỆP VỤ -->

    <h2 class="section-title">Chức năng nghiệp vụ</h2>

    <section class="menu-grid">

        <div class="menu-card">
            <h3>Quản lý đơn đặt thuê</h3>

            <p>
                Xem đơn khách đã gửi, xác nhận hoặc hủy đơn
                theo đúng điều kiện của hệ thống.
            </p>

            <a
                href="quan_ly_don_dat_thue.php"
                class="btn"
            >
                Mở quản lý đơn
            </a>
        </div>

<div class="menu-card">
    <h3>Quản lý hợp đồng</h3>
    <p>Tra cứu hợp đồng đang thuê, hợp đồng đã trả và hóa đơn liên quan.</p>
    <a href="quan_ly_hop_dong.php" class="btn">Mở quản lý hợp đồng</a>
</div>


        <div class="menu-card">
            <h3>Tra cứu thiết bị</h3>

            <p>
                Kiểm tra danh sách thiết bị, giá thuê,
                số lượng và tình trạng thiết bị.
            </p>

            <a
                href="quan_ly_thiet_bi.php"
                class="btn"
            >
                Xem thiết bị
            </a>
        </div>


        <div class="menu-card">
            <h3>Nhận trả thiết bị</h3>

            <p>
                Xử lý hợp đồng trả thiết bị, ghi nhận tình
                trạng bình thường, hỏng hoặc mất.
            </p>

            <a
                href="nhan_tra_thiet_bi.php"
                class="btn"
            >
                Nhận trả thiết bị
            </a>
        </div>


        <div class="menu-card">
            <h3>Quản lý bồi thường</h3>

            <p>
                Theo dõi khoản bồi thường và ghi nhận
                thu tiền hoặc khấu trừ tiền cọc.
            </p>

            <a
                href="quan_ly_boi_thuong.php"
                class="btn"
            >
                Mở quản lý bồi thường
            </a>
        </div>


        <div class="menu-card">
            <h3>Quản lý thanh toán chuyển khoản</h3>

            <p>
                Theo dõi yêu cầu QR BIDV và ghi nhận thanh toán
                sau khi đã kiểm tra tiền thực tế vào tài khoản.
            </p>

            <a
                href="quan_ly_thanh_toan_qr.php"
                class="btn"
            >
                Quản lý thanh toán
            </a>
        </div>


                <div class="menu-card">

            <h3>Quản lý hóa đơn</h3>

            <p>
                Tra cứu hóa đơn, theo dõi tiền thuê,
                tiền đặt cọc và tình trạng thanh toán của khách hàng.
            </p>

            <a
                href="quan_ly_hoa_don.php"
                class="btn"
            >
                Mở quản lý hóa đơn
            </a>

        </div>
        
<div class="menu-card">

    <h3>Tạo khách thuê tại cửa hàng</h3>

    <p>
        Tạo tài khoản và hồ sơ khách mới khi khách thuê
        thiết bị trực tiếp tại cửa hàng.
    </p>

    <a
        href="tao_khach_tai_quay.php"
        class="btn"
    >
        Tạo khách thuê mới
    </a>

</div>

<div class="menu-card">
    <h3>Tra cứu khách thuê</h3>
    <p>Tìm hồ sơ khách bằng tên, số điện thoại hoặc CCCD trước khi tạo khách mới.</p>
    <a href="quan_ly_khach_thue.php" class="btn">Mở danh sách khách thuê</a>
</div>


    </section>

    <div class="footer">
        Hệ thống quản lý cửa hàng cho thuê thiết bị
        &copy; <?php echo date("Y"); ?>
    </div>

</main>

</body>
</html>
