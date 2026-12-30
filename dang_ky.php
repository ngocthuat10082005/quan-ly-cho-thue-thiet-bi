<?php
session_start();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng ký - Quản lý cửa hàng cho thuê thiết bị</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f4f7;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 0;
        }

        .register-box {
            width: 500px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .register-box h1 {
            text-align: center;
            margin-bottom: 10px;
            font-size: 24px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group textarea {
            height: 80px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
        }

        .btn-register {
            width: 100%;
            padding: 12px;
            border: none;
            background: #007bff;
            color: white;
            font-size: 16px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-register:hover {
            background: #0056b3;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            text-decoration: none;
            color: #007bff;
        }

        .note {
            margin-top: 15px;
            padding: 10px;
            background: #f0f7ff;
            border-radius: 6px;
            font-size: 13px;
            color: #555;
        }
    </style>
</head>

<body>

<div class="register-box">

    <h1>Đăng ký tài khoản</h1>

    <p class="subtitle">
        Dành cho khách thuê thiết bị
    </p>

    <form action="xu_ly_dang_ky.php" method="POST">

        <div class="form-group">
            <label for="ho_ten">Họ và tên</label>

            <input
                type="text"
                id="ho_ten"
                name="ho_ten"
                required
                maxlength="100"
            >
        </div>

        <div class="form-group">
            <label for="ten_dang_nhap">Tên đăng nhập</label>

            <input
                type="text"
                id="ten_dang_nhap"
                name="ten_dang_nhap"
                required
                maxlength="50"
            >
        </div>

        <div class="form-group">
            <label for="mat_khau">Mật khẩu</label>

            <input
                type="password"
                id="mat_khau"
                name="mat_khau"
                required
                minlength="6"
            >
        </div>

        <div class="form-group">
            <label for="xac_nhan_mat_khau">Xác nhận mật khẩu</label>

            <input
                type="password"
                id="xac_nhan_mat_khau"
                name="xac_nhan_mat_khau"
                required
                minlength="6"
            >
        </div>

        <div class="form-group">
            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                required
                maxlength="100"
            >
        </div>

        <div class="form-group">
            <label for="so_dien_thoai">Số điện thoại</label>

            <input
                type="text"
                id="so_dien_thoai"
                name="so_dien_thoai"
                required
                maxlength="20"
            >
        </div>

        <div class="form-group">
            <label for="cmnd_cccd">CMND/CCCD</label>

            <input
                type="text"
                id="cmnd_cccd"
                name="cmnd_cccd"
                required
                maxlength="20"
            >
        </div>

        <div class="form-group">
            <label for="dia_chi">Địa chỉ</label>

            <textarea
                id="dia_chi"
                name="dia_chi"
                maxlength="255"
            ></textarea>
        </div>

        <button type="submit" class="btn-register">
            Đăng ký tài khoản
        </button>

    </form>

    <div class="note">
        Tài khoản đăng ký từ trang này sẽ được hệ thống tự động cấp quyền
        <strong>Khách thuê</strong>.
    </div>

    <div class="login-link">
        Đã có tài khoản?
        <a href="login.php">Đăng nhập</a>
    </div>

</div>

</body>
</html>