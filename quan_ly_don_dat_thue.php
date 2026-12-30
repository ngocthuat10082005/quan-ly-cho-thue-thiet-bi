<?php

session_start();

require_once "config/database.php";

// =====================================================
// 1. KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
// =====================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$vaiTro = $_SESSION["vai_tro"] ?? "";

if (!in_array($vaiTro, ["admin", "nhanvien"], true)) {
    die("Bạn không có quyền quản lý đơn đặt thuê.");
}


// =====================================================
// 2. TẠO TOKEN BẢO VỆ FORM
// =====================================================

if (empty($_SESSION["csrf_quan_ly_dat_thue"])) {
    $_SESSION["csrf_quan_ly_dat_thue"] = bin2hex(random_bytes(32));
}


// =====================================================
// 3. HÀM CHUYỂN TRANG KÈM THÔNG BÁO
// =====================================================

function chuyenTrangThongBao(string $loai, string $noiDung): void
{
    $_SESSION["thong_bao_dat_thue"] = $noiDung;
    $_SESSION["loai_thong_bao_dat_thue"] = $loai;

    header("Location: quan_ly_don_dat_thue.php");
    exit;
}


// =====================================================
// 4. XỬ LÝ XÁC NHẬN HOẶC HỦY ĐƠN
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["csrf_quan_ly_dat_thue"],
            $token
        )
    ) {
        chuyenTrangThongBao(
            "error",
            "Phiên làm việc không hợp lệ. Vui lòng thử lại."
        );
    }

    $action = $_POST["action"] ?? "";
    $donId = filter_var(
        $_POST["don_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$donId || $donId <= 0) {
        chuyenTrangThongBao(
            "error",
            "Mã đơn đặt thuê không hợp lệ."
        );
    }

    if (!in_array(
    $action,
    ["xac_nhan", "huy_don", "bat_dau_giao"],
    true
)) {
    chuyenTrangThongBao(
        "error",
        "Thao tác không hợp lệ."
    );
}

    try {

        // Bắt đầu transaction để tránh cập nhật nửa chừng
        $conn->begin_transaction();

        // Khóa đơn trong lúc xử lý
        $sqlDon = "
    SELECT
        id,
        ma_dat_thue,
        trang_thai,
        phuong_thuc_nhan,
        trang_thai_giao_hang
    FROM dat_thue
    WHERE id = ?
    FOR UPDATE
";

        $stmtDon = $conn->prepare($sqlDon);
        $stmtDon->bind_param("i", $donId);
        $stmtDon->execute();

        $resultDon = $stmtDon->get_result();

        if ($resultDon->num_rows !== 1) {
            $stmtDon->close();

            throw new Exception(
                "Không tìm thấy đơn đặt thuê."
            );
        }

        $don = $resultDon->fetch_assoc();
        $stmtDon->close();


        // =================================================
        // 4A. XÁC NHẬN ĐƠN
        // =================================================

        if ($action === "xac_nhan") {

            if ($don["trang_thai"] !== "cho_xac_nhan") {
                throw new Exception(
                    "Chỉ đơn đang chờ xác nhận mới được xác nhận."
                );
            }

            $sqlCapNhat = "
                UPDATE dat_thue
                SET trang_thai = 'da_xac_nhan'
                WHERE id = ?
                  AND trang_thai = 'cho_xac_nhan'
            ";

            $stmtCapNhat = $conn->prepare($sqlCapNhat);
            $stmtCapNhat->bind_param("i", $donId);
            $stmtCapNhat->execute();

            if ($stmtCapNhat->affected_rows !== 1) {
                $stmtCapNhat->close();

                throw new Exception(
                    "Không thể xác nhận đơn. Vui lòng tải lại trang."
                );
            }

            $stmtCapNhat->close();

            // Xác nhận đơn không thay đổi số lượng kho
            $conn->commit();

            chuyenTrangThongBao(
                "success",
                "Đã xác nhận đơn " . $don["ma_dat_thue"] . "."
            );
        }
        
        // =================================================
        // 4B. BẮT ĐẦU GIAO HÀNG
        // =================================================

        if ($action === "bat_dau_giao") {

            // Đơn phải được cửa hàng xác nhận trước.
            if ($don["trang_thai"] !== "da_xac_nhan") {
                throw new Exception(
                    "Chỉ đơn đã được xác nhận mới có thể giao hàng."
                );
            }

            // Chỉ áp dụng cho đơn giao tận nhà.
            if ($don["phuong_thuc_nhan"] !== "giao_tan_nha") {
                throw new Exception(
                    "Đơn này không sử dụng hình thức giao tận nhà."
                );
            }

            // Chỉ đơn đang chờ giao mới được bắt đầu giao.
            if ($don["trang_thai_giao_hang"] !== "cho_giao") {
                throw new Exception(
                    "Đơn không ở trạng thái chờ giao hoặc đã được xử lý."
                );
            }

            $sqlBatDauGiao = "
                UPDATE dat_thue
                SET trang_thai_giao_hang = 'dang_giao'
                WHERE id = ?
                  AND trang_thai = 'da_xac_nhan'
                  AND phuong_thuc_nhan = 'giao_tan_nha'
                  AND trang_thai_giao_hang = 'cho_giao'
            ";

            $stmtBatDauGiao = $conn->prepare($sqlBatDauGiao);
            $stmtBatDauGiao->bind_param("i", $donId);
            $stmtBatDauGiao->execute();

            if ($stmtBatDauGiao->affected_rows !== 1) {
                $stmtBatDauGiao->close();

                throw new Exception(
                    "Không thể cập nhật trạng thái giao hàng. "
                    . "Vui lòng tải lại trang và kiểm tra đơn."
                );
            }

            $stmtBatDauGiao->close();

            // Chỉ cập nhật trạng thái giao hàng, không thay đổi tồn kho.
            $conn->commit();

            chuyenTrangThongBao(
                "success",
                "Đơn "
                . $don["ma_dat_thue"]
                . " đã chuyển sang trạng thái đang giao."
            );
        }



        // =================================================
        // 4C. HỦY ĐƠN VÀ HOÀN LẠI SỐ LƯỢNG ĐÃ ĐẶT
        // =================================================

        if ($action === "huy_don") {

            if (!in_array(
                $don["trang_thai"],
                ["cho_xac_nhan", "da_xac_nhan"],
                true
            )) {
                throw new Exception(
                    "Đơn này không thể hủy. "
                    . "Đơn đã hủy hoặc đã chuyển thành hợp đồng."
                );
            }
            // Không cho hủy đơn giao tận nhà khi hàng đang giao
// hoặc đã giao cho khách.
if (
    $don["phuong_thuc_nhan"] === "giao_tan_nha"
    && in_array(
        $don["trang_thai_giao_hang"],
        ["dang_giao", "da_giao"],
        true
    )
) {
    throw new Exception(
        "Không thể hủy đơn khi thiết bị đang giao "
        . "hoặc đã được giao cho khách."
    );
}

            // Lấy các thiết bị trong đơn theo thứ tự ID
            $sqlChiTiet = "
                SELECT thiet_bi_id, so_luong
                FROM chi_tiet_dat_thue
                WHERE dat_thue_id = ?
                ORDER BY thiet_bi_id
                FOR UPDATE
            ";

            $stmtChiTiet = $conn->prepare($sqlChiTiet);
            $stmtChiTiet->bind_param("i", $donId);
            $stmtChiTiet->execute();

            $resultChiTiet = $stmtChiTiet->get_result();

            $cacThietBi = [];

            while ($item = $resultChiTiet->fetch_assoc()) {
                $cacThietBi[] = $item;
            }

            $stmtChiTiet->close();

            if (count($cacThietBi) === 0) {
                throw new Exception(
                    "Đơn không có chi tiết thiết bị để hoàn kho."
                );
            }


            // Trả số lượng đã đặt về kho
            $sqlHoanKho = "
                UPDATE thiet_bi
                SET so_luong_da_dat = so_luong_da_dat - ?
                WHERE id = ?
                  AND so_luong_da_dat >= ?
            ";

            $stmtHoanKho = $conn->prepare($sqlHoanKho);

            foreach ($cacThietBi as $item) {

                $thietBiId = (int) $item["thiet_bi_id"];
                $soLuong = (int) $item["so_luong"];

                if ($soLuong <= 0) {
                    throw new Exception(
                        "Số lượng chi tiết đơn không hợp lệ."
                    );
                }

                $stmtHoanKho->bind_param(
                    "iii",
                    $soLuong,
                    $thietBiId,
                    $soLuong
                );

                $stmtHoanKho->execute();

                if ($stmtHoanKho->affected_rows !== 1) {
                    throw new Exception(
                        "Không thể hoàn kho thiết bị ID "
                        . $thietBiId
                        . ". Vui lòng kiểm tra số lượng trong database."
                    );
                }
            }

            $stmtHoanKho->close();


            // Cập nhật trạng thái đơn
            $sqlHuyDon = "
                UPDATE dat_thue
                SET trang_thai = 'da_huy'
                WHERE id = ?
            ";

            $stmtHuyDon = $conn->prepare($sqlHuyDon);
            $stmtHuyDon->bind_param("i", $donId);
            $stmtHuyDon->execute();
            $stmtHuyDon->close();


            // Hoàn tất cả hai thay đổi cùng lúc
            $conn->commit();

            chuyenTrangThongBao(
                "success",
                "Đã hủy đơn "
                . $don["ma_dat_thue"]
                . " và hoàn lại số lượng thiết bị về kho."
            );
        }

    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Bỏ qua nếu transaction đã kết thúc
        }

        chuyenTrangThongBao(
            "error",
            "Không thể xử lý đơn đặt thuê: " . $e->getMessage()
        );
    }
}


