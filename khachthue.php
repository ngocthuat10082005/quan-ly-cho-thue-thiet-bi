
<?php
session_start();

// =============================================
// 1. KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
// =============================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["vai_tro"] ?? "") !== "khachthue") {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$tenKhach = $_SESSION["ho_ten"] ?? "Khách thuê";

$tenHienThi = htmlspecialchars(
    $tenKhach,
    ENT_QUOTES,
    "UTF-8"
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

    <title>Trang khách thuê</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            color: #26332c;
        }

        /* HEADER */

        .header {
            background: #087b49;
            color: white;
            padding: 18px 30px;
        }

        .header-content {
            max-width: 1250px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .logo {
            font-size: 21px;
            font-weight: bold;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .nav a {
            color: white;
            text-decoration: none;
            padding: 10px 13px;
            border-radius: 6px;
            font-size: 14px;
        }

        .nav a:hover {
            background: rgba(255,255,255,.15);
        }

        .logout {
            background: #ffffff;
            color: #087b49 !important;
            font-weight: bold;
        }

        /* MAIN */

        .container {
            max-width: 1250px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .welcome {
            background: linear-gradient(120deg, #087b49, #15965f);
            color: white;
            padding: 35px;
            border-radius: 12px;
            margin-bottom: 28px;
        }

        .welcome h1 {
            margin: 0 0 12px;
            font-size: 28px;
        }

        .welcome p {
            margin: 0;
            line-height: 1.7;
            color: #e3f5ea;
        }

        .welcome-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 23px;
        }

        .welcome-btn {
            display: inline-block;
            padding: 12px 19px;
            border-radius: 7px;
            text-decoration: none;
            background: white;
            color: #087b49;
            font-weight: bold;
        }

        .welcome-btn:hover {
            background: #e8f5ee;
        }

        /* SECTION */

        .section-title {
            margin: 0 0 18px;
            font-size: 21px;
        }

        .function-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .function-card {
            display: block;
            background: white;
            padding: 25px;
            border-radius: 11px;
            text-decoration: none;
            color: #26332c;
            border: 1px solid #e3eae5;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
            transition: .2s;
        }

        .function-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 18px rgba(0,0,0,.09);
        }

        .function-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #e8f5ee;
            color: #087b49;
            font-size: 25px;
            margin-bottom: 15px;
        }

        .function-card h3 {
            margin: 0 0 10px;
            color: #087b49;
            font-size: 18px;
        }

        .function-card p {
            margin: 0;
            color: #68766e;
            font-size: 14px;
            line-height: 1.6;
        }

        .card-action {
            display: inline-block;
            margin-top: 18px;
            color: #087b49;
            font-weight: bold;
            font-size: 14px;
        }

        /* GUIDE */

        .guide {
            background: white;
            padding: 25px;
            border-radius: 11px;
            margin-top: 25px;
            border: 1px solid #e3eae5;
        }

        .guide h2 {
            margin-top: 0;
            color: #087b49;
        }

        .guide-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .guide-item {
            padding: 15px;
            background: #f4f8f5;
            border-radius: 8px;
            line-height: 1.6;
        }

        .guide-number {
            font-size: 22px;
            font-weight: bold;
            color: #087b49;
        }

        /* FOOTER */

        .footer {
            margin-top: 35px;
            padding: 23px;
            text-align: center;
            background: #e8f0eb;
            color: #65756b;
            font-size: 14px;
        }

        @media (max-width: 750px) {

            .function-grid {
                grid-template-columns: 1fr;
            }

            .guide-list {
                grid-template-columns: 1fr;
            }

            .welcome {
                padding: 25px;
            }

            .welcome h1 {
                font-size: 23px;
            }

            .header {
                padding: 17px 20px;
            }

        }
    </style>

</head>

<body>

<!-- HEADER -->

<header class="header">

    <div class="header-content">

        <div class="logo">
            CỬA HÀNG CHO THUÊ THIẾT BỊ
        </div>

        <nav class="nav">

            <a href="danh_sach_thiet_bi.php">
                Đặt thuê thiết bị
            </a>

            <a href="don_dat_thue_cua_toi.php">
                Đơn thuê của tôi
            </a>

            <a href="logout.php" class="logout">
                Đăng xuất
            </a>

        </nav>

    </div>

</header>


<!-- MAIN -->

<main class="container">

    <!-- WELCOME -->

    <section class="welcome">

        <h1>
            Xin chào, <?php echo $tenHienThi; ?>!
        </h1>

        <p>
            Chào mừng bạn đến với hệ thống quản lý
            cửa hàng cho thuê thiết bị.
        </p>

        <p>
            Tại đây, bạn có thể tìm kiếm thiết bị,
            đặt thuê trực tuyến và theo dõi đơn thuê của mình.
        </p>

        <div class="welcome-actions">

            <a
                href="danh_sach_thiet_bi.php"
                class="welcome-btn"
            >
                + Đặt thuê thiết bị
            </a>

            <a
                href="don_dat_thue_cua_toi.php"
                class="welcome-btn"
            >
                Xem đơn thuê của tôi
            </a>

        </div>

    </section>


    <!-- FUNCTIONS -->

    <section>

        <h2 class="section-title">
            Các chức năng dành cho khách thuê
        </h2>

        <div class="function-grid">

            <a
                href="danh_sach_thiet_bi.php"
                class="function-card"
            >

                <div class="function-icon">
                    🛒
                </div>

                <h3>Đặt thuê thiết bị</h3>

                <p>
                    Xem danh sách thiết bị, lựa chọn
                    sản phẩm và tạo đơn đặt thuê trực tuyến.
                </p>

                <span class="card-action">
                    Bắt đầu đặt thuê →
                </span>

            </a>


            <a
                href="don_dat_thue_cua_toi.php"
                class="function-card"
            >

                <div class="function-icon">
                    📋
                </div>

                <h3>Đơn thuê của tôi</h3>

                <p>
                    Theo dõi đơn đặt thuê, trạng thái xác nhận,
                    thông tin nhận hàng và giao hàng.
                </p>

                <span class="card-action">
                    Xem danh sách đơn →
                </span>

            </a>


            <a href="hop_dong_hoa_don_cua_toi.php" class="function-card">

                <div class="function-icon">
                    📄
                </div>

                <h3>Hợp đồng và hóa đơn</h3>

                <p>
                    Xem các hợp đồng đã lập, thiết bị thuê,
                    hóa đơn, tiền đặt cọc và số tiền còn phải thanh toán.
                </p>

                <span class="card-action">Xem hợp đồng và hóa đơn →</span>

            </a>


            <a href="tai_khoan_ca_nhan.php" class="function-card">

                <div class="function-icon">
                    👤
                </div>

                <h3>Tài khoản cá nhân</h3>

                <p>
                    Xem và cập nhật họ tên, email, số điện thoại,
                    CCCD và địa chỉ liên hệ của bạn.
                </p>

                <span class="card-action">Quản lý tài khoản →</span>

            </a>

        </div>

    </section>


    <!-- GUIDE -->

    <section class="guide">

        <h2>
            Hướng dẫn thuê thiết bị
        </h2>

        <div class="guide-list">

            <div class="guide-item">

                <div class="guide-number">01</div>

                <strong>Chọn thiết bị</strong>

                <p>
                    Truy cập danh sách thiết bị và lựa chọn
                    thiết bị bạn cần sử dụng.
                </p>

            </div>


            <div class="guide-item">

                <div class="guide-number">02</div>

                <strong>Gửi đơn đặt thuê</strong>

                <p>
                    Kiểm tra số lượng, ngày thuê và
                    gửi thông tin đặt thuê.
                </p>

            </div>


            <div class="guide-item">

                <div class="guide-number">03</div>

                <strong>Theo dõi đơn hàng</strong>

                <p>
                    Theo dõi tình trạng xác nhận và
                    nhận thiết bị tại cửa hàng hoặc giao tận nhà.
                </p>

            </div>

        </div>

    </section>

</main>


<!-- FOOTER -->

<footer class="footer">

    <p>
        © <?php echo date("Y"); ?>
        Cửa hàng cho thuê thiết bị.
    </p>

    <p>
        Hệ thống quản lý thuê thiết bị trực tuyến.
    </p>

</footer>

</body>
</html>
