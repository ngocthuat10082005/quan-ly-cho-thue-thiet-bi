<?php
session_start();

require_once __DIR__ . "/config/database.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function hienThiLoi(string $message): void
{
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Xử lý bồi thường</title></head>';
    echo '<body style="font-family:Arial;padding:25px;">';
    echo '<h2>Không thể xử lý khoản bồi thường</h2>';
    echo '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="quan_ly_boi_thuong.php">Quay lại trang quản lý bồi thường</a></p>';
    echo '</body></html>';
    exit;
}

if (
    !isset($_SESSION["user_id"], $_SESSION["vai_tro"])
    || !in_array($_SESSION["vai_tro"], ["admin", "nhanvien"], true)
) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: quan_ly_boi_thuong.php");
    exit;
}

$sessionToken = $_SESSION["csrf_boi_thuong"] ?? "";
$postToken = $_POST["csrf_token"] ?? "";
if (
    !is_string($sessionToken)
    || !is_string($postToken)
    || $sessionToken === ""
    || !hash_equals($sessionToken, $postToken)
) {
    hienThiLoi("Phiên biểu mẫu không hợp lệ. Hãy quay lại trang quản lý và thử lại.");
}

$boiThuongId = filter_var($_POST["boi_thuong_id"] ?? null, FILTER_VALIDATE_INT);
$phuongThuc = $_POST["phuong_thuc_thu"] ?? "";
$nhanVienId = (int)$_SESSION["user_id"];

if (!$boiThuongId || $boiThuongId <= 0) {
    hienThiLoi("Mã khoản bồi thường không hợp lệ.");
}

// Chuyen khoan phai di qua QR va trang xac nhan rieng, khong duoc ghi thu truc tiep.
if ($phuongThuc === "chuyen_khoan") {
    hienThiLoi("Với chuyển khoản, vui lòng chọn Tạo QR chuyển khoản. Chỉ xác nhận sau khi kiểm tra tiền thực tế vào tài khoản.");
}

$phuongThucHopLe = ["tien_mat", "khau_tru_coc"];
if (!in_array($phuongThuc, $phuongThucHopLe, true)) {
    hienThiLoi("Phương thức xử lý bồi thường không hợp lệ.");
}

try {
    // Bat dau transaction truoc khi dung FOR UPDATE.
    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "SELECT b.id, tt.hop_dong_id, b.so_tien, b.trang_thai
         FROM boi_thuong AS b
         INNER JOIN tra_thiet_bi AS tt ON tt.id = b.tra_thiet_bi_id
         WHERE b.id = ?
         FOR UPDATE"
    );
    $stmt->bind_param("i", $boiThuongId);
    $stmt->execute();
    $boiThuong = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$boiThuong) {
        throw new Exception("Không tìm thấy khoản bồi thường.");
    }
    if ($boiThuong["trang_thai"] !== "chua_thu") {
        throw new Exception("Khoản bồi thường này đã được xử lý trước đó.");
    }

    $soTienBoiThuong = (float)$boiThuong["so_tien"];
    if ($soTienBoiThuong <= 0) {
        throw new Exception("Số tiền bồi thường phải lớn hơn 0.");
    }

    if ($phuongThuc === "khau_tru_coc") {
        $hopDongId = (int)$boiThuong["hop_dong_id"];
        $stmt = $conn->prepare(
            "SELECT id, so_tien, so_tien_da_khau_tru, trang_thai
             FROM dat_coc
             WHERE hop_dong_id = ?
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->bind_param("i", $hopDongId);
        $stmt->execute();
        $coc = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$coc) {
            throw new Exception("Hợp đồng này chưa có khoản tiền cọc để khấu trừ.");
        }
        if (!in_array($coc["trang_thai"], ["da_thu", "khau_tru"], true)) {
            throw new Exception("Tiền cọc chưa được thu hoặc không còn đủ điều kiện khấu trừ.");
        }

        $soTienCoc = (float)$coc["so_tien"];
        $daKhauTru = (float)($coc["so_tien_da_khau_tru"] ?? 0);
        $cocConLai = $soTienCoc - $daKhauTru;
        if ($cocConLai + 0.0001 < $soTienBoiThuong) {
            throw new Exception("Số tiền cọc còn lại không đủ để khấu trừ khoản bồi thường này.");
        }

        $daKhauTruMoi = $daKhauTru + $soTienBoiThuong;
        $cocId = (int)$coc["id"];
        $stmt = $conn->prepare(
            "UPDATE dat_coc
             SET so_tien_da_khau_tru = ?,
                 trang_thai = CASE WHEN ? >= so_tien THEN 'khau_tru' ELSE trang_thai END
             WHERE id = ?"
        );
        $stmt->bind_param("ddi", $daKhauTruMoi, $daKhauTruMoi, $cocId);
        $stmt->execute();
        $stmt->close();
    }

    $stmt = $conn->prepare(
        "UPDATE boi_thuong
         SET trang_thai = 'da_thu', phuong_thuc_thu = ?, ngay_thu = NOW(), nhan_vien_thu = ?
         WHERE id = ? AND trang_thai = 'chua_thu'"
    );
    $stmt->bind_param("sii", $phuongThuc, $nhanVienId, $boiThuongId);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) {
        $stmt->close();
        throw new Exception("Không cập nhật được khoản bồi thường. Vui lòng kiểm tra lại.");
    }
    $stmt->close();

    $conn->commit();
    header("Location: quan_ly_boi_thuong.php");
    exit;

} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $rollbackError) {}
    hienThiLoi("Chi tiết: " . $e->getMessage());
}
?>
