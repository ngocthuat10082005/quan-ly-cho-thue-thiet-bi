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

$vai_tro_nguoi_dung = $_SESSION["vai_tro"];

// Chỉ Admin và Nhân viên được truy cập trang này
if (
    $vai_tro_nguoi_dung !== "admin" &&
    $vai_tro_nguoi_dung !== "nhanvien"
) {
    die("Bạn không có quyền truy cập trang thiết bị.");
}

$is_admin = ($vai_tro_nguoi_dung === "admin");

$thong_bao = "";
$loi = "";


// ======================================================
// 2. ADMIN XỬ LÝ THÊM / SỬA / XÓA
// ======================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Nhân viên tuyệt đối không được xử lý POST quản trị
    if (!$is_admin) {
        die("Bạn không có quyền thực hiện thao tác này.");
    }

    $action = $_POST["action"] ?? "";

    // ==================================================
    // THÊM THIẾT BỊ
    // ==================================================

    if ($action === "them") {

        $ma_thiet_bi = trim($_POST["ma_thiet_bi"] ?? "");
        $ten_thiet_bi = trim($_POST["ten_thiet_bi"] ?? "");
        $loai_id = (int) ($_POST["loai_id"] ?? 0);
        $mo_ta = trim($_POST["mo_ta"] ?? "");
        $gia_thue_ngay = (float) ($_POST["gia_thue_ngay"] ?? 0);
        $gia_tri_thiet_bi = (float) ($_POST["gia_tri_thiet_bi"] ?? 0);
        $so_luong_tong = (int) ($_POST["so_luong_tong"] ?? 0);
        $tinh_trang = $_POST["tinh_trang"] ?? "dang_ranh";
        $hinh_anh = trim($_POST["hinh_anh"] ?? "");

        if ($ma_thiet_bi === "") {
            $loi = "Vui lòng nhập mã thiết bị.";
        } elseif ($ten_thiet_bi === "") {
            $loi = "Vui lòng nhập tên thiết bị.";
        } elseif ($loai_id <= 0) {
            $loi = "Vui lòng chọn loại thiết bị.";
        } elseif ($gia_thue_ngay < 0) {
            $loi = "Giá thuê không được âm.";
        } elseif ($gia_tri_thiet_bi < 0) {
            $loi = "Giá trị thiết bị không được âm.";
        } elseif ($so_luong_tong <= 0) {
            $loi = "Số lượng tổng phải lớn hơn 0.";
        } elseif (
            !in_array(
                $tinh_trang,
                [
                    "dang_ranh",
                    "dang_thue",
                    "hong",
                    "bao_tri"
                ],
                true
            )
        ) {
            $loi = "Tình trạng thiết bị không hợp lệ.";
        } else {

            // Kiểm tra mã thiết bị trùng
            $sql_check = "
                SELECT id
                FROM thiet_bi
                WHERE ma_thiet_bi = ?
                LIMIT 1
            ";

            $stmt_check = $conn->prepare($sql_check);

            if (!$stmt_check) {
                $loi = "Lỗi SQL: " . $conn->error;
            } else {

                $stmt_check->bind_param(
                    "s",
                    $ma_thiet_bi
                );

                $stmt_check->execute();

                $result_check = $stmt_check->get_result();

                if ($result_check->num_rows > 0) {

                    $loi = "Mã thiết bị đã tồn tại.";

                } else {

                    // Kiểm tra loại thiết bị có tồn tại
                    $sql_check_type = "
                        SELECT id
                        FROM loai_thiet_bi
                        WHERE id = ?
                        LIMIT 1
                    ";

                    $stmt_type = $conn->prepare($sql_check_type);

                    if (!$stmt_type) {

                        $loi = "Lỗi SQL: " . $conn->error;

                    } else {

                        $stmt_type->bind_param(
                            "i",
                            $loai_id
                        );

                        $stmt_type->execute();

                        $result_type = $stmt_type->get_result();

                        if ($result_type->num_rows === 0) {

                            $loi = "Loại thiết bị không tồn tại.";

                        } else {

                            $sql_insert = "
                                INSERT INTO thiet_bi
                                (
                                    ma_thiet_bi,
                                    ten_thiet_bi,
                                    loai_id,
                                    mo_ta,
                                    gia_thue_ngay,
                                    gia_tri_thiet_bi,
                                    so_luong_tong,
                                    so_luong_da_dat,
                                    so_luong_dang_thue,
                                    tinh_trang,
                                    hinh_anh
                                )
                                VALUES
                                (
                                    ?,
                                    ?,
                                    ?,
                                    ?,
                                    ?,
                                    ?,
                                    ?,
                                    0,
                                    0,
                                    ?,
                                    ?
                                )
                            ";

                            $stmt_insert = $conn->prepare($sql_insert);

                            if (!$stmt_insert) {

                                $loi = "Lỗi SQL: " . $conn->error;

                            } else {

                                $stmt_insert->bind_param(
                                    "ssisddiss",
                                    $ma_thiet_bi,
                                    $ten_thiet_bi,
                                    $loai_id,
                                    $mo_ta,
                                    $gia_thue_ngay,
                                    $gia_tri_thiet_bi,
                                    $so_luong_tong,
                                    $tinh_trang,
                                    $hinh_anh
                                );

                                if ($stmt_insert->execute()) {

                                    $thong_bao =
                                        "Thêm thiết bị thành công!";

                                } else {

                                    $loi =
                                        "Không thể thêm thiết bị: "
                                        . $stmt_insert->error;
                                }

                                $stmt_insert->close();
                            }
                        }

                        $stmt_type->close();
                    }
                }

                $stmt_check->close();
            }
        }
    }


    // ==================================================
    // SỬA THIẾT BỊ
    // ==================================================

    elseif ($action === "sua") {

        $id = (int) ($_POST["id"] ?? 0);

        $ma_thiet_bi = trim($_POST["ma_thiet_bi"] ?? "");
        $ten_thiet_bi = trim($_POST["ten_thiet_bi"] ?? "");
        $loai_id = (int) ($_POST["loai_id"] ?? 0);
        $mo_ta = trim($_POST["mo_ta"] ?? "");
        $gia_thue_ngay = (float) ($_POST["gia_thue_ngay"] ?? 0);
        $gia_tri_thiet_bi = (float) ($_POST["gia_tri_thiet_bi"] ?? 0);
        $so_luong_tong = (int) ($_POST["so_luong_tong"] ?? 0);
        $tinh_trang = $_POST["tinh_trang"] ?? "";
        $hinh_anh = trim($_POST["hinh_anh"] ?? "");

        if ($id <= 0) {

            $loi = "ID thiết bị không hợp lệ.";

        } elseif ($ma_thiet_bi === "") {

            $loi = "Vui lòng nhập mã thiết bị.";

        } elseif ($ten_thiet_bi === "") {

            $loi = "Vui lòng nhập tên thiết bị.";

        } elseif ($loai_id <= 0) {

            $loi = "Vui lòng chọn loại thiết bị.";

        } elseif ($gia_thue_ngay < 0) {

            $loi = "Giá thuê không được âm.";

        } elseif ($gia_tri_thiet_bi < 0) {

            $loi = "Giá trị thiết bị không được âm.";

        } elseif ($so_luong_tong <= 0) {

            $loi = "Số lượng tổng phải lớn hơn 0.";

        } elseif (
            !in_array(
                $tinh_trang,
                [
                    "dang_ranh",
                    "dang_thue",
                    "hong",
                    "bao_tri"
                ],
                true
            )
        ) {

            $loi = "Tình trạng thiết bị không hợp lệ.";

        } else {

            // Lấy số lượng đã đặt và đang thuê hiện tại
            $sql_current = "
                SELECT
                    so_luong_da_dat,
                    so_luong_dang_thue
                FROM thiet_bi
                WHERE id = ?
                LIMIT 1
            ";

            $stmt_current = $conn->prepare($sql_current);

            if (!$stmt_current) {

                $loi = "Lỗi SQL: " . $conn->error;

            } else {

                $stmt_current->bind_param(
                    "i",
                    $id
                );

                $stmt_current->execute();

                $result_current =
                    $stmt_current->get_result();

                if ($result_current->num_rows !== 1) {

                    $loi = "Không tìm thấy thiết bị.";

                } else {

                    $current =
                        $result_current->fetch_assoc();

                    $so_luong_da_dat =
                        (int) $current["so_luong_da_dat"];

                    $so_luong_dang_thue =
                        (int) $current["so_luong_dang_thue"];


                    // Không cho giảm tổng xuống thấp hơn
                    // số lượng đang được sử dụng
                    if (
                        $so_luong_tong
                        <
                        (
                            $so_luong_da_dat
                            +
                            $so_luong_dang_thue
                        )
                    ) {

                        $loi =
                            "Không thể giảm số lượng tổng xuống "
                            . "thấp hơn số lượng đang đặt + đang thuê. "
                            . "Hiện tại đang sử dụng: "
                            . (
                                $so_luong_da_dat
                                +
                                $so_luong_dang_thue
                            )
                            . ".";

                    } else {

                        // Kiểm tra mã trùng với thiết bị khác
                        $sql_check = "
                            SELECT id
                            FROM thiet_bi
                            WHERE ma_thiet_bi = ?
                              AND id <> ?
                            LIMIT 1
                        ";

                        $stmt_check =
                            $conn->prepare($sql_check);

                        if (!$stmt_check) {

                            $loi =
                                "Lỗi SQL: "
                                . $conn->error;

                        } else {

                            $stmt_check->bind_param(
                                "si",
                                $ma_thiet_bi,
                                $id
                            );

                            $stmt_check->execute();

                            $result_check =
                                $stmt_check->get_result();

                            if (
                                $result_check->num_rows > 0
                            ) {

                                $loi =
                                    "Mã thiết bị đã tồn tại.";

                            } else {

                                $sql_update = "
                                    UPDATE thiet_bi
                                    SET
                                        ma_thiet_bi = ?,
                                        ten_thiet_bi = ?,
                                        loai_id = ?,
                                        mo_ta = ?,
                                        gia_thue_ngay = ?,
                                        gia_tri_thiet_bi = ?,
                                        so_luong_tong = ?,
                                        tinh_trang = ?,
                                        hinh_anh = ?
                                    WHERE id = ?
                                ";

                                $stmt_update =
                                    $conn->prepare(
                                        $sql_update
                                    );

                                if (!$stmt_update) {

                                    $loi =
                                        "Lỗi SQL: "
                                        . $conn->error;

                                } else {

                                    $stmt_update->bind_param(
                                        "ssisddissi",
                                        $ma_thiet_bi,
                                        $ten_thiet_bi,
                                        $loai_id,
                                        $mo_ta,
                                        $gia_thue_ngay,
                                        $gia_tri_thiet_bi,
                                        $so_luong_tong,
                                        $tinh_trang,
                                        $hinh_anh,
                                        $id
                                    );

                                    if (
                                        $stmt_update->execute()
                                    ) {

                                        $thong_bao =
                                            "Cập nhật thiết bị thành công!";

                                    } else {

                                        $loi =
                                            "Không thể cập nhật: "
                                            . $stmt_update->error;
                                    }

                                    $stmt_update->close();
                                }
                            }

                            $stmt_check->close();
                        }
                    }
                }

                $stmt_current->close();
            }
        }
    }


    // ==================================================
    // XÓA THIẾT BỊ
    // ==================================================

    elseif ($action === "xoa") {

        $id = (int) ($_POST["id"] ?? 0);

        if ($id <= 0) {

            $loi = "ID thiết bị không hợp lệ.";

        } else {

            // Không cho xóa nếu thiết bị đang đặt hoặc đang thuê
            $sql_check = "
                SELECT
                    so_luong_da_dat,
                    so_luong_dang_thue
                FROM thiet_bi
                WHERE id = ?
                LIMIT 1
            ";

            $stmt_check =
                $conn->prepare($sql_check);

            if (!$stmt_check) {

                $loi =
                    "Lỗi SQL: "
                    . $conn->error;

            } else {

                $stmt_check->bind_param(
                    "i",
                    $id
                );

                $stmt_check->execute();

                $result_check =
                    $stmt_check->get_result();

                if ($result_check->num_rows !== 1) {

                    $loi =
                        "Không tìm thấy thiết bị.";

                } else {

                    $row =
                        $result_check->fetch_assoc();

                    if (
                        $row["so_luong_da_dat"] > 0 ||
                        $row["so_luong_dang_thue"] > 0
                    ) {

                        $loi =
                            "Không thể xóa thiết bị đang "
                            . "được đặt hoặc đang cho thuê.";

                    } else {

                        $sql_delete = "
                            DELETE FROM thiet_bi
                            WHERE id = ?
                        ";

                        $stmt_delete =
                            $conn->prepare(
                                $sql_delete
                            );

                        if (!$stmt_delete) {

                            $loi =
                                "Lỗi SQL: "
                                . $conn->error;

                        } else {

                            $stmt_delete->bind_param(
                                "i",
                                $id
                            );

                            if (
                                $stmt_delete->execute()
                            ) {

                                if (
                                    $stmt_delete->affected_rows > 0
                                ) {

                                    $thong_bao =
                                        "Xóa thiết bị thành công!";

                                } else {

                                    $loi =
                                        "Không tìm thấy thiết bị.";
                                }

                            } else {

                                $loi =
                                    "Không thể xóa thiết bị. "
                                    . $stmt_delete->error;
                            }

                            $stmt_delete->close();
                        }
                    }
                }

                $stmt_check->close();
            }
        }
    }
}


