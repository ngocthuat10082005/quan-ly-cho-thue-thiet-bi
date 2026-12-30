<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["vai_tro"] ?? "") !== "khachthue") {
    http_response_code(403);
    die("Chức năng này chỉ dành cho tài khoản khách thuê.");
}

if (empty($_SESSION["csrf_dat_thue"])) {
    $_SESSION["csrf_dat_thue"] = bin2hex(random_bytes(32));
}

// Nhận ID thiết bị được chọn từ trang danh sách hoặc trang chi tiết.
$thietBiDuocChonId = 0;
$thamSoThietBi = $_GET["thiet_bi_id"] ?? "";
if (is_string($thamSoThietBi) && ctype_digit($thamSoThietBi)) {
    $thietBiDuocChonId = (int)$thamSoThietBi;
}

$sql = "
    SELECT
        tb.id,
        tb.ma_thiet_bi,
        tb.ten_thiet_bi,
        tb.hinh_anh,
        tb.gia_thue_ngay,
        tb.so_luong_tong,
        tb.so_luong_da_dat,
        tb.so_luong_dang_thue,
        tb.so_luong_hong,
        tb.tinh_trang,
        lt.ten_loai,
        (
            tb.so_luong_tong
            - tb.so_luong_da_dat
            - tb.so_luong_dang_thue
            - tb.so_luong_hong
        ) AS so_luong_con
    FROM thiet_bi tb
    INNER JOIN loai_thiet_bi lt ON tb.loai_id = lt.id
    WHERE
        (
            tb.so_luong_tong
            - tb.so_luong_da_dat
            - tb.so_luong_dang_thue
            - tb.so_luong_hong
        ) > 0
        AND tb.tinh_trang NOT IN ('hong', 'bao_tri')
    ORDER BY tb.ten_thiet_bi ASC
";

$result = $conn->query($sql);
if (!$result) {
    die("Không thể tải thiết bị: " . $conn->error);
}

// Đưa kết quả vào mảng trước khi dựng giao diện để biết chính xác
// thiết bị được chọn từ URL có còn nằm trong danh sách khả dụng hay không.
$danhSachThietBi = [];
while ($dongThietBi = $result->fetch_assoc()) {
    $danhSachThietBi[] = $dongThietBi;
}
$result->free();

$thietBiDuocChonDaHienThi = ($thietBiDuocChonId === 0);
foreach ($danhSachThietBi as $dongThietBi) {
    if ((int)$dongThietBi["id"] === $thietBiDuocChonId) {
        $thietBiDuocChonDaHienThi = true;
        break;
    }
}

