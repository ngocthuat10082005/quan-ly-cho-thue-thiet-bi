<?php

session_start();

require_once "config/database.php";


// ======================================================
// HIỂN THỊ THÔNG BÁO
// ======================================================

function hienThiKetQua(
    string $tieuDe,
    string $noiDung,
    bool $thanhCong = false,
    string $maDon = "",
    float $tongTien = 0
): void {

    $mau = $thanhCong ? "#087b49" : "#b42318";

    echo '<!DOCTYPE html>';
    echo '<html lang="vi">';
    echo '<head>';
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
            box-shadow: 0 2px 10px rgba(0,0,0,.08);
        }

        h1 {
            color: ' . $mau . ';
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            background: #087b49;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            margin: 10px 8px 0 0;
        }
    </style>';

    echo '</head><body><div class="box">';

    echo '<h1>' . htmlspecialchars($tieuDe) . '</h1>';

    echo '<p>' . nl2br(htmlspecialchars($noiDung)) . '</p>';

    if ($thanhCong) {

        echo '<p><strong>Mã đơn:</strong> '
            . htmlspecialchars($maDon)
            . '</p>';

        echo '<p><strong>Tạm tính tiền thuê:</strong> '
            . number_format($tongTien, 0, ",", ".")
            . ' đ</p>';

        echo '<p>Đơn đang chờ cửa hàng xác nhận. '
            . 'Bạn chưa cần thanh toán online ở giai đoạn này.</p>';
    }

    echo '<a class="btn" href="tao_don_dat_thue.php">Đặt thuê tiếp</a>';

    echo '<a class="btn" href="danh_sach_thiet_bi.php">Xem thiết bị</a>';

    echo '<a class="btn" href="khachthue.php">Trang khách thuê</a>';

    echo '</div></body></html>';

    exit;
}


// ======================================================
// KIỂM TRA ĐĂNG NHẬP VÀ QUYỀN
// ======================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["vai_tro"] !== "khachthue") {
    hienThiKetQua(
        "Không có quyền truy cập",
        "Chỉ khách thuê mới được gửi đơn đặt thuê."
    );
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: tao_don_dat_thue.php");
    exit;
}


// ======================================================
// KIỂM TRA CSRF
// ======================================================

$token = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_dat_thue"]) ||
    !is_string($token) ||
    !hash_equals($_SESSION["csrf_dat_thue"], $token)
) {
    hienThiKetQua(
        "Yêu cầu không hợp lệ",
        "Phiên gửi đơn không hợp lệ hoặc đã hết hạn. "
        . "Vui lòng quay lại trang đặt thuê và thử lại."
    );
}


// ======================================================
// KIỂM TRA NGÀY
// ======================================================

function ngayHopLe(string $ngay): bool
{
    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $ngay);

    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($errors === false
            || (
                $errors["warning_count"] === 0
                && $errors["error_count"] === 0
            ))
        && $date->format("Y-m-d") === $ngay;
}


$ngayNhan = trim($_POST["ngay_nhan_du_kien"] ?? "");
$ngayTra = trim($_POST["ngay_tra_du_kien"] ?? "");
$ghiChu = trim($_POST["ghi_chu"] ?? "");

$homNay = date("Y-m-d");

if (!ngayHopLe($ngayNhan) || !ngayHopLe($ngayTra)) {
    hienThiKetQua(
        "Ngày không hợp lệ",
        "Vui lòng chọn ngày nhận và ngày trả hợp lệ."
    );
}

if ($ngayNhan < $homNay) {
    hienThiKetQua(
        "Ngày nhận không hợp lệ",
        "Ngày nhận dự kiến không được nằm trong quá khứ."
    );
}

if ($ngayTra < $ngayNhan) {
    hienThiKetQua(
        "Khoảng thời gian không hợp lệ",
        "Ngày trả phải bằng hoặc sau ngày nhận."
    );
}


// Thuê cùng ngày vẫn được tính là 1 ngày
$dateNhan = new DateTimeImmutable($ngayNhan);
$dateTra = new DateTimeImmutable($ngayTra);

