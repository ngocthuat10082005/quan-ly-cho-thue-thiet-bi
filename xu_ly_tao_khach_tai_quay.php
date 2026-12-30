
<?php
session_start();

require_once __DIR__ . "/config/database.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// =====================================================
// 1. KIỂM TRA QUYỀN TRUY CẬP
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
    header("Location: tao_khach_tai_quay.php");
    exit;
}

function hTaoKhachXuLy($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function hienThiKetQuaTaoKhach(
    string $tieuDe,
    string $noiDung,
    bool $thanhCong,
    string $soDienThoai = "",
    string $tenDangNhap = ""
): void {
    $loaiThongBao = $thanhCong ? "success" : "error";

    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0"
        >
        <title><?php echo hTaoKhachXuLy($tieuDe); ?></title>

        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f3f6fb;
                color: #243047;
                padding: 24px;
            }

            .container {
                max-width: 750px;
                margin: 30px auto;
                background: white;
                padding: 25px;
                border-radius: 10px;
                box-shadow: 0 3px 12px rgba(15, 23, 42, 0.06);
            }

            .success, .error {
                padding: 14px;
                border-radius: 7px;
                line-height: 1.6;
            }

            .success {
                background: #dcfce7;
                color: #166534;
            }

            .error {
                background: #fee2e2;
                color: #991b1b;
            }

            .btn {
                display: inline-block;
                padding: 11px 15px;
                border-radius: 6px;
                background: #2563eb;
                color: white;
                text-decoration: none;
                margin: 8px 8px 0 0;
            }

            .btn-secondary {
                background: #64748b;
            }

            .info {
                margin-top: 18px;
                padding: 15px;
                background: #f8fafc;
                border-radius: 7px;
                line-height: 1.8;
            }
        </style>
    </head>

    <body>
    <div class="container">

        <h1><?php echo hTaoKhachXuLy($tieuDe); ?></h1>

        <div class="<?php echo $loaiThongBao; ?>">
            <?php echo hTaoKhachXuLy($noiDung); ?>
        </div>

        <?php if ($thanhCong): ?>

            <div class="info">
                <strong>Tên đăng nhập:</strong>
                <?php echo hTaoKhachXuLy($tenDangNhap); ?>

                <br>

                <strong>Số điện thoại:</strong>
                <?php echo hTaoKhachXuLy($soDienThoai); ?>

                <p>
                    Tài khoản đã được tạo với vai trò khách thuê.
                    Hãy cung cấp thông tin đăng nhập ban đầu
                    một cách riêng tư cho đúng khách hàng.
                </p>
            </div>

            <a
                class="btn"
                href="tim_khach_thue.php?so_dien_thoai=<?php
                    echo rawurlencode($soDienThoai);
                ?>"
            >
                Xem hồ sơ khách vừa tạo
            </a>

        <?php endif; ?>

        <br>

        <a
            class="btn btn-secondary"
            href="tao_khach_tai_quay.php"
        >
            Quay lại tạo khách
        </a>

        <a
            class="btn btn-secondary"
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
// 2. KIỂM TRA CSRF
// =====================================================

$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token)
    || empty($_SESSION["csrf_tao_khach_tai_quay"])
    || !hash_equals(
        $_SESSION["csrf_tao_khach_tai_quay"],
        $token
    )
) {
    hienThiKetQuaTaoKhach(
        "Không thể tạo khách",
        "Phiên làm việc không hợp lệ. "
        . "Vui lòng mở lại biểu mẫu và thử lại.",
        false
    );
}


// =====================================================
// 3. LẤY VÀ KIỂM TRA DỮ LIỆU
// =====================================================