// ======================================================
// 3. LẤY DANH SÁCH LOẠI THIẾT BỊ
// ======================================================

$sql_loai = "
    SELECT
        id,
        ten_loai
    FROM loai_thiet_bi
    ORDER BY ten_loai ASC
";

$result_loai = $conn->query($sql_loai);

if (!$result_loai) {
    die(
        "Không thể lấy danh sách loại thiết bị: "
        . $conn->error
    );
}


// ======================================================
// 4. LẤY DANH SÁCH THIẾT BỊ
// ======================================================

$sql_thiet_bi = "
    SELECT
        tb.id,
        tb.ma_thiet_bi,
        tb.ten_thiet_bi,
        tb.loai_id,
        lt.ten_loai,
        tb.mo_ta,
        tb.gia_thue_ngay,
        tb.gia_tri_thiet_bi,
        tb.so_luong_tong,
        tb.so_luong_da_dat,
      tb.so_luong_dang_thue,
tb.so_luong_hong,
tb.tinh_trang,
        tb.hinh_anh,
        tb.ngay_tao
    FROM thiet_bi tb
    INNER JOIN loai_thiet_bi lt
        ON tb.loai_id = lt.id
    ORDER BY tb.id DESC
";

$result_thiet_bi = $conn->query($sql_thiet_bi);

