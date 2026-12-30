<?php

session_start();

require_once "config/database.php";

// =====================================================
// 1. KIỂM TRA ĐĂNG NHẬP VÀ QUYỀN
// =====================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$vaiTro = $_SESSION["vai_tro"] ?? "";

if (!in_array($vaiTro, ["admin", "nhanvien"], true)) {
    die("Bạn không có quyền lập hợp đồng.");
}


// =====================================================
// 2. TOKEN BẢO VỆ FORM
// =====================================================

if (empty($_SESSION["csrf_lap_hop_dong"])) {
    $_SESSION["csrf_lap_hop_dong"] = bin2hex(random_bytes(32));
}


// =====================================================
// 3. HÀM HIỂN THỊ THÔNG BÁO
// =====================================================

function hienThiKetQua(
    string $tieuDe,
    string $noiDung,
    bool $thanhCong = false
): void {

    $mau = $thanhCong ? "#198754" : "#b02a37";

    echo '<!DOCTYPE html>';
    echo '<html lang="vi">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . htmlspecialchars($tieuDe) . '</title>';

    echo '<style>
        body {
            margin: 0;
            padding: 35px 15px;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
        }

        .box {
            max-width: 650px;
            margin: auto;
            padding: 30px;
            background: white;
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

    echo '<a class="btn" href="quan_ly_don_dat_thue.php">';
echo 'Quay lại quản lý đơn đặt thuê';
echo '</a>';

    echo '</div></body></html>';

    exit;
}


// =====================================================
// 4. NHẬN ID ĐƠN
// =====================================================

$donId = filter_var(
    $_POST["don_id"] ?? $_GET["don_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$donId || $donId <= 0) {
    hienThiKetQua(
        "Đơn đặt thuê không hợp lệ",
        "Không tìm thấy mã đơn cần xử lý."
    );
}


// =====================================================
// 5. XỬ LÝ LẬP HỢP ĐỒNG VÀ HÓA ĐƠN
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["csrf_lap_hop_dong"],
            $token
        )
    ) {
        hienThiKetQua(
            "Phiên làm việc không hợp lệ",
            "Vui lòng quay lại trang quản lý đơn đặt thuê và thử lại."
        );
    }


    // ---------------------------------------------
    // KIỂM TRA TIỀN ĐẶT CỌC
    // ---------------------------------------------

    $cocNhap = (string) ($_POST["tien_dat_coc"] ?? "0");

    if (!preg_match('/^\d+$/', $cocNhap)) {
        hienThiKetQua(
            "Số tiền đặt cọc không hợp lệ",
            "Vui lòng nhập số nguyên không âm."
        );
    }

    $tienDatCoc = (float) $cocNhap;


    // ---------------------------------------------
    // KIỂM TRA TIỀN KHÁCH THANH TOÁN
    // ---------------------------------------------

    $thanhToanNhap = (string) ($_POST["thanh_toan"] ?? "0");

    if (!preg_match('/^\d+$/', $thanhToanNhap)) {
        hienThiKetQua(
            "Số tiền thanh toán không hợp lệ",
            "Vui lòng nhập số nguyên không âm."
        );
    }

    $tienThanhToan = (float) $thanhToanNhap;


    // ---------------------------------------------
    // KIỂM TRA PHƯƠNG THỨC ĐẶT CỌC
    // ---------------------------------------------

    $phuongThucCoc = $_POST["phuong_thuc_coc"] ?? "tien_mat";

    if (!in_array(
        $phuongThucCoc,
        ["tien_mat", "chuyen_khoan"],
        true
    )) {
        hienThiKetQua(
            "Phương thức đặt cọc không hợp lệ",
            "Vui lòng chọn tiền mặt hoặc chuyển khoản."
        );
    }


    $ghiChuNhan = trim($_POST["ghi_chu_nhan"] ?? "");

    if (strlen($ghiChuNhan) > 1000) {
        hienThiKetQua(
            "Ghi chú quá dài",
            "Ghi chú không được vượt quá 1000 ký tự."
        );
    }


    $conn->begin_transaction();

    try {

        // =============================================
        // A. KHÓA ĐƠN VÀ KIỂM TRA TRẠNG THÁI
        // =============================================

        $sqlDon = "
            SELECT
                id,
                ma_dat_thue,
                khach_thue_id,
                ngay_nhan_du_kien,
                ngay_tra_du_kien,
                phuong_thuc_nhan,
                phi_giao_hang,
                trang_thai,
                hop_dong_id,
                trang_thai_giao_hang,
                ghi_chu

            FROM dat_thue

            WHERE id = ?

            FOR UPDATE
        ";

        $stmtDon = $conn->prepare($sqlDon);

        if (!$stmtDon) {
            throw new Exception(
                "Không thể chuẩn bị kiểm tra đơn đặt thuê."
            );
        }

        $stmtDon->bind_param("i", $donId);
        $stmtDon->execute();

        $resultDon = $stmtDon->get_result();

        if ($resultDon->num_rows !== 1) {
            $stmtDon->close();

            throw new Exception(
                "Đơn đặt thuê không tồn tại."
            );
        }

        $don = $resultDon->fetch_assoc();

        $stmtDon->close();


        if ($don["trang_thai"] !== "da_xac_nhan") {
            throw new Exception(
                "Chỉ đơn đã xác nhận mới được lập hợp đồng."
            );
        }

        if ($don["hop_dong_id"] !== null) {
            throw new Exception(
                "Đơn này đã được liên kết với hợp đồng."
            );
        }

        // Đơn nhận tại cửa hàng được tiếp tục theo quy trình hiện tại.
// Đơn giao tận nhà chỉ được lập hợp đồng sau khi đã giao thành công.
if ($don["phuong_thuc_nhan"] === "giao_tan_nha") {

    if (
        ($don["trang_thai_giao_hang"] ?? "") !== "da_giao"
    ) {
        throw new Exception(
            "Đơn giao tận nhà chỉ được lập hợp đồng "
            . "sau khi khách xác nhận đã nhận hàng."
        );
    }

} elseif ($don["phuong_thuc_nhan"] !== "tai_cua_hang") {

    throw new Exception(
        "Hình thức nhận hàng không hợp lệ."
    );

}

        // =============================================
        // B. LẤY CHI TIẾT ĐƠN
        // =============================================

        $sqlChiTiet = "
            SELECT
                dat_thue_id,
                thiet_bi_id,
                so_luong,
                don_gia_thue,
                so_ngay,
                thanh_tien

            FROM chi_tiet_dat_thue

            WHERE dat_thue_id = ?

            ORDER BY thiet_bi_id

            FOR UPDATE
        ";

        $stmtChiTiet = $conn->prepare($sqlChiTiet);

        if (!$stmtChiTiet) {
            throw new Exception(
                "Không thể chuẩn bị chi tiết đơn đặt thuê."
            );
        }

        $stmtChiTiet->bind_param("i", $donId);
        $stmtChiTiet->execute();

        $resultChiTiet = $stmtChiTiet->get_result();

        $cacChiTiet = [];

        $tongTienThue = 0;

        while ($item = $resultChiTiet->fetch_assoc()) {

            $item["thiet_bi_id"] = (int) $item["thiet_bi_id"];
            $item["so_luong"] = (int) $item["so_luong"];
            $item["so_ngay"] = (int) $item["so_ngay"];
            $item["don_gia_thue"] = (float) $item["don_gia_thue"];
            $item["thanh_tien"] = (float) $item["thanh_tien"];

            if (
                $item["so_luong"] <= 0 ||
                $item["so_ngay"] <= 0
            ) {
                throw new Exception(
                    "Chi tiết đơn có số lượng hoặc số ngày không hợp lệ."
                );
            }

            $tongTienThue += $item["thanh_tien"];

            $cacChiTiet[] = $item;
        }

        $stmtChiTiet->close();

        if (count($cacChiTiet) === 0) {
            throw new Exception(
                "Đơn đặt thuê chưa có thiết bị."
            );
        }
// =============================================
// TÍNH PHÍ GIAO HÀNG VÀ TỔNG TIỀN HÓA ĐƠN
// =============================================

$phiGiaoHang = (float) ($don["phi_giao_hang"] ?? 0);

if ($phiGiaoHang < 0) {
    throw new Exception(
        "Phí giao hàng không hợp lệ."
    );
}

$tongTienHoaDon = $tongTienThue + $phiGiaoHang;

       // Không cho thanh toán vượt tổng tiền hóa đơn.
if ($tienThanhToan > $tongTienHoaDon) {
    throw new Exception(
        "Tổng số tiền khách thanh toán không được vượt quá "
        . "tổng tiền hóa đơn, bao gồm tiền thuê và phí giao hàng. "
        . "Tiền đặt cọc được ghi riêng."
    );
}


        // =============================================
        // C. KIỂM TRA VÀ KHÓA TỒN KHO
        // =============================================

        foreach ($cacChiTiet as $item) {

            $sqlKiemTraKho = "
                SELECT
                    id,
                    ten_thiet_bi,
                    so_luong_da_dat,
                    so_luong_dang_thue,
                    tinh_trang

                FROM thiet_bi

                WHERE id = ?

                FOR UPDATE
            ";

            $stmtKho = $conn->prepare($sqlKiemTraKho);

            if (!$stmtKho) {
                throw new Exception(
                    "Không thể kiểm tra thiết bị trong kho."
                );
            }

            $stmtKho->bind_param(
                "i",
                $item["thiet_bi_id"]
            );

            $stmtKho->execute();

            $resultKho = $stmtKho->get_result();

            if ($resultKho->num_rows !== 1) {
                $stmtKho->close();

                throw new Exception(
                    "Một thiết bị trong đơn không còn tồn tại."
                );
            }

            $thietBi = $resultKho->fetch_assoc();

            $stmtKho->close();


            if ((int) $thietBi["so_luong_da_dat"] < $item["so_luong"]) {
                throw new Exception(
                    "Số lượng đã đặt của thiết bị "
                    . $thietBi["ten_thiet_bi"]
                    . " không đủ để tiếp nhận đơn."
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
                    . " đang hỏng hoặc bảo trì, "
                    . "không thể giao cho khách."
                );
            }
        }


        // =============================================
        // D. TẠO HỢP ĐỒNG
        // =============================================

        $maHopDong = "HD"
            . date("YmdHis")
            . random_int(1000, 9999);

        $khachThueId = (int) $don["khach_thue_id"];

        $nhanVienId = (int) $_SESSION["user_id"];

        $ngayBatDau = $don["ngay_nhan_du_kien"];

        $ngayKetThuc = $don["ngay_tra_du_kien"];

        $ghiChuHopDong = trim($don["ghi_chu"] ?? "");

        if ($ghiChuNhan !== "") {

            if ($ghiChuHopDong !== "") {
                $ghiChuHopDong .= "\n";
            }

            $ghiChuHopDong .= "Ghi chú khi tiếp nhận: " . $ghiChuNhan;
        }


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

            VALUES
            (
                ?, ?, ?, ?, ?, ?, ?, 'dang_thue', ?
            )
        ";

        $stmtHopDong = $conn->prepare($sqlHopDong);

        if (!$stmtHopDong) {
            throw new Exception(
                "Không thể chuẩn bị tạo hợp đồng."
            );
        }

        $stmtHopDong->bind_param(
            "siissdds",
            $maHopDong,
            $khachThueId,
            $nhanVienId,
            $ngayBatDau,
            $ngayKetThuc,
            $tongTienThue,
            $tienDatCoc,
            $ghiChuHopDong
        );

        if (!$stmtHopDong->execute()) {
            throw new Exception(
                "Không thể tạo hợp đồng: "
                . $stmtHopDong->error
            );
        }

        $hopDongId = (int) $conn->insert_id;

        $stmtHopDong->close();


        // =============================================
        // E. TẠO CHI TIẾT HỢP ĐỒNG
        // =============================================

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

        if (!$stmtChiTietHopDong) {
            throw new Exception(
                "Không thể chuẩn bị chi tiết hợp đồng."
            );
        }

        foreach ($cacChiTiet as $item) {

            $thietBiId = $item["thiet_bi_id"];
            $soLuong = $item["so_luong"];
            $donGia = $item["don_gia_thue"];
            $soNgay = $item["so_ngay"];
            $thanhTien = $item["thanh_tien"];

            $stmtChiTietHopDong->bind_param(
                "iiidid",
                $hopDongId,
                $thietBiId,
                $soLuong,
                $donGia,
                $soNgay,
                $thanhTien
            );

            if (!$stmtChiTietHopDong->execute()) {
                throw new Exception(
                    "Không thể lưu chi tiết hợp đồng."
                );
            }
        }

        $stmtChiTietHopDong->close();


        // =============================================
        // F. TẠO HÓA ĐƠN
        // =============================================

        $maHoaDon = "HDN"
            . date("YmdHis")
            . random_int(1000, 9999);


       if (
    $tongTienHoaDon <= 0 ||
    $tienThanhToan >= $tongTienHoaDon
) {
    $trangThaiHoaDon = "da_thanh_toan";

} elseif ($tienThanhToan > 0) {

    $trangThaiHoaDon = "thanh_toan_mot_phan";

} else {

    $trangThaiHoaDon = "chua_thanh_toan";
}

        $ghiChuHoaDon = "Tạo từ đơn đặt thuê "
            . $don["ma_dat_thue"];

        if ($ghiChuNhan !== "") {
            $ghiChuHoaDon .= ". " . $ghiChuNhan;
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

        if (!$stmtHoaDon) {
            throw new Exception(
                "Không thể chuẩn bị tạo hóa đơn."
            );
        }

        $stmtHoaDon->bind_param(
            "siidddss",
            $maHoaDon,
            $hopDongId,
            $nhanVienId,
            $tongTienHoaDon,
            $tienDatCoc,
            $tienThanhToan,
            $trangThaiHoaDon,
            $ghiChuHoaDon
        );

        if (!$stmtHoaDon->execute()) {
            throw new Exception(
                "Không thể tạo hóa đơn: "
                . $stmtHoaDon->error
            );
        }

        $hoaDonId = (int) $conn->insert_id;

        $stmtHoaDon->close();


        // =============================================
        // G. TẠO CHI TIẾT HÓA ĐƠN
        // =============================================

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

        if (!$stmtChiTietHoaDon) {
            throw new Exception(
                "Không thể chuẩn bị chi tiết hóa đơn."
            );
        }

        foreach ($cacChiTiet as $item) {

            $thietBiId = $item["thiet_bi_id"];
            $soLuong = $item["so_luong"];
            $donGia = $item["don_gia_thue"];
            $soNgay = $item["so_ngay"];
            $thanhTien = $item["thanh_tien"];

            $stmtChiTietHoaDon->bind_param(
                "iiidid",
                $hoaDonId,
                $thietBiId,
                $soLuong,
                $donGia,
                $soNgay,
                $thanhTien
            );

            if (!$stmtChiTietHoaDon->execute()) {
                throw new Exception(
                    "Không thể lưu chi tiết hóa đơn."
                );
            }
        }

        $stmtChiTietHoaDon->close();


        // =============================================
        // H. GHI NHẬN TIỀN ĐẶT CỌC NẾU ĐÃ THU
        // =============================================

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

            if (!$stmtCoc) {
                throw new Exception(
                    "Không thể chuẩn bị ghi nhận tiền cọc."
                );
            }

            $stmtCoc->bind_param(
                "idss",
                $hopDongId,
                $tienDatCoc,
                $phuongThucCoc,
                $ghiChuCoc
            );

            if (!$stmtCoc->execute()) {
                throw new Exception(
                    "Không thể ghi nhận tiền đặt cọc."
                );
            }

            $stmtCoc->close();
        }


        // =============================================
        // I. CHUYỂN SỐ LƯỢNG TỪ ĐÃ ĐẶT SANG ĐANG THUÊ
        // =============================================

        $sqlCapNhatKho = "
            UPDATE thiet_bi

            SET
                so_luong_da_dat = so_luong_da_dat - ?,
                so_luong_dang_thue = so_luong_dang_thue + ?

            WHERE id = ?
              AND so_luong_da_dat >= ?
        ";

        $stmtCapNhatKho = $conn->prepare($sqlCapNhatKho);

        if (!$stmtCapNhatKho) {
            throw new Exception(
                "Không thể chuẩn bị cập nhật số lượng kho."
            );
        }

        foreach ($cacChiTiet as $item) {

            $thietBiId = $item["thiet_bi_id"];
            $soLuong = $item["so_luong"];

            $stmtCapNhatKho->bind_param(
                "iiii",
                $soLuong,
                $soLuong,
                $thietBiId,
                $soLuong
            );

            if (!$stmtCapNhatKho->execute()) {
                throw new Exception(
                    "Không thể cập nhật số lượng thiết bị."
                );
            }

            if ($stmtCapNhatKho->affected_rows !== 1) {
                throw new Exception(
                    "Số lượng đã đặt không còn đủ. "
                    . "Giao dịch đã bị hủy để bảo vệ dữ liệu kho."
                );
            }
        }

        $stmtCapNhatKho->close();


        // =============================================
        // J. LIÊN KẾT ĐƠN ĐẶT THUÊ VỚI HỢP ĐỒNG
        // =============================================

        $sqlCapNhatDon = "
            UPDATE dat_thue

            SET
                trang_thai = 'da_chuyen_hop_dong',
                hop_dong_id = ?

            WHERE id = ?
              AND trang_thai = 'da_xac_nhan'
              AND hop_dong_id IS NULL
        ";

        $stmtCapNhatDon = $conn->prepare($sqlCapNhatDon);

        if (!$stmtCapNhatDon) {
            throw new Exception(
                "Không thể chuẩn bị cập nhật đơn đặt thuê."
            );
        }

        $stmtCapNhatDon->bind_param(
            "ii",
            $hopDongId,
            $donId
        );

        if (!$stmtCapNhatDon->execute()) {
            throw new Exception(
                "Không thể liên kết đơn với hợp đồng."
            );
        }

        if ($stmtCapNhatDon->affected_rows !== 1) {
            throw new Exception(
                "Đơn đã được xử lý ở một thao tác khác."
            );
        }

        $stmtCapNhatDon->close();


        // =============================================
        // K. HOÀN TẤT TOÀN BỘ GIAO DỊCH
        // =============================================

        $conn->commit();

        $conn->close();

        $_SESSION["csrf_lap_hop_dong"] = bin2hex(
            random_bytes(32)
        );


hienThiKetQua(
    "Lập hợp đồng và hóa đơn thành công!",
    "Mã hợp đồng: " . $maHopDong
    . "\nMã hóa đơn: " . $maHoaDon
    . "\nTiền thuê thiết bị: "
    . number_format($tongTienThue, 0, ",", ".")
    . " đ"
    . "\nPhí giao hàng: "
    . number_format($phiGiaoHang, 0, ",", ".")
    . " đ"
    . "\nTổng tiền hóa đơn: "
    . number_format($tongTienHoaDon, 0, ",", ".")
    . " đ"
    . "\nTiền đặt cọc đã thu: "
    . number_format($tienDatCoc, 0, ",", ".")
    . " đ"
    . "\nTổng tiền khách đã thanh toán: "
    . number_format($tienThanhToan, 0, ",", ".")
    . " đ"
    . "\nSố lượng kho đã được chuyển từ đã đặt sang đang thuê.",
    true
);


    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Bỏ qua nếu transaction đã kết thúc
        }

        $conn->close();

        hienThiKetQua(
            "Không thể lập hợp đồng",
            $e->getMessage()
        );
    }
}


