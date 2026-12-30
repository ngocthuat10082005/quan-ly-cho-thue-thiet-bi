
<?php
session_start();

require_once __DIR__ . "/config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =====================================================
// KIỂM TRA ĐĂNG NHẬP VÀ QUYỀN NHÂN VIÊN
// =====================================================

if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || !in_array(
        $_SESSION["vai_tro"],
        ["admin", "nhanvien"],
        true
    )
) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: tao_hop_dong_tai_quay.php");
    exit;
}

$nhanVienId = (int) $_SESSION["user_id"];
$transactionStarted = false;
$soDienThoaiKhach = "";

// =====================================================
// HÀM HIỂN THỊ THÔNG BÁO
// =====================================================

function hHopDongQuay($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function hienThiLoiHopDongQuay(
    string $tieuDe,
    string $noiDung
): void {
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0"
        >
        <title><?php echo hHopDongQuay($tieuDe); ?></title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f3f6fb;
                color: #243047;
                padding: 24px;
            }

            .container {
                max-width: 760px;
                margin: 30px auto;
                background: white;
                padding: 24px;
                border-radius: 10px;
                box-shadow: 0 3px 12px rgba(15, 23, 42, 0.06);
            }

            .error {
                background: #fee2e2;
                color: #991b1b;
                border-radius: 7px;
                padding: 14px;
                line-height: 1.6;
            }

            .btn {
                display: inline-block;
                padding: 11px 15px;
                margin: 12px 8px 0 0;
                border-radius: 6px;
                color: white;
                background: #2563eb;
                text-decoration: none;
            }

            .secondary {
                background: #64748b;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1><?php echo hHopDongQuay($tieuDe); ?></h1>

            <div class="error">
                <?php echo hHopDongQuay($noiDung); ?>
            </div>

            <a
                class="btn"
                href="tao_hop_dong_tai_quay.php"
            >
                Quay lại lập hợp đồng
            </a>

            <a
                class="btn secondary"
                href="nhanvien.php"
            >
                Trang nhân viên
            </a>
        </div>
    </body>
    </html>
    <?php
    exit;
}


// =====================================================
// XỬ LÝ LẬP HỢP ĐỒNG
// =====================================================

try {

    // -------------------------------------------------
    // 1. KIỂM TRA CSRF
    // -------------------------------------------------

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token)
        || empty($_SESSION["csrf_hop_dong_tai_quay"])
        || !hash_equals(
            $_SESSION["csrf_hop_dong_tai_quay"],
            $token
        )
    ) {
        throw new Exception(
            "Phiên làm việc không hợp lệ. "
            . "Vui lòng mở lại biểu mẫu."
        );
    }


    // -------------------------------------------------
    // 2. KIỂM TRA KHÁCH THUÊ
    // -------------------------------------------------

    $khachThueId = filter_var(
        $_POST["khach_thue_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$khachThueId || $khachThueId <= 0) {
        throw new Exception(
            "Mã khách thuê không hợp lệ."
        );
    }


    // -------------------------------------------------
    // 3. KIỂM TRA NGÀY THUÊ
    // -------------------------------------------------

    $ngayBatDau = trim(
        (string) ($_POST["ngay_bat_dau"] ?? "")
    );

    $ngayKetThuc = trim(
        (string) ($_POST["ngay_ket_thuc"] ?? "")
    );

    $ngayBatDauObj = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $ngayBatDau
    );

    $ngayKetThucObj = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $ngayKetThuc
    );

    if (
        !$ngayBatDauObj
        || $ngayBatDauObj->format("Y-m-d") !== $ngayBatDau
        || !$ngayKetThucObj
        || $ngayKetThucObj->format("Y-m-d") !== $ngayKetThuc
    ) {
        throw new Exception(
            "Ngày bắt đầu hoặc ngày kết thúc không hợp lệ."
        );
    }

    $homNay = new DateTimeImmutable(date("Y-m-d"));

    if ($ngayBatDauObj < $homNay) {
        throw new Exception(
            "Ngày bắt đầu thuê không được ở trong quá khứ."
        );
    }

    if ($ngayKetThucObj <= $ngayBatDauObj) {
        throw new Exception(
            "Ngày kết thúc phải sau ngày bắt đầu thuê."
        );
    }

    $soNgay = (int) $ngayBatDauObj
        ->diff($ngayKetThucObj)
        ->days;

    if ($soNgay <= 0) {
        throw new Exception(
            "Số ngày thuê không hợp lệ."
        );
    }


    // -------------------------------------------------
    // 4. KIỂM TRA TIỀN CỌC VÀ TIỀN THANH TOÁN
    // -------------------------------------------------

    $tienDatCocRaw = $_POST["tien_dat_coc"] ?? null;
    $tienThanhToanRaw = $_POST["thanh_toan"] ?? null;

    if (
        !is_numeric($tienDatCocRaw)
        || !is_finite((float) $tienDatCocRaw)
    ) {
        throw new Exception(
            "Tiền đặt cọc không hợp lệ."
        );
    }

    if (
        !is_numeric($tienThanhToanRaw)
        || !is_finite((float) $tienThanhToanRaw)
    ) {
        throw new Exception(
            "Tiền thanh toán không hợp lệ."
        );
    }

    $tienDatCoc = (float) $tienDatCocRaw;
    $tienThanhToan = (float) $tienThanhToanRaw;

    if ($tienDatCoc < 0 || $tienThanhToan < 0) {
        throw new Exception(
            "Tiền đặt cọc và tiền thanh toán không được âm."
        );
    }

    $phuongThucCoc = $_POST["phuong_thuc_coc"] ?? "";

    if (!in_array(
        $phuongThucCoc,
        ["tien_mat", "chuyen_khoan"],
        true
    )) {
        throw new Exception(
            "Phương thức nhận tiền cọc không hợp lệ."
        );
    }

    $ghiChu = trim(
        (string) ($_POST["ghi_chu"] ?? "")
    );

    if (mb_strlen($ghiChu, "UTF-8") > 1000) {
        throw new Exception(
            "Ghi chú không được vượt quá 1000 ký tự."
        );
    }


    // -------------------------------------------------
    // 5. KIỂM TRA DANH SÁCH THIẾT BỊ
    // -------------------------------------------------

    $soLuongPost = $_POST["so_luong"] ?? null;

    if (!is_array($soLuongPost)) {
        throw new Exception(
            "Danh sách số lượng thiết bị không hợp lệ."
        );
    }

    $cacYeuCau = [];

    foreach ($soLuongPost as $idRaw => $soLuongRaw) {

        $thietBiId = filter_var(
            (string) $idRaw,
            FILTER_VALIDATE_INT
        );

        $soLuong = filter_var(
            $soLuongRaw,
            FILTER_VALIDATE_INT
        );

        if (!$thietBiId || $thietBiId <= 0) {
            throw new Exception(
                "Mã thiết bị không hợp lệ."
            );
        }

        if ($soLuong === false || $soLuong < 0) {
            throw new Exception(
                "Số lượng thiết bị không hợp lệ."
            );
        }

        // Số lượng bằng 0 nghĩa là không chọn thiết bị.
        if ($soLuong === 0) {
            continue;
        }

        $cacYeuCau[(int) $thietBiId] = (int) $soLuong;
    }

    if (count($cacYeuCau) === 0) {
        throw new Exception(
            "Bạn chưa chọn thiết bị nào để cho thuê."
        );
    }

    // Khóa thiết bị theo thứ tự ID để giảm nguy cơ deadlock.
    ksort($cacYeuCau, SORT_NUMERIC);


    // -------------------------------------------------
    // 6. BẮT ĐẦU GIAO DỊCH MYSQL
    // -------------------------------------------------

    $conn->begin_transaction();
    $transactionStarted = true;


    // -------------------------------------------------
    // 7. KHÓA VÀ KIỂM TRA HỒ SƠ KHÁCH THUÊ
    // -------------------------------------------------

    $sqlKhach = "
        SELECT
            kt.id,
            kt.so_dien_thoai,
            u.ho_ten

        FROM khach_thue AS kt

        INNER JOIN users AS u
            ON u.id = kt.user_id

        WHERE kt.id = ?

        FOR UPDATE
    ";

    $stmtKhach = $conn->prepare($sqlKhach);
    $stmtKhach->bind_param("i", $khachThueId);
    $stmtKhach->execute();

    $khach = $stmtKhach->get_result()->fetch_assoc();

    $stmtKhach->close();

    if (!$khach) {
        throw new Exception(
            "Không tìm thấy hồ sơ khách thuê."
        );
    }

    $soDienThoaiKhach = $khach["so_dien_thoai"];


    // -------------------------------------------------
    // 8. KHÓA TỒN KHO VÀ TÍNH TIỀN THUÊ
    // -------------------------------------------------

    $cacChiTiet = [];
    $tongTienThue = 0.0;

    $sqlKiemTraKho = "
        SELECT
            id,
            ma_thiet_bi,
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

    $stmtKho = $conn->prepare($sqlKiemTraKho);

    foreach ($cacYeuCau as $thietBiId => $soLuong) {

        $stmtKho->bind_param("i", $thietBiId);
        $stmtKho->execute();

        $thietBi = $stmtKho->get_result()->fetch_assoc();

        if (!$thietBi) {
            throw new Exception(
                "Không tìm thấy thiết bị có ID "
                . $thietBiId
                . "."
            );
        }

        if (in_array(
            $thietBi["tinh_trang"],
            ["hong", "bao_tri"],
            true
        )) {
            throw new Exception(
                "Thiết bị "
                . $thietBi["ten_thiet_bi"]
                . " đang hỏng hoặc bảo trì."
            );
        }

        $soLuongCoTheThue =
            (int) $thietBi["so_luong_tong"]
            - (int) $thietBi["so_luong_da_dat"]
            - (int) $thietBi["so_luong_dang_thue"]
            - (int) $thietBi["so_luong_hong"];

        if ($soLuongCoTheThue < $soLuong) {
            throw new Exception(
                "Thiết bị "
                . $thietBi["ten_thiet_bi"]
                . " chỉ còn "
                . max(0, $soLuongCoTheThue)
                . " sản phẩm có thể cho thuê."
            );
        }

        $donGia = (float) $thietBi["gia_thue_ngay"];

        if (!is_finite($donGia) || $donGia < 0) {
            throw new Exception(
                "Giá thuê của thiết bị "
                . $thietBi["ten_thiet_bi"]
                . " không hợp lệ."
            );
        }

        $thanhTien = $donGia * $soLuong * $soNgay;

        $tongTienThue += $thanhTien;

        $cacChiTiet[] = [
            "thiet_bi_id" => (int) $thietBi["id"],
            "ma_thiet_bi" => $thietBi["ma_thiet_bi"],
            "ten_thiet_bi" => $thietBi["ten_thiet_bi"],
            "so_luong" => $soLuong,
            "don_gia" => $donGia,
            "so_ngay" => $soNgay,
            "thanh_tien" => $thanhTien
        ];
    }

    $stmtKho->close();

    if ($tongTienThue <= 0) {
        throw new Exception(
            "Tổng tiền thuê phải lớn hơn 0."
        );
    }

    // Tiền đặt cọc được ghi nhận riêng.
    if ($tienThanhToan > $tongTienThue) {
        throw new Exception(
            "Tiền thanh toán thuê không được vượt quá "
            . "tổng tiền thuê. Tiền đặt cọc được ghi riêng."
        );
    }


    // -------------------------------------------------
    // 9. TẠO HỢP ĐỒNG
    // -------------------------------------------------

    $maHopDong = "HD"
        . date("YmdHis")
        . random_int(1000, 9999);

    $sqlHopDong = "
        INSERT INTO hop_dong
        (
            ma_hop_dong,
            khach_thue_id,
            nhan_vien_id,
            ngay_bat_dau,
            ngay_ket_thuc,
            tien_thue,
            tien_dat_coc,
            trang_thai,
            ghi_chu
        )

        VALUES (?, ?, ?, ?, ?, ?, ?, 'dang_thue', ?)
    ";

    $stmtHopDong = $conn->prepare($sqlHopDong);

    $stmtHopDong->bind_param(
        "siissdds",
        $maHopDong,
        $khachThueId,
        $nhanVienId,
        $ngayBatDau,
        $ngayKetThuc,
        $tongTienThue,
        $tienDatCoc,
        $ghiChu
    );

    $stmtHopDong->execute();

    $hopDongId = (int) $conn->insert_id;

    $stmtHopDong->close();


    // -------------------------------------------------
    // 10. TẠO CHI TIẾT HỢP ĐỒNG
    // -------------------------------------------------

    $sqlChiTietHopDong = "
        INSERT INTO chi_tiet_hop_dong
        (
            hop_dong_id,
            thiet_bi_id,
            so_luong,
            don_gia,
            so_ngay,
            thanh_tien
        )

        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmtChiTietHopDong = $conn->prepare(
        $sqlChiTietHopDong
    );

    foreach ($cacChiTiet as $item) {

        $thietBiId = $item["thiet_bi_id"];
        $soLuong = $item["so_luong"];
        $donGia = $item["don_gia"];
        $soNgayChiTiet = $item["so_ngay"];
        $thanhTien = $item["thanh_tien"];

        $stmtChiTietHopDong->bind_param(
            "iiidid",
            $hopDongId,
            $thietBiId,
            $soLuong,
            $donGia,
            $soNgayChiTiet,
            $thanhTien
        );

        $stmtChiTietHopDong->execute();
    }

    $stmtChiTietHopDong->close();


    // -------------------------------------------------
    // 11. CẬP NHẬT TỒN KHO
    // -------------------------------------------------

    // Chỉ cập nhật số lượng đang thuê.
    // Không giảm số lượng đã đặt vì đây là đơn thuê trực tiếp.
    $sqlCapNhatKho = "
        UPDATE thiet_bi

        SET so_luong_dang_thue =
            so_luong_dang_thue + ?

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

    foreach ($cacChiTiet as $item) {

        $thietBiId = $item["thiet_bi_id"];
        $soLuong = $item["so_luong"];

        $stmtCapNhatKho->bind_param(
            "iii",
            $soLuong,
            $thietBiId,
            $soLuong
        );

        $stmtCapNhatKho->execute();

        if ($stmtCapNhatKho->affected_rows !== 1) {
            throw new Exception(
                "Không thể cập nhật tồn kho cho thiết bị "
                . $item["ten_thiet_bi"]
                . "."
            );
        }
    }

    $stmtCapNhatKho->close();


    // -------------------------------------------------
    // 12. TẠO HÓA ĐƠN
    // -------------------------------------------------

    if ($tienThanhToan >= $tongTienThue) {
        $trangThaiHoaDon = "da_thanh_toan";
    } elseif ($tienThanhToan > 0) {
        $trangThaiHoaDon = "thanh_toan_mot_phan";
    } else {
        $trangThaiHoaDon = "chua_thanh_toan";
    }

    $maHoaDon = "HDN"
        . date("YmdHis")
        . random_int(1000, 9999);

    $ghiChuHoaDon = "Tạo trực tiếp tại cửa hàng cho hợp đồng "
        . $maHopDong;

    if ($ghiChu !== "") {
        $ghiChuHoaDon .= ". " . $ghiChu;
    }

    $sqlHoaDon = "
        INSERT INTO hoa_don
        (
            ma_hoa_don,
            hop_dong_id,
            nhan_vien_id,
            tong_tien,
            tien_dat_coc,
            tien_boi_thuong,
            thanh_toan,
            trang_thai,
            ghi_chu
        )

        VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)
    ";

    $stmtHoaDon = $conn->prepare($sqlHoaDon);

    $stmtHoaDon->bind_param(
        "siidddss",
        $maHoaDon,
        $hopDongId,
        $nhanVienId,
        $tongTienThue,
        $tienDatCoc,
        $tienThanhToan,
        $trangThaiHoaDon,
        $ghiChuHoaDon
    );

    $stmtHoaDon->execute();

    $hoaDonId = (int) $conn->insert_id;

    $stmtHoaDon->close();


    // -------------------------------------------------
    // 13. TẠO CHI TIẾT HÓA ĐƠN
    // -------------------------------------------------

    $sqlChiTietHoaDon = "
        INSERT INTO chi_tiet_hoa_don
        (
            hoa_don_id,
            thiet_bi_id,
            so_luong,
            don_gia,
            so_ngay,
            thanh_tien
        )

        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmtChiTietHoaDon = $conn->prepare(
        $sqlChiTietHoaDon
    );

    foreach ($cacChiTiet as $item) {

        $thietBiId = $item["thiet_bi_id"];
        $soLuong = $item["so_luong"];
        $donGia = $item["don_gia"];
        $soNgayChiTiet = $item["so_ngay"];
        $thanhTien = $item["thanh_tien"];

        $stmtChiTietHoaDon->bind_param(
            "iiidid",
            $hoaDonId,
            $thietBiId,
            $soLuong,
            $donGia,
            $soNgayChiTiet,
            $thanhTien
        );

        $stmtChiTietHoaDon->execute();
    }

    $stmtChiTietHoaDon->close();


    // -------------------------------------------------
    // 14. GHI NHẬN TIỀN ĐẶT CỌC NẾU ĐÃ THU
    // -------------------------------------------------

    if ($tienDatCoc > 0) {

        $ghiChuCoc = "Đặt cọc cho hợp đồng "
            . $maHopDong;

        $sqlCoc = "
            INSERT INTO dat_coc
            (
                hop_dong_id,
                so_tien,
                phuong_thuc,
                trang_thai,
                ghi_chu
            )

            VALUES (?, ?, ?, 'da_thu', ?)
        ";

        $stmtCoc = $conn->prepare($sqlCoc);

        $stmtCoc->bind_param(
            "idss",
            $hopDongId,
            $tienDatCoc,
            $phuongThucCoc,
            $ghiChuCoc
        );

        $stmtCoc->execute();
        $stmtCoc->close();
    }


    // -------------------------------------------------
    // 15. HOÀN TẤT GIAO DỊCH
    // -------------------------------------------------

    $conn->commit();
    $transactionStarted = false;

    // Lưu thông báo vào session và chuyển hướng GET,
    // tránh tạo hợp đồng trùng nếu người dùng tải lại trang.
    $_SESSION["flash_hop_dong_tai_quay"] = [
        "type" => "success",
        "message" =>
            "Lập hợp đồng và hóa đơn thành công!\n"
            . "Mã hợp đồng: " . $maHopDong . "\n"
            . "Mã hóa đơn: " . $maHoaDon . "\n"
            . "Khách thuê: " . $khach["ho_ten"] . "\n"
            . "Số ngày thuê: " . $soNgay . "\n"
            . "Tiền thuê: "
            . number_format($tongTienThue, 0, ",", ".")
            . " đ\n"
            . "Tiền đặt cọc đã thu: "
            . number_format($tienDatCoc, 0, ",", ".")
            . " đ\n"
            . "Tiền thuê đã thanh toán: "
            . number_format($tienThanhToan, 0, ",", ".")
            . " đ\n"
            . "Kho đã được cập nhật sang đang thuê."
    ];

    // Đổi token để tránh gửi lại biểu mẫu cũ.
    $_SESSION["csrf_hop_dong_tai_quay"] =
        bin2hex(random_bytes(32));

    $conn->close();

    header(
        "Location: tao_hop_dong_tai_quay.php?so_dien_thoai="
        . rawurlencode($soDienThoaiKhach)
    );
    exit;


} catch (mysqli_sql_exception $e) {

    if ($transactionStarted) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Bỏ qua lỗi rollback phụ.
        }
    }

    error_log(
        "Lỗi SQL lập hợp đồng tại quầy: "
        . $e->getMessage()
    );

    $conn->close();

    hienThiLoiHopDongQuay(
        "Không thể lập hợp đồng",
        "Có lỗi cơ sở dữ liệu khi lập hợp đồng. "
        . "Giao dịch đã được hoàn tác nếu chưa hoàn tất. "
        . "Vui lòng gửi lại thông báo lỗi cho người phát triển."
    );


} catch (Throwable $e) {

    if ($transactionStarted) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Bỏ qua lỗi rollback phụ.
        }
    }

    $conn->close();

    hienThiLoiHopDongQuay(
        "Không thể lập hợp đồng",
        $e->getMessage()
    );
}