$hoTen = trim((string) ($_POST["ho_ten"] ?? ""));
$soDienThoai = trim((string) ($_POST["so_dien_thoai"] ?? ""));
$cccd = trim((string) ($_POST["cmnd_cccd"] ?? ""));
$diaChiNhap = trim((string) ($_POST["dia_chi"] ?? ""));
$emailNhap = trim((string) ($_POST["email"] ?? ""));
$tenDangNhap = trim((string) ($_POST["ten_dang_nhap"] ?? ""));
$matKhau = (string) ($_POST["mat_khau"] ?? "");
$xacNhanMatKhau = (string) (
    $_POST["xac_nhan_mat_khau"] ?? ""
);

if ($hoTen === "" || mb_strlen($hoTen, "UTF-8") > 100) {
    hienThiKetQuaTaoKhach(
        "Thông tin chưa hợp lệ",
        "Họ tên không được để trống và không vượt quá 100 ký tự.",
        false
    );
}

if (
    !preg_match('/^[0-9+().\s-]{7,20}$/', $soDienThoai)
    || preg_match_all('/[0-9]/', $soDienThoai) < 7
    || preg_match_all('/[0-9]/', $soDienThoai) > 15
) {
    hienThiKetQuaTaoKhach(
        "Số điện thoại chưa hợp lệ",
        "Vui lòng kiểm tra lại số điện thoại.",
        false
    );
}

if (!preg_match('/^[0-9]{9,12}$/', $cccd)) {
    hienThiKetQuaTaoKhach(
        "CCCD/CMND chưa hợp lệ",
        "Vui lòng nhập CMND 9 chữ số hoặc CCCD 12 chữ số.",
        false
    );
}

if (mb_strlen($tenDangNhap, "UTF-8") < 3
    || mb_strlen($tenDangNhap, "UTF-8") > 50
    || !preg_match('/^[a-zA-Z0-9_.-]+$/', $tenDangNhap)
) {
    hienThiKetQuaTaoKhach(
        "Tên đăng nhập chưa hợp lệ",
        "Tên đăng nhập cần từ 3 đến 50 ký tự, "
        . "chỉ gồm chữ cái không dấu, số, dấu chấm, "
        . "gạch dưới hoặc gạch ngang.",
        false
    );
}

if (strlen($matKhau) < 8 || strlen($matKhau) > 72) {
    hienThiKetQuaTaoKhach(
        "Mật khẩu chưa hợp lệ",
        "Mật khẩu phải có từ 8 đến 72 byte ký tự.",
        false
    );
}

if (!hash_equals($matKhau, $xacNhanMatKhau)) {
    hienThiKetQuaTaoKhach(
        "Mật khẩu không khớp",
        "Mật khẩu và xác nhận mật khẩu không giống nhau.",
        false
    );
}

$email = null;

if ($emailNhap !== "") {
    if (
        mb_strlen($emailNhap, "UTF-8") > 100
        || !filter_var($emailNhap, FILTER_VALIDATE_EMAIL)
    ) {
        hienThiKetQuaTaoKhach(
            "Email chưa hợp lệ",
            "Vui lòng kiểm tra địa chỉ email.",
            false
        );
    }

    $email = $emailNhap;
}

$diaChi = $diaChiNhap === "" ? null : $diaChiNhap;

if (mb_strlen($diaChiNhap, "UTF-8") > 255) {
    hienThiKetQuaTaoKhach(
        "Địa chỉ quá dài",
        "Địa chỉ không được vượt quá 255 ký tự.",
        false
    );
}


// =====================================================
// 4. KIỂM TRA TRÙNG VÀ TẠO TÀI KHOẢN + HỒ SƠ
// =====================================================

$daBatDauGiaoDich = false;