// =====================================================
// 5. LẤY THÔNG BÁO SAU KHI XỬ LÝ
// =====================================================

$thongBao = $_SESSION["thong_bao_dat_thue"] ?? "";
$loaiThongBao = $_SESSION["loai_thong_bao_dat_thue"] ?? "";

unset($_SESSION["thong_bao_dat_thue"]);
unset($_SESSION["loai_thong_bao_dat_thue"]);


// =====================================================
// 6. LỌC DANH SÁCH ĐƠN VÀ THÔNG TIN KHÁCH
// =====================================================

// Bộ lọc "cho_tiep_nhan" thay thế trang tiep_nhan_don_dat_thue.php:
// chỉ hiển thị đơn đã xác nhận, nhận tại cửa hàng và chưa có hợp đồng.
$boLoc = $_GET["bo_loc"] ?? "tat_ca";
$cacBoLocHopLe = [
    "tat_ca",
    "cho_xac_nhan",
    "da_xac_nhan",
    "cho_tiep_nhan",
    "giao_tan_nha",
    "da_chuyen_hop_dong",
    "da_huy"
];

if (!is_string($boLoc) || !in_array($boLoc, $cacBoLocHopLe, true)) {
    $boLoc = "tat_ca";
}

$dieukienLoc = "";

switch ($boLoc) {
    case "cho_xac_nhan":
        $dieukienLoc = "WHERE dt.trang_thai = 'cho_xac_nhan'";
        break;

    case "da_xac_nhan":
        $dieukienLoc = "WHERE dt.trang_thai = 'da_xac_nhan'";
        break;

    case "cho_tiep_nhan":
        $dieukienLoc = "
            WHERE dt.trang_thai = 'da_xac_nhan'
              AND dt.phuong_thuc_nhan = 'tai_cua_hang'
              AND dt.hop_dong_id IS NULL
        ";
        break;

    case "giao_tan_nha":
        $dieukienLoc = "WHERE dt.phuong_thuc_nhan = 'giao_tan_nha'";
        break;

    case "da_chuyen_hop_dong":
        $dieukienLoc = "WHERE dt.trang_thai = 'da_chuyen_hop_dong'";
        break;

    case "da_huy":
        $dieukienLoc = "WHERE dt.trang_thai = 'da_huy'";
        break;
}

