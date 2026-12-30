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
    exit("Bạn không có quyền xem danh sách hợp đồng.");
}

function hHopDong($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function tienHopDong($value): string
{
    return number_format((float) $value, 0, ",", ".") . " đ";
}

function ngayHopDong($value, bool $coGio = false): string
{
    if (!$value || $value === "0000-00-00") {
        return "—";
    }
    $time = strtotime((string) $value);
    return $time ? date($coGio ? "d/m/Y H:i" : "d/m/Y", $time) : "—";
}

$tuKhoa = trim((string) ($_GET["q"] ?? ""));
$boLoc = (string) ($_GET["trang_thai"] ?? "tat_ca");
if (!in_array($boLoc, ["tat_ca", "dang_thue", "da_tra"], true)) {
    $boLoc = "tat_ca";
}

$where = [];
$params = [];
$types = "";
if ($tuKhoa !== "") {
    $where[] = "(hd.ma_hop_dong LIKE ? OR u.ho_ten LIKE ? OR kt.so_dien_thoai LIKE ? OR kt.cmnd_cccd LIKE ?)";
    $like = "%" . $tuKhoa . "%";
    array_push($params, $like, $like, $like, $like);
    $types .= "ssss";
}
if ($boLoc !== "tat_ca") {
    $where[] = "hd.trang_thai = ?";
    $params[] = $boLoc;
    $types .= "s";
}
$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT
        hd.id,
        hd.ma_hop_dong,
        hd.ngay_bat_dau,
        hd.ngay_ket_thuc,
        hd.tien_thue,
        hd.tien_dat_coc,
        hd.trang_thai,
        hd.ghi_chu,
        kt.so_dien_thoai,
        kt.cmnd_cccd,
        u.ho_ten,
        (SELECT hdn.id FROM hoa_don hdn WHERE hdn.hop_dong_id = hd.id ORDER BY hdn.id DESC LIMIT 1) AS hoa_don_id,
        (SELECT hdn.ma_hoa_don FROM hoa_don hdn WHERE hdn.hop_dong_id = hd.id ORDER BY hdn.id DESC LIMIT 1) AS ma_hoa_don
    FROM hop_dong hd
    INNER JOIN khach_thue kt ON hd.khach_thue_id = kt.id
    INNER JOIN users u ON kt.user_id = u.id
    $whereSql
    ORDER BY hd.id DESC
    LIMIT 300
";

$danhSach = [];
$loi = "";
try {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Không thể chuẩn bị truy vấn hợp đồng.");
    }
    if ($params) {
        $bindArgs = [$types];
        foreach ($params as $key => &$value) {
            $bindArgs[] = &$value;
        }
        call_user_func_array([$stmt, "bind_param"], $bindArgs);
        unset($value);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $danhSach[] = $row;
    }
    $stmt->close();
} catch (Throwable $e) {
    error_log("Lỗi quản lý hợp đồng: " . $e->getMessage());
    $loi = "Không thể tải danh sách hợp đồng. Hãy kiểm tra kết nối và cấu trúc cơ sở dữ liệu.";
}

$chiTietTheoHopDong = [];
if ($danhSach) {
    $ids = array_map(static fn($row) => (int) $row["id"], $danhSach);
    $placeholders = implode(",", array_fill(0, count($ids), "?"));
    $sqlCT = "
        SELECT ct.hop_dong_id, ct.so_luong, ct.don_gia, ct.so_ngay, ct.thanh_tien,
               tb.ma_thiet_bi, tb.ten_thiet_bi
        FROM chi_tiet_hop_dong ct
        INNER JOIN thiet_bi tb ON tb.id = ct.thiet_bi_id
        WHERE ct.hop_dong_id IN ($placeholders)
        ORDER BY ct.hop_dong_id DESC, ct.id ASC
    ";
    try {
        $stmtCT = $conn->prepare($sqlCT);
        if (!$stmtCT) {
            throw new Exception("Không thể chuẩn bị chi tiết hợp đồng.");
        }
        $typesCT = str_repeat("i", count($ids));
        $bindArgsCT = [$typesCT];
        foreach ($ids as $key => &$idValue) {
            $bindArgsCT[] = &$idValue;
        }
        call_user_func_array([$stmtCT, "bind_param"], $bindArgsCT);
        unset($idValue);
        $stmtCT->execute();
        $resultCT = $stmtCT->get_result();
        while ($item = $resultCT->fetch_assoc()) {
            $id = (int) $item["hop_dong_id"];
            $chiTietTheoHopDong[$id][] = $item;
        }
        $stmtCT->close();
    } catch (Throwable $e) {
        error_log("Lỗi tải chi tiết hợp đồng: " . $e->getMessage());
        $loi = "Đã tải được hợp đồng nhưng chưa thể tải chi tiết thiết bị. Hãy kiểm tra bảng chi_tiet_hop_dong.";
    }
}

