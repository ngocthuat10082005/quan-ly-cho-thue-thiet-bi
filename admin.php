<?php

session_start();

require_once "config/database.php";

// ======================================================
// KIỂM TRA ĐĂNG NHẬP
// ======================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// ======================================================
// CHỈ ADMIN ĐƯỢC TRUY CẬP
// ======================================================

if ($_SESSION["vai_tro"] !== "admin") {
    die("Bạn không có quyền truy cập trang quản trị.");
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trang quản trị</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
        }

        .header {
            background: #007bff;
            color: white;
            padding: 20px 30px;
        }

        .header h1 {
            margin: 0 0 8px 0;
        }

        .header p {
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .welcome h2 {
            margin-top: 0;
        }

        .menu {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .menu-item {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .menu-item h3 {
            margin-top: 0;
        }

        .menu-item p {
            color: #666;
            min-height: 45px;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none;
            background: #007bff;
            color: white;
        }

        .btn:hover {
            background: #0056b3;
        }

        .btn-danger {
            background: #dc3545;
        }

        .btn-danger:hover {
            background: #b02a37;
        }

        .logout {
            margin-top: 25px;
        }

        @media (max-width: 800px) {

            .menu {
                grid-template-columns: 1fr;
            }

        }
/* THANH ĐẦU TRANG ADMIN */

body {
    margin: 0;
}

.admin-topbar {
    background: #173b70;
    color: white;
    padding: 20px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.admin-brand h1 {
    margin: 0 0 7px;
    font-size: 23px;
}

.admin-brand p {
    margin: 0;
    color: #dbeafe;
    font-size: 14px;
}

.admin-user-area {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.admin-user-label {
    padding: 9px 12px;
    border-radius: 7px;
    background: rgba(255,255,255,0.13);
    font-size: 14px;
}

.admin-logout {
    display: inline-block;
    padding: 10px 14px;
    border-radius: 7px;
    color: white;
    background: #b42318;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.admin-logout:hover {
    background: #922018;
}

@media (max-width: 600px) {
    .admin-topbar {
        padding: 18px;
    }

    .admin-user-area {
        width: 100%;
    }
}
    </style>
<link rel="stylesheet" href="dashboard_menu.css">
</head>

<body>

<header class="admin-topbar">

    <div class="admin-brand">
        <h1>Quản lý cửa hàng cho thuê thiết bị</h1>
        <p>Bảng điều khiển quản trị</p>
    </div>

    <div class="admin-user-area">

        <div class="admin-user-label">
            Quản trị viên:

            <strong>
                <?php
                echo htmlspecialchars(
                    $_SESSION["ho_ten"] ?? "Admin",
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>
            </strong>
        </div>

        <a href="logout.php" class="admin-logout">
            Đăng xuất
        </a>

    </div>

</header>


<div class="container">


    <!-- THÔNG TIN ADMIN -->

    <div class="welcome">

        <h2>
            Xin chào,
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </h2>

        <p>
            Tên đăng nhập:
            <strong>
                <?php echo htmlspecialchars($_SESSION["ten_dang_nhap"]); ?>
            </strong>
        </p>

        <p>
            Vai trò:
            <strong>ADMIN</strong>
        </p>

    </div>


    <!-- MENU QUẢN TRỊ -->

    <div class="menu">


        <!-- QUẢN LÝ TÀI KHOẢN -->

        <div class="menu-item">

            <h3>Quản lý tài khoản</h3>

            <p>
                Tạo và quản lý tài khoản Admin và Nhân viên.
            </p>

            <a
                href="quan_ly_tai_khoan.php"
                class="btn"
            >
                Quản lý tài khoản
            </a>

        </div>



<!-- QUẢN LÝ ĐƠN ĐẶT THUÊ -->

<div class="menu-item">

    <h3>Quản lý đơn đặt thuê</h3>

    <p>
        Xem danh sách đơn khách đã gửi,
        xác nhận, hủy đơn và theo dõi giao hàng.
    </p>

    <a href="quan_ly_don_dat_thue.php" class="btn">
        Quản lý đơn đặt thuê
    </a>

</div>


        <!-- QUẢN LÝ THIẾT BỊ -->

      <div class="menu-item">

    <h3>Quản lý thiết bị</h3>

    <p>
        Quản lý thông tin, số lượng, giá thuê và tình trạng thiết bị.
    </p>

    <a
        href="quan_ly_loai_thiet_bi.php"
        class="btn"
    >
        Quản lý loại thiết bị
    </a>

    <br><br>

    <a
        href="quan_ly_thiet_bi.php"
        class="btn"
    >
        Quản lý thiết bị
    </a>

</div>              


        <!-- QUẢN LÝ HỢP ĐỒNG -->

        <div class="menu-item">
    <h3>Quản lý hợp đồng</h3>
    <p>Tra cứu hợp đồng, khách thuê, thời hạn thuê, thiết bị và hóa đơn liên quan.</p>
    <a href="quan_ly_hop_dong.php" class="btn">Mở quản lý hợp đồng</a>
</div>
        
<!-- THỐNG KÊ DOANH THU -->

        <div class="menu-item">

    <h3>Thống kê doanh thu</h3>

    <p>
        Xem doanh thu và số lượng hóa đơn
        theo khoảng thời gian.
    </p>

    <a
        href="thong_ke_doanh_thu.php"
        class="btn"
    >
        Xem thống kê
    </a>

</div>

<!-- QUẢN LÝ THANH TOÁN QR -->

<div class="menu-item">

    <h3>Quản lý thanh toán bằng phương thức chuyển khoản</h3>

    <p>
        Theo dõi giao dịch và xác nhận thanh toán
        sau khi kiểm tra tiền thực tế đã vào tài khoản.
    </p>

    <a
        href="quan_ly_thanh_toan_qr.php"
        class="btn"
    >
        Quản lý thanh toán
    </a>

</div>


        <!-- KHÁCH THUÊ -->
<div class="menu-item">
    <h3>Quản lý khách thuê</h3>
    <p>Tra cứu danh sách khách thuê theo họ tên, số điện thoại hoặc CCCD.</p>
    <a href="quan_ly_khach_thue.php" class="btn">Mở danh sách khách thuê</a>
</div>


        <!-- TRẢ THIẾT BỊ -->

  <div class="menu-item">
    <h3>Trả thiết bị</h3>
    <p>Tiếp nhận thiết bị, phân loại bình thường, hỏng nhẹ, hỏng nặng hoặc mất.</p>
    <a href="nhan_tra_thiet_bi.php" class="btn">Mở nhận trả thiết bị</a>
</div>


        <!-- BỒI THƯỜNG -->

<div class="menu-item">
    <h3>Bồi thường</h3>
    <p>Theo dõi khoản bồi thường, ghi nhận thu tiền hoặc khấu trừ tiền cọc.</p>
    <a href="quan_ly_boi_thuong.php" class="btn">Mở quản lý bồi thường</a>
</div>

<div class="menu-item">
    <h3>Quản lý hóa đơn</h3>
    <p>Tra cứu hóa đơn, tiền đặt cọc, số đã thanh toán và số còn phải thu.</p>
    <a href="quan_ly_hoa_don.php" class="btn">Mở quản lý hóa đơn</a>
</div>


</div>

</body>
</html>