$sqlDanhSach = "
    SELECT
        dt.id,
        dt.ma_dat_thue,
        dt.ngay_dat,
        dt.ngay_nhan_du_kien,
        dt.ngay_tra_du_kien,
        dt.phuong_thuc_nhan,
        dt.dia_chi_giao_hang,
        dt.phi_giao_hang,
        dt.trang_thai,
        dt.trang_thai_giao_hang,
        dt.hop_dong_id,
        dt.ghi_chu,
        kt.so_dien_thoai,
        kt.cmnd_cccd,
        u.ho_ten

    FROM dat_thue dt

    INNER JOIN khach_thue kt
        ON dt.khach_thue_id = kt.id

    INNER JOIN users u
        ON kt.user_id = u.id

    $dieukienLoc

    ORDER BY dt.id DESC
";

$resultDanhSach = $conn->query($sqlDanhSach);

if (!$resultDanhSach) {
    die("Không thể tải danh sách đơn: " . $conn->error);
}

$cacDon = [];

while ($don = $resultDanhSach->fetch_assoc()) {
    $cacDon[] = $don;
}


// =====================================================
// 7. LẤY CHI TIẾT CÁC ĐƠN
// =====================================================

$sqlChiTietTatCa = "
    SELECT
        ct.dat_thue_id,
        ct.so_luong,
        ct.don_gia_thue,
        ct.so_ngay,
        ct.thanh_tien,
        tb.ma_thiet_bi,
        tb.ten_thiet_bi

    FROM chi_tiet_dat_thue ct

    INNER JOIN thiet_bi tb
        ON ct.thiet_bi_id = tb.id

    ORDER BY ct.dat_thue_id DESC, ct.id ASC