function hDatThue($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt thuê thiết bị</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        .header { background: #087b49; color: white; padding: 24px 30px; }
        .header h1 { margin: 0 0 8px; }
        .container { max-width: 1150px; margin: 30px auto; padding: 0 20px; }
        .box { background: white; border-radius: 10px; padding: 25px; margin-bottom: 24px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        .products { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
        .product { border: 1px solid #ddd; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; }
        .product h3 { margin: 0 0 10px; }
        /* Khung ảnh cố định, ảnh luôn nằm giữa và không bị kéo méo/cắt */
        .product-image-frame {
            width: 100%;
            height: 210px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 7px;
            margin-bottom: 14px;
            background: #f1f5f9;
        }
        .product-image-frame .product-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            padding: 8px;
        }
        .product-image-frame .product-image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f1f5f9;
            color: #64748b;
        }
        .product-image-frame .product-image[hidden],
        .product-image-frame .product-image-placeholder[hidden] {
            display: none !important;
        }
        .product.selected { border: 2px solid #087b49; background: #f5fbf7; }
        .price { color: #087b49; font-weight: bold; font-size: 19px; }
        .available { color: #555; margin: 10px 0; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 7px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 11px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }
        .form-group textarea { min-height: 90px; resize: vertical; }
        .quantity-input { max-width: 150px; }
        .hint { color: #64748b; font-size: 13px; margin-top: 6px; }
        .btn { display: inline-block; padding: 11px 18px; border: 0; border-radius: 6px; background: #087b49; color: white; cursor: pointer; text-decoration: none; font-size: 15px; }
        .btn:hover { background: #065f38; }
        .btn:disabled { background: #9ca3af; cursor: not-allowed; }
        .btn-secondary { background: #666; }
        .notice { background: #e8f5ee; color: #14532d; padding: 13px; border-radius: 6px; margin-bottom: 20px; line-height: 1.6; }
        .warning { background: #fff7ed; color: #9a3412; }
        .summary { background: #f8fafc; border: 1px solid #dbe3ec; border-radius: 8px; padding: 18px; margin-top: 20px; }
        .summary-list { padding-left: 20px; margin: 10px 0; }
        .summary-total { border-top: 1px solid #dbe3ec; padding-top: 12px; margin-top: 12px; font-weight: bold; line-height: 1.8; }
        .empty { color: #777; padding: 20px; text-align: center; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; }
        @media (max-width: 900px) { .products { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .products { grid-template-columns: 1fr; } .box { padding: 18px; } }
    </style>
</head>
<body>
<div class="header">
    <h1>Đặt thuê thiết bị</h1>
    <div>Xin chào, <strong><?php echo hDatThue($_SESSION["ho_ten"] ?? "Khách thuê"); ?></strong></div>
</div>

<div class="container">
    <div class="notice">
        Thiết bị bạn chọn từ trang danh sách hoặc trang chi tiết sẽ được chọn sẵn với số lượng 1.
        Bạn có thể thêm nhiều thiết bị khác vào cùng một đơn. Để số lượng bằng 0 nếu không muốn thuê thiết bị đó.
    </div>

    <?php if ($thietBiDuocChonId > 0 && !$thietBiDuocChonDaHienThi): ?>
        <div class="notice warning">
            Thiết bị bạn vừa chọn hiện không còn khả dụng hoặc không tồn tại. Vui lòng chọn thiết bị khác trong danh sách bên dưới.
        </div>
    <?php endif; ?>

    <form action="xu_ly_dat_thue.php" method="POST" id="form_dat_thue">
        <input type="hidden" name="csrf_token" value="<?php echo hDatThue($_SESSION["csrf_dat_thue"]); ?>">

        <div class="box">
            <h2>1. Chọn ngày thuê</h2>
            <div class="form-group">
                <label for="ngay_nhan">Ngày nhận dự kiến</label>
                <input type="date" id="ngay_nhan" name="ngay_nhan_du_kien" min="<?php echo date("Y-m-d"); ?>" required>
            </div>
            <div class="form-group">
                <label for="ngay_tra">Ngày trả dự kiến</label>
                <input type="date" id="ngay_tra" name="ngay_tra_du_kien" min="<?php echo date("Y-m-d"); ?>" required>
            </div>
            <div class="form-group">
                <label for="ghi_chu">Ghi chú cho cửa hàng</label>
                <textarea id="ghi_chu" name="ghi_chu" maxlength="1000" placeholder="Yêu cầu hoặc thông tin bổ sung..."></textarea>
            </div>
        </div>

        <div class="box">
            <h2>2. Chọn thiết bị và số lượng</h2>
            <p>Thiết bị được chọn có số lượng từ 1 trở lên. Số lượng 0 có nghĩa là chưa chọn thiết bị đó.</p>
            <div class="products">
                <?php if (count($danhSachThietBi) > 0): ?>
                    <?php foreach ($danhSachThietBi as $item): ?>
                        <?php
                            $idHienTai = (int)$item["id"];
                            $laThietBiChon = ($idHienTai === $thietBiDuocChonId);
                        ?>
                        <div class="product <?php echo $laThietBiChon ? "selected" : ""; ?>" data-product-card>
                            <div class="product-image-frame">
                                <?php if (!empty($item["hinh_anh"])): ?>
                                    <img
                                        class="product-image"
                                        src="<?php echo hDatThue($item["hinh_anh"]); ?>"
                                        alt="<?php echo hDatThue($item["ten_thiet_bi"]); ?>"
                                        onerror="this.hidden=true; this.nextElementSibling.hidden=false;"
                                    >
                                    <div class="product-image-placeholder" hidden>Không tải được hình ảnh</div>
                                <?php else: ?>
                                    <div class="product-image-placeholder">Chưa có hình ảnh</div>
                                <?php endif; ?>
                            </div>

                            <h3><?php echo hDatThue($item["ten_thiet_bi"]); ?></h3>
                            <p>Mã: <strong><?php echo hDatThue($item["ma_thiet_bi"]); ?></strong></p>
                            <p>Loại: <?php echo hDatThue($item["ten_loai"]); ?></p>
                            <div class="price"><?php echo number_format((float)$item["gia_thue_ngay"], 0, ",", "."); ?> đ/ngày</div>
                            <p class="available">Còn có thể đặt: <strong><?php echo (int)$item["so_luong_con"]; ?></strong></p>

                            <div class="form-group">
                                <label for="so_luong_<?php echo $idHienTai; ?>">Số lượng muốn thuê</label>
                                <input
                                    class="quantity-input"
                                    id="so_luong_<?php echo $idHienTai; ?>"
                                    type="number"
                                    name="so_luong[<?php echo $idHienTai; ?>]"
                                    min="0"
                                    max="<?php echo (int)$item["so_luong_con"]; ?>"
                                    step="1"
                                    value="<?php echo $laThietBiChon ? 1 : 0; ?>"
                                    data-device-name="<?php echo hDatThue($item["ten_thiet_bi"]); ?>"
                                    data-unit-price="<?php echo (float)$item["gia_thue_ngay"]; ?>"
                                    data-max="<?php echo (int)$item["so_luong_con"]; ?>"
                                >
                                <div class="hint">Tối đa <?php echo (int)$item["so_luong_con"]; ?> chiếc. Nhập 0 để bỏ khỏi đơn.</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty">Hiện không có thiết bị nào khả dụng để đặt thuê.</div>
                <?php endif; ?>
            </div>

            <div class="summary" aria-live="polite">
                <h3>3. Tóm tắt thiết bị đã chọn</h3>
                <div id="summary_empty">Chưa có thiết bị nào được chọn.</div>
                <ul class="summary-list" id="summary_list"></ul>
                <div class="summary-total">
                    <div>Số loại thiết bị: <span id="summary_types">0</span></div>
                    <div>Tổng số lượng: <span id="summary_quantity">0</span></div>
                    <div>Tạm tính tiền thuê: <span id="summary_rental">0 đ</span></div>
                    <div>Phí giao hàng dự kiến: <span id="summary_shipping">0 đ</span></div>
                    <div>Dự kiến tổng cộng: <span id="summary_total">0 đ</span></div>
                    <small>Tiền thuê được ước tính theo số ngày đã chọn; cửa hàng sẽ xác nhận đơn và số lượng thực tế.</small>
                </div>
            </div>
        </div>

        <div class="box">
            <h2>4. Hình thức nhận hàng và gửi đơn</h2>
            <div class="form-group">
                <label for="phuong_thuc_nhan">Hình thức nhận hàng</label>
                <select id="phuong_thuc_nhan" name="phuong_thuc_nhan" required>
                    <option value="tai_cua_hang">Nhận tại cửa hàng</option>
                    <option value="giao_tan_nha">Giao hàng tận nhà</option>
                </select>
            </div>

            <div class="form-group" id="nhom_dia_chi_giao_hang" hidden>
                <label for="dia_chi_giao_hang">Địa chỉ nhận thiết bị</label>
                <textarea id="dia_chi_giao_hang" name="dia_chi_giao_hang" maxlength="500" placeholder="Nhập số nhà, tên đường, phường/xã, tỉnh/thành phố..."></textarea>
            </div>
            <p id="ghi_chu_nhan_hang">Bạn sẽ đến cửa hàng để nhận thiết bị.</p>
            <p>Phí giao hàng hiện áp dụng là 30.000 đ cho mỗi đơn giao tận nhà.</p>
            <p>Sau khi gửi đơn, hệ thống sẽ lưu tất cả thiết bị có số lượng lớn hơn 0 vào cùng một đơn đặt thuê.</p>

            <div class="actions">
                <button type="submit" class="btn" id="btn_gui_don" <?php echo count($danhSachThietBi) === 0 ? "disabled" : ""; ?>>Gửi đơn đặt thuê</button>
                <a href="danh_sach_thiet_bi.php" class="btn btn-secondary">Quay lại danh sách thiết bị</a>
                <a href="khachthue.php" class="btn btn-secondary">Trang khách thuê</a>
            </div>
        </div>
    </form>
</div>

<script>
    const ngayNhan = document.getElementById("ngay_nhan");
    const ngayTra = document.getElementById("ngay_tra");
    const phuongThucNhan = document.getElementById("phuong_thuc_nhan");
    const nhomDiaChi = document.getElementById("nhom_dia_chi_giao_hang");
    const diaChiGiaoHang = document.getElementById("dia_chi_giao_hang");
    const ghiChuNhanHang = document.getElementById("ghi_chu_nhan_hang");
    const inputsSoLuong = Array.from(document.querySelectorAll(".quantity-input"));
    const btnGuiDon = document.getElementById("btn_gui_don");

    const dinhDangTien = (soTien) => new Intl.NumberFormat("vi-VN").format(soTien) + " đ";

    function soNgayThue() {
        if (!ngayNhan.value || !ngayTra.value) return 1;
        const batDau = new Date(ngayNhan.value + "T00:00:00");
        const ketThuc = new Date(ngayTra.value + "T00:00:00");
        const chenhLech = Math.round((ketThuc - batDau) / 86400000);
        return Math.max(1, chenhLech);
    }

    function capNhatTomTat() {
        const danhSach = document.getElementById("summary_list");
        const thongBaoTrong = document.getElementById("summary_empty");
        danhSach.replaceChildren();

        let soLoai = 0;
        let tongSoLuong = 0;
        let tienMoiNgay = 0;

        inputsSoLuong.forEach((input) => {
            const max = Number(input.dataset.max || 0);
            let soLuong = Number.parseInt(input.value, 10);
            if (!Number.isFinite(soLuong) || soLuong < 0) soLuong = 0;
            if (soLuong > max) soLuong = max;
            input.value = String(soLuong);

            const card = input.closest("[data-product-card]");
            if (card) card.classList.toggle("selected", soLuong > 0);

            if (soLuong > 0) {
                soLoai += 1;
                tongSoLuong += soLuong;
                const donGia = Number(input.dataset.unitPrice || 0);
                tienMoiNgay += donGia * soLuong;

                const li = document.createElement("li");
                li.textContent = `${input.dataset.deviceName} × ${soLuong} — ${dinhDangTien(donGia * soLuong)}/ngày`;
                danhSach.appendChild(li);
            }
        });

        thongBaoTrong.hidden = soLoai > 0;
        const tienThue = tienMoiNgay * soNgayThue();
        const phiGiaoHang = phuongThucNhan.value === "giao_tan_nha" ? 30000 : 0;

        document.getElementById("summary_types").textContent = String(soLoai);
        document.getElementById("summary_quantity").textContent = String(tongSoLuong);
        document.getElementById("summary_rental").textContent = dinhDangTien(tienThue);
        document.getElementById("summary_shipping").textContent = dinhDangTien(phiGiaoHang);
        document.getElementById("summary_total").textContent = dinhDangTien(tienThue + phiGiaoHang);

        btnGuiDon.disabled = soLoai === 0;
    }

    function capNhatHinhThucNhan() {
        const giaoTanNha = phuongThucNhan.value === "giao_tan_nha";
        nhomDiaChi.hidden = !giaoTanNha;
        diaChiGiaoHang.required = giaoTanNha;
        ghiChuNhanHang.textContent = giaoTanNha
            ? "Vui lòng nhập địa chỉ đầy đủ để cửa hàng giao thiết bị."
            : "Bạn sẽ đến cửa hàng để nhận thiết bị.";
        if (!giaoTanNha) diaChiGiaoHang.value = "";
        capNhatTomTat();
    }

    inputsSoLuong.forEach((input) => {
        input.addEventListener("input", capNhatTomTat);
        input.addEventListener("change", capNhatTomTat);
    });

    ngayNhan.addEventListener("change", () => {
        ngayTra.min = ngayNhan.value;
        if (ngayTra.value && ngayTra.value < ngayNhan.value) ngayTra.value = ngayNhan.value;
        capNhatTomTat();
    });
    ngayTra.addEventListener("change", capNhatTomTat);
    phuongThucNhan.addEventListener("change", capNhatHinhThucNhan);

    capNhatHinhThucNhan();
</script>
</body>
</html>
<?php $conn->close(); ?>