try {

    $conn->begin_transaction();
    $daBatDauGiaoDich = true;

    // Kiểm tra tên đăng nhập có bị trùng.
    $stmt = $conn->prepare(
        "SELECT id
         FROM users
         WHERE ten_dang_nhap = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $tenDangNhap);
    $stmt->execute();

    $daTrungTenDangNhap =
        $stmt->get_result()->num_rows > 0;

    $stmt->close();

    if ($daTrungTenDangNhap) {
        throw new Exception(
            "Tên đăng nhập đã tồn tại. "
            . "Vui lòng chọn tên khác."
        );
    }

    // Kiểm tra số điện thoại và CCCD đã có trong hồ sơ chưa.
    $stmt = $conn->prepare(
        "SELECT so_dien_thoai, cmnd_cccd
         FROM khach_thue
         WHERE so_dien_thoai = ?
            OR cmnd_cccd = ?
         LIMIT 1"
    );

    $stmt->bind_param(
        "ss",
        $soDienThoai,
        $cccd
    );

    $stmt->execute();

    $khachTrung = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($khachTrung) {
        if ($khachTrung["so_dien_thoai"] === $soDienThoai) {
            throw new Exception(
                "Số điện thoại đã có trong hồ sơ khách thuê. "
                . "Hãy tìm khách bằng số điện thoại thay vì tạo trùng."
            );
        }

        if ($khachTrung["cmnd_cccd"] === $cccd) {
            throw new Exception(
                "CMND/CCCD đã được sử dụng trong một hồ sơ khách thuê."
            );
        }
    }

    // Tạo mật khẩu băm, không lưu mật khẩu dạng văn bản.
    $matKhauHash = password_hash(
        $matKhau,
        PASSWORD_DEFAULT
    );

    if ($matKhauHash === false) {
        throw new Exception(
            "Không thể mã hóa mật khẩu."
        );
    }

    // Tạo tài khoản. Vai trò được cố định là khachthue.
    $sqlUser = "
        INSERT INTO users
        (
            ho_ten,
            ten_dang_nhap,
            mat_khau,
            email,
            vai_tro
        )
        VALUES (?, ?, ?, ?, 'khachthue')
    ";

    $stmtUser = $conn->prepare($sqlUser);

    $stmtUser->bind_param(
        "ssss",
        $hoTen,
        $tenDangNhap,
        $matKhauHash,
        $email
    );

    $stmtUser->execute();

    $userId = (int) $conn->insert_id;
    $stmtUser->close();

    // Tạo hồ sơ khách thuê tương ứng.
    $sqlKhach = "
        INSERT INTO khach_thue
        (
            user_id,
            so_dien_thoai,
            cmnd_cccd,
            dia_chi,
            ghi_chu
        )
        VALUES (?, ?, ?, ?, NULL)
    ";

    $stmtKhach = $conn->prepare($sqlKhach);

    $stmtKhach->bind_param(
        "isss",
        $userId,
        $soDienThoai,
        $cccd,
        $diaChi
    );

    $stmtKhach->execute();
    $stmtKhach->close();

    // Hai bản ghi được lưu thành công cùng lúc.
    $conn->commit();
    $daBatDauGiaoDich = false;

    // Đổi token sau khi tạo tài khoản thành công.
    $_SESSION["csrf_tao_khach_tai_quay"] =
        bin2hex(random_bytes(32));

    $conn->close();

    hienThiKetQuaTaoKhach(
        "Tạo khách thuê thành công!",
        "Tài khoản và hồ sơ khách thuê đã được tạo thành công.",
        true,
        $soDienThoai,
        $tenDangNhap
    );

} catch (Throwable $e) {

    if ($daBatDauGiaoDich) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
            // Bỏ qua nếu transaction đã kết thúc.
        }
    }

    if ($e instanceof mysqli_sql_exception) {
        error_log(
            "Lỗi tạo khách tại quầy: " . $e->getMessage()
        );

        $thongBaoLoi =
            "Không thể lưu tài khoản hoặc hồ sơ khách. "
            . "Hãy kiểm tra dữ liệu trùng và cấu trúc cơ sở dữ liệu.";
    } else {
        $thongBaoLoi = $e->getMessage();
    }

    $conn->close();

    hienThiKetQuaTaoKhach(
        "Không thể tạo khách thuê",
        $thongBaoLoi,
        false
    );
}
