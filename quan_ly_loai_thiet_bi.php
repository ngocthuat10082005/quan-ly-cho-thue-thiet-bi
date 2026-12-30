<?php

session_start();

require_once "config/database.php";

// ======================================================
// 1. KIỂM TRA ĐĂNG NHẬP
// ======================================================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// ======================================================
// 2. CHỈ ADMIN ĐƯỢC QUẢN LÝ LOẠI THIẾT BỊ
// ======================================================

if ($_SESSION["vai_tro"] !== "admin") {
    die("Bạn không có quyền quản lý loại thiết bị.");
}

// ======================================================
// 3. XỬ LÝ THÊM LOẠI
// ======================================================

$thong_bao = "";
$loi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    // --------------------------------------------------
    // THÊM
    // --------------------------------------------------

    if ($action === "them") {

        $ten_loai = trim($_POST["ten_loai"] ?? "");
        $mo_ta = trim($_POST["mo_ta"] ?? "");

        if ($ten_loai === "") {

            $loi = "Vui lòng nhập tên loại thiết bị.";

        } else {

            // Kiểm tra trùng tên
            $sql_check = "
                SELECT id
                FROM loai_thiet_bi
                WHERE ten_loai = ?
                LIMIT 1
            ";

            $stmt_check = $conn->prepare($sql_check);

            if (!$stmt_check) {
                $loi = "Lỗi SQL: " . $conn->error;
            } else {

                $stmt_check->bind_param("s", $ten_loai);
                $stmt_check->execute();

                $result_check = $stmt_check->get_result();

                if ($result_check->num_rows > 0) {

                    $loi = "Loại thiết bị này đã tồn tại.";

                } else {

                    $sql_insert = "
                        INSERT INTO loai_thiet_bi
                        (
                            ten_loai,
                            mo_ta
                        )
                        VALUES (?, ?)
                    ";

                    $stmt_insert = $conn->prepare($sql_insert);

                    if (!$stmt_insert) {

                        $loi = "Lỗi SQL: " . $conn->error;

                    } else {

                        $stmt_insert->bind_param(
                            "ss",
                            $ten_loai,
                            $mo_ta
                        );

                        if ($stmt_insert->execute()) {
                            $thong_bao = "Thêm loại thiết bị thành công!";
                        } else {
                            $loi = "Không thể thêm loại thiết bị: "
                                . $stmt_insert->error;
                        }

                        $stmt_insert->close();
                    }
                }

                $stmt_check->close();
            }
        }
    }


    // --------------------------------------------------
    // SỬA
    // --------------------------------------------------

    if ($action === "sua") {

        $id = (int) ($_POST["id"] ?? 0);
        $ten_loai = trim($_POST["ten_loai"] ?? "");
        $mo_ta = trim($_POST["mo_ta"] ?? "");

        if ($id <= 0) {

            $loi = "ID loại thiết bị không hợp lệ.";

        } elseif ($ten_loai === "") {

            $loi = "Vui lòng nhập tên loại thiết bị.";

        } else {

            // Kiểm tra trùng tên với loại khác
            $sql_check = "
                SELECT id
                FROM loai_thiet_bi
                WHERE ten_loai = ?
                  AND id <> ?
                LIMIT 1
            ";

            $stmt_check = $conn->prepare($sql_check);

            if (!$stmt_check) {

                $loi = "Lỗi SQL: " . $conn->error;

            } else {

                $stmt_check->bind_param(
                    "si",
                    $ten_loai,
                    $id
                );

                $stmt_check->execute();

                $result_check = $stmt_check->get_result();

                if ($result_check->num_rows > 0) {

                    $loi = "Tên loại thiết bị đã tồn tại.";

                } else {

                    $sql_update = "
                        UPDATE loai_thiet_bi
                        SET
                            ten_loai = ?,
                            mo_ta = ?
                        WHERE id = ?
                    ";

                    $stmt_update = $conn->prepare($sql_update);

                    if (!$stmt_update) {

                        $loi = "Lỗi SQL: " . $conn->error;

                    } else {

                        $stmt_update->bind_param(
                            "ssi",
                            $ten_loai,
                            $mo_ta,
                            $id
                        );

                        if ($stmt_update->execute()) {
                            $thong_bao = "Cập nhật loại thiết bị thành công!";
                        } else {
                            $loi = "Không thể cập nhật: "
                                . $stmt_update->error;
                        }

                        $stmt_update->close();
                    }
                }

                $stmt_check->close();
            }
        }
    }


    // --------------------------------------------------
    // XÓA
    // --------------------------------------------------

    if ($action === "xoa") {

        $id = (int) ($_POST["id"] ?? 0);

        if ($id <= 0) {

            $loi = "ID không hợp lệ.";

        } else {

            $sql_delete = "
                DELETE FROM loai_thiet_bi
                WHERE id = ?
            ";

            $stmt_delete = $conn->prepare($sql_delete);

            if (!$stmt_delete) {

                $loi = "Lỗi SQL: " . $conn->error;

            } else {

                $stmt_delete->bind_param(
                    "i",
                    $id
                );

                if ($stmt_delete->execute()) {

                    if ($stmt_delete->affected_rows > 0) {
                        $thong_bao = "Xóa loại thiết bị thành công!";
                    } else {
                        $loi = "Không tìm thấy loại thiết bị.";
                    }

                } else {

                    // Có thể do loại này đã có thiết bị sử dụng
                    $loi = "Không thể xóa loại thiết bị. "
                        . "Nếu loại này đang được thiết bị sử dụng, "
                        . "hãy xóa hoặc chuyển thiết bị sang loại khác trước.";

                }

                $stmt_delete->close();
            }
        }
    }
}