";

$resultChiTietTatCa = $conn->query($sqlChiTietTatCa);

if (!$resultChiTietTatCa) {
    die("Không thể tải chi tiết đơn: " . $conn->error);
}

$chiTietTheoDon = [];

while ($item = $resultChiTietTatCa->fetch_assoc()) {

    $idDon = (int) $item["dat_thue_id"];

    if (!isset($chiTietTheoDon[$idDon])) {
        $chiTietTheoDon[$idDon] = [];
    }

    $chiTietTheoDon[$idDon][] = $item;
}


// =====================================================
// 8. HÀM HIỂN THỊ TRẠNG THÁI
// =====================================================

function tenTrangThaiDon(string $trangThai): string
{
    switch ($trangThai) {
        case "cho_xac_nhan":
            return "Chờ xác nhận";

        case "da_xac_nhan":
            return "Đã xác nhận";

        case "da_huy":
            return "Đã hủy";

        case "da_chuyen_hop_dong":
            return "Đã chuyển thành hợp đồng";

        default:
            return "Không xác định";
    }
}

function tenPhuongThucNhan(string $phuongThuc): string
{
    switch ($phuongThuc) {
        case "tai_cua_hang":
            return "Nhận tại cửa hàng";

        case "giao_tan_nha":
            return "Giao tận nhà";

        default:
            return "Chưa xác định";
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

    <title>Quản lý đơn đặt thuê</title>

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
            max-width: 1250px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .box {
            background: white;
            padding: 24px;
            border-radius: 10px;
            margin-bottom: 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,.08);
        }

        .notice {
            padding: 13px;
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
            min-width: 1050px;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            vertical-align: top;
            text-align: left;
        }

        th {
            background: #f0f0f0;
        }

        .status {
            display: inline-block;
            background: #fff3cd;
            color: #664d03;
            padding: 5px 8px;
            border-radius: 5px;
            white-space: nowrap;
        }

        .status.done {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status.cancelled {
            background: #f8d7da;
            color: #842029;
        }

        .btn {
            display: inline-block;
            padding: 9px 13px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            color: white;
            font-size: 14px;
            margin: 3px 0;
        }

        .btn-confirm {
            background: #198754;
        }

        .btn-cancel {
            background: #dc3545;
        }

        .btn-back {
            background: #666;
        }

        .btn-contract {
            background: #0d6efd;
        }

        .detail-list {
            margin: 0;
            padding-left: 20px;
        }

        .detail-list li {
            margin-bottom: 7px;
        }

        .money {
            white-space: nowrap;
            font-weight: bold;
        }

        .muted {
            color: #666;
            font-size: 13px;
        }

        .empty {
            text-align: center;
            color: #777;
            padding: 25px;
        }


        .filter-form {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin: 18px 0 20px;
            padding: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .filter-form label {
            font-weight: bold;
        }

        .filter-form select {
            min-width: 270px;
            max-width: 100%;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: white;
            font-size: 14px;
        }

        .btn-filter {
            background: #087b49;
        }

        .filter-note {
            margin: 0 0 16px;
            padding: 12px 14px;
            background: #e8f5ee;
            color: #14532d;
            border-radius: 6px;
            line-height: 1.5;
        }

    </style>

</head>

<body>

<div class="header">

    <h1>Quản lý đơn đặt thuê</h1>

    <div>
        Xin chào:
        <strong>
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </strong>
        —
        <?php echo $vaiTro === "admin" ? "Admin" : "Nhân viên"; ?>
    </div>

</div>


<div class="container">

    <?php if ($thongBao !== ""): ?>

        <div class="notice <?php
            echo $loaiThongBao === "success" ? "success" : "error";
        ?>">
            <?php echo htmlspecialchars($thongBao); ?>
        </div>

    <?php endif; ?>


    <div class="box">

        <h2>Danh sách đơn đặt thuê</h2>

        <p>
            Quản lý toàn bộ đơn đặt thuê tại một nơi: xác nhận, hủy đơn,
            theo dõi giao hàng và lọc các đơn đã xác nhận đang chờ tiếp nhận.
            Hủy đơn sẽ tự động hoàn lại số lượng thiết bị đã đặt.
        </p>

        <form method="GET" class="filter-form">
            <label for="bo_loc">Lọc danh sách:</label>
            <select name="bo_loc" id="bo_loc">
                <option value="tat_ca" <?php echo $boLoc === "tat_ca" ? "selected" : ""; ?>>Tất cả đơn</option>
                <option value="cho_xac_nhan" <?php echo $boLoc === "cho_xac_nhan" ? "selected" : ""; ?>>Chờ xác nhận</option>
                <option value="da_xac_nhan" <?php echo $boLoc === "da_xac_nhan" ? "selected" : ""; ?>>Đã xác nhận</option>
                <option value="cho_tiep_nhan" <?php echo $boLoc === "cho_tiep_nhan" ? "selected" : ""; ?>>Đã xác nhận – chờ tiếp nhận tại cửa hàng</option>
                <option value="giao_tan_nha" <?php echo $boLoc === "giao_tan_nha" ? "selected" : ""; ?>>Đơn giao tận nhà</option>
                <option value="da_chuyen_hop_dong" <?php echo $boLoc === "da_chuyen_hop_dong" ? "selected" : ""; ?>>Đã chuyển thành hợp đồng</option>
                <option value="da_huy" <?php echo $boLoc === "da_huy" ? "selected" : ""; ?>>Đã hủy</option>
            </select>
            <button type="submit" class="btn btn-filter">Áp dụng bộ lọc</button>
            <a href="quan_ly_don_dat_thue.php" class="btn btn-back">Xem tất cả</a>
        </form>

        <?php if ($boLoc === "cho_tiep_nhan"): ?>
            <div class="filter-note">
                Danh sách này thay thế trang tiếp nhận đơn riêng: gồm các đơn đã được cửa hàng xác nhận,
                khách chọn nhận tại cửa hàng và đơn chưa được liên kết với hợp đồng.
                Tại đây có thể tiếp tục kiểm tra thông tin và thiết bị của nhiều đơn cùng lúc.
            </div>
        <?php endif; ?>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Mã đơn / Ngày đặt</th>
                        <th>Thông tin khách</th>
                        <th>Thời gian thuê</th>
                        <th>Thiết bị</th>
                        <th>Nhận hàng</th>
                        <th>Tổng tạm tính</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($cacDon) > 0): ?>

                    <?php foreach ($cacDon as $don): ?>

                        <?php

                        $donId = (int) $don["id"];

                        $cacChiTiet = $chiTietTheoDon[$donId] ?? [];

                        $tongTienThue = 0;

                        foreach ($cacChiTiet as $item) {
                            $tongTienThue += (float) $item["thanh_tien"];
                        }

                        $phiGiao = (float) ($don["phi_giao_hang"] ?? 0);

                        $tongTamTinh = $tongTienThue + $phiGiao;

                        $trangThai = $don["trang_thai"];

                        $classTrangThai = "";

                        if ($trangThai === "da_xac_nhan") {
                            $classTrangThai = "done";
                        } elseif ($trangThai === "da_huy") {
                            $classTrangThai = "cancelled";
                        } elseif ($trangThai === "da_chuyen_hop_dong") {
                            $classTrangThai = "done";
                        }

                        ?>

                        <tr>

                            <td>

                                <strong>
                                    <?php
                                    echo htmlspecialchars($don["ma_dat_thue"]);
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

                                <strong>
                                    <?php
                                    echo htmlspecialchars($don["ho_ten"]);
                                    ?>
                                </strong>

                                <br>

                                SĐT:
                                <?php
                                echo htmlspecialchars($don["so_dien_thoai"]);
                                ?>

                                <br>

                                <span class="muted">
                                    CCCD:
                                    <?php
                                    echo htmlspecialchars($don["cmnd_cccd"]);
                                    ?>
                                </span>

                            </td>


                            <td>

                                Nhận:
                                <strong>
                                    <?php
                                    echo date(
                                        "d/m/Y",
                                        strtotime($don["ngay_nhan_du_kien"])
                                    );
                                    ?>
                                </strong>

                                <br>

                                Trả:
                                <strong>
                                    <?php
                                    echo date(
                                        "d/m/Y",
                                        strtotime($don["ngay_tra_du_kien"])
                                    );
                                    ?>
                                </strong>

                            </td>


                            <td>

                                <?php if (count($cacChiTiet) > 0): ?>

                                    <ul class="detail-list">

                                        <?php foreach ($cacChiTiet as $item): ?>

                                            <li>

                                                <strong>
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item["ten_thiet_bi"]
                                                    );
                                                    ?>
                                                </strong>

                                                <br>

                                                <span class="muted">
                                                    Mã:
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item["ma_thiet_bi"]
                                                    );
                                                    ?>
                                                </span>

                                                <br>

                                                Số lượng:
                                                <?php
                                                echo (int) $item["so_luong"];
                                                ?>

                                                ×

                                                <?php
                                                echo number_format(
                                                    (float) $item["don_gia_thue"],
                                                    0,
                                                    ",",
                                                    "."
                                                );
                                                ?>
                                                đ/ngày

                                                <br>

                                                Số ngày:
                                                <?php
                                                echo (int) $item["so_ngay"];
                                                ?>

                                            </li>

                                        <?php endforeach; ?>

                                    </ul>

                                <?php else: ?>

                                    Không có chi tiết thiết bị

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    tenPhuongThucNhan(
                                        $don["phuong_thuc_nhan"]
                                    )
                                );
                                ?>

                                <?php if ($phiGiao > 0): ?>

                                    <br>
                                    Phí giao:
                                    <?php
                                    echo number_format(
                                        $phiGiao,
                                        0,
                                        ",",
                                        "."
                                    );
                                    ?>
                                    đ

                                <?php endif; ?>

                                <?php if (!empty($don["dia_chi_giao_hang"])): ?>

                                    <br>
                                    Địa chỉ:
                                    <?php
                                    echo htmlspecialchars(
                                        $don["dia_chi_giao_hang"]
                                    );
                                    ?>

                                <?php endif; ?>

                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    $tongTamTinh,
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                                <br>

                                <span class="muted">
                                    Tiền thuê:
                                    <?php
                                    echo number_format(
                                        $tongTienThue,
                                        0,
                                        ",",
                                        "."
                                    );
                                    ?>
                                    đ
                                </span>

                            </td>


                            <td>

                                <span class="status <?php
                                    echo $classTrangThai;
                                ?>">

                                    <?php
                                    echo htmlspecialchars(
                                        tenTrangThaiDon($trangThai)
                                    );
                                    ?>

                                </span>

                                <?php if (!empty($don["ghi_chu"])): ?>

                                    <br><br>

                                    <span class="muted">
                                        Ghi chú:
                                        <?php
                                        echo nl2br(
                                            htmlspecialchars($don["ghi_chu"])
                                        );
                                        ?>
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php if (
                                    $trangThai === "cho_xac_nhan"
                                ): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php
                                            echo htmlspecialchars(
                                                $_SESSION["csrf_quan_ly_dat_thue"]
                                            );
                                            ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="don_id"
                                            value="<?php echo $donId; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="xac_nhan"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-confirm"
                                        >
                                            Xác nhận đơn
                                        </button>

                                    </form>

                                <?php endif; ?>


                               <?php if (
    in_array(
        $trangThai,
        ["cho_xac_nhan", "da_xac_nhan"],
        true
    )
    && !(
        ($don["phuong_thuc_nhan"] ?? "") === "giao_tan_nha"
        && in_array(
            ($don["trang_thai_giao_hang"] ?? ""),
            ["dang_giao", "da_giao"],
            true
        )
    )
): ?>

                                    <form
                                        method="POST"
                                        onsubmit="
                                            return confirm(
                                                'Bạn có chắc muốn hủy đơn này? '
                                                + 'Số lượng đã đặt sẽ được hoàn lại kho.'
                                            );
                                        "
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php
                                            echo htmlspecialchars(
                                                $_SESSION["csrf_quan_ly_dat_thue"]
                                            );
                                            ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="don_id"
                                            value="<?php echo $donId; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="huy_don"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-cancel"
                                        >
                                            Hủy đơn
                                        </button>

                                    </form>

                                <?php endif; ?>

                                
