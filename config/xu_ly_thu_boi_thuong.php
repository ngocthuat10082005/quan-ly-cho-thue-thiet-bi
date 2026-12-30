<?php

session_start();

require_once "config/database.php";


// ==================================================
// 1. HÀM TRỞ VỀ TRANG QUẢN LÝ BỒI THƯỜNG
// ==================================================

function quayLaiBoiThuong(
    string $loai,
    string $noiDung
): void {

    $_SESSION["thong_bao_boi_thuong"] = $noiDung;
    $_SESSION["loai_thong_bao_boi_thuong"] = $loai;

    header("Location: quan_ly_boi_thuong.php");
    exit;
}


// ==================================================
// 2. KIỂM TRA ĐĂNG NHẬP VÀ QUYỀN
// ==================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$vaiTro = $_SESSION["vai_tro"] ?? "";

if (!in_array($vaiTro, ["admin", "nhanvien"], true)) {
    quayLaiBoiThuong(
        "error",
        "Bạn không có quyền xử lý bồi thường."
    );
}


// ==================================================
// 3. CHỈ CHẤP NHẬN POST
// ==================================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    quayLaiBoiThuong(
        "error",
        "Yêu cầu không hợp lệ."
    );
}


// ==================================================
// 4. KIỂM TRA TOKEN BẢO MẬT
// ==================================================

$token = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_boi_thuong"])
    || !is_string($token)
    || !hash_equals($_SESSION["csrf_boi_thuong"], $token)
) {
    quayLaiBoiThuong(
        "error",
        "Phiên làm việc không hợp lệ. Vui lòng tải lại trang."
    );
}


// ==================================================
// 5. KIỂM TRA ID VÀ PHƯƠNG THỨC THU
// ==================================================

$boiThuongId = filter_var(
    $_POST["boi_thuong_id"] ?? null,
    FILTER_VALIDATE_INT
);

$phuongThuc = $_POST["phuong_thuc_thu"] ?? "";

if (!$boiThuongId || $boiThuongId <= 0) {
    quayLaiBoiThuong(
        "error",
        "Mã khoản bồi thường không hợp lệ."
    );
}

if (!in_array(
    $phuongThuc,
    ["tien_mat", "chuyen_khoan", "khau_tru_coc"],
    true
)) {
    quayLaiBoiThuong(
        "error",
        "Phương thức xử lý bồi thường không hợp lệ."
    );
}


// ==================================================
// 6. BẮT ĐẦU GIAO DỊCH
// ==================================================

$userId = (int) $_SESSION["user_id"];

$tenPhuongThuc = [
    "tien_mat" => "tiền mặt",
    "chuyen_khoan" => "chuyển khoản",
    "khau_tru_coc" => "khấu trừ tiền cọc"
];