$soNgay = max(1, (int) $dateNhan->diff($dateTra)->days);


// ======================================================
// ĐỌC DANH SÁCH THIẾT BỊ ĐƯỢC CHỌN
// ======================================================

$soLuongGui = $_POST["so_luong"] ?? [];

if (!is_array($soLuongGui)) {
    hienThiKetQua(
        "Dữ liệu không hợp lệ",
        "Danh sách số lượng thiết bị không hợp lệ."
    );
}

$cacMonHang = [];

foreach ($soLuongGui as $idThietBi => $soLuongNhap) {

    if (
        !ctype_digit((string) $idThietBi)
        || (int) $idThietBi <= 0
    ) {
        hienThiKetQua(
            "Dữ liệu không hợp lệ",
            "Mã thiết bị không hợp lệ."
        );
    }

    if (!is_scalar($soLuongNhap)) {
        hienThiKetQua(
            "Dữ liệu không hợp lệ",
            "Số lượng thiết bị không hợp lệ."
        );
    }

    $soLuong = filter_var(
        (string) $soLuongNhap,
        FILTER_VALIDATE_INT
    );

    if ($soLuong === false || $soLuong < 0) {
        hienThiKetQua(
            "Số lượng không hợp lệ",
            "Số lượng phải là số nguyên không âm."
        );
    }

    // 0 nghĩa là khách không chọn thiết bị này
    if ($soLuong > 0) {
        $id = (int) $idThietBi;

        $cacMonHang[$id] = $soLuong;
    }
}

if (count($cacMonHang) === 0) {
    hienThiKetQua(
        "Chưa chọn thiết bị",
        "Vui lòng chọn số lượng lớn hơn 0 cho ít nhất một thiết bị."
    );
}

if (strlen($ghiChu) > 1000) {
    hienThiKetQua(
        "Ghi chú quá dài",
        "Ghi chú không được vượt quá 1000 ký tự."
    );
}

// Khóa sản phẩm theo thứ tự ID để giảm nguy cơ deadlock
ksort($cacMonHang);


// ======================================================
// TÌM HỒ SƠ KHÁCH THUÊ
// ======================================================

$userId = (int) $_SESSION["user_id"];

$sqlKhach = "
    SELECT id
    FROM khach_thue
    WHERE user_id = ?
    LIMIT 1
";

$stmtKhach = $conn->prepare($sqlKhach);

if (!$stmtKhach) {
    hienThiKetQua(
        "Lỗi hệ thống",
        "Không thể kiểm tra hồ sơ khách thuê."
    );
}

$stmtKhach->bind_param("i", $userId);
$stmtKhach->execute();

$resultKhach = $stmtKhach->get_result();

if ($resultKhach->num_rows !== 1) {

    $stmtKhach->close();

    hienThiKetQua(
        "Chưa có hồ sơ khách thuê",
        "Tài khoản hiện tại chưa có hồ sơ khách thuê đầy đủ. "
        . "Vui lòng đăng ký tài khoản khách thuê trên website "
        . "hoặc liên hệ cửa hàng."
    );
}

$khach = $resultKhach->fetch_assoc();

$khachThueId = (int) $khach["id"];

$stmtKhach->close();


// ======================================================
// TẠO MÃ ĐƠN
// ======================================================

$maDon = "DT"
    . date("YmdHis")
    . random_int(1000, 9999);


// ======================================================
// ĐẶT THUÊ TRONG MỘT TRANSACTION
// ======================================================

$conn->begin_transaction();

