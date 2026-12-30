<?php

session_start();

require_once "config/database.php";

// =============================================
// 1. KIỂM TRA ĐĂNG NHẬP
// =============================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Chỉ Admin và Nhân viên được xem bồi thường
$vai_tro = $_SESSION["vai_tro"] ?? "";

if (!in_array($vai_tro, ["admin", "nhanvien"], true)) {
    die("Bạn không có quyền xem thông tin bồi thường.");
}

// Tạo token bảo vệ form xử lý bồi thường
if (empty($_SESSION["csrf_boi_thuong"])) {
    $_SESSION["csrf_boi_thuong"] = bin2hex(random_bytes(32));
}


// =============================================
// 2. LẤY THÔNG BÁO
// =============================================

$thong_bao = $_SESSION["thong_bao_boi_thuong"] ?? "";
$loai_thong_bao = $_SESSION["loai_thong_bao_boi_thuong"] ?? "";

unset($_SESSION["thong_bao_boi_thuong"]);
unset($_SESSION["loai_thong_bao_boi_thuong"]);


// =============================================
// 3. LẤY DANH SÁCH BỒI THƯỜNG
// =============================================

$sql = "
    SELECT
        bt.id AS boi_thuong_id,
        bt.tra_thiet_bi_id,
        bt.ly_do,
        bt.so_tien,
        bt.trang_thai,
        bt.ghi_chu,
        bt.ngay_tao,
        bt.phuong_thuc_thu,
        bt.ngay_thu,

        hd.id AS hop_dong_id,
        hd.ma_hop_dong,

        u.ho_ten AS ten_khach,
        kt.so_dien_thoai,

        tb.ma_thiet_bi,
        tb.ten_thiet_bi,

        dc.id AS dat_coc_id,
        COALESCE(dc.so_tien, 0) AS tien_coc,
        COALESCE(dc.so_tien_da_khau_tru, 0)
            AS so_tien_da_khau_tru,
        dc.trang_thai AS trang_thai_coc,

        nv.ho_ten AS ten_nhan_vien_thu

    FROM boi_thuong bt

    INNER JOIN tra_thiet_bi tt
        ON bt.tra_thiet_bi_id = tt.id

    INNER JOIN hop_dong hd
        ON tt.hop_dong_id = hd.id

    INNER JOIN khach_thue kt
        ON hd.khach_thue_id = kt.id

    INNER JOIN users u
        ON kt.user_id = u.id

    INNER JOIN thiet_bi tb
        ON tt.thiet_bi_id = tb.id

    LEFT JOIN dat_coc dc
        ON dc.hop_dong_id = hd.id

    LEFT JOIN users nv
        ON nv.id = bt.nhan_vien_thu

    ORDER BY
        CASE
            WHEN bt.trang_thai = 'chua_thu' THEN 0
            ELSE 1
        END,
        bt.id DESC
";

$result = $conn->query($sql);

if (!$result) {
    die(
        "Không thể tải danh sách bồi thường: "
        . $conn->error
    );
}

$cacKhoan = [];

while ($row = $result->fetch_assoc()) {
    $cacKhoan[] = $row;
}

$conn->close();


// =============================================
// 4. HÀM ĐỔI TÊN TRẠNG THÁI
// =============================================

function tenTrangThaiBoiThuong(string $trangThai): string
{
    switch ($trangThai) {

        case "chua_thu":
            return "Chưa thu";

        case "da_thu":
            return "Đã thu tiền";

        case "khau_tru_coc":
            return "Đã khấu trừ cọc";

        default:
            return "Không xác định";
    }
}

