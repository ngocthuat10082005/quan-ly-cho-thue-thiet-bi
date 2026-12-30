
<?php
session_start();

// Chỉ quản trị viên và nhân viên mới được tạo khách tại quầy.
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

if (empty($_SESSION["csrf_tao_khach_tai_quay"])) {
    $_SESSION["csrf_tao_khach_tai_quay"] =
        bin2hex(random_bytes(32));
}

function hTaoKhach($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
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

    <title>Tạo khách thuê tại cửa hàng</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #f3f6fb;
            color: #243047;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .header {
            margin-bottom: 24px;
        }

        .header h1 {
            color: #173b70;
            margin-bottom: 8px;
        }

        .muted {
            color: #64748b;
            line-height: 1.6;
        }

        .box {
            background: white;
            padding: 24px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            font-weight: bold;
            font-size: 14px;
        }

        input,
        textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
            font-family: inherit;
        }

        textarea {
            min-height: 85px;
            resize: vertical;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-secondary {
            background: #64748b;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        .notice {
            margin-bottom: 20px;
            padding: 13px;
            border-radius: 6px;
            background: #eff6ff;
            color: #1e40af;
            line-height: 1.6;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .box {
                padding: 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="header">
        <h1>Tạo khách thuê tại cửa hàng</h1>

        <p class="muted">
            Nhân viên nhập thông tin khách hàng và tạo tài khoản
            để phục vụ việc lập hợp đồng thuê thiết bị.
        </p>
    </header>

    <div class="box">

        <div class="notice">
            <strong>Lưu ý:</strong>
            Số điện thoại và CCCD cần được nhập chính xác.
            Tên đăng nhập phải chưa được sử dụng. Hãy đặt mật khẩu
            ban đầu đủ mạnh và chỉ cung cấp cho đúng khách hàng.
        </div>

        <form
            action="xu_ly_tao_khach_tai_quay.php"
            method="POST"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php
                    echo hTaoKhach(
                        $_SESSION["csrf_tao_khach_tai_quay"]
                    );
                ?>"
            >

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="ho_ten">Họ và tên khách hàng *</label>

                    <input
                        type="text"
                        id="ho_ten"
                        name="ho_ten"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="so_dien_thoai">Số điện thoại *</label>

                    <input
                        type="text"
                        id="so_dien_thoai"
                        name="so_dien_thoai"
                        maxlength="20"
                        autocomplete="tel"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="cmnd_cccd">CCCD/CMND *</label>

                    <input
                        type="text"
                        id="cmnd_cccd"
                        name="cmnd_cccd"
                        maxlength="20"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="dia_chi">Địa chỉ</label>

                    <textarea
                        id="dia_chi"
                        name="dia_chi"
                        maxlength="255"
                        autocomplete="street-address"
                        placeholder="Nhập địa chỉ của khách hàng..."
                    ></textarea>
                </div>

                <div class="form-group full-width">
                    <label for="email">Email (không bắt buộc)</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        autocomplete="email"
                    >
                </div>

                <div class="form-group full-width">
                    <label for="ten_dang_nhap">Tên đăng nhập *</label>

                    <input
                        type="text"
                        id="ten_dang_nhap"
                        name="ten_dang_nhap"
                        maxlength="50"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="mat_khau">Mật khẩu ban đầu *</label>

                    <input
                        type="password"
                        id="mat_khau"
                        name="mat_khau"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <small class="muted">
                        Tối thiểu 8 ký tự.
                    </small>
                </div>

                <div class="form-group">
                    <label for="xac_nhan_mat_khau">
                        Xác nhận mật khẩu *
                    </label>

                    <input
                        type="password"
                        id="xac_nhan_mat_khau"
                        name="xac_nhan_mat_khau"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                </div>

            </div>

            <div class="actions">

                <button type="submit" class="btn">
                    Tạo tài khoản và hồ sơ khách
                </button>

                <a
                    href="tim_khach_thue.php"
                    class="btn btn-secondary"
                >
                    Tìm khách thuê
                </a>

                <a
                    href="nhanvien.php"
                    class="btn btn-secondary"
                >
                    Trang nhân viên
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