try {

    $danhSachDaKiemTra = [];
    $tongTien = 0;

    // ----------------------------------------------
    // 1. KHÓA VÀ KIỂM TRA TỒN KHO
    // ----------------------------------------------

    foreach ($cacMonHang as $idThietBi => $soLuong) {

        $sqlThietBi = "
            SELECT
                id,
                ten_thiet_bi,
                gia_thue_ngay,
                so_luong_tong,
                so_luong_da_dat,
                so_luong_dang_thue,
                so_luong_hong,
                tinh_trang
            FROM thiet_bi
            WHERE id = ?
            FOR UPDATE
        ";

        $stmtThietBi = $conn->prepare($sqlThietBi);

        if (!$stmtThietBi) {
            throw new Exception("Không thể kiểm tra thiết bị.");
        }

        $stmtThietBi->bind_param("i", $idThietBi);
        $stmtThietBi->execute();

        $resultThietBi = $stmtThietBi->get_result();

        if ($resultThietBi->num_rows !== 1) {
            $stmtThietBi->close();

            throw new Exception(
                "Một thiết bị bạn chọn không còn tồn tại."
            );
        }

        $tb = $resultThietBi->fetch_assoc();

        $stmtThietBi->close();

        if (
            in_array(
                $tb["tinh_trang"],
                ["hong", "bao_tri"],
                true
            )
        ) {
            throw new Exception(
                "Thiết bị "
                . $tb["ten_thiet_bi"]
                . " hiện không thể cho thuê."
            );
        }

        $soLuongCon =
            (int) $tb["so_luong_tong"]
            - (int) $tb["so_luong_da_dat"]
            - (int) $tb["so_luong_dang_thue"];
            - (int) $tb["so_luong_hong"];

        if ($soLuongCon < $soLuong) {
            throw new Exception(
                "Thiết bị "
                . $tb["ten_thiet_bi"]
                . " chỉ còn "
                . $soLuongCon
                . " chiếc có thể đặt. "
                . "Vui lòng điều chỉnh số lượng."
            );
        }

        $donGia = (float) $tb["gia_thue_ngay"];

        $thanhTien = $donGia * $soLuong * $soNgay;

        $tongTien += $thanhTien;

        $danhSachDaKiemTra[] = [
            "id" => (int) $tb["id"],
            "ten" => $tb["ten_thiet_bi"],
            "so_luong" => $soLuong,
            "don_gia" => $donGia,
            "thanh_tien" => $thanhTien
        ];
    }

// ----------------------------------------------
// KIỂM TRA HÌNH THỨC NHẬN HÀNG
// ----------------------------------------------

$phuongThucNhan = $_POST["phuong_thuc_nhan"] ?? "tai_cua_hang";

if (
    !is_string($phuongThucNhan)
    || !in_array(
        $phuongThucNhan,
        ["tai_cua_hang", "giao_tan_nha"],
        true
    )
) {
    throw new Exception("Hình thức nhận hàng không hợp lệ.");
}

// Mặc định: khách tự đến cửa hàng nhận hàng.
$diaChiGiaoHang = null;
$phiGiaoHang = 0.0;
$trangThaiGiaoHang = "khong_can_giao";

// Nếu khách chọn giao hàng tận nhà.
if ($phuongThucNhan === "giao_tan_nha") {

    $diaChiNhap = $_POST["dia_chi_giao_hang"] ?? "";

    if (!is_string($diaChiNhap)) {
        throw new Exception("Địa chỉ giao hàng không hợp lệ.");
    }

    $diaChiGiaoHang = trim($diaChiNhap);

    if ($diaChiGiaoHang === "") {
        throw new Exception(
            "Vui lòng nhập địa chỉ giao hàng."
        );
    }

    if (mb_strlen($diaChiGiaoHang, "UTF-8") > 500) {
        throw new Exception(
            "Địa chỉ giao hàng không được vượt quá 500 ký tự."
        );
    }

    // Phí giao hàng tạm áp dụng cho mỗi đơn.
    $phiGiaoHang = 30000.0;

    // Đơn đang chờ nhân viên giao hàng xử lý.
    $trangThaiGiaoHang = "cho_giao";
}
    // ----------------------------------------------
    // 2. TẠO ĐƠN ĐẶT THUÊ
    // ----------------------------------------------

    $sqlDon = "
    INSERT INTO dat_thue
    (
        ma_dat_thue,
        khach_thue_id,
        ngay_nhan_du_kien,
        ngay_tra_du_kien,
        phuong_thuc_nhan,
        dia_chi_giao_hang,
        phi_giao_hang,
        trang_thai,
        trang_thai_giao_hang,
        ghi_chu
    )
    VALUES
    (
        ?, ?, ?, ?, ?, ?, ?,
        'cho_xac_nhan',
        ?, ?
    )
";

$stmtDon = $conn->prepare($sqlDon);

if (!$stmtDon) {
    throw new Exception("Không thể tạo đơn đặt thuê.");
}

$stmtDon->bind_param(
    "sissssdss",
    $maDon,
    $khachThueId,
    $ngayNhan,
    $ngayTra,
    $phuongThucNhan,
    $diaChiGiaoHang,
    $phiGiaoHang,
    $trangThaiGiaoHang,
    $ghiChu
);

if (!$stmtDon->execute()) {
    throw new Exception("Không thể lưu đơn đặt thuê.");
}

$datThueId = (int) $conn->insert_id;

$stmtDon->close();


    // ----------------------------------------------
    // 3. TẠO CHI TIẾT ĐƠN VÀ GIỮ SỐ LƯỢNG
    // ----------------------------------------------

    $sqlChiTiet = "
        INSERT INTO chi_tiet_dat_thue
        (
            dat_thue_id,
            thiet_bi_id,
            so_luong,
            don_gia_thue,
            so_ngay,
            thanh_tien
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmtChiTiet = $conn->prepare($sqlChiTiet);

    if (!$stmtChiTiet) {
        throw new Exception("Không thể tạo chi tiết đơn đặt thuê.");
    }


    $sqlCapNhatKho = "
        UPDATE thiet_bi

        SET so_luong_da_dat = so_luong_da_dat + ?

        WHERE id = ?

          AND (
              so_luong_tong
              - so_luong_da_dat
              - so_luong_dang_thue
               - so_luong_hong
          ) >= ?

          AND tinh_trang NOT IN ('hong', 'bao_tri')
    ";

    $stmtCapNhatKho = $conn->prepare($sqlCapNhatKho);

    if (!$stmtCapNhatKho) {
        throw new Exception("Không thể chuẩn bị cập nhật tồn kho.");
    }


    foreach ($danhSachDaKiemTra as $item) {

        $idThietBi = $item["id"];
        $soLuong = $item["so_luong"];
        $donGia = $item["don_gia"];
        $thanhTien = $item["thanh_tien"];

        $stmtChiTiet->bind_param(
            "iiidid",
            $datThueId,
            $idThietBi,
            $soLuong,
            $donGia,
            $soNgay,
            $thanhTien
        );

        if (!$stmtChiTiet->execute()) {
            throw new Exception("Không thể lưu chi tiết đơn.");
        }


        $stmtCapNhatKho->bind_param(
            "iii",
            $soLuong,
            $idThietBi,
            $soLuong
        );

        if (!$stmtCapNhatKho->execute()) {
            throw new Exception("Không thể cập nhật số lượng đã đặt.");
        }

        if ($stmtCapNhatKho->affected_rows !== 1) {
            throw new Exception(
                "Số lượng thiết bị vừa thay đổi. "
                . "Vui lòng tải lại trang và đặt lại."
            );
        }
    }

    $stmtChiTiet->close();
    $stmtCapNhatKho->close();


    // ----------------------------------------------
    // 4. HOÀN TẤT TOÀN BỘ GIAO DỊCH
    // ----------------------------------------------

    $conn->commit();

    $conn->close();

    // Đổi token để tránh gửi lại form cũ
    $_SESSION["csrf_dat_thue"] = bin2hex(random_bytes(32));

    hienThiKetQua(
        "Đặt thuê thành công!",
        "Yêu cầu của bạn đã được lưu. "
        . "Đơn hiện đang chờ cửa hàng xác nhận. "
        . "Vui lòng lưu mã đơn để tra cứu khi cần.",
        true,
        $maDon,
        $tongTien + $phiGiaoHang
    );

} catch (Throwable $e) {

    $conn->rollback();
    $conn->close();

    hienThiKetQua(
        "Không thể tạo đơn đặt thuê",
        $e->getMessage()
    );
}