<?php if (
    $trangThai === "da_xac_nhan"
    && ($don["phuong_thuc_nhan"] ?? "") === "giao_tan_nha"
    && ($don["trang_thai_giao_hang"] ?? "") === "cho_giao"
): ?>

<span class="status">
    Chờ giao hàng
</span>

<br><br>
    <form
        method="POST"
        onsubmit="return confirm('Bạn xác nhận bắt đầu giao đơn này?');"
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?php
                echo htmlspecialchars(
                    $_SESSION["csrf_quan_ly_dat_thue"]
                );
            ?>"
        >

        <input
            type="hidden"
            name="don_id"
            value="<?php echo $donId; ?>"
        >

        <input
            type="hidden"
            name="action"
            value="bat_dau_giao"
        >

        <button
            type="submit"
            class="btn btn-confirm"
        >
            Bắt đầu giao hàng
        </button>
    </form>

<?php elseif (
    ($don["phuong_thuc_nhan"] ?? "") === "giao_tan_nha"
    && ($don["trang_thai_giao_hang"] ?? "") === "dang_giao"
): ?>

    <span class="status done">
        Đang giao hàng
    </span>

<?php elseif (
    ($don["phuong_thuc_nhan"] ?? "") === "giao_tan_nha"
    && ($don["trang_thai_giao_hang"] ?? "") === "da_giao"
): ?>

    <span class="status done">
        Đã giao hàng
    </span>

