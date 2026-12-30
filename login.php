<?php
session_start();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập - Quản lý cửa hàng cho thuê thiết bị</title>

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
        }

        .login-box {
            width: 400px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .login-box h1 {
            text-align: center;
            margin-bottom: 10px;
            font-size: 24px;
        }

        .login-box .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #007bff;
        }

        .btn-login {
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

        .btn-login:hover {
            background: #0056b3;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
        }

        .register-link a {
            text-decoration: none;
            color: #007bff;
        }
    </style>
</head>

<body>

    <div class="login-box">

        <h1>Đăng nhập</h1>

        <p class="subtitle">
            Hệ thống Quản lý Cửa hàng cho thuê thiết bị
        </p>

        <form action="xu_ly_dang_nhap.php" method="POST">

            <div class="form-group">
                <label for="ten_dang_nhap">Tên đăng nhập</label>

                <input
                    type="text"
                    id="ten_dang_nhap"
                    name="ten_dang_nhap"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label for="mat_khau">Mật khẩu</label>

                <input
                    type="password"
                    id="mat_khau"
                    name="mat_khau"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn-login">
                Đăng nhập
            </button>

        </form>

        <div class="register-link">
            Khách hàng chưa có tài khoản?
            <a href="dang_ky.php">Đăng ký</a>
        </div>

    </div>

</body>
</html>