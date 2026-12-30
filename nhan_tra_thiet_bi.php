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
    die("Bạn không có quyền nhận trả thiết bị.");
}


// =====================================================
// 2. TẠO TOKEN BẢO VỆ FORM
// =====================================================

if (empty($_SESSION["csrf_tra_thiet_bi"])) {
    $_SESSION["csrf_tra_thiet_bi"] = bin2hex(random_bytes(32));
}


// =====================================================
// 3. HÀM HIỂN THỊ KẾT QUẢ
// =====================================================

function hienThiKetQuaTraHang(
    string $tieuDe,
    string $noiDung,
    bool $thanhCong = false,
    ?int $hoaDonId = null,
    ?float $conPhaiTra = null
): void {

    $mau = $thanhCong ? "#198754" : "#b02a37";

    echo '<!DOCTYPE html>';
    echo '<html lang="vi"><head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . htmlspecialchars($tieuDe) . '</title>';

    echo '<style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            padding: 35px 15px;
        }

        .box {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }

        h1 {
            color: ' . $mau . ';
        }

        .btn {
            display: inline-block;
            margin: 10px 8px 0 0;
            padding: 11px 16px;
            background: #087b49;
            color: white;
            border-radius: 6px;
            text-decoration: none;
        }
    </style>';

    echo '</head><body><div class="box">';

    echo '<h1>' . htmlspecialchars($tieuDe) . '</h1>';

    echo '<p>' . nl2br(htmlspecialchars($noiDung)) . '</p>';

    echo '<a class="btn" href="nhan_tra_thiet_bi.php">';
    echo 'Quay lại nhận trả thiết bị';
    echo '</a>';

    echo '<a class="btn" href="quan_ly_don_dat_thue.php">';
    echo 'Quản lý đơn đặt thuê';
    echo '</a>';

    // Hiển thị thông tin thanh toán sau khi trả thiết bị thành công.
if (
    $thanhCong
    && $hoaDonId !== null
    && $conPhaiTra !== null
) {

    echo '<div style="
        margin-top:20px;
        padding:15px;
        background:#e8f5ee;
        border-radius:8px;
    ">';

    if ($conPhaiTra > 0) {

        echo '<p>';
        echo 'Hóa đơn còn phải thanh toán: ';
        echo '<strong style="color:#b02a37;">';
        echo number_format(
            $conPhaiTra,
            0,
            ",",
            "."
        );
        echo ' đ</strong>';
        echo '</p>';

        echo '<a class="btn" href="tao_qr_tai_quay.php?hoa_don_id='
            . (int) $hoaDonId
            . '">';

        echo 'Tạo / xem QR thanh toán tiền thuê';

        echo '</a>';

    } else {

        echo '<p>';
        echo '<strong>';
        echo 'Hóa đơn đã được thanh toán đủ. ';
        echo 'Không còn tiền thuê phải thanh toán.';
        echo '</strong>';
        echo '</p>';

    }

    echo '</div>';
}

echo '</div></body></html>';

exit;
}


// =====================================================
// 4. HÀM KIỂM TRA SỐ NGUYÊN KHÔNG ÂM
// =====================================================

function laySoNguyenKhongAm($giaTri, string $tenTruong): int
{
    if (
        !is_scalar($giaTri)
        || !preg_match('/^\d+$/', (string) $giaTri)
    ) {
        throw new Exception(
            $tenTruong . " phải là số nguyên không âm."
        );
    }

    $so = filter_var(
        (string) $giaTri,
        FILTER_VALIDATE_INT
    );

    if ($so === false || $so < 0) {
        throw new Exception(
            $tenTruong . " không hợp lệ."
        );
    }

    return $so;
}


