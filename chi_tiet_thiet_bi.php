<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["vai_tro"] ?? "") !== "khachthue") {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$idThietBi = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$idThietBi || $idThietBi < 1) {
    http_response_code(400);
    die("Mã thiết bị không hợp lệ.");
}

$sql = "
    SELECT
        tb.id,
        tb.ma_thiet_bi,
        tb.ten_thiet_bi,
        tb.mo_ta,
        tb.gia_thue_ngay,
        tb.so_luong_tong,
        tb.so_luong_da_dat,
        tb.so_luong_dang_thue,
        tb.so_luong_hong,
        tb.tinh_trang,
        tb.hinh_anh,
        lt.ten_loai,
        (
            tb.so_luong_tong
            - tb.so_luong_da_dat
            - tb.so_luong_dang_thue
            - tb.so_luong_hong
        ) AS so_luong_co_the_thue
    FROM thiet_bi tb
    INNER JOIN loai_thiet_bi lt ON tb.loai_id = lt.id
    WHERE tb.id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Không thể tải thông tin thiết bị: " . $conn->error);
}
$stmt->bind_param("i", $idThietBi);
$stmt->execute();
$result = $stmt->get_result();
$thietBi = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$thietBi) {
    http_response_code(404);
    die("Không tìm thấy thiết bị.");
}

function hChiTietThietBi($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$soLuongCon = max(0, (int)$thietBi["so_luong_co_the_thue"]);
$coTheDat = $soLuongCon > 0 && !in_array($thietBi["tinh_trang"], ["hong", "bao_tri"], true);
$trangThai = $coTheDat ? "Có thể thuê" : "Tạm thời không thể thuê";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết thiết bị - <?php echo hChiTietThietBi($thietBi["ten_thiet_bi"]); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        .header { background: #087b49; color: white; padding: 24px 30px; }
        .container { max-width: 1050px; margin: 30px auto; padding: 0 20px; }
        .detail-card { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 28px; background: white; padding: 26px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        .photo {
            width: 100%;
            height: 390px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 9px;
            background: #eef1f4;
        }
        .photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            padding: 12px;
            background: #eef1f4;
        }
        .photo .no-image {
            display: flex;
            width: 100%;
            height: 100%;
            align-items: center;
            justify-content: center;
            color: #64748b;
            background: #eef1f4;
        }
        .photo img[hidden], .photo .no-image[hidden] {
            display: none !important;
        }
        h1 { margin-top: 0; }
        .category { color: #64748b; }
        .price { color: #087b49; font-size: 26px; font-weight: bold; margin: 20px 0; }
        .info-row { padding: 12px 0; border-bottom: 1px solid #e5e7eb; line-height: 1.55; }
        .stock { margin-top: 18px; padding: 14px; border-radius: 8px; background: #e8f5ee; color: #14532d; }
        .stock.unavailable { background: #fef2f2; color: #991b1b; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 22px; }
        .btn { display: inline-block; padding: 11px 17px; background: #087b49; color: white; border-radius: 6px; text-decoration: none; border: 0; cursor: pointer; }
        .btn-secondary { background: #64748b; }
        .btn-disabled { background: #9ca3af; cursor: not-allowed; }
        @media(max-width: 750px) {
            .detail-card { grid-template-columns: 1fr; }
            .photo { height: 280px; }
        }
    </style>
</head>
<body>
<div class="header">
    <h2>Chi tiết thiết bị</h2>
    <div>Khách hàng: <strong><?php echo hChiTietThietBi($_SESSION["ho_ten"] ?? "Khách thuê"); ?></strong></div>
</div>
<div class="container">
    <section class="detail-card">
        <div class="photo">
            <?php if (!empty($thietBi["hinh_anh"])): ?>
                <img
                    src="<?php echo hChiTietThietBi($thietBi["hinh_anh"]); ?>"
                    alt="<?php echo hChiTietThietBi($thietBi["ten_thiet_bi"]); ?>"
                    onerror="this.hidden=true; this.nextElementSibling.hidden=false;"
                >
                <div class="no-image" hidden>Không tải được hình ảnh</div>
            <?php else: ?>
                <div class="no-image">Chưa có hình ảnh</div>
            <?php endif; ?>
        </div>
        <div>
            <h1><?php echo hChiTietThietBi($thietBi["ten_thiet_bi"]); ?></h1>
            <div class="category"><?php echo hChiTietThietBi($thietBi["ten_loai"]); ?></div>
            <div class="price"><?php echo number_format((float)$thietBi["gia_thue_ngay"], 0, ",", "."); ?> đ/ngày</div>
            <div class="info-row">Mã thiết bị: <strong><?php echo hChiTietThietBi($thietBi["ma_thiet_bi"]); ?></strong></div>
            <div class="info-row">Loại thiết bị: <strong><?php echo hChiTietThietBi($thietBi["ten_loai"]); ?></strong></div>
            <div class="info-row">Mô tả:<br><?php echo $thietBi["mo_ta"] !== null && $thietBi["mo_ta"] !== "" ? nl2br(hChiTietThietBi($thietBi["mo_ta"])) : "Chưa có mô tả."; ?></div>
            <div class="stock <?php echo $coTheDat ? "" : "unavailable"; ?>">
                <strong><?php echo $trangThai; ?></strong><br>
                Số lượng hiện có thể thuê: <strong><?php echo $soLuongCon; ?></strong>
            </div>
            <div class="actions">
                <?php if ($coTheDat): ?>
                    <a class="btn" href="tao_don_dat_thue.php?thiet_bi_id=<?php echo (int)$thietBi["id"]; ?>">Đặt thuê thiết bị</a>
                <?php else: ?>
                    <span class="btn btn-disabled">Hiện không thể đặt thuê</span>
                <?php endif; ?>
                <a class="btn btn-secondary" href="danh_sach_thiet_bi.php">Quay lại danh sách</a>
            </div>
        </div>
    </section>
</div>
</body>
</html>
