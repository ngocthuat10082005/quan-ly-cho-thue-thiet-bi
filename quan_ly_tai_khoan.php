<?php

session_start();

require_once "config/database.php";

// Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Chỉ Admin mới được truy cập
if ($_SESSION["vai_tro"] !== "admin") {
    die("Bạn không có quyền truy cập trang này.");
}

// Lấy danh sách Admin và Nhân viên
$sql = "
    SELECT id, ho_ten, ten_dang_nhap, email, vai_tro, ngay_tao
    FROM users
    WHERE vai_tro IN ('admin', 'nhanvien')
    ORDER BY id DESC
";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý tài khoản</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.10);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 25px;
        }

        .form-box {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            background: #fafafa;
        }

        .form-box h2 {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        .btn {
            display: inline-block;
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 15px;
        }

        .btn-create {
            background: #007bff;
            color: white;
        }

        .btn-create:hover {
            background: #0056b3;
        }

        .btn-back {
            background: #666;
            color: white;
            margin-left: 10px;
        }

        .btn-back:hover {
            background: #444;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        table th {
            background: #f0f0f0;
        }

        .admin {
            font-weight: bold;
        }

        .note {
            padding: 12px;
            background: #eef6ff;
            border-radius: 6px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Quản lý tài khoản</h1>

    <p class="subtitle">
        Xin chào Admin:
        <strong>
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </strong>
    </p>

    <div class="note">
        Admin có thể tạo tài khoản <strong>Admin</strong> hoặc
        <strong>Nhân viên</strong>.
        Tài khoản khách thuê được đăng ký ở trang đăng ký dành cho khách hàng.
    </div>


    <!-- FORM TẠO TÀI KHOẢN -->
    <div class="form-box">

        <h2>Thêm tài khoản</h2>

        <form action="xu_ly_tao_tai_khoan.php" method="POST">

            <div class="form-group">

                <label for="ho_ten">
                    Họ và tên
                </label>

                <input
                    type="text"
                    id="ho_ten"
                    name="ho_ten"
                    maxlength="100"
                    required
                >

            </div>


            <div class="form-group">

                <label for="ten_dang_nhap">
                    Tên đăng nhập
                </label>

                <input
                    type="text"
                    id="ten_dang_nhap"
                    name="ten_dang_nhap"
                    maxlength="50"
                    required
                >

            </div>


            <div class="form-group">

                <label for="mat_khau">
                    Mật khẩu
                </label>

                <input
                    type="password"
                    id="mat_khau"
                    name="mat_khau"
                    minlength="6"
                    required
                >

            </div>


            <div class="form-group">

                <label for="email">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    required
                >

            </div>


            <div class="form-group">

                <label for="vai_tro">
                    Vai trò
                </label>

                <select
                    id="vai_tro"
                    name="vai_tro"
                    required
                >

                    <option value="">
                        -- Chọn vai trò --
                    </option>

                    <option value="admin">
                        Admin
                    </option>

                    <option value="nhanvien">
                        Nhân viên
                    </option>

                </select>

            </div>


            <button
                type="submit"
                class="btn btn-create"
            >
                Tạo tài khoản
            </button>


            <a
                href="admin.php"
                class="btn btn-back"
            >
                Quay lại Admin
            </a>

        </form>

    </div>


    <!-- DANH SÁCH TÀI KHOẢN -->
    <h2>Danh sách Admin và Nhân viên</h2>

    <table>

        <tr>
            <th>ID</th>
            <th>Họ tên</th>
            <th>Tên đăng nhập</th>
            <th>Email</th>
            <th>Vai trò</th>
            <th>Ngày tạo</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($user = $result->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?php echo $user["id"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["ho_ten"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["ten_dang_nhap"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["email"]); ?>
                    </td>

                    <td class="<?php echo $user["vai_tro"]; ?>">

                        <?php

                        if ($user["vai_tro"] === "admin") {
                            echo "Admin";
                        } else {
                            echo "Nhân viên";
                        }

                        ?>

                    </td>

                    <td>
                        <?php echo $user["ngay_tao"]; ?>
                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>

                <td colspan="6">
                    Chưa có tài khoản.
                </td>

            </tr>

        <?php endif; ?>

    </table>

</div>

</body>
</html>

<?php

$conn->close();

?>