function tenPhuongThucThu(?string $phuongThuc): string
{
    switch ($phuongThuc) {

        case "tien_mat":
            return "Tiền mặt";

        case "chuyen_khoan":
            return "Chuyển khoản";

        case "khau_tru_coc":
            return "Khấu trừ tiền cọc";

        default:
            return "Chưa ghi nhận";
    }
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

    <title>Quản lý bồi thường</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            color: #222;
        }

        .header {
            background: #087b49;
            color: white;
            padding: 22px 30px;
        }

        .header h1 {
            margin: 0 0 8px;
        }

        .container {
            max-width: 1350px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .notice {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            background: #e8f5ee;
            color: #14532d;
        }

        .message {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1300px;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 11px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f0f0f0;
        }

        .money {
            white-space: nowrap;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            white-space: nowrap;
        }

        .pending {
            background: #fff3cd;
            color: #664d03;
        }

        .completed {
            background: #d1e7dd;
            color: #0f5132;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            background: #666;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            border: 0;
            cursor: pointer;
        }

        .btn-qr {
            background: #2563eb;
        }

        .btn-qr:hover {
            background: #1d4ed8;
        }

        .empty {
            text-align: center;
            color: #777;
            padding: 30px;
        }

        .muted {
            font-size: 13px;
            color: #666;
        }

    </style>

</head>

<body>


<div class="header">

    <h1>Quản lý bồi thường</h1>

    <div>
        Xin chào:

        <strong>
            <?php
            echo htmlspecialchars($_SESSION["ho_ten"]);
            ?>
        </strong>

        —

        <?php
        echo $vai_tro === "admin" ? "Admin" : "Nhân viên";
        ?>

    </div>

</div>


<div class="container">


    <?php if ($thong_bao !== ""): ?>

        <div class="message <?php
            echo $loai_thong_bao === "success"
                ? "success"
                : "error";
        ?>">

            <?php echo htmlspecialchars($thong_bao); ?>

        </div>

    <?php endif; ?>


    <div class="box">

        <h2>Danh sách khoản bồi thường</h2>

        <div class="notice">

            Trang này tổng hợp các khoản bồi thường được ghi nhận
            khi nhận trả thiết bị.

            <br><br>

            <strong>Lưu ý:</strong>
            Tiền mặt và khấu trừ tiền cọc được xử lý tại từng khoản.
            Với chuyển khoản, hãy tạo QR và chỉ xác nhận sau khi kiểm tra tiền thực tế vào tài khoản.

            <br><br>
            <a href="quan_ly_thanh_toan_boi_thuong_qr.php" class="btn btn-qr">
                Quản lý xác nhận QR bồi thường
            </a>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Khách thuê</th>
                        <th>Hợp đồng</th>
                        <th>Thiết bị</th>
                        <th>Lý do</th>
                        <th>Tiền bồi thường</th>
                        <th>Tiền cọc</th>
                        <th>Đã khấu trừ</th>
                        <th>Cọc còn lại</th>
                        <th>Trạng thái</th>
                        <th>Thông tin thu tiền</th>
                        <th>Thao tác</th>
                    </tr>

                </thead>


                <tbody>

                <?php if (count($cacKhoan) > 0): ?>

                    <?php foreach ($cacKhoan as $row): ?>

                        <?php

                        $tienCoc =
                            (float) $row["tien_coc"];

                        $daKhauTru =
                            (float) $row["so_tien_da_khau_tru"];

                        $cocConLai = max(
                            0,
                            $tienCoc - $daKhauTru
                        );

                        $soTienBoiThuong = (float) $row["so_tien"];

                        $khauTruCocKhongKhaDung =
                        empty($row["dat_coc_id"])
                        || $row["trang_thai_coc"] === "da_hoan"
                        || $cocConLai < $soTienBoiThuong;

                        $trangThai = $row["trang_thai"];

                        $classStatus =
                            $trangThai === "chua_thu"
                                ? "pending"
                                : "completed";

                        ?>


                        <tr>

                            <td>
                                <?php
                                echo (int) $row["boi_thuong_id"];
                                ?>
                            </td>


                            <td>

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $row["ten_khach"]
                                    );
                                    ?>
                                </strong>

                                <br>

                                SĐT:
                                <?php
                                echo htmlspecialchars(
                                    $row["so_dien_thoai"]
                                );
                                ?>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $row["ma_hop_dong"]
                                );
                                ?>

                            </td>


                            <td>

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $row["ten_thiet_bi"]
                                    );
                                    ?>
                                </strong>

                                <br>

                                <span class="muted">
                                    Mã:
                                    <?php
                                    echo htmlspecialchars(
                                        $row["ma_thiet_bi"]
                                    );
                                    ?>
                                </span>

                            </td>


                            <td>

                                <?php
                                echo nl2br(
                                    htmlspecialchars(
                                        $row["ly_do"]
                                    )
                                );
                                ?>

                                <?php if (!empty($row["ghi_chu"])): ?>

                                    <br><br>

                                    <span class="muted">
                                        Ghi chú:
                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $row["ghi_chu"]
                                            )
                                        );
                                        ?>
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    (float) $row["so_tien"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    $tienCoc,
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    $daKhauTru,
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    $cocConLai,
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                            </td>


                            <td>

                                <span class="status <?php
                                    echo $classStatus;
                                ?>">

                                    <?php
                                    echo htmlspecialchars(
                                        tenTrangThaiBoiThuong(
                                            $trangThai
                                        )
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        tenPhuongThucThu(
                                            $row["phuong_thuc_thu"]
                                        )
                                    );
                                    ?>
                                </strong>

                                <?php if (!empty($row["ngay_thu"])): ?>

                                    <br>

                                    <span class="muted">
                                        Ngày thu:
                                        <?php
                                        echo date(
                                            "d/m/Y H:i",
                                            strtotime($row["ngay_thu"])
                                        );
                                        ?>
                                    </span>

                                <?php endif; ?>


                                <?php if (
                                    !empty($row["ten_nhan_vien_thu"])
                                ): ?>

                                    <br>

                                    <span class="muted">
                                        Nhân viên:
                                        <?php
                                        echo htmlspecialchars(
                                            $row["ten_nhan_vien_thu"]
                                        );
                                        ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

    <?php if (
        $row["trang_thai"] === "chua_thu"
        && $soTienBoiThuong > 0
    ): ?>

        <form
            action="xu_ly_thu_boi_thuong.php"
            method="POST"
            onsubmit="return confirm(
                'Bạn có chắc muốn ghi nhận xử lý khoản bồi thường này?'
            );"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php
                echo htmlspecialchars(
                    $_SESSION["csrf_boi_thuong"]
                );
                ?>"
            >

            <input
                type="hidden"
                name="boi_thuong_id"
                value="<?php
                echo (int) $row["boi_thuong_id"];
                ?>"
            >

            <label
                for="phuong_thuc_<?php
                echo (int) $row["boi_thuong_id"];
                ?>"
            >
                Phương thức xử lý
            </label>

            <select
                id="phuong_thuc_<?php
                echo (int) $row["boi_thuong_id"];
                ?>"
                name="phuong_thuc_thu"
                required
            >

                <option value="tien_mat">
                    Tiền mặt
                </option>

                <option
                    value="khau_tru_coc"
                    <?php
                    echo $khauTruCocKhongKhaDung
                        ? "disabled"
                        : "";
                    ?>
                >
                    Khấu trừ tiền cọc
                    <?php
                    echo $khauTruCocKhongKhaDung
                        ? "(không đủ cọc)"
                        : "";
                    ?>
                </option>

            </select>

            <br><br>

            <button
                type="submit"
                class="btn"
            >
                Ghi nhận
            </button>

        </form>

        <p>
            <a
                class="btn btn-qr"
                href="tao_qr_boi_thuong.php?boi_thuong_id=<?php echo (int)$row["boi_thuong_id"]; ?>"
            >
                Tạo QR chuyển khoản
            </a>
        </p>

        <?php if ($khauTruCocKhongKhaDung): ?>

            <p class="muted">
                Tiền cọc không đủ hoặc chưa có tiền cọc
                để khấu trừ khoản này.
            </p>

        <?php endif; ?>

    <?php elseif (
        $row["trang_thai"] === "chua_thu"
        && $soTienBoiThuong <= 0
    ): ?>

        <span class="muted">
            Số tiền bồi thường bằng 0.
            Cần kiểm tra số tiền trước khi xử lý.
        </span>

    <?php else: ?>

        <span class="status completed">
            Đã xử lý
        </span>

    <?php endif; ?>

</td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="12"
                            class="empty"
                        >

                            <h3>Chưa có khoản bồi thường nào</h3>

                            <p>
                                Khi hệ thống ghi nhận thiết bị hỏng
                                hoặc mất trong quá trình trả hàng,
                                khoản bồi thường sẽ xuất hiện ở đây.
                            </p>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <?php if ($vai_tro === "admin"): ?>

        <a href="admin.php" class="btn">
            Quay lại Admin
        </a>

    <?php else: ?>

        <a href="nhanvien.php" class="btn">
            Quay lại Nhân viên
        </a>

    <?php endif; ?>


</div>


</body>
</html>