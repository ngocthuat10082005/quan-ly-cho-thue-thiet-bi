<?php

session_start();

require_once "config/database.php";

// ======================================================
// 1. KIỂM TRA ĐĂNG NHẬP
// ======================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// ======================================================
// 2. CHỈ ADMIN ĐƯỢC XEM THỐNG KÊ
// ======================================================

if ($_SESSION["vai_tro"] !== "admin") {
    die("Bạn không có quyền xem thống kê doanh thu.");
}


// ======================================================
// 3. LẤY KHOẢNG THỜI GIAN
// ======================================================

$tu_ngay = $_GET["tu_ngay"] ?? date("Y-m-01");

$den_ngay = $_GET["den_ngay"] ?? date("Y-m-d");


// ======================================================
// 4. KIỂM TRA ĐỊNH DẠNG NGÀY
// ======================================================

$ngay_bat_dau = DateTime::createFromFormat("Y-m-d", $tu_ngay);

$ngay_ket_thuc = DateTime::createFromFormat("Y-m-d", $den_ngay);

if (
    !$ngay_bat_dau ||
    !$ngay_ket_thuc ||
    $ngay_bat_dau->format("Y-m-d") !== $tu_ngay ||
    $ngay_ket_thuc->format("Y-m-d") !== $den_ngay
) {
    $tu_ngay = date("Y-m-01");
    $den_ngay = date("Y-m-d");
}


// ======================================================
// 5. KIỂM TRA KHOẢNG NGÀY
// ======================================================

if ($tu_ngay > $den_ngay) {
    $tam = $tu_ngay;
    $tu_ngay = $den_ngay;
    $den_ngay = $tam;
}


// ======================================================
// 6. THỐNG KÊ TỔNG QUAN
//
// Doanh thu ở đây tính từ tong_tien của hóa đơn
// đã thanh toán hoặc thanh toán một phần.
//
// Tiền đặt cọc và tiền bồi thường được thống kê riêng.
// ======================================================

$sql_summary = "
    SELECT
        COALESCE(SUM(thanh_toan), 0) AS doanh_thu,
        COUNT(*) AS so_hoa_don,
        COALESCE(AVG(thanh_toan), 0) AS trung_binh_hoa_don,
        COALESCE(SUM(tien_dat_coc), 0) AS tien_dat_coc,
        COALESCE(SUM(tien_boi_thuong), 0) AS tien_boi_thuong
    FROM hoa_don
    WHERE DATE(ngay_lap) BETWEEN ? AND ?
      AND trang_thai IN ('da_thanh_toan', 'thanh_toan_mot_phan')
";

$stmt_summary = $conn->prepare($sql_summary);

if (!$stmt_summary) {
    die("Lỗi SQL thống kê: " . $conn->error);
}

$stmt_summary->bind_param(
    "ss",
    $tu_ngay,
    $den_ngay
);

$stmt_summary->execute();

$result_summary = $stmt_summary->get_result();

$summary = $result_summary->fetch_assoc();

$stmt_summary->close();


// ======================================================
// 7. GÁN GIÁ TRỊ THỐNG KÊ
// ======================================================

$doanh_thu = (float) ($summary["doanh_thu"] ?? 0);

$so_hoa_don = (int) ($summary["so_hoa_don"] ?? 0);

$trung_binh_hoa_don = (float) (
    $summary["trung_binh_hoa_don"] ?? 0
);

$tien_dat_coc = (float) (
    $summary["tien_dat_coc"] ?? 0
);

$tien_boi_thuong = (float) (
    $summary["tien_boi_thuong"] ?? 0
);


// ======================================================
// 8. THỐNG KÊ DOANH THU THEO NGÀY
// ======================================================

$sql_daily = "
    SELECT
        DATE(ngay_lap) AS ngay,
        COUNT(*) AS so_hoa_don,
        COALESCE(SUM(thanh_toan), 0) AS doanh_thu
    FROM hoa_don
    WHERE DATE(ngay_lap) BETWEEN ? AND ?
      AND trang_thai IN ('da_thanh_toan', 'thanh_toan_mot_phan')
    GROUP BY DATE(ngay_lap)
    ORDER BY ngay DESC
";

$stmt_daily = $conn->prepare($sql_daily);

if (!$stmt_daily) {
    die("Lỗi SQL thống kê theo ngày: " . $conn->error);
}

$stmt_daily->bind_param(
    "ss",
    $tu_ngay,
    $den_ngay
);

$stmt_daily->execute();

$result_daily = $stmt_daily->get_result();