// =====================================================
// 6. LẤY ĐƠN ĐỂ HIỂN THỊ FORM
// =====================================================

$sqlDon = "
    SELECT
        dt.id,
        dt.ma_dat_thue,
        dt.khach_thue_id,
        dt.ngay_dat,
        dt.ngay_nhan_du_kien,
        dt.ngay_tra_du_kien,
        dt.phuong_thuc_nhan,
        dt.phi_giao_hang,
        dt.trang_thai,
        dt.hop_dong_id,
        dt.ghi_chu,
dt.trang_thai_giao_hang,
        kt.so_dien_thoai,
        kt.cmnd_cccd,
        kt.dia_chi,

        u.ho_ten

    FROM dat_thue dt

    INNER JOIN khach_thue kt
        ON dt.khach_thue_id = kt.id

    INNER JOIN users u
        ON kt.user_id = u.id

   WHERE dt.id = ?
  AND dt.trang_thai = 'da_xac_nhan'
  AND (
      dt.phuong_thuc_nhan = 'tai_cua_hang'
      OR (
          dt.phuong_thuc_nhan = 'giao_tan_nha'
          AND dt.trang_thai_giao_hang = 'da_giao'
      )
  )
  AND dt.hop_dong_id IS NULL

    LIMIT 1
";

$stmtDon = $conn->prepare($sqlDon);