// ======================================================
// 4. LẤY DANH SÁCH LOẠI
// ======================================================

$sql = "
    SELECT
        id,
        ten_loai,
        mo_ta,
        ngay_tao
    FROM loai_thiet_bi
    ORDER BY id DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("Không thể lấy danh sách loại thiết bị: " . $conn->error);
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

    <title>Quản lý loại thiết bị</title>


    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
        }

        .header {
            background: #007bff;
            color: white;
            padding: 20px 30px;
        }

        .header h1 {
            margin: 0 0 8px 0;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }

        .box h2 {
            margin-top: 0;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group textarea {
            height: 90px;
            resize: vertical;
        }

        .btn {
            display: inline-block;
            padding: 9px 15px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-add {
            background: #198754;
            color: white;
        }

        .btn-add:hover {
            background: #146c43;
        }

        .btn-edit {
            background: #ffc107;
            color: black;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #b02a37;
        }

        .btn-back {
            background: #666;
            color: white;
        }

        .edit-form {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            vertical-align: top;
        }

        th {
            background: #f0f0f0;
        }

        .actions {
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 20px;
            color: #777;
        }

    </style>

</head>


<body>


<div class="header">

    <h1>Quản lý loại thiết bị</h1>

    <div>
        Xin chào Admin:
        <strong>
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </strong>
    </div>

</div>


<div class="container">


    <?php if ($thong_bao !== ""): ?>

        <div class="message">

            <?php echo htmlspecialchars($thong_bao); ?>

        </div>

    <?php endif; ?>


    <?php if ($loi !== ""): ?>

        <div class="message error">

            <?php echo htmlspecialchars($loi); ?>

        </div>

    <?php endif; ?>


    <!-- ==========================================
         FORM THÊM
         ========================================== -->

    <div class="box">

        <h2>Thêm loại thiết bị</h2>

        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="them"
            >

            <div class="form-group">

                <label for="ten_loai">
                    Tên loại thiết bị
                </label>

                <input
                    type="text"
                    id="ten_loai"
                    name="ten_loai"
                    maxlength="100"
                    required
                    placeholder="Ví dụ: Máy ảnh"
                >

            </div>


            <div class="form-group">

                <label for="mo_ta">
                    Mô tả
                </label>

                <textarea
                    id="mo_ta"
                    name="mo_ta"
                    placeholder="Mô tả loại thiết bị..."
                ></textarea>

            </div>


            <button
                type="submit"
                class="btn btn-add"
            >
                Thêm loại thiết bị
            </button>

        </form>

    </div>


    <!-- ==========================================
         DANH SÁCH
         ========================================== -->

    <div class="box">

        <h2>Danh sách loại thiết bị</h2>

        <table>

            <tr>

                <th>ID</th>

                <th>Tên loại</th>

                <th>Mô tả</th>

                <th>Ngày tạo</th>

                <th>Thao tác</th>

            </tr>


            <?php if ($result->num_rows > 0): ?>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo $row["id"]; ?>
                        </td>

                        <td>
                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $row["ten_loai"]
                                );
                                ?>
                            </strong>
                        </td>

                        <td>
                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $row["mo_ta"] ?? ""
                                )
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $row["ngay_tao"]
                            );
                            ?>
                        </td>

                        <td class="actions">

                            <!-- FORM XÓA -->

                            <form
                                method="POST"
                                style="display:inline-block;"
                                onsubmit="
                                    return confirm(
                                        'Bạn có chắc muốn xóa loại thiết bị này?'
                                    );
                                "
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="xoa"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php echo $row["id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-delete"
                                >
                                    Xóa
                                </button>

                            </form>


                            <!-- FORM SỬA -->

                            <details style="margin-top:10px;">

                                <summary
                                    class="btn btn-edit"
                                    style="display:inline-block;"
                                >
                                    Sửa
                                </summary>

                                <div class="edit-form">

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="sua"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo $row["id"]; ?>"
                                        >


                                        <div class="form-group">

                                            <label>
                                                Tên loại
                                            </label>

                                            <input
                                                type="text"
                                                name="ten_loai"
                                                maxlength="100"
                                                required
                                                value="<?php
                                                echo htmlspecialchars(
                                                    $row["ten_loai"]
                                                );
                                                ?>"
                                            >

                                        </div>


                                        <div class="form-group">

                                            <label>
                                                Mô tả
                                            </label>

                                            <textarea
                                                name="mo_ta"
                                            ><?php
                                            echo htmlspecialchars(
                                                $row["mo_ta"] ?? ""
                                            );
                                            ?></textarea>

                                        </div>


                                        <button
                                            type="submit"
                                            class="btn btn-add"
                                        >
                                            Lưu thay đổi
                                        </button>

                                    </form>

                                </div>

                            </details>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="5"
                        class="empty"
                    >
                        Chưa có loại thiết bị nào.
                    </td>

                </tr>

            <?php endif; ?>

        </table>

    </div>


    <a
        href="admin.php"
        class="btn btn-back"
    >
        Quay lại trang Admin
    </a>


</div>


</body>

</html>

<?php

$conn->close();

?>