// ======================================================
// 9. ĐÓNG KẾT NỐI SAU KHI LẤY DỮ LIỆU
// ======================================================

$stmt_daily->close();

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

    <title>Thống kê doanh thu</title>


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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .filter-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .filter-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: bold;
            margin-bottom: 7px;
        }

        .form-group input {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .btn {
            display: inline-block;
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
            background: #007bff;
            color: white;
        }

        .btn:hover {
            background: #0056b3;
        }

        .btn-back {
            background: #666;
        }

        .btn-back:hover {
            background: #444;
        }

        .statistics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .card-title {
            color: #666;
            margin-bottom: 10px;
            font-size: 15px;
        }

        .card-value {
            font-size: 26px;
            font-weight: bold;
        }

        .table-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #f0f0f0;
        }

        .money {
            font-weight: bold;
        }

        .empty {
            text-align: center;
            color: #777;
            padding: 25px;
        }

        @media (max-width: 800px) {

            .statistics {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<div class="header">

    <h1>Thống kê doanh thu</h1>

    <p>
        Hệ thống Quản lý Cửa hàng cho thuê thiết bị
    </p>

</div>


<div class="container">


    <!-- BỘ LỌC THỜI GIAN -->

    <div class="filter-box">

        <h2>Chọn khoảng thời gian</h2>

        <form
            method="GET"
            action="thong_ke_doanh_thu.php"
            class="filter-form"
        >

            <div class="form-group">

                <label for="tu_ngay">
                    Từ ngày
                </label>

                <input
                    type="date"
                    id="tu_ngay"
                    name="tu_ngay"
                    value="<?php echo htmlspecialchars($tu_ngay); ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="den_ngay">
                    Đến ngày
                </label>

                <input
                    type="date"
                    id="den_ngay"
                    name="den_ngay"
                    value="<?php echo htmlspecialchars($den_ngay); ?>"
                    required
                >

            </div>


            <button
                type="submit"
                class="btn"
            >
                Xem thống kê
            </button>


            <a
                href="admin.php"
                class="btn btn-back"
            >
                Quay lại Admin
            </a>

        </form>

    </div>


    <!-- CÁC Ô THỐNG KÊ -->

    <div class="statistics">


        <div class="card">

            <div class="card-title">
                Doanh thu
            </div>

            <div class="card-value">

                <?php
                echo number_format(
                    $doanh_thu,
                    0,
                    ",",
                    "."
                );
                ?> đ

            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Số hóa đơn
            </div>

            <div class="card-value">

                <?php echo $so_hoa_don; ?>

            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Trung bình / hóa đơn
            </div>

            <div class="card-value">

                <?php
                echo number_format(
                    $trung_binh_hoa_don,
                    0,
                    ",",
                    "."
                );
                ?> đ

            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Tiền đặt cọc
            </div>

            <div class="card-value">

                <?php
                echo number_format(
                    $tien_dat_coc,
                    0,
                    ",",
                    "."
                );
                ?> đ

            </div>

        </div>


        <div class="card">

            <div class="card-title">
                Tiền bồi thường
            </div>

            <div class="card-value">

                <?php
                echo number_format(
                    $tien_boi_thuong,
                    0,
                    ",",
                    "."
                );
                ?> đ

            </div>

        </div>

    </div>


    <!-- BẢNG DOANH THU THEO NGÀY -->

    <div class="table-box">

        <h2>
            Doanh thu theo ngày
        </h2>

        <p>
            Khoảng thời gian:
            <strong>
                <?php echo htmlspecialchars($tu_ngay); ?>
            </strong>

            đến

            <strong>
                <?php echo htmlspecialchars($den_ngay); ?>
            </strong>
        </p>


        <table>

            <tr>

                <th>
                    Ngày
                </th>

                <th>
                    Số hóa đơn
                </th>

                <th>
                    Doanh thu
                </th>

            </tr>


            <?php if ($result_daily->num_rows > 0): ?>

                <?php while ($row = $result_daily->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php
                            echo date(
                                "d/m/Y",
                                strtotime($row["ngay"])
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo $row["so_hoa_don"];
                            ?>
                        </td>

                        <td class="money">

                            <?php
                            echo number_format(
                                $row["doanh_thu"],
                                0,
                                ",",
                                "."
                            );
                            ?>

                            đ

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="3"
                        class="empty"
                    >
                        Chưa có dữ liệu doanh thu
                        trong khoảng thời gian này.
                    </td>

                </tr>

            <?php endif; ?>

        </table>

    </div>


</div>

</body>

</html>