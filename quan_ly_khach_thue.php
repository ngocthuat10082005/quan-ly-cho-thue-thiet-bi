<?php
session_start();
require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION["user_id"], $_SESSION["vai_tro"])) {
    header("Location: login.php");
    exit;
}

$vaiTro = (string) $_SESSION["vai_tro"];
if (!in_array($vaiTro, ["admin", "nhanvien"], true)) {
    http_response_code(403);
    exit("Bạn không có quyền xem danh sách khách thuê.");
}

function hKhach($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$tuKhoa = trim((string) ($_GET["q"] ?? ""));
$danhSach = [];
$loi = "";

$sql = "
    SELECT
        kt.id,
        kt.so_dien_thoai,
        kt.cmnd_cccd,
        kt.dia_chi,
        u.ho_ten
    FROM khach_thue kt
    INNER JOIN users u ON u.id = kt.user_id
    WHERE (
        ? = ''
        OR u.ho_ten LIKE CONCAT('%', ?, '%')
        OR kt.so_dien_thoai LIKE CONCAT('%', ?, '%')
        OR kt.cmnd_cccd LIKE CONCAT('%', ?, '%')
    )
    ORDER BY u.ho_ten ASC, kt.id DESC
    LIMIT 500
";

try {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Không thể chuẩn bị truy vấn khách thuê.");
    }
    $stmt->bind_param("ssss", $tuKhoa, $tuKhoa, $tuKhoa, $tuKhoa);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $danhSach[] = $row;
    }
    $stmt->close();
} catch (Throwable $e) {
    error_log("Lỗi quản lý khách thuê: " . $e->getMessage());
    $loi = "Không thể tải danh sách khách thuê. Hãy kiểm tra kết nối và cấu trúc bảng khách thuê.";
}
$conn->close();
$tenNguoiDung = $_SESSION["ho_ten"] ?? "Người dùng";
$trangChu = $vaiTro === "admin" ? "admin.php" : "nhanvien.php";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản lý khách thuê</title>
<style>
:root{--primary:#1769d2;--primary-dark:#1255ad;--ink:#172b4d;--muted:#64748b;--line:#e2e8f0;--bg:#f3f6fb}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Arial,sans-serif;color:var(--ink)}
.topbar{background:linear-gradient(115deg,#123b70,#1769d2);color:#fff;padding:22px max(22px,calc((100% - 1200px)/2));display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}.topbar h1{margin:0 0 6px;font-size:25px}.topbar p{margin:0;color:#dbeafe;font-size:14px}.user{font-size:14px;color:#eaf2ff}
.container{max-width:1200px;margin:26px auto;padding:0 20px}.panel{background:#fff;border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:20px;box-shadow:0 5px 18px rgba(15,23,42,.045)}.panel h2{margin:0 0 8px;font-size:20px}.sub{margin:0 0 18px;color:var(--muted);font-size:14px;line-height:1.55}
.search{display:flex;gap:10px;flex-wrap:wrap}.search input{flex:1;min-width:240px;height:44px;padding:0 13px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:10px 15px;border:0;border-radius:8px;background:var(--primary);color:white;text-decoration:none;font-weight:700;font-size:14px;cursor:pointer;white-space:nowrap}.btn:hover{background:var(--primary-dark)}.btn.secondary{background:#64748b}.btn.green{background:#087b49}
.table-wrap{overflow-x:auto}table{width:100%;min-width:780px;border-collapse:separate;border-spacing:0}th,td{padding:13px 12px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top;font-size:14px}th{background:#eef4fb;color:#263d5b;font-size:13px;white-space:nowrap}tbody tr:hover{background:#f8fbff}td:first-child,th:first-child{border-left:1px solid var(--line)}td:last-child,th:last-child{border-right:1px solid var(--line)}thead th{border-top:1px solid var(--line)}.muted{font-size:12px;color:var(--muted)}.empty,.error{padding:24px;text-align:center;border-radius:9px}.empty{background:#f8fafc;color:var(--muted)}.error{background:#fee2e2;color:#991b1b;margin-bottom:15px}.actions{display:flex;gap:9px;flex-wrap:wrap}.note{padding:13px 15px;background:#eff6ff;color:#1e40af;border-radius:9px;font-size:13px;line-height:1.55;margin-top:16px}
@media(max-width:600px){.container{padding:0 12px;margin-top:15px}.panel{padding:16px}.topbar{padding:18px}.search .btn{width:100%}}
</style>
</head>
<body>
<header class="topbar"><div><h1>Quản lý khách thuê</h1><p>Tra cứu hồ sơ khách hàng theo tên, số điện thoại hoặc CCCD.</p></div><div class="user">Xin chào, <strong><?= hKhach($tenNguoiDung) ?></strong></div></header>
<main class="container">
<section class="panel">
<h2>Danh sách khách thuê</h2>
<p class="sub">Trang này hỗ trợ tra cứu thông tin hồ sơ khách thuê. Không có thao tác xóa tài khoản hoặc thay đổi thông tin cá nhân để tránh ảnh hưởng dữ liệu thuê và hợp đồng đã phát sinh.</p>
<form method="GET" class="search"><input type="search" name="q" value="<?= hKhach($tuKhoa) ?>" placeholder="Nhập họ tên, số điện thoại hoặc CCCD..."><button type="submit" class="btn">Tìm kiếm</button><a class="btn secondary" href="quan_ly_khach_thue.php">Xóa lọc</a></form>
<div class="note">Khách thuê mới đến cửa hàng có thể được tạo hồ sơ từ chức năng <strong>Tạo khách thuê tại quầy</strong>. Khi khách đã có số điện thoại, nhân viên nên tra cứu hồ sơ hiện tại để tránh tạo trùng.</div>
</section>
<section class="panel">
<h2>Kết quả tra cứu <span class="muted">(<?= count($danhSach) ?> khách thuê)</span></h2>
<?php if ($loi !== ""): ?><div class="error"><?= hKhach($loi) ?></div><?php endif; ?>
<?php if ($danhSach): ?>
<div class="table-wrap"><table><thead><tr><th>STT</th><th>Họ tên khách thuê</th><th>Số điện thoại</th><th>CMND/CCCD</th><th>Địa chỉ</th></tr></thead><tbody>
<?php foreach ($danhSach as $i => $khach): ?><tr><td><?= $i + 1 ?></td><td><strong><?= hKhach($khach["ho_ten"]) ?></strong><br><span class="muted">Mã khách: <?= (int)$khach["id"] ?></span></td><td><?= hKhach($khach["so_dien_thoai"]) ?></td><td><?= hKhach($khach["cmnd_cccd"]) ?></td><td><?= hKhach($khach["dia_chi"] ?: "Chưa cập nhật") ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty">Không tìm thấy khách thuê phù hợp.</div><?php endif; ?>
</section>
<div class="actions"><a class="btn green" href="tao_khach_tai_quay.php">Tạo khách thuê tại quầy</a><a class="btn secondary" href="<?= hKhach($trangChu) ?>">Quay lại trang <?= $vaiTro === "admin" ? "Admin" : "Nhân viên" ?></a></div>
</main>
</body>
</html>
