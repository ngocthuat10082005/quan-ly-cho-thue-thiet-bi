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
$idHoaDon = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$idHoaDon || $idHoaDon < 1) {
    http_response_code(400);
    die("Mã hóa đơn không hợp lệ.");
}

// =====================================================
// HÀM HỖ TRỢ
// =====================================================

function hChiTietHoaDon($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tienChiTietHoaDon($value): string {
    return number_format((float)$value, 0, ",", ".") . " đ";
}

function ngayChiTietHoaDon($value): string {
    if (empty($value)) {
        return "Chưa cập nhật";
    }

    $timestamp = strtotime((string)$value);
    return $timestamp ? date("d/m/Y H:i", $timestamp) : (string)$value;
}

// =====================================================
// LẤY THÔNG TIN HÓA ĐƠN, HỢP ĐỒNG VÀ KHÁCH THUÊ
// =====================================================

$hoaDon = null;
$chiTietThue = [];
$giaoDichQR = [];
$loi = "";
$loiLichSuQR = "";

$sqlHoaDon = "
    SELECT
        hd.id,
        hd.ma_hoa_don,
        hd.ngay_lap,
        hd.tong_tien,
        hd.tien_dat_coc,
        hd.tien_boi_thuong,
        hd.thanh_toan,
        hd.trang_thai,
        hd.ghi_chu AS ghi_chu_hoa_don,

        h.id AS hop_dong_id,
        h.ma_hop_dong,
        h.ngay_bat_dau,
        h.ngay_ket_thuc,
        h.tien_thue,
        h.tien_dat_coc AS tien_coc_hop_dong,
        h.trang_thai AS trang_thai_hop_dong,
        h.ghi_chu AS ghi_chu_hop_dong,

        u.ho_ten AS ten_khach,
        u.email,
        kt.so_dien_thoai,
        kt.cmnd_cccd,
        kt.dia_chi,

        dt.phuong_thuc_nhan,
        dt.phi_giao_hang,
        dt.dia_chi_giao_hang,
        dt.trang_thai_giao_hang,

        nv.ho_ten AS ten_nhan_vien

    FROM hoa_don hd

    INNER JOIN hop_dong h
        ON hd.hop_dong_id = h.id

    INNER JOIN khach_thue kt
        ON h.khach_thue_id = kt.id

    INNER JOIN users u
        ON kt.user_id = u.id

    LEFT JOIN dat_thue dt
        ON dt.hop_dong_id = h.id

    LEFT JOIN users nv
        ON hd.nhan_vien_id = nv.id

    WHERE hd.id = ?
    LIMIT 1
";

try {
    $stmt = $conn->prepare($sqlHoaDon);
    if (!$stmt) {
        throw new Exception("Không thể chuẩn bị truy vấn hóa đơn.");
    }

    $stmt->bind_param("i", $idHoaDon);
    $stmt->execute();
    $result = $stmt->get_result();
    $hoaDon = $result->fetch_assoc();
    $stmt->close();

    if (!$hoaDon) {
        http_response_code(404);
        throw new Exception("Không tìm thấy hóa đơn được yêu cầu.");
    }

    // Chi tiết thiết bị lấy từ chi_tiet_hop_dong đã gắn với hóa đơn.
    // Không cập nhật dữ liệu trong quá trình xem chi tiết.
    $sqlChiTiet = "
        SELECT
            cthd.id,
            cthd.so_luong,
            cthd.don_gia,
            cthd.so_ngay,
            cthd.thanh_tien,
            tb.ma_thiet_bi,
            tb.ten_thiet_bi
        FROM chi_tiet_hop_dong cthd
        INNER JOIN thiet_bi tb
            ON cthd.thiet_bi_id = tb.id
        WHERE cthd.hop_dong_id = ?
        ORDER BY cthd.id ASC
    ";

    $stmtCT = $conn->prepare($sqlChiTiet);
    if (!$stmtCT) {
        throw new Exception("Không thể chuẩn bị truy vấn chi tiết thiết bị.");
    }

    $stmtCT->bind_param("i", $hoaDon["hop_dong_id"]);
    $stmtCT->execute();
    $resultCT = $stmtCT->get_result();

    while ($row = $resultCT->fetch_assoc()) {
        $chiTietThue[] = $row;
    }

    $stmtCT->close();

} catch (Throwable $e) {
    error_log("Lỗi xem chi tiết hóa đơn: " . $e->getMessage());
    $loi = $e->getMessage();
}

// Lịch sử yêu cầu QR chỉ đọc, không xác nhận hoặc thay đổi khoản thanh toán.
// Nếu truy vấn lịch sử QR gặp lỗi, thông tin hóa đơn chính vẫn được hiển thị.
if ($hoaDon) {
    try {
        $sqlQR = "
            SELECT
                q.id,
                q.ma_tham_chieu,
                q.so_tien,
                q.noi_dung_chuyen_khoan,
                q.phuong_thuc,
                q.trang_thai,
                q.ma_giao_dich_ngan_hang,
                q.ngay_tao,
                q.ngay_xac_nhan,
                q.ghi_chu,
                nv.ho_ten AS ten_nguoi_xac_nhan
            FROM giao_dich_thanh_toan_qr q
            LEFT JOIN users nv
                ON q.nguoi_xac_nhan = nv.id
            WHERE q.hoa_don_id = ?
            ORDER BY q.ngay_tao DESC, q.id DESC
        ";

        $stmtQR = $conn->prepare($sqlQR);
        if (!$stmtQR) {
            throw new Exception("Không thể chuẩn bị truy vấn lịch sử QR.");
        }

        $stmtQR->bind_param("i", $idHoaDon);
        $stmtQR->execute();
        $resultQR = $stmtQR->get_result();

        while ($rowQR = $resultQR->fetch_assoc()) {
            $giaoDichQR[] = $rowQR;
        }

        $stmtQR->close();
    } catch (Throwable $e) {
        error_log("Lỗi tải lịch sử thanh toán QR: " . $e->getMessage());
        $loiLichSuQR = "Chưa thể tải lịch sử yêu cầu QR. Thông tin hóa đơn vẫn được giữ nguyên.";
    }
}

$conn->close();

$tongTien = $hoaDon ? (float)$hoaDon["tong_tien"] : 0;
$daThanhToan = $hoaDon ? (float)$hoaDon["thanh_toan"] : 0;
$tienCoc = $hoaDon ? (float)$hoaDon["tien_dat_coc"] : 0;
$tienConLai = max(0, $tongTien - $daThanhToan);
$phiGiaoHang = $hoaDon ? (float)($hoaDon["phi_giao_hang"] ?? 0) : 0;
$phuongThucNhan = $hoaDon["phuong_thuc_nhan"] ?? "tai_cua_hang";
$diaChiGiaoHang = $hoaDon["dia_chi_giao_hang"] ?? "";
$trangThaiGiaoHang = $hoaDon["trang_thai_giao_hang"] ?? "khong_can_giao";
$tongChiTietThue = 0;

foreach ($chiTietThue as $dong) {
    $tongChiTietThue += (float)$dong["thanh_tien"];
}

// Tách phí giao hàng đã lưu trong đơn đặt thuê khỏi các khoản cộng thêm khác.
$chenhLechKhac = $tongTien - $tongChiTietThue - $phiGiaoHang;

$nhanPhuongThucNhan = $phuongThucNhan === "giao_tan_nha"
    ? "Giao hàng tận nhà"
    : "Nhận tại cửa hàng";

$nhanTrangThaiGiaoHang = [
    "khong_can_giao" => "Không cần giao hàng",
    "cho_giao" => "Chờ giao hàng",
    "dang_giao" => "Đang giao hàng",
    "da_giao" => "Đã giao hàng"
][$trangThaiGiaoHang] ?? "Chưa xác định";

$nhanTrangThai = "Chưa xác định";
$classTrangThai = "pending";

if ($hoaDon) {
    if ($hoaDon["trang_thai"] === "chua_thanh_toan") {
        $nhanTrangThai = "Chưa thanh toán";
        $classTrangThai = "pending";
    } elseif ($hoaDon["trang_thai"] === "thanh_toan_mot_phan") {
        $nhanTrangThai = "Thanh toán một phần";
        $classTrangThai = "partial";
    } elseif ($hoaDon["trang_thai"] === "da_thanh_toan") {
        $nhanTrangThai = "Đã thanh toán";
        $classTrangThai = "paid";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết hóa đơn</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #243047;
        }
        .container { max-width: 1150px; margin: auto; }
        .header {
            background: #173b70;
            color: white;
            padding: 22px 25px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .header h1 { margin: 0 0 8px; font-size: 24px; }
        .header p { margin: 0; color: #dbeafe; }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 18px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .04);
        }
        .card h2 { margin: 0 0 16px; font-size: 18px; color: #173b70; }
        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 9px 0;
            border-bottom: 1px solid #eef2f7;
        }
        .info-row:last-child { border-bottom: 0; }
        .info-row span:first-child { color: #64748b; }
        .info-row strong { text-align: right; overflow-wrap: anywhere; }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; min-width: 700px; border-collapse: collapse; }
        th, td {
            padding: 12px;
            border: 1px solid #e2e8f0;
            text-align: left;
            font-size: 14px;
        }
        th { background: #eef2f7; }
        .money { white-space: nowrap; font-weight: bold; }
        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
        }
        .pending { background: #fef3c7; color: #92400e; }
        .partial { background: #dbeafe; color: #1e40af; }
        .paid { background: #d1fae5; color: #065f46; }
        .rejected { background: #fee2e2; color: #991b1b; }
        .expired { background: #e2e8f0; color: #334155; }
        .qr-table { min-width: 1050px; }
        .notice {
            background: #eff6ff;
            color: #1e40af;
            border-radius: 8px;
            padding: 13px 15px;
            line-height: 1.6;
            margin-top: 14px;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
            padding: 15px;
        }
        .empty { color: #64748b; padding: 18px; text-align: center; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
        .btn {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 7px;
            color: white;
            text-decoration: none;
            background: #2563eb;
            font-size: 14px;
        }
        .btn-secondary { background: #64748b; }
        @media (max-width: 720px) {
            body { padding: 12px; }
            .grid { grid-template-columns: 1fr; }
            .info-row { align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="container">

    <div class="header">
        <h1>Chi tiết hóa đơn</h1>
        <p>Người sử dụng: <strong><?php echo hChiTietHoaDon($tenNguoiDung); ?></strong></p>
    </div>

    <?php if ($loi !== ""): ?>
        <div class="error"><?php echo hChiTietHoaDon($loi); ?></div>
    <?php elseif ($hoaDon): ?>

        <div class="grid">
            <section class="card">
                <h2>Thông tin hóa đơn</h2>
                <div class="info-row"><span>Mã hóa đơn</span><strong><?php echo hChiTietHoaDon($hoaDon["ma_hoa_don"]); ?></strong></div>
                <div class="info-row"><span>Ngày lập</span><strong><?php echo hChiTietHoaDon(ngayChiTietHoaDon($hoaDon["ngay_lap"])); ?></strong></div>
                <div class="info-row"><span>Trạng thái</span><strong><span class="badge <?php echo $classTrangThai; ?>"><?php echo hChiTietHoaDon($nhanTrangThai); ?></span></strong></div>
                <div class="info-row"><span>Nhân viên lập</span><strong><?php echo hChiTietHoaDon($hoaDon["ten_nhan_vien"] ?: "Chưa có thông tin"); ?></strong></div>
            </section>

            <section class="card">
                <h2>Thông tin khách thuê</h2>
                <div class="info-row"><span>Họ tên</span><strong><?php echo hChiTietHoaDon($hoaDon["ten_khach"]); ?></strong></div>
                <div class="info-row"><span>Số điện thoại</span><strong><?php echo hChiTietHoaDon($hoaDon["so_dien_thoai"]); ?></strong></div>
                <div class="info-row"><span>CMND/CCCD</span><strong><?php echo hChiTietHoaDon($hoaDon["cmnd_cccd"]); ?></strong></div>
                <div class="info-row"><span>Email</span><strong><?php echo hChiTietHoaDon($hoaDon["email"] ?: "Chưa cập nhật"); ?></strong></div>
                <div class="info-row"><span>Địa chỉ</span><strong><?php echo hChiTietHoaDon($hoaDon["dia_chi"] ?: "Chưa cập nhật"); ?></strong></div>
            </section>
        </div>

        <section class="card">
            <h2>Thông tin hợp đồng</h2>
            <div class="grid">
                <div>
                    <div class="info-row"><span>Mã hợp đồng</span><strong><?php echo hChiTietHoaDon($hoaDon["ma_hop_dong"]); ?></strong></div>
                    <div class="info-row"><span>Ngày bắt đầu</span><strong><?php echo hChiTietHoaDon(ngayChiTietHoaDon($hoaDon["ngay_bat_dau"])); ?></strong></div>
                    <div class="info-row"><span>Ngày kết thúc</span><strong><?php echo hChiTietHoaDon(ngayChiTietHoaDon($hoaDon["ngay_ket_thuc"])); ?></strong></div>
                </div>
                <div>
                    <div class="info-row"><span>Trạng thái hợp đồng</span><strong><?php echo hChiTietHoaDon($hoaDon["trang_thai_hop_dong"]); ?></strong></div>
                    <div class="info-row"><span>Tiền thuê trên hợp đồng</span><strong><?php echo tienChiTietHoaDon($hoaDon["tien_thue"]); ?></strong></div>
                    <div class="info-row"><span>Tiền đặt cọc trên hợp đồng</span><strong><?php echo tienChiTietHoaDon($hoaDon["tien_coc_hop_dong"]); ?></strong></div>
                </div>
            </div>
            <?php if (!empty($hoaDon["ghi_chu_hop_dong"])): ?>
                <div class="notice"><strong>Ghi chú hợp đồng:</strong> <?php echo nl2br(hChiTietHoaDon($hoaDon["ghi_chu_hop_dong"])); ?></div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Thông tin nhận và giao thiết bị</h2>
            <div class="info-row"><span>Phương thức nhận</span><strong><?php echo hChiTietHoaDon($nhanPhuongThucNhan); ?></strong></div>
            <div class="info-row"><span>Phí giao hàng</span><strong><?php echo tienChiTietHoaDon($phiGiaoHang); ?></strong></div>
            <div class="info-row"><span>Trạng thái giao hàng</span><strong><?php echo hChiTietHoaDon($nhanTrangThaiGiaoHang); ?></strong></div>
            <?php if ($phuongThucNhan === "giao_tan_nha" && $diaChiGiaoHang !== ""): ?>
                <div class="info-row"><span>Địa chỉ giao hàng</span><strong><?php echo hChiTietHoaDon($diaChiGiaoHang); ?></strong></div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Thiết bị và chi tiết tiền thuê</h2>
            <?php if (count($chiTietThue) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Thiết bị</th>
                            <th>Mã thiết bị</th>
                            <th>Số lượng</th>
                            <th>Đơn giá/ngày</th>
                            <th>Số ngày</th>
                            <th>Thành tiền</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($chiTietThue as $dong): ?>
                            <tr>
                                <td><?php echo hChiTietHoaDon($dong["ten_thiet_bi"]); ?></td>
                                <td><?php echo hChiTietHoaDon($dong["ma_thiet_bi"]); ?></td>
                                <td><?php echo (int)$dong["so_luong"]; ?></td>
                                <td><?php echo tienChiTietHoaDon($dong["don_gia"]); ?></td>
                                <td><?php echo (int)$dong["so_ngay"]; ?></td>
                                <td class="money"><?php echo tienChiTietHoaDon($dong["thanh_tien"]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">Hợp đồng này chưa có dòng chi tiết thiết bị.</div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Tổng kết thanh toán</h2>
            <div class="info-row"><span>Tổng tiền thuê theo chi tiết</span><strong><?php echo tienChiTietHoaDon($tongChiTietThue); ?></strong></div>
            <?php if ($phiGiaoHang > 0): ?>
                <div class="info-row"><span>Phí giao hàng</span><strong><?php echo tienChiTietHoaDon($phiGiaoHang); ?></strong></div>
            <?php endif; ?>
            <?php if (abs($chenhLechKhac) > 0.009): ?>
                <div class="info-row"><span>Khoản điều chỉnh/cộng thêm khác</span><strong><?php echo tienChiTietHoaDon($chenhLechKhac); ?></strong></div>
            <?php endif; ?>
            <div class="info-row"><span>Tổng tiền hóa đơn</span><strong><?php echo tienChiTietHoaDon($tongTien); ?></strong></div>
            <div class="info-row"><span>Tiền đặt cọc (ghi nhận riêng)</span><strong><?php echo tienChiTietHoaDon($tienCoc); ?></strong></div>
            <div class="info-row"><span>Đã thanh toán</span><strong><?php echo tienChiTietHoaDon($daThanhToan); ?></strong></div>
            <div class="info-row"><span>Còn phải thanh toán</span><strong><?php echo tienChiTietHoaDon($tienConLai); ?></strong></div>
            <?php if ((float)$hoaDon["tien_boi_thuong"] > 0): ?>
                <div class="info-row"><span>Tiền bồi thường được ghi riêng trên hóa đơn</span><strong><?php echo tienChiTietHoaDon($hoaDon["tien_boi_thuong"]); ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($hoaDon["ghi_chu_hoa_don"])): ?>
                <div class="notice"><strong>Ghi chú hóa đơn:</strong> <?php echo nl2br(hChiTietHoaDon($hoaDon["ghi_chu_hoa_don"])); ?></div>
            <?php endif; ?>
            <div class="notice">
                Tiền đặt cọc được hiển thị riêng và không tự động cộng vào số tiền thanh toán của hóa đơn.
                Trang này chỉ dùng để xem thông tin, không thực hiện thu tiền hoặc thay đổi trạng thái thanh toán.
            </div>
        </section>

        <section class="card">
            <h2>Lịch sử yêu cầu thanh toán QR</h2>

            <?php if ($loiLichSuQR !== ""): ?>
                <div class="notice"><?php echo hChiTietHoaDon($loiLichSuQR); ?></div>
            <?php elseif (count($giaoDichQR) > 0): ?>
                <div class="table-wrapper">
                    <table class="qr-table">
                        <thead>
                        <tr>
                            <th>Mã tham chiếu</th>
                            <th>Số tiền</th>
                            <th>Nội dung chuyển khoản</th>
                            <th>Phương thức</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th>Ngày xác nhận</th>
                            <th>Mã giao dịch ngân hàng</th>
                            <th>Người xác nhận</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($giaoDichQR as $gd): ?>
                            <?php
                                $nhanQR = "Chờ thanh toán";
                                $classQR = "pending";
                                if ($gd["trang_thai"] === "da_xac_nhan") {
                                    $nhanQR = "Đã xác nhận";
                                    $classQR = "paid";
                                } elseif ($gd["trang_thai"] === "tu_choi") {
                                    $nhanQR = "Từ chối";
                                    $classQR = "rejected";
                                } elseif ($gd["trang_thai"] === "het_han") {
                                    $nhanQR = "Hết hạn";
                                    $classQR = "expired";
                                }
                                $phuongThucQR = $gd["phuong_thuc"] === "qr_bidv"
                                    ? "QR BIDV"
                                    : (string)$gd["phuong_thuc"];
                            ?>
                            <tr>
                                <td><strong><?php echo hChiTietHoaDon($gd["ma_tham_chieu"]); ?></strong></td>
                                <td class="money"><?php echo tienChiTietHoaDon($gd["so_tien"]); ?></td>
                                <td><?php echo hChiTietHoaDon($gd["noi_dung_chuyen_khoan"]); ?></td>
                                <td><?php echo hChiTietHoaDon($phuongThucQR); ?></td>
                                <td><span class="badge <?php echo $classQR; ?>"><?php echo hChiTietHoaDon($nhanQR); ?></span></td>
                                <td><?php echo hChiTietHoaDon(ngayChiTietHoaDon($gd["ngay_tao"])); ?></td>
                                <td><?php echo hChiTietHoaDon(ngayChiTietHoaDon($gd["ngay_xac_nhan"])); ?></td>
                                <td><?php echo hChiTietHoaDon($gd["ma_giao_dich_ngan_hang"] ?: "Chưa cập nhật"); ?></td>
                                <td><?php echo hChiTietHoaDon($gd["ten_nguoi_xac_nhan"] ?: "Chưa xác nhận"); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="notice">
                    Đây là lịch sử yêu cầu QR và kết quả xác nhận thủ công của nhân viên. Trạng thái chỉ được xác nhận sau khi đã kiểm tra tiền thực tế vào tài khoản.
                </div>
            <?php else: ?>
                <div class="empty">Hóa đơn này chưa có yêu cầu thanh toán QR.</div>
            <?php endif; ?>
        </section>

    <?php endif; ?>

    <div class="actions">
        <a href="quan_ly_hoa_don.php" class="btn">Quay lại danh sách hóa đơn</a>
        <?php if (($_SESSION["vai_tro"] ?? "") === "admin"): ?>
            <a href="admin.php" class="btn btn-secondary">Trang Admin</a>
        <?php else: ?>
            <a href="nhanvien.php" class="btn btn-secondary">Trang Nhân viên</a>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