if (!$result_thiet_bi) {
    die(
        "Không thể lấy danh sách thiết bị: "
        . $conn->error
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

    <title>Quản lý thiết bị</title>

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
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group textarea {
            height: 80px;
            resize: vertical;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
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

        .btn-edit {
            background: #ffc107;
            color: black;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-back {
            background: #666;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .readonly-note {
            background: #fff3cd;
            color: #664d03;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1300px;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            vertical-align: top;
        }

        th {
            background: #f0f0f0;
        }

        .money {
            white-space: nowrap;
        }

        .quantity {
            text-align: center;
            font-weight: bold;
        }

        .available {
            font-size: 16px;
            font-weight: bold;
        }

        .status {
            white-space: nowrap;
        }

        .image-preview {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }

        .actions {
            min-width: 150px;
        }

        .edit-form {
            margin-top: 10px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        @media (max-width: 800px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<div class="header">

    <h1>Quản lý thiết bị</h1>

    <div>
        Xin chào:
        <strong>
            <?php echo htmlspecialchars($_SESSION["ho_ten"]); ?>
        </strong>

        -
        <?php
        echo $is_admin ? "Admin" : "Nhân viên";
        ?>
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


    <?php if (!$is_admin): ?>

        <div class="readonly-note">
            Bạn đang đăng nhập với quyền
            <strong>Nhân viên</strong>.
            Bạn chỉ được xem thông tin thiết bị.
            Các chức năng thêm, sửa và xóa bị khóa.
        </div>

    <?php endif; ?>


    <!-- =================================================
         FORM THÊM THIẾT BỊ - CHỈ ADMIN
         ================================================= -->

    <?php if ($is_admin): ?>

        <div class="box">

            <h2>Thêm thiết bị</h2>

            <form method="POST">

                <input
                    type="hidden"
                    name="action"
                    value="them"
                >

                <div class="form-grid">


                    <div class="form-group">

                        <label>Mã thiết bị</label>

                        <input
                            type="text"
                            name="ma_thiet_bi"
                            maxlength="50"
                            required
                            placeholder="VD: TB001"
                        >

                    </div>


                    <div class="form-group">

                        <label>Tên thiết bị</label>

                        <input
                            type="text"
                            name="ten_thiet_bi"
                            maxlength="150"
                            required
                            placeholder="VD: Máy ảnh Canon"
                        >

                    </div>


                    <div class="form-group">

                        <label>Loại thiết bị</label>

                        <select
                            name="loai_id"
                            required
                        >

                            <option value="">
                                -- Chọn loại --
                            </option>

                            <?php while (
                                $loai = $result_loai->fetch_assoc()
                            ): ?>

                                <option
                                    value="<?php echo $loai["id"]; ?>"
                                >
                                    <?php
                                    echo htmlspecialchars(
                                        $loai["ten_loai"]
                                    );
                                    ?>
                                </option>

                            <?php endwhile; ?>

                            <?php
                            // Đưa con trỏ về đầu để sử dụng lại
                            $result_loai->data_seek(0);
                            ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>Giá thuê / ngày</label>

                        <input
                            type="number"
                            name="gia_thue_ngay"
                            min="0"
                            step="1000"
                            required
                            value="0"
                        >

                    </div>


                    <div class="form-group">

                        <label>Giá trị thiết bị</label>

                        <input
                            type="number"
                            name="gia_tri_thiet_bi"
                            min="0"
                            step="1000"
                            required
                            value="0"
                        >

                    </div>


                    <div class="form-group">

                        <label>Số lượng tổng</label>

                        <input
                            type="number"
                            name="so_luong_tong"
                            min="1"
                            required
                            value="1"
                        >

                    </div>


                    <div class="form-group">

                        <label>Tình trạng</label>

                        <select
                            name="tinh_trang"
                            required
                        >

                            <option value="dang_ranh">
                                Đang rảnh
                            </option>

                            <option value="dang_thue">
                                Đang thuê
                            </option>

                            <option value="hong">
                                Hỏng
                            </option>

                            <option value="bao_tri">
                                Bảo trì
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Hình ảnh
                            <small>
                                (URL hoặc đường dẫn ảnh)
                            </small>
                        </label>

                        <input
                            type="text"
                            name="hinh_anh"
                            maxlength="255"
                            placeholder="VD: images/may-anh.jpg"
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label>Mô tả</label>

                    <textarea
                        name="mo_ta"
                        placeholder="Mô tả thiết bị..."
                    ></textarea>

                </div>


                <button
                    type="submit"
                    class="btn btn-add"
                >
                    Thêm thiết bị
                </button>

            </form>

        </div>

    <?php endif; ?>


    <!-- =================================================
         DANH SÁCH THIẾT BỊ
         ================================================= -->

    <div class="box">

        <h2>Danh sách thiết bị</h2>

        <div class="table-wrapper">

            <table>

                <tr>

                    <th>ID</th>

                    <th>Mã</th>

                    <th>Tên thiết bị</th>

                    <th>Loại</th>

                    <th>Giá thuê/ngày</th>

                    <th>Giá trị</th>

                    <th>Tổng</th>

                    <th>Đã đặt</th>

                    <th>Đang thuê</th>
<th>Đang hỏng</th>
<th>Có thể thuê</th>

                    <th>Tình trạng</th>

                    <th>Hình ảnh</th>

                    <th>Thao tác</th>

                </tr>


                <?php if (
                    $result_thiet_bi->num_rows > 0
                ): ?>

                    <?php while (
                        $row = $result_thiet_bi->fetch_assoc()
                    ): ?>

                        <?php

                        $so_luong_co_the_thue =
    (int) $row["so_luong_tong"]
    -
    (int) $row["so_luong_da_dat"]
    -
    (int) $row["so_luong_dang_thue"]
    -
    (int) $row["so_luong_hong"];
                        ?>


                        <tr>

                            <td>
                                <?php echo $row["id"]; ?>
                            </td>


                            <td>
                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $row["ma_thiet_bi"]
                                    );
                                    ?>
                                </strong>
                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $row["ten_thiet_bi"]
                                );
                                ?>

                                <?php if (
                                    $row["mo_ta"] !== ""
                                ): ?>

                                    <br>

                                    <small>
                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $row["mo_ta"]
                                            )
                                        );
                                        ?>
                                    </small>

                                <?php endif; ?>

                            </td>


                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $row["ten_loai"]
                                );
                                ?>
                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    $row["gia_thue_ngay"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                            </td>


                            <td class="money">

                                <?php
                                echo number_format(
                                    $row["gia_tri_thiet_bi"],
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                                đ

                            </td>


                            <td class="quantity">
                                <?php
                                echo $row["so_luong_tong"];
                                ?>
                            </td>


                            <td class="quantity">
                                <?php
                                echo $row["so_luong_da_dat"];
                                ?>
                            </td>


                            <td class="quantity">
                                <?php
                                echo $row["so_luong_dang_thue"];
                                ?>
                            </td>
                            <td class="quantity">
    <?php
    echo (int) $row["so_luong_hong"];
    ?>
</td>


                            <td class="available">

                                <?php
                                echo $so_luong_co_the_thue;
                                ?>

                            </td>


                            <td class="status">

                                <?php

                                switch ($row["tinh_trang"]) {

                                    case "dang_ranh":
                                        echo "Đang rảnh";
                                        break;

                                    case "dang_thue":
                                        echo "Đang thuê";
                                        break;

                                    case "hong":
                                        echo "Hỏng";
                                        break;

                                    case "bao_tri":
                                        echo "Bảo trì";
                                        break;

                                    default:
                                        echo "Không xác định";
                                }

                                ?>

                            </td>


                            <td>

                                <?php if (
                                    !empty($row["hinh_anh"])
                                ): ?>

                                    <img
                                        src="<?php
                                        echo htmlspecialchars(
                                            $row["hinh_anh"]
                                        );
                                        ?>"
                                        class="image-preview"
                                        alt="Ảnh thiết bị"
                                    >

                                <?php else: ?>

                                    Không có ảnh

                                <?php endif; ?>

                            </td>


                            <td class="actions">


                                <?php if ($is_admin): ?>


                                    <!-- XÓA -->

                                    <form
                                        method="POST"
                                        style="display:inline-block;"
                                        onsubmit="
                                            return confirm(
                                                'Bạn có chắc chắn muốn xóa thiết bị này?'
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
                                            value="<?php
                                            echo $row["id"];
                                            ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-delete"
                                        >
                                            Xóa
                                        </button>

                                    </form>


                                    <!-- SỬA -->

                                    <details>

                                        <summary
                                            class="btn btn-edit"
                                            style="margin-top:8px;"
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
                                                    value="<?php
                                                    echo $row["id"];
                                                    ?>"
                                                >


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Mã thiết bị
                                                    </label>

                                                    <input
                                                        type="text"
                                                        name="ma_thiet_bi"
                                                        maxlength="50"
                                                        required
                                                        value="<?php
                                                        echo htmlspecialchars(
                                                            $row["ma_thiet_bi"]
                                                        );
                                                        ?>"
                                                    >

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Tên thiết bị
                                                    </label>

                                                    <input
                                                        type="text"
                                                        name="ten_thiet_bi"
                                                        maxlength="150"
                                                        required
                                                        value="<?php
                                                        echo htmlspecialchars(
                                                            $row["ten_thiet_bi"]
                                                        );
                                                        ?>"
                                                    >

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Loại thiết bị
                                                    </label>

                                                    <select
                                                        name="loai_id"
                                                        required
                                                    >

                                                        <?php

                                                        $result_loai
                                                            ->data_seek(0);

                                                        while (
                                                            $loai =
                                                            $result_loai
                                                            ->fetch_assoc()
                                                        ):

                                                        ?>

                                                            <option
                                                                value="<?php
                                                                echo $loai["id"];
                                                                ?>"
                                                                <?php
                                                                echo (
                                                                    $loai["id"]
                                                                    ==
                                                                    $row["loai_id"]
                                                                )
                                                                    ? "selected"
                                                                    : "";
                                                                ?>
                                                            >
                                                                <?php
                                                                echo htmlspecialchars(
                                                                    $loai["ten_loai"]
                                                                );
                                                                ?>
                                                            </option>

                                                        <?php endwhile; ?>

                                                    </select>

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Giá thuê/ngày
                                                    </label>

                                                    <input
                                                        type="number"
                                                        name="gia_thue_ngay"
                                                        min="0"
                                                        step="1000"
                                                        required
                                                        value="<?php
                                                        echo $row["gia_thue_ngay"];
                                                        ?>"
                                                    >

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Giá trị thiết bị
                                                    </label>

                                                    <input
                                                        type="number"
                                                        name="gia_tri_thiet_bi"
                                                        min="0"
                                                        step="1000"
                                                        required
                                                        value="<?php
                                                        echo $row["gia_tri_thiet_bi"];
                                                        ?>"
                                                    >

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Số lượng tổng
                                                    </label>

                                                    <input
                                                        type="number"
                                                        name="so_luong_tong"
                                                        min="<?php
                                                        echo (
                                                            (int)
                                                            $row["so_luong_da_dat"]
                                                            +
                                                            (int)
                                                            $row["so_luong_dang_thue"]
                                                        );
                                                        ?>"
                                                        required
                                                        value="<?php
                                                        echo $row["so_luong_tong"];
                                                        ?>"
                                                    >

                                                    <small>
                                                        Không được nhỏ hơn
                                                        số lượng đang đặt
                                                        + đang thuê.
                                                    </small>

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Tình trạng
                                                    </label>

                                                    <select
                                                        name="tinh_trang"
                                                        required
                                                    >

                                                        <option
                                                            value="dang_ranh"
                                                            <?php
                                                            echo (
                                                                $row["tinh_trang"]
                                                                ===
                                                                "dang_ranh"
                                                            )
                                                                ? "selected"
                                                                : "";
                                                            ?>
                                                        >
                                                            Đang rảnh
                                                        </option>

                                                        <option
                                                            value="dang_thue"
                                                            <?php
                                                            echo (
                                                                $row["tinh_trang"]
                                                                ===
                                                                "dang_thue"
                                                            )
                                                                ? "selected"
                                                                : "";
                                                            ?>
                                                        >
                                                            Đang thuê
                                                        </option>

                                                        <option
                                                            value="hong"
                                                            <?php
                                                            echo (
                                                                $row["tinh_trang"]
                                                                ===
                                                                "hong"
                                                            )
                                                                ? "selected"
                                                                : "";
                                                            ?>
                                                        >
                                                            Hỏng
                                                        </option>

                                                        <option
                                                            value="bao_tri"
                                                            <?php
                                                            echo (
                                                                $row["tinh_trang"]
                                                                ===
                                                                "bao_tri"
                                                            )
                                                                ? "selected"
                                                                : "";
                                                            ?>
                                                        >
                                                            Bảo trì
                                                        </option>

                                                    </select>

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Hình ảnh
                                                    </label>

                                                    <input
                                                        type="text"
                                                        name="hinh_anh"
                                                        maxlength="255"
                                                        value="<?php
                                                        echo htmlspecialchars(
                                                            $row["hinh_anh"]
                                                        );
                                                        ?>"
                                                    >

                                                </div>


                                                <div
                                                    class="form-group"
                                                >

                                                    <label>
                                                        Mô tả
                                                    </label>

                                                    <textarea
                                                        name="mo_ta"
                                                    ><?php
                                                    echo htmlspecialchars(
                                                        $row["mo_ta"]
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


                                <?php else: ?>

                                    <span>
                                        Chỉ được xem
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>


                <?php else: ?>

                    <tr>

                        <td
                            colspan="14"
                            class="empty"
                        >
                            Chưa có thiết bị nào.

                        </td>

                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>


    <!-- NÚT QUAY LẠI -->

    <?php if ($is_admin): ?>

        <a
            href="admin.php"
            class="btn btn-back"
        >
            Quay lại Admin
        </a>

    <?php else: ?>

        <a
            href="nhanvien.php"
            class="btn btn-back"
        >
            Quay lại trang Nhân viên
        </a>

    <?php endif; ?>


</div>


</body>

</html>

<?php

$conn->close();

?>