// =====================================================
// 5. XỬ LÝ XÁC NHẬN TRẢ HÀNG
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token)
        || !hash_equals(
            $_SESSION["csrf_tra_thiet_bi"],
            $token
        )
    ) {
        hienThiKetQuaTraHang(
            "Phiên làm việc không hợp lệ",
            "Vui lòng tải lại trang và thử lại."
        );
    }

    try {

        $hopDongId = laySoNguyenKhongAm(
            $_POST["hop_dong_id"] ?? "",
            "ID hợp đồng"
        );

        if ($hopDongId <= 0) {
            throw new Exception("ID hợp đồng không hợp lệ.");
        }

        $itemsGui = $_POST["items"] ?? [];

        if (!is_array($itemsGui)) {
            throw new Exception("Danh sách thiết bị không hợp lệ.");
        }

        // Bắt đầu transaction
        $conn->begin_transaction();


        // ---------------------------------------------
        // A. KHÓA VÀ KIỂM TRA HỢP ĐỒNG
        // ---------------------------------------------

        $sqlHopDong = "
            SELECT id, ma_hop_dong, trang_thai
            FROM hop_dong
            WHERE id = ?
            FOR UPDATE
        ";

        $stmtHopDong = $conn->prepare($sqlHopDong);
        $stmtHopDong->bind_param("i", $hopDongId);
        $stmtHopDong->execute();

        $resultHopDong = $stmtHopDong->get_result();

        if ($resultHopDong->num_rows !== 1) {
            $stmtHopDong->close();

            throw new Exception("Không tìm thấy hợp đồng.");
        }

        $hopDong = $resultHopDong->fetch_assoc();
        $stmtHopDong->close();

        if ($hopDong["trang_thai"] !== "dang_thue") {
            throw new Exception(
                "Chỉ hợp đồng đang thuê mới được nhận trả thiết bị."
            );
        }


        // ---------------------------------------------
        // B. LẤY CHI TIẾT HỢP ĐỒNG
        // ---------------------------------------------

        $sqlChiTiet = "
            SELECT
                ct.thiet_bi_id,
                ct.so_luong,
                tb.ten_thiet_bi,
                tb.so_luong_dang_thue,
                tb.so_luong_hong,
                tb.so_luong_tong

            FROM chi_tiet_hop_dong ct

            INNER JOIN thiet_bi tb
                ON ct.thiet_bi_id = tb.id

            WHERE ct.hop_dong_id = ?

            ORDER BY ct.thiet_bi_id

            FOR UPDATE
        ";

        $stmtChiTiet = $conn->prepare($sqlChiTiet);
        $stmtChiTiet->bind_param("i", $hopDongId);
        $stmtChiTiet->execute();

        $resultChiTiet = $stmtChiTiet->get_result();

        $cacThietBi = [];

        while ($item = $resultChiTiet->fetch_assoc()) {
            $cacThietBi[] = $item;
        }

        $stmtChiTiet->close();

        if (count($cacThietBi) === 0) {
            throw new Exception(
                "Hợp đồng chưa có thiết bị để trả."
            );
        }


        // ---------------------------------------------
        // C. KIỂM TRA SỐ LƯỢNG TRẢ
        // ---------------------------------------------

        $cacDongTra = [];

        foreach ($cacThietBi as $item) {

            $thietBiId = (int) $item["thiet_bi_id"];

            $soLuongHopDong = (int) $item["so_luong"];

            $duLieu = $itemsGui[$thietBiId] ?? null;

            if (!is_array($duLieu)) {
                throw new Exception(
                    "Thiếu thông tin trả hàng của thiết bị "
                    . $item["ten_thiet_bi"]
                    . "."
                );
            }

            $binhThuong = laySoNguyenKhongAm(
                $duLieu["binh_thuong"] ?? "",
                "Số lượng bình thường"
            );

            $hongNhe = laySoNguyenKhongAm(
                $duLieu["hong_nhe"] ?? "",
                "Số lượng hỏng nhẹ"
            );

            $hongNang = laySoNguyenKhongAm(
                $duLieu["hong_nang"] ?? "",
                "Số lượng hỏng nặng"
            );

            $mat = laySoNguyenKhongAm(
                $duLieu["mat"] ?? "",
                "Số lượng bị mất"
            );

            $tienBoiThuong = laySoNguyenKhongAm(
                $duLieu["tien_boi_thuong"] ?? "0",
                "Tiền bồi thường"
            );

            $ghiChu = trim(
                (string) ($duLieu["ghi_chu"] ?? "")
            );

            if (strlen($ghiChu) > 1000) {
                throw new Exception(
                    "Ghi chú trả hàng không được vượt quá 1000 ký tự."
                );
            }

            $tongSoLuongTra =
                $binhThuong
                + $hongNhe
                + $hongNang
                + $mat;

            if ($tongSoLuongTra !== $soLuongHopDong) {
                throw new Exception(
                    "Thiết bị "
                    . $item["ten_thiet_bi"]
                    . " có số lượng theo hợp đồng là "
                    . $soLuongHopDong
                    . ". Tổng số lượng bạn nhập trả phải bằng "
                    . $soLuongHopDong
                    . "."
                );
            }

            if (
                $hongNhe + $hongNang + $mat === 0
                && $tienBoiThuong > 0
            ) {
                throw new Exception(
                    "Bạn đã nhập tiền bồi thường cho thiết bị "
                    . $item["ten_thiet_bi"]
                    . " nhưng chưa khai báo hỏng hoặc mất."
                );
            }

            if (
                (int) $item["so_luong_dang_thue"]
                < $tongSoLuongTra
            ) {
                throw new Exception(
                    "Số lượng đang thuê trong kho không đủ "
                    . "để hoàn tất trả hàng cho thiết bị "
                    . $item["ten_thiet_bi"]
                    . "."
                );
            }

            $tinhTrang = "binh_thuong";

            if ($hongNhe > 0) {
                $tinhTrang = "hong_nhe";
            }

            if ($hongNang > 0) {
                $tinhTrang = "hong_nang";
            }

            if ($mat > 0) {
                $tinhTrang = "mat";
            }

            $cacDongTra[] = [
                "thiet_bi_id" => $thietBiId,
                "ten_thiet_bi" => $item["ten_thiet_bi"],
                "so_luong" => $tongSoLuongTra,
                "binh_thuong" => $binhThuong,
                "hong_nhe" => $hongNhe,
                "hong_nang" => $hongNang,
                "mat" => $mat,
                "tinh_trang" => $tinhTrang,
                "tien_boi_thuong" => $tienBoiThuong,
                "ghi_chu" => $ghiChu
            ];
        }


        // ---------------------------------------------
        // D. TẠO BẢN GHI TRẢ THIẾT BỊ
        // ---------------------------------------------

        $sqlInsertTra = "
            INSERT INTO tra_thiet_bi
            (
                hop_dong_id,
                thiet_bi_id,
                so_luong_binh_thuong,
                so_luong_hong_nhe,
                so_luong_hong_nang,
                so_luong_mat,
                tinh_trang_khi_tra,
                tien_phat,
                ghi_chu
            )

            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmtInsertTra = $conn->prepare($sqlInsertTra);

        if (!$stmtInsertTra) {
            throw new Exception(
                "Không thể tạo bản ghi trả thiết bị."
            );
        }


        // ---------------------------------------------
        // E. CẬP NHẬT KHO
        //
        // Bình thường: giảm đang thuê.
        // Hỏng: giảm đang thuê, tăng số lượng hỏng.
        // Mất: giảm đang thuê và giảm tổng số lượng.
        // ---------------------------------------------

        $sqlCapNhatKho = "
            UPDATE thiet_bi

            SET
                so_luong_dang_thue = so_luong_dang_thue - ?,
                so_luong_hong = so_luong_hong + ?,
                so_luong_tong = so_luong_tong - ?

            WHERE id = ?
              AND so_luong_dang_thue >= ?
              AND so_luong_tong >= ?
        ";

        $stmtCapNhatKho = $conn->prepare($sqlCapNhatKho);

        if (!$stmtCapNhatKho) {
            throw new Exception(
                "Không thể chuẩn bị cập nhật số lượng kho."
            );
        }


        // ---------------------------------------------
        // F. LƯU BỒI THƯỜNG KHI HỎNG/MẤT
        // ---------------------------------------------

        $sqlBoiThuong = "
            INSERT INTO boi_thuong
            (
                tra_thiet_bi_id,
                ly_do,
                so_tien,
                trang_thai,
                ghi_chu
            )

            VALUES (?, ?, ?, 'chua_thu', ?)
        ";

        $stmtBoiThuong = $conn->prepare($sqlBoiThuong);

        if (!$stmtBoiThuong) {
            throw new Exception(
                "Không thể chuẩn bị ghi nhận bồi thường."
            );
        }


        foreach ($cacDongTra as $dong) {

            $thietBiId = $dong["thiet_bi_id"];
            $soLuong = $dong["so_luong"];

            $binhThuong = $dong["binh_thuong"];
            $hongNhe = $dong["hong_nhe"];
            $hongNang = $dong["hong_nang"];
            $mat = $dong["mat"];

            $tinhTrang = $dong["tinh_trang"];
            $tienBoiThuong = $dong["tien_boi_thuong"];
            $ghiChu = $dong["ghi_chu"];


            $stmtInsertTra->bind_param(
                "iiiiiisds",
                $hopDongId,
                $thietBiId,
                $binhThuong,
                $hongNhe,
                $hongNang,
                $mat,
                $tinhTrang,
                $tienBoiThuong,
                $ghiChu
            );

            if (!$stmtInsertTra->execute()) {
                throw new Exception(
                    "Không thể lưu thông tin trả hàng: "
                    . $stmtInsertTra->error
                );
            }

            $traThietBiId = (int) $conn->insert_id;


            // Cập nhật số lượng kho
            $soLuongHong = $hongNhe + $hongNang;

            $stmtCapNhatKho->bind_param(
                "iiiiii",
                $soLuong,
                $soLuongHong,
                $mat,
                $thietBiId,
                $soLuong,
                $mat
            );

            if (!$stmtCapNhatKho->execute()) {
                throw new Exception(
                    "Không thể cập nhật kho: "
                    . $stmtCapNhatKho->error
                );
            }

            if ($stmtCapNhatKho->affected_rows !== 1) {
                throw new Exception(
                    "Không thể cập nhật số lượng của thiết bị "
                    . $dong["ten_thiet_bi"]
                    . "."
                );
            }


            // Nếu có hỏng, mất hoặc tiền bồi thường,
            // lưu một hồ sơ bồi thường cho dòng trả này.
            if (
                $hongNhe + $hongNang + $mat > 0
                || $tienBoiThuong > 0
            ) {

                $lyDoParts = [];

                if ($hongNhe > 0) {
                    $lyDoParts[] = "Hỏng nhẹ: " . $hongNhe;
                }

                if ($hongNang > 0) {
                    $lyDoParts[] = "Hỏng nặng: " . $hongNang;
                }

                if ($mat > 0) {
                    $lyDoParts[] = "Bị mất: " . $mat;
                }

                $lyDo = implode("; ", $lyDoParts);

                if ($lyDo === "") {
                    $lyDo = "Bồi thường khi trả thiết bị.";
                }

                $stmtBoiThuong->bind_param(
                    "isds",
                    $traThietBiId,
                    $lyDo,
                    $tienBoiThuong,
                    $ghiChu
                );

                if (!$stmtBoiThuong->execute()) {
                    throw new Exception(
                        "Không thể lưu khoản bồi thường."
                    );
                }
            }
        }


        $stmtInsertTra->close();
        $stmtCapNhatKho->close();
        $stmtBoiThuong->close();


        // ---------------------------------------------
        // G. ĐÁNH DẤU HỢP ĐỒNG ĐÃ TRẢ
        // ---------------------------------------------

        $sqlCapNhatHopDong = "
            UPDATE hop_dong

            SET trang_thai = 'da_tra'

            WHERE id = ?
              AND trang_thai = 'dang_thue'
        ";

        $stmtCapNhatHopDong = $conn->prepare(
            $sqlCapNhatHopDong
        );

        $stmtCapNhatHopDong->bind_param(
            "i",
            $hopDongId
        );

        if (!$stmtCapNhatHopDong->execute()) {
            throw new Exception(
                "Không thể cập nhật trạng thái hợp đồng."
            );
        }

        if ($stmtCapNhatHopDong->affected_rows !== 1) {
            throw new Exception(
                "Hợp đồng đã được xử lý ở một thao tác khác."
            );
        }

        $stmtCapNhatHopDong->close();

        // ---------------------------------------------
// I. KIỂM TRA HÓA ĐƠN VÀ TIỀN THUÊ CÒN THIẾU
// ---------------------------------------------

$hoaDonIdThanhToan = null;
$conPhaiTra = null;

$sqlHoaDon = "
    SELECT
        id,
        tong_tien,
        thanh_toan

    FROM hoa_don

    WHERE hop_dong_id = ?

    ORDER BY id DESC

    LIMIT 1

    FOR UPDATE
";

$stmtHoaDon = $conn->prepare($sqlHoaDon);

if (!$stmtHoaDon) {
    throw new Exception(
        "Không thể kiểm tra hóa đơn của hợp đồng."
    );
}

$stmtHoaDon->bind_param(
    "i",
    $hopDongId
);

$stmtHoaDon->execute();

$hoaDon = $stmtHoaDon
    ->get_result()
    ->fetch_assoc();

$stmtHoaDon->close();

if ($hoaDon) {

    $hoaDonIdThanhToan = (int) $hoaDon["id"];

    $tongTienHoaDon = (float) $hoaDon["tong_tien"];

    $daThanhToan = (float) $hoaDon["thanh_toan"];

    $conPhaiTra = max(
        0,
        round($tongTienHoaDon - $daThanhToan, 2)
    );

}

        // ---------------------------------------------
        // H. HOÀN TẤT TRANSACTION
        // ---------------------------------------------

        $conn->commit();

        $conn->close();

        $_SESSION["csrf_tra_thiet_bi"] = bin2hex(
            random_bytes(32)
        );

        hienThiKetQuaTraHang(
            "Nhận trả thiết bị thành công!",
            "Hợp đồng "
            . $hopDong["ma_hop_dong"]
            . " đã được đánh dấu đã trả.\n"
            . "Số lượng đang thuê đã được giảm.\n"
            . "Thiết bị hỏng đã được ghi nhận.\n"
            . "Thiết bị bị mất đã được loại khỏi tổng số lượng.\n"
           . "Nếu có hỏng hóc hoặc mất, hồ sơ bồi thường đã được lưu với trạng thái chưa thu."
. (
    $hoaDonIdThanhToan === null
        ? "\nCẢNH BÁO: Không tìm thấy hóa đơn của hợp đồng. Vui lòng kiểm tra lại."
        : ""
),

true,
$hoaDonIdThanhToan,
$conPhaiTra
);
    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Không cần xử lý thêm
        }

        $conn->close();

        hienThiKetQuaTraHang(
            "Không thể hoàn tất trả thiết bị",
            $e->getMessage()
        );
    }
}