$conn->close();
$tenNguoiDung = $_SESSION["ho_ten"] ?? ($vaiTro === "admin" ? "Quản trị viên" : "Nhân viên");
$trangChu = $vaiTro === "admin" ? "admin.php" : "nhanvien.php";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản lý hợp đồng</title>
<style>
:root{--primary:#1769d2;--primary-dark:#1255ad;--green:#087b49;--ink:#172b4d;--muted:#64748b;--line:#e2e8f0;--surface:#fff;--bg:#f3f6fb}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Arial,sans-serif;color:var(--ink)}
.topbar{background:linear-gradient(115deg,#123b70,#1769d2);color:#fff;padding:22px max(22px,calc((100% - 1320px)/2));display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.topbar h1{margin:0 0 6px;font-size:25px}.topbar p{margin:0;color:#dbeafe;font-size:14px}.user{font-size:14px;color:#eaf2ff}
.container{max-width:1320px;margin:26px auto;padding:0 20px}.panel{background:#fff;border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:20px;box-shadow:0 5px 18px rgba(15,23,42,.045)}
.panel h2{margin:0 0 8px;font-size:20px}.sub{color:var(--muted);line-height:1.55;margin:0 0 18px;font-size:14px}
.filters{display:grid;grid-template-columns:minmax(220px,1fr) 220px auto auto;gap:10px;align-items:center}.filters input,.filters select{height:44px;width:100%;padding:0 13px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;font-size:14px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:10px 15px;border:0;border-radius:8px;background:var(--primary);color:#fff;text-decoration:none;font-weight:700;font-size:14px;cursor:pointer;white-space:nowrap}.btn:hover{background:var(--primary-dark)}.btn.secondary{background:#64748b}.btn.green{background:var(--green)}.btn.small{min-height:34px;padding:7px 11px;font-size:13px}
.table-wrap{overflow-x:auto}table{width:100%;min-width:1050px;border-collapse:separate;border-spacing:0}th,td{padding:13px 12px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top;font-size:14px}th{background:#eef4fb;color:#263d5b;font-size:13px;white-space:nowrap}tbody tr:hover{background:#f8fbff}td:first-child,th:first-child{border-left:1px solid var(--line)}td:last-child,th:last-child{border-right:1px solid var(--line)}thead th{border-top:1px solid var(--line)}
.badge{display:inline-flex;padding:6px 9px;border-radius:999px;font-weight:700;font-size:12px;white-space:nowrap;background:#e2e8f0;color:#334155}.badge.active{background:#dcfce7;color:#166534}.badge.returned{background:#dbeafe;color:#1d4ed8}.money{font-weight:700;white-space:nowrap}.muted{font-size:12px;color:var(--muted)}.devices{margin:0;padding-left:18px}.devices li{margin-bottom:6px;line-height:1.45}.empty,.error{padding:24px;text-align:center;border-radius:9px}.empty{color:var(--muted);background:#f8fafc}.error{color:#991b1b;background:#fee2e2;margin-bottom:15px}.actions{display:flex;gap:8px;flex-wrap:wrap}.back{margin:5px 0 30px}
@media(max-width:850px){.filters{grid-template-columns:1fr 1fr}.filters .btn{width:100%}}@media(max-width:560px){.filters{grid-template-columns:1fr}.topbar{padding:18px}.container{padding:0 12px;margin-top:15px}.panel{padding:16px}}
</style>
</head>
<body>
<header class="topbar"><div><h1>Quản lý hợp đồng</h1><p>Theo dõi thời hạn thuê, khách thuê, thiết bị và hóa đơn liên quan.</p></div><div class="user">Xin chào, <strong><?= hHopDong($tenNguoiDung) ?></strong></div></header>
<main class="container">
<section class="panel">
<h2>Tra cứu hợp đồng</h2>
<p class="sub">Tìm theo mã hợp đồng, tên khách thuê, số điện thoại hoặc CCCD. Trang này dùng để tra cứu; không tự thay đổi trạng thái hợp đồng hay tồn kho.</p>
<form class="filters" method="GET">
<input type="search" name="q" value="<?= hHopDong($tuKhoa) ?>" placeholder="Nhập mã hợp đồng, tên, SĐT hoặc CCCD...">
<select name="trang_thai"><option value="tat_ca" <?= $boLoc === "tat_ca" ? "selected" : "" ?>>Tất cả trạng thái</option><option value="dang_thue" <?= $boLoc === "dang_thue" ? "selected" : "" ?>>Đang thuê</option><option value="da_tra" <?= $boLoc === "da_tra" ? "selected" : "" ?>>Đã trả</option></select>
<button class="btn" type="submit">Tìm kiếm</button><a class="btn secondary" href="quan_ly_hop_dong.php">Xóa lọc</a>
</form>
</section>
<section class="panel">
<h2>Danh sách hợp đồng <span class="muted">(tối đa 300 dòng mới nhất)</span></h2>
<?php if ($loi !== ""): ?><div class="error"><?= hHopDong($loi) ?></div><?php endif; ?>
<?php if ($danhSach): ?>
<div class="table-wrap"><table><thead><tr><th>Mã hợp đồng</th><th>Khách thuê</th><th>Thời hạn</th><th>Thiết bị</th><th>Tiền thuê</th><th>Tiền cọc</th><th>Trạng thái</th><th>Liên kết</th></tr></thead><tbody>
<?php foreach ($danhSach as $hd): $id = (int)$hd["id"]; $chiTiet = $chiTietTheoHopDong[$id] ?? []; $status = (string)$hd["trang_thai"]; $label = $status === "dang_thue" ? "Đang thuê" : ($status === "da_tra" ? "Đã trả" : $status); $badge = $status === "dang_thue" ? "active" : ($status === "da_tra" ? "returned" : ""); ?>
<tr>
<td><strong><?= hHopDong($hd["ma_hop_dong"]) ?></strong><br><span class="muted">ID: <?= $id ?></span></td>
<td><strong><?= hHopDong($hd["ho_ten"]) ?></strong><br><span class="muted">SĐT: <?= hHopDong($hd["so_dien_thoai"]) ?><br>CCCD: <?= hHopDong($hd["cmnd_cccd"]) ?></span></td>
<td>Nhận: <strong><?= ngayHopDong($hd["ngay_bat_dau"]) ?></strong><br>Trả: <strong><?= ngayHopDong($hd["ngay_ket_thuc"]) ?></strong></td>
<td><?php if ($chiTiet): ?><ul class="devices"><?php foreach ($chiTiet as $item): ?><li><strong><?= hHopDong($item["ten_thiet_bi"]) ?></strong> <span class="muted">(<?= hHopDong($item["ma_thiet_bi"]) ?>)</span><br><?= (int)$item["so_luong"] ?> × <?= tienHopDong($item["don_gia"]) ?>/ngày · <?= (int)$item["so_ngay"] ?> ngày</li><?php endforeach; ?></ul><?php else: ?><span class="muted">Chưa có chi tiết thiết bị.</span><?php endif; ?></td>
<td class="money"><?= tienHopDong($hd["tien_thue"]) ?></td><td><?= tienHopDong($hd["tien_dat_coc"]) ?></td>
<td><span class="badge <?= $badge ?>"><?= hHopDong($label) ?></span><?php if (!empty($hd["ghi_chu"])): ?><br><span class="muted">Có ghi chú</span><?php endif; ?></td>
<td><div class="actions"><?php if (!empty($hd["hoa_don_id"])): ?><a class="btn small" href="chi_tiet_hoa_don.php?id=<?= (int)$hd["hoa_don_id"] ?>">Xem hóa đơn</a><?php endif; ?><?php if ($status === "dang_thue"): ?><a class="btn small green" href="nhan_tra_thiet_bi.php">Nhận trả</a><?php endif; ?></div><?php if (empty($hd["hoa_don_id"])): ?><span class="muted">Chưa có hóa đơn liên kết.</span><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty">Không tìm thấy hợp đồng phù hợp.</div><?php endif; ?>
</section>
<div class="back"><a class="btn secondary" href="<?= hHopDong($trangChu) ?>">Quay lại trang <?= $vaiTro === "admin" ? "Admin" : "Nhân viên" ?></a><a class="btn secondary" href="quan_ly_hoa_don.php">Quản lý hóa đơn</a></div>
</main>
</body>
</html>