<?php endif; ?>


                                <?php
                                // Chỉ hiển thị nút lập hợp đồng khi đơn đã xác nhận,
                                // chưa liên kết hợp đồng và đã đủ điều kiện nhận thiết bị.
                                $duDieuKienLapHopDong = (
                                    $trangThai === "da_xac_nhan"
                                    && $don["hop_dong_id"] === null
                                    && (
                                        ($don["phuong_thuc_nhan"] ?? "") === "tai_cua_hang"
                                        || (
                                            ($don["phuong_thuc_nhan"] ?? "") === "giao_tan_nha"
                                            && ($don["trang_thai_giao_hang"] ?? "") === "da_giao"
                                        )
                                    )
                                );
                                ?>

                                <?php if ($duDieuKienLapHopDong): ?>

                                    <a
                                        href="lap_hop_dong.php?don_id=<?php echo $donId; ?>"
                                        class="btn btn-contract"
                                        onclick="return confirm('Mở biểu mẫu lập hợp đồng và hóa đơn cho đơn này?');"
                                    >
                                        Lập hợp đồng và hóa đơn
                                    </a>

                                <?php endif; ?>


                                <?php if (
                                    $trangThai === "da_chuyen_hop_dong"
                                ): ?>

                                    <span class="muted">
                                        Đơn đã được chuyển thành hợp đồng.
                                    </span>

                                <?php elseif (
                                    $trangThai === "da_huy"
                                ): ?>

                                    <span class="muted">
                                        Đơn đã hủy.
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="empty">
                            Chưa có đơn đặt thuê nào.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <?php if ($vaiTro === "admin"): ?>

        <a href="admin.php" class="btn btn-back">
            Quay lại trang Admin
        </a>

    <?php else: ?>

        <a href="nhanvien.php" class="btn btn-back">
            Quay lại trang Nhân viên
        </a>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$conn->close();
?>