try {

    $conn->begin_transaction();


    // ==============================================
    // 7. KHÓA KHOẢN BỒI THƯỜNG ĐANG XỬ LÝ
    // ==============================================

    $sqlBoiThuong = "
        SELECT
            bt.id,
            bt.so_tien,
            bt.trang_thai,
            hd.id AS hop_dong_id,
            dc.id AS dat_coc_id

        FROM boi_thuong bt

        INNER JOIN tra_thiet_bi tt
            ON bt.tra_thiet_bi_id = tt.id

        INNER JOIN hop_dong hd
            ON tt.hop_dong_id = hd.id

        LEFT JOIN dat_coc dc
            ON dc.hop_dong_id = hd.id

        WHERE bt.id = ?

        FOR UPDATE
    ";

    $stmt = $conn->prepare($sqlBoiThuong);

    if (!$stmt) {
        throw new Exception(
            "Không thể kiểm tra khoản bồi thường."
        );
    }

    $stmt->bind_param("i", $boiThuongId);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        $stmt->close();

        throw new Exception(
            "Không tìm thấy khoản bồi thường."
        );
    }

    $boiThuong = $result->fetch_assoc();

    $stmt->close();


    // Chặn xử lý cùng một khoản nhiều lần
    if ($boiThuong["trang_thai"] !== "chua_thu") {
        throw new Exception(
            "Khoản bồi thường này đã được xử lý trước đó."
        );
    }

    $soTien = round((float) $boiThuong["so_tien"], 2);

    if ($soTien <= 0) {
        throw new Exception(
            "Số tiền bồi thường đang bằng 0. "
            . "Vui lòng kiểm tra và cập nhật số tiền trước khi thu."
        );
    }


    // ==============================================
    // 8. TRƯỜNG HỢP KHẤU TRỪ TIỀN CỌC
    // ==============================================

    if ($phuongThuc === "khau_tru_coc") {

        if (empty($boiThuong["dat_coc_id"])) {
            throw new Exception(
                "Hợp đồng này chưa có khoản đặt cọc."
            );
        }

        $datCocId = (int) $boiThuong["dat_coc_id"];


        // Khóa khoản đặt cọc
        $sqlCoc = "
            SELECT
                id,
                so_tien,
                so_tien_da_khau_tru,
                trang_thai

            FROM dat_coc

            WHERE id = ?

            FOR UPDATE
        ";

        $stmtCoc = $conn->prepare($sqlCoc);

        if (!$stmtCoc) {
            throw new Exception(
                "Không thể kiểm tra khoản đặt cọc."
            );
        }

        $stmtCoc->bind_param("i", $datCocId);
        $stmtCoc->execute();

        $resultCoc = $stmtCoc->get_result();

        if ($resultCoc->num_rows !== 1) {
            $stmtCoc->close();

            throw new Exception(
                "Không tìm thấy khoản đặt cọc."
            );
        }

        $coc = $resultCoc->fetch_assoc();

        $stmtCoc->close();


        if ($coc["trang_thai"] === "da_hoan") {
            throw new Exception(
                "Tiền đặt cọc đã được hoàn, "
                . "không thể tiếp tục khấu trừ."
            );
        }

        if (!in_array(
            $coc["trang_thai"],
            ["da_thu", "khau_tru"],
            true
        )) {
            throw new Exception(
                "Trạng thái khoản đặt cọc không hợp lệ."
            );
        }


        $tienCoc = round((float) $coc["so_tien"], 2);

        $daKhauTru = round(
            (float) $coc["so_tien_da_khau_tru"],
            2
        );

        $cocConLai = round(
            $tienCoc - $daKhauTru,
            2
        );


        // Không cho khấu trừ vượt số dư
        if ($cocConLai < $soTien) {
            throw new Exception(
                "Số tiền cọc còn lại chỉ là "
                . number_format($cocConLai, 0, ",", ".")
                . " đồng, không đủ để khấu trừ "
                . number_format($soTien, 0, ",", ".")
                . " đồng."
            );
        }


        // Tăng số tiền đã khấu trừ, đồng thời kiểm tra số dư
        $sqlCapNhatCoc = "
            UPDATE dat_coc

            SET so_tien_da_khau_tru =
                so_tien_da_khau_tru + ?

            WHERE id = ?

              AND trang_thai IN ('da_thu', 'khau_tru')

              AND (
                  so_tien - so_tien_da_khau_tru
              ) >= ?
        ";

        $stmtCapNhatCoc = $conn->prepare($sqlCapNhatCoc);

        if (!$stmtCapNhatCoc) {
            throw new Exception(
                "Không thể chuẩn bị cập nhật tiền cọc."
            );
        }

        $stmtCapNhatCoc->bind_param(
            "did",
            $soTien,
            $datCocId,
            $soTien
        );

        if (!$stmtCapNhatCoc->execute()) {
            $stmtCapNhatCoc->close();

            throw new Exception(
                "Không thể cập nhật số tiền cọc."
            );
        }

        if ($stmtCapNhatCoc->affected_rows !== 1) {
            $stmtCapNhatCoc->close();

            throw new Exception(
                "Số tiền cọc đã thay đổi hoặc không đủ. "
                . "Vui lòng kiểm tra lại."
            );
        }

        $stmtCapNhatCoc->close();


        // Đánh dấu khoản cọc đã có sử dụng để khấu trừ
        $sqlTrangThaiCoc = "
            UPDATE dat_coc
            SET trang_thai = 'khau_tru'
            WHERE id = ?
              AND trang_thai IN ('da_thu', 'khau_tru')
        ";

        $stmtTrangThaiCoc = $conn->prepare($sqlTrangThaiCoc);
        $stmtTrangThaiCoc->bind_param("i", $datCocId);
        $stmtTrangThaiCoc->execute();
        $stmtTrangThaiCoc->close();
    }


    // ==============================================
    // 9. CẬP NHẬT KHOẢN BỒI THƯỜNG
    // ==============================================

    if ($phuongThuc === "khau_tru_coc") {

        $sqlCapNhatBoiThuong = "
            UPDATE boi_thuong

            SET
                trang_thai = 'khau_tru_coc',
                phuong_thuc_thu = 'khau_tru_coc',
                ngay_thu = NOW(),
                nhan_vien_thu = ?

            WHERE id = ?
              AND trang_thai = 'chua_thu'
        ";

        $stmtBoiThuong = $conn->prepare(
            $sqlCapNhatBoiThuong
        );

        $stmtBoiThuong->bind_param(
            "ii",
            $userId,
            $boiThuongId
        );

    } else {

        $sqlCapNhatBoiThuong = "
            UPDATE boi_thuong

            SET
                trang_thai = 'da_thu',
                phuong_thuc_thu = ?,
                ngay_thu = NOW(),
                nhan_vien_thu = ?

            WHERE id = ?
              AND trang_thai = 'chua_thu'
        ";

        $stmtBoiThuong = $conn->prepare(
            $sqlCapNhatBoiThuong
        );

        $stmtBoiThuong->bind_param(
            "sii",
            $phuongThuc,
            $userId,
            $boiThuongId
        );
    }


    if (!$stmtBoiThuong->execute()) {
        $stmtBoiThuong->close();

        throw new Exception(
            "Không thể cập nhật khoản bồi thường."
        );
    }

    if ($stmtBoiThuong->affected_rows !== 1) {
        $stmtBoiThuong->close();

        throw new Exception(
            "Khoản bồi thường đã được xử lý ở một thao tác khác."
        );
    }

    $stmtBoiThuong->close();


    // ==============================================
    // 10. HOÀN TẤT GIAO DỊCH
    // ==============================================

    $conn->commit();

    $conn->close();

    quayLaiBoiThuong(
        "success",
        "Đã ghi nhận xử lý khoản bồi thường "
        . number_format($soTien, 0, ",", ".")
        . " đồng bằng phương thức "
        . $tenPhuongThuc[$phuongThuc]
        . "."
    );


} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $ignored) {
        // Bỏ qua nếu transaction đã kết thúc
    }

    $conn->close();

    quayLaiBoiThuong(
        "error",
        "Không thể xử lý bồi thường: " . $e->getMessage()
    );
}