if (!$stmtDon) {
    die("Không thể tải thông tin đơn: " . $conn->error);
}

$stmtDon->bind_param("i", $donId);
$stmtDon->execute();

$resultDon = $stmtDon->get_result();

if ($resultDon->num_rows !== 1) {

    $stmtDon->close();
    $conn->close();

    hienThiKetQua(
        "Đơn không thể tiếp nhận",
        "Đơn không tồn tại, chưa được xác nhận, "
. "chưa đủ điều kiện nhận hàng hoặc đã được chuyển thành hợp đồng."
    );
}

$don = $resultDon->fetch_assoc();

$stmtDon->close();


// =====================================================
// 7. LẤY CHI TIẾT THIẾT BỊ
// =====================================================

$sqlChiTiet = "
    SELECT
        ct.thiet_bi_id,
        ct.so_luong,
        ct.don_gia_thue,
        ct.so_ngay,
        ct.thanh_tien,

        tb.ma_thiet_bi,
        tb.ten_thiet_bi

    FROM chi_tiet_dat_thue ct

    INNER JOIN thiet_bi tb
        ON ct.thiet_bi_id = tb.id

    WHERE ct.dat_thue_id = ?

    ORDER BY ct.id ASC
";

$stmtChiTiet = $conn->prepare($sqlChiTiet);