// =====================================================
// 6. LẤY DANH SÁCH HỢP ĐỒNG ĐANG THUÊ
// =====================================================

$sqlHopDong = "
    SELECT
        hd.id,
        hd.ma_hop_dong,
        hd.ngay_bat_dau,
        hd.ngay_ket_thuc,
        hd.tien_thue,
        kt.so_dien_thoai,
        kt.cmnd_cccd,
        u.ho_ten

    FROM hop_dong hd

    INNER JOIN khach_thue kt
        ON hd.khach_thue_id = kt.id

    INNER JOIN users u
        ON kt.user_id = u.id

    WHERE hd.trang_thai = 'dang_thue'

    ORDER BY hd.id DESC
";

$resultHopDong = $conn->query($sqlHopDong);

if (!$resultHopDong) {
    die("Không thể tải danh sách hợp đồng: " . $conn->error);
}


$cacHopDong = [];

while ($hd = $resultHopDong->fetch_assoc()) {

    $hopDongId = (int) $hd["id"];

    $sqlChiTiet = "
        SELECT
            ct.thiet_bi_id,
            ct.so_luong,
            ct.don_gia,
            ct.so_ngay,
            ct.thanh_tien,

            tb.ma_thiet_bi,
            tb.ten_thiet_bi

        FROM chi_tiet_hop_dong ct

        INNER JOIN thiet_bi tb
            ON ct.thiet_bi_id = tb.id

        WHERE ct.hop_dong_id = ?

        ORDER BY ct.thiet_bi_id
    ";

    $stmtChiTiet = $conn->prepare($sqlChiTiet);

    $stmtChiTiet->bind_param("i", $hopDongId);
    $stmtChiTiet->execute();

    $resultChiTiet = $stmtChiTiet->get_result();

    $hd["chi_tiet"] = [];

    while ($item = $resultChiTiet->fetch_assoc()) {
        $hd["chi_tiet"][] = $item;
    }

    $stmtChiTiet->close();

    $cacHopDong[] = $hd;
}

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

    <title>Nhận trả thiết bị</title>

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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .notice {
            background: #e8f5ee;
            color: #14532d;
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 22px;
        }

        .box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,.08);
        }

        .contract {
            border: 1px solid #ddd;
            border-radius: 9px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .contract h3 {
            color: #087b49;
            margin-top: 0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 25px;
        }

        .info-item {
            line-height: 1.8;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            vertical-align: top;
            text-align: left;
        }

        th {
            background: #f0f0f0;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .quantity-input {
            min-width: 90px;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            background: #087b49;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        .btn:hover {
            background: #065f38;
        }

        .btn-back {
            background: #666;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        .warning {
            background: #fff3cd;
            color: #664d03;
            padding: 12px;
            border-radius: 6px;
            margin: 16px 0;
        }

        @media (max-width: 700px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<div class="header">

    <h1>Nhận trả thiết bị</h1>

    <div>
        Nhân viên:
        <strong>
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </strong>
    </div>

</div>


<div class="container">

    <div class="notice">

        Chọn số lượng trả ở từng tình trạng.

        <br>

        Tổng các nhóm tình trạng phải bằng số lượng theo hợp đồng.

        <br>

        Ví dụ thuê 2 chiếc thì có thể nhập:
        bình thường 1, hỏng nhẹ 1, hỏng nặng 0, mất 0.

        <br><br>

        Khi xác nhận, hệ thống sẽ ghi nhận trả hàng, cập nhật kho,
        đánh dấu hợp đồng đã trả và lưu hồ sơ bồi thường nếu cần.

    </div>


    <div class="box">

        <h2>Hợp đồng đang cho thuê</h2>


        <?php if (count($cacHopDong) > 0): ?>

            <?php foreach ($cacHopDong as $hd): ?>

                <div class="contract">

                    <h3>
                        Hợp đồng:
                        <?php
                        echo htmlspecialchars($hd["ma_hop_dong"]);
                        ?>
                    </h3>

                    <div class="info-grid">

                        <div class="info-item">

                            <strong>Khách thuê:</strong>

                            <?php
                            echo htmlspecialchars($hd["ho_ten"]);
                            ?>

                            <br>

                            <strong>Số điện thoại:</strong>

                            <?php
                            echo htmlspecialchars($hd["so_dien_thoai"]);
                            ?>

                            <br>

                            <strong>CMND/CCCD:</strong>

                            <?php
                            echo htmlspecialchars($hd["cmnd_cccd"]);
                            ?>

                        </div>


                        <div class="info-item">

                            <strong>Ngày nhận:</strong>

                            <?php
                            echo date(
                                "d/m/Y",
                                strtotime($hd["ngay_bat_dau"])
                            );
                            ?>

                            <br>

                            <strong>Ngày trả dự kiến:</strong>

                            <?php
                            echo date(
                                "d/m/Y",
                                strtotime($hd["ngay_ket_thuc"])
                            );
                            ?>

                            <br>

                            <strong>Tổng tiền thuê:</strong>

                            <?php
                            echo number_format(
                                (float) $hd["tien_thue"],
                                0,
                                ",",
                                "."
                            );
                            ?>

                            đ

                        </div>

                    </div>


                    <h4>Kiểm đếm tình trạng thiết bị</h4>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php
                            echo htmlspecialchars(
                                $_SESSION["csrf_tra_thiet_bi"]
                            );
                            ?>"
                        >

                        <input
                            type="hidden"
                            name="hop_dong_id"
                            value="<?php echo (int) $hd["id"]; ?>"
                        >


                        <div class="table-wrapper">

                            <table>

                                <thead>

                                    <tr>
                                        <th>Thiết bị</th>
                                        <th>Số lượng thuê</th>
                                        <th>Bình thường</th>
                                        <th>Hỏng nhẹ</th>
                                        <th>Hỏng nặng</th>
                                        <th>Bị mất</th>
                                        <th>Bồi thường (đ)</th>
                                        <th>Ghi chú</th>
                                    </tr>

                                </thead>


                                <tbody>

                                    <?php foreach ($hd["chi_tiet"] as $item): ?>

                                        <?php

                                        $idThietBi = (int) $item["thiet_bi_id"];

                                        $soLuong = (int) $item["so_luong"];

                                        ?>

                                        <tr>

                                            <td>

                                                <strong>
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item["ten_thiet_bi"]
                                                    );
                                                    ?>
                                                </strong>

                                                <br>

                                                <small>
                                                    Mã:
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item["ma_thiet_bi"]
                                                    );
                                                    ?>
                                                </small>

                                            </td>


                                            <td>
                                                <?php echo $soLuong; ?>
                                            </td>


                                            <td>

                                                <input
                                                    class="quantity-input"
                                                    type="number"
                                                    name="items[<?php
                                                    echo $idThietBi;
                                                    ?>][binh_thuong]"
                                                    min="0"
                                                    max="<?php echo $soLuong; ?>"
                                                    step="1"
                                                    value="<?php echo $soLuong; ?>"
                                                    required
                                                >

                                            </td>


                                            <td>

                                                <input
                                                    class="quantity-input"
                                                    type="number"
                                                    name="items[<?php
                                                    echo $idThietBi;
                                                    ?>][hong_nhe]"
                                                    min="0"
                                                    max="<?php echo $soLuong; ?>"
                                                    step="1"
                                                    value="0"
                                                    required
                                                >

                                            </td>


                                            <td>

                                                <input
                                                    class="quantity-input"
                                                    type="number"
                                                    name="items[<?php
                                                    echo $idThietBi;
                                                    ?>][hong_nang]"
                                                    min="0"
                                                    max="<?php echo $soLuong; ?>"
                                                    step="1"
                                                    value="0"
                                                    required
                                                >

                                            </td>


                                            <td>

                                                <input
                                                    class="quantity-input"
                                                    type="number"
                                                    name="items[<?php
                                                    echo $idThietBi;
                                                    ?>][mat]"
                                                    min="0"
                                                    max="<?php echo $soLuong; ?>"
                                                    step="1"
                                                    value="0"
                                                    required
                                                >

                                            </td>


                                            <td>

                                                <input
                                                    class="quantity-input"
                                                    type="number"
                                                    name="items[<?php
                                                    echo $idThietBi;
                                                    ?>][tien_boi_thuong]"
                                                    min="0"
                                                    step="1000"
                                                    value="0"
                                                    required
                                                >

                                            </td>


                                            <td>

                                                <input
                                                    type="text"
                                                    name="items[<?php
                                                    echo $idThietBi;
                                                    ?>][ghi_chu]"
                                                    maxlength="1000"
                                                    placeholder="Ghi chú..."
                                                >

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>


                        <div class="warning">

                            Mặc định toàn bộ thiết bị được đánh dấu
                            là bình thường.

                            <br>

                            Nếu có thiết bị hỏng hoặc mất,
                            hãy điều chỉnh các số lượng trước khi xác nhận.

                            <br>

                            Khoản bồi thường sẽ ở trạng thái
                            <strong>chưa thu</strong>.
                            Chức năng thu tiền hoặc khấu trừ cọc sẽ làm riêng.

                        </div>


                        <button
                            type="submit"
                            class="btn"
                            onclick="
                                return confirm(
                                    'Bạn đã kiểm đếm đúng toàn bộ thiết bị chưa? '
                                    + 'Sau khi xác nhận, hợp đồng sẽ chuyển sang đã trả '
                                    + 'và không thể xử lý trả lần thứ hai.'
                                );
                            "
                        >
                            Xác nhận trả thiết bị
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>


        <?php else: ?>

            <div class="empty">

                <h3>Không có hợp đồng đang thuê</h3>

                <p>
                    Khi có hợp đồng ở trạng thái đang thuê,
                    hợp đồng sẽ xuất hiện tại đây để xử lý trả hàng.
                </p>

            </div>

        <?php endif; ?>

    </div>


    <?php if ($vaiTro === "admin"): ?>

        <a href="admin.php" class="btn btn-back">
            Quay lại Admin
        </a>

    <?php else: ?>

        <a href="nhanvien.php" class="btn btn-back">
            Quay lại Nhân viên
        </a>

    <?php endif; ?>

</div>

</body>
</html>