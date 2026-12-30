<?php
session_start();

require_once __DIR__ . "/config/database.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Chỉ khách thuê đã đăng nhập được xem hợp đồng và hóa đơn của chính mình.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["vai_tro"] ?? "") !== "khachthue") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang này.");
}

$userId = (int) $_SESSION["user_id"];
$tenKhach = $_SESSION["ho_ten"] ?? "Khách thuê";

function hHopDongKhach($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function tienHopDongKhach($value): string
{
    return number_format((float) $value, 0, ",", ".") . " đ";
}

function ngayHopDongKhach($value): string
{
    if (empty($value)) {
        return "Chưa cập nhật";
    }

    $time = strtotime((string) $value);
    return $time ? date("d/m/Y", $time) : (string) $value;
}

function tenTrangThaiHopDongKhach($value): string
{
    $map = [
        "dang_thue" => "Đang thuê",
        "da_tra" => "Đã trả",
        "da_huy" => "Đã hủy",
    ];
    return $map[$value] ?? (string) $value;
}

function tenTrangThaiHoaDonKhach($value): string
{
    $map = [
        "chua_thanh_toan" => "Chưa thanh toán",
        "thanh_toan_mot_phan" => "Thanh toán một phần",
        "da_thanh_toan" => "Đã thanh toán",
    ];
    return $map[$value] ?? (string) $value;
}

$hopDongs = [];
$loi = "";

try {
    // Ràng buộc theo users.id trong session để khách không thể xem hồ sơ người khác.
    $sqlHopDong = "
        SELECT
            hd.id AS hop_dong_id,
            hd.ma_hop_dong,
            hd.ngay_bat_dau,
            hd.ngay_ket_thuc,
            hd.tien_thue,
            hd.tien_dat_coc AS tien_coc_hop_dong,
            hd.trang_thai AS trang_thai_hop_dong,
            hd.ghi_chu AS ghi_chu_hop_dong,
            hoa.id AS hoa_don_id,
            hoa.ma_hoa_don,
            hoa.ngay_lap,
            hoa.tong_tien,
            hoa.tien_dat_coc,
            hoa.thanh_toan,
            hoa.trang_thai AS trang_thai_hoa_don,
            hoa.ghi_chu AS ghi_chu_hoa_don
        FROM hop_dong hd
        INNER JOIN khach_thue kt
            ON hd.khach_thue_id = kt.id
        LEFT JOIN hoa_don hoa
            ON hoa.hop_dong_id = hd.id
        WHERE kt.user_id = ?
        ORDER BY hd.id DESC, hoa.id DESC
    ";

    $stmt = $conn->prepare($sqlHopDong);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $hopDongs[] = $row;
    }
    $stmt->close();

    // Lấy chi tiết thiết bị cho từng hợp đồng trong danh sách của khách hiện tại.
    foreach ($hopDongs as $index => $hopDong) {
        $sqlChiTiet = "
            SELECT
                cthd.so_luong,
                cthd.don_gia,
                cthd.so_ngay,
                cthd.thanh_tien,
                tb.ma_thiet_bi,
                tb.ten_thiet_bi
            FROM chi_tiet_hop_dong cthd
            INNER JOIN thiet_bi tb
                ON tb.id = cthd.thiet_bi_id
            WHERE cthd.hop_dong_id = ?
            ORDER BY cthd.id ASC
        ";
        $stmtCT = $conn->prepare($sqlChiTiet);
        $stmtCT->bind_param("i", $hopDong["hop_dong_id"]);
        $stmtCT->execute();
        $rsCT = $stmtCT->get_result();
        $items = [];
        while ($item = $rsCT->fetch_assoc()) {
            $items[] = $item;
        }
        $stmtCT->close();
        $hopDongs[$index]["chi_tiet"] = $items;
    }
} catch (Throwable $e) {
    error_log("Lỗi tải hợp đồng/hóa đơn khách thuê: " . $e->getMessage());
    $loi = "Không thể tải thông tin hợp đồng và hóa đơn. Vui lòng thử lại.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hợp đồng và hóa đơn của tôi</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:24px;font-family:Arial,sans-serif;background:#f4f7f5;color:#26332c}
        .container{max-width:1150px;margin:0 auto}
        .topbar{background:#087b49;color:#fff;padding:22px 26px;border-radius:12px;margin-bottom:22px}
        .topbar h1{margin:0 0 7px;font-size:25px}.topbar p{margin:0;color:#e3f5ea}
        .actions{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}
        .btn{display:inline-block;padding:10px 15px;border-radius:7px;text-decoration:none;border:0;background:#087b49;color:#fff;font-weight:600;cursor:pointer}
        .btn.secondary{background:#64748b}.card{background:#fff;border:1px solid #e3eae5;border-radius:12px;padding:22px;margin:18px 0;box-shadow:0 3px 12px rgba(0,0,0,.04)}
        .card h2{margin:0 0 15px;color:#087b49;font-size:20px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 24px}
        .info{line-height:1.7}.muted{color:#68766e}.money{font-weight:700;white-space:nowrap}
        table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #e2e8e4;padding:10px;text-align:left;vertical-align:top}th{background:#edf5ef}
        .table-wrap{overflow-x:auto}.status{display:inline-block;padding:5px 9px;border-radius:6px;background:#e8f5ee;color:#087b49;font-weight:600}
        .status.pending{background:#fff4d6;color:#945b00}.status.paid{background:#dcfce7;color:#166534}
        .notice{padding:14px;border-radius:8px;background:#eef7f0;color:#315b40;line-height:1.6}.empty{text-align:center;padding:35px;color:#68766e;background:#fff;border-radius:12px}
        @media(max-width:700px){body{padding:14px}.grid{grid-template-columns:1fr}.card{padding:16px}table{min-width:680px}}
    </style>
</head>
<body>
<main class="container">
    <header class="topbar">
        <h1>Hợp đồng và hóa đơn của tôi</h1>
        <p>Xin chào <?php echo hHopDongKhach($tenKhach); ?>. Tại đây chỉ hiển thị hợp đồng và hóa đơn thuộc tài khoản của bạn.</p>
    </header>

    <div class="actions">
        <a class="btn secondary" href="khachthue.php">← Quay lại trang chủ</a>
        <a class="btn secondary" href="don_dat_thue_cua_toi.php">Đơn thuê của tôi</a>
    </div>

    <?php if ($loi !== ""): ?>
        <div class="notice"><?php echo hHopDongKhach($loi); ?></div>
    <?php elseif (!$hopDongs): ?>
        <div class="empty">
            <h2>Bạn chưa có hợp đồng nào</h2>
            <p>Các hợp đồng sẽ xuất hiện tại đây sau khi cửa hàng xác nhận đơn và lập hợp đồng.</p>
            <a class="btn" href="danh_sach_thiet_bi.php">Khám phá thiết bị</a>
        </div>
    <?php else: ?>
        <?php foreach ($hopDongs as $hd): ?>
            <?php
                $tongTien = (float) ($hd["tong_tien"] ?? 0);
                $daThanhToan = (float) ($hd["thanh_toan"] ?? 0);
                $conPhaiTra = max(0, $tongTien - $daThanhToan);
                $trangThaiHD = (string) $hd["trang_thai_hop_dong"];
                $trangThaiHoaDon = (string) ($hd["trang_thai_hoa_don"] ?? "");
            ?>
            <section class="card">
                <h2>Hợp đồng: <?php echo hHopDongKhach($hd["ma_hop_dong"]); ?></h2>
                <div class="grid">
                    <div class="info">
                        <strong>Thời gian thuê</strong><br>
                        Ngày bắt đầu: <?php echo hHopDongKhach(ngayHopDongKhach($hd["ngay_bat_dau"])); ?><br>
                        Ngày kết thúc: <?php echo hHopDongKhach(ngayHopDongKhach($hd["ngay_ket_thuc"])); ?><br>
                        Trạng thái: <span class="status"><?php echo hHopDongKhach(tenTrangThaiHopDongKhach($trangThaiHD)); ?></span>
                    </div>
                    <div class="info">
                        <strong>Thông tin tiền thuê</strong><br>
                        Tiền thuê hợp đồng: <span class="money"><?php echo tienHopDongKhach($hd["tien_thue"]); ?></span><br>
                        Tiền đặt cọc: <span class="money"><?php echo tienHopDongKhach($hd["tien_coc_hop_dong"]); ?></span>
                    </div>
                </div>

                <h3>Thiết bị trong hợp đồng</h3>
                <?php if (!empty($hd["chi_tiet"])): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Mã thiết bị</th><th>Tên thiết bị</th><th>Số lượng</th><th>Đơn giá/ngày</th><th>Số ngày</th><th>Thành tiền</th></tr></thead>
                            <tbody>
                            <?php foreach ($hd["chi_tiet"] as $item): ?>
                                <tr>
                                    <td><?php echo hHopDongKhach($item["ma_thiet_bi"]); ?></td>
                                    <td><?php echo hHopDongKhach($item["ten_thiet_bi"]); ?></td>
                                    <td><?php echo (int) $item["so_luong"]; ?></td>
                                    <td><?php echo tienHopDongKhach($item["don_gia"]); ?></td>
                                    <td><?php echo (int) $item["so_ngay"]; ?></td>
                                    <td class="money"><?php echo tienHopDongKhach($item["thanh_tien"]); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted">Chưa có chi tiết thiết bị cho hợp đồng này.</p>
                <?php endif; ?>

                <h3>Hóa đơn</h3>
                <?php if (!empty($hd["hoa_don_id"])): ?>
                    <div class="grid">
                        <div class="info">
                            Mã hóa đơn: <strong><?php echo hHopDongKhach($hd["ma_hoa_don"]); ?></strong><br>
                            Ngày lập: <?php echo hHopDongKhach($hd["ngay_lap"]); ?><br>
                            Trạng thái: <span class="status <?php echo $trangThaiHoaDon === "da_thanh_toan" ? "paid" : "pending"; ?>"><?php echo hHopDongKhach(tenTrangThaiHoaDonKhach($trangThaiHoaDon)); ?></span>
                        </div>
                        <div class="info">
                            Tổng tiền hóa đơn: <strong><?php echo tienHopDongKhach($tongTien); ?></strong><br>
                            Tiền đặt cọc: <?php echo tienHopDongKhach($hd["tien_dat_coc"]); ?><br>
                            Đã thanh toán: <?php echo tienHopDongKhach($daThanhToan); ?><br>
                            Còn phải thanh toán: <strong><?php echo tienHopDongKhach($conPhaiTra); ?></strong>
                        </div>
                    </div>
                    <p class="muted">Tiền đặt cọc được hiển thị riêng; số tiền còn phải thanh toán được tính bằng tổng tiền hóa đơn trừ số đã thanh toán.</p>
                <?php else: ?>
                    <div class="notice">Hợp đồng này chưa có hóa đơn được liên kết.</div>
                <?php endif; ?>

                <?php if (!empty($hd["ghi_chu_hop_dong"])): ?>
                    <p><strong>Ghi chú hợp đồng:</strong><br><?php echo nl2br(hHopDongKhach($hd["ghi_chu_hop_dong"])); ?></p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