if (!$stmtChiTiet) {
    die("Không thể tải chi tiết thiết bị: " . $conn->error);
}

$stmtChiTiet->bind_param("i", $donId);
$stmtChiTiet->execute();

$resultChiTiet = $stmtChiTiet->get_result();

$cacChiTiet = [];
$tongTienThue = 0;

while ($item = $resultChiTiet->fetch_assoc()) {

    $cacChiTiet[] = $item;

    $tongTienThue += (float) $item["thanh_tien"];
}
// Tính phí giao hàng và tổng tiền hiển thị trên biểu mẫu.
$phiGiaoHang = (float) ($don["phi_giao_hang"] ?? 0);

$tongTienHoaDon = $tongTienThue + $phiGiaoHang;


$stmtChiTiet->close();
$conn->close();

if (count($cacChiTiet) === 0) {
    hienThiKetQua(
        "Đơn chưa có thiết bị",
        "Đơn này chưa có chi tiết thiết bị để lập hợp đồng."
    );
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

    <title>Lập hợp đồng và hóa đơn</title>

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
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,.08);
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 25px;
        }

        .info-item {
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 11px;
            text-align: left;
        }

        th {
            background: #f0f0f0;
        }

        .money {
            white-space: nowrap;
        }

        .total {
            font-size: 22px;
            color: #087b49;
            font-weight: bold;
            text-align: right;
            margin-top: 18px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group textarea {
            min-height: 90px;
            resize: vertical;
        }

        .note {
            background: #e8f5ee;
            color: #14532d;
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border: none;
            background: #087b49;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-back {
            background: #666;
        }

        @media (max-width: 700px) {

            .info-grid {
                grid-template-columns: 1fr;
            }

            .table-wrapper {
                overflow-x: auto;
            }

            table {
                min-width: 650px;
            }

        }

    </style>

</head>

<body>

<div class="header">

    <h1>Lập hợp đồng và hóa đơn</h1>

    <div>
        Nhân viên xử lý:
        <strong>
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </strong>
    </div>

</div>


<div class="container">


    <!-- THÔNG TIN ĐƠN -->

    <div class="box">

        <h2>Thông tin đơn đặt thuê</h2>

        <div class="info-grid">

            <div class="info-item">

                <strong>Mã đơn:</strong>

                <?php echo htmlspecialchars($don["ma_dat_thue"]); ?>

                <br>

                <strong>Khách thuê:</strong>

                <?php echo htmlspecialchars($don["ho_ten"]); ?>

                <br>

                <strong>Số điện thoại:</strong>

                <?php echo htmlspecialchars($don["so_dien_thoai"]); ?>

            </div>


            <div class="info-item">

                <strong>Ngày nhận:</strong>

                <?php
                echo date(
                    "d/m/Y",
                    strtotime($don["ngay_nhan_du_kien"])
                );
                ?>

                <br>

                <strong>Ngày trả:</strong>

                <?php
                echo date(
                    "d/m/Y",
                    strtotime($don["ngay_tra_du_kien"])
                );
                ?>

                <br>

                <strong>Trạng thái:</strong>
                Đã xác nhận

            </div>

        </div>

    </div>


    <!-- CHI TIẾT THIẾT BỊ -->

    <div class="box">

        <h2>Thiết bị khách nhận</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Mã thiết bị</th>
                        <th>Tên thiết bị</th>
                        <th>Số lượng</th>
                        <th>Đơn giá/ngày</th>
                        <th>Số ngày</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($cacChiTiet as $item): ?>

                        <tr>

                            <td>
                                <?php
                                echo htmlspecialchars($item["ma_thiet_bi"]);
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars($item["ten_thiet_bi"]);
                                ?>
                            </td>

                            <td>
                                <?php echo (int) $item["so_luong"]; ?>
                            </td>

                            <td class="money">
                                <?php
                                echo number_format(
                                    (float) $item["don_gia_thue"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?>
                                đ
                            </td>

                            <td>
                                <?php echo (int) $item["so_ngay"]; ?>
                            </td>

                            <td class="money">
                                <?php
                                echo number_format(
                                    (float) $item["thanh_tien"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?>
                                đ
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="total">

            Tổng tiền thuê:
            <?php
            echo number_format(
                $tongTienThue,
                0,
                ",",
                "."
            );
            ?>
            đ

        </div>

    </div>


    <!-- FORM TIỀN CỌC VÀ THANH TOÁN -->

    <div class="box">

        <h2>Thông tin đặt cọc và thanh toán</h2>

        <div class="note">

            Chỉ nhập số tiền thực tế đã nhận từ khách.

            <br><br>

            <strong>Tiền đặt cọc</strong> được ghi nhận riêng với
            <strong>tiền thanh toán thuê</strong>.

            <br>

            Nếu khách chưa đặt cọc hoặc chưa thanh toán,
            nhập <strong>0</strong> tương ứng.

        </div>


        <form method="POST">

            <input
                type="hidden"
                name="don_id"
                value="<?php echo (int) $don["id"]; ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php
                echo htmlspecialchars(
                    $_SESSION["csrf_lap_hop_dong"]
                );
                ?>"
            >


            <div class="form-group">

                <label for="tien_dat_coc">
                    Tiền đặt cọc đã thu (VNĐ)
                </label>

                <input
                    type="number"
                    id="tien_dat_coc"
                    name="tien_dat_coc"
                    min="0"
                    step="1000"
                    value="0"
                    required
                >

            </div>


            <div class="form-group">

                <label for="phuong_thuc_coc">
                    Phương thức nhận tiền cọc
                </label>

                <select
                    id="phuong_thuc_coc"
                    name="phuong_thuc_coc"
                    required
                >

                    <option value="tien_mat">
                        Tiền mặt
                    </option>

                    <option value="chuyen_khoan">
                        Chuyển khoản
                    </option>

                </select>

            </div>


            <div class="form-group">

<div class="box">
    <h3>Tổng kết chi phí</h3>

    <p>
        Tiền thuê thiết bị:
        <strong>
            <?php
            echo number_format(
                (float) $tongTienThue,
                0,
                ",",
                "."
            );
            ?> đ
        </strong>
    </p>

    <p>
        Phí giao hàng:
        <strong>
            <?php
            echo number_format(
                (float) ($don["phi_giao_hang"] ?? 0),
                0,
                ",",
                "."
            );
            ?> đ
        </strong>
    </p>

    <p>
        Tổng tiền hóa đơn:
        <strong>
            <?php
            echo number_format(
                (float) $tongTienHoaDon,
                0,
                ",",
                "."
            );
            ?> đ
        </strong>
    </p>

    <p class="muted">
        Tiền đặt cọc được ghi nhận riêng và không cộng vào tổng tiền hóa đơn.
    </p>
</div>

                <label for="thanh_toan">
    Tổng tiền khách đã thanh toán (VNĐ)
</label>

                <input
                    type="number"
                    id="thanh_toan"
                    name="thanh_toan"
                    min="0"
                  max="<?php echo (int) $tongTienHoaDon; ?>"
                    step="1000"
                    value="0"
                    required
                >

                <small>
    Số tiền này được tính vào tổng hóa đơn gồm tiền thuê
    và phí giao hàng. Không nhập tiền đặt cọc vào ô này.
    Số tiền thanh toán không được vượt quá tổng hóa đơn.
</small>

            </div>


            <div class="form-group">

                <label for="ghi_chu_nhan">
                    Ghi chú khi tiếp nhận
                </label>

                <textarea
                    id="ghi_chu_nhan"
                    name="ghi_chu_nhan"
                    maxlength="1000"
                    placeholder="Ví dụ: Khách nhận đủ thiết bị..."
                ></textarea>

            </div>


            <button
                type="submit"
                class="btn"
                onclick="
                    return confirm(
                        'Bạn hãy kiểm tra thông tin trước khi lập hợp đồng và hóa đơn. '
                        + 'Sau khi thành công, số lượng kho sẽ được chuyển sang đang thuê. '
                        + 'Bạn có chắc muốn tiếp tục?'
                    );
                "
            >
                Lập hợp đồng và hóa đơn
            </button>


           <a
    href="quan_ly_don_dat_thue.php"
    class="btn btn-back"
>
    Quay lại quản lý đơn
</a>

        </form>

    </div>

</div>

</body>
</html>