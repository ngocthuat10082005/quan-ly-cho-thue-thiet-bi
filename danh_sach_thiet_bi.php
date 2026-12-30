<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["vai_tro"] ?? "") !== "khachthue") {
    http_response_code(403);
    die("Trang này chỉ dành cho tài khoản khách thuê.");
}

function hDanhSach($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function hienThiTinhTrang(string $tinhTrang): string
{
    switch ($tinhTrang) {
        case "dang_ranh":
            return "Có thể thuê";
        case "dang_thue":
            return "Có thiết bị đang được thuê";
        case "hong":
            return "Hỏng";
        case "bao_tri":
            return "Đang bảo trì";
        default:
            return "Chưa xác định";
    }
}

// Lấy danh sách loại thiết bị trực tiếp từ database.
// Vì vậy, loại mới do quản trị viên thêm sẽ tự xuất hiện trong bộ lọc.
$categories = [];
$sqlCategories = "SELECT id, ten_loai FROM loai_thiet_bi ORDER BY ten_loai ASC";
$resultCategories = $conn->query($sqlCategories);

if (!$resultCategories) {
    die("Không thể tải danh mục thiết bị: " . $conn->error);
}

while ($category = $resultCategories->fetch_assoc()) {
    $categories[] = $category;
}
$resultCategories->free();

// Từ khóa tìm kiếm theo tên thiết bị. Dùng trim để bỏ khoảng trắng thừa ở hai đầu.
$tenThietBi = trim((string)($_GET["ten_thiet_bi"] ?? ""));
$tenThietBiPattern = "%" . $tenThietBi . "%";

// Chỉ chấp nhận mã loại là số nguyên và phải tồn tại trong danh mục.
$loaiId = 0;
if (isset($_GET["loai_id"]) && ctype_digit((string)$_GET["loai_id"])) {
    $requestedLoaiId = (int)$_GET["loai_id"];
    foreach ($categories as $category) {
        if ((int)$category["id"] === $requestedLoaiId) {
            $loaiId = $requestedLoaiId;
            break;
        }
    }
}

$sql = "
    SELECT
        tb.id,
        tb.ma_thiet_bi,
        tb.ten_thiet_bi,
        tb.mo_ta,
        tb.gia_thue_ngay,
        tb.so_luong_tong,
        tb.so_luong_da_dat,
        tb.so_luong_dang_thue,
        tb.so_luong_hong,
        tb.tinh_trang,
        tb.hinh_anh,
        lt.ten_loai,
        (
            tb.so_luong_tong
            - tb.so_luong_da_dat
            - tb.so_luong_dang_thue
            - tb.so_luong_hong
        ) AS so_luong_co_the_thue
    FROM thiet_bi tb
    INNER JOIN loai_thiet_bi lt ON tb.loai_id = lt.id
    WHERE
        (
            tb.so_luong_tong
            - tb.so_luong_da_dat
            - tb.so_luong_dang_thue
            - tb.so_luong_hong
        ) > 0
        AND tb.tinh_trang NOT IN ('hong', 'bao_tri')
";

// Kết hợp tìm kiếm tên và lọc loại; điều kiện được bỏ qua khi người dùng để trống.
$sql .= "
        AND (? = 0 OR tb.loai_id = ?)
        AND (? = '' OR tb.ten_thiet_bi LIKE ?)
";
$sql .= " ORDER BY tb.ten_thiet_bi ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Không thể chuẩn bị truy vấn thiết bị: " . $conn->error);
}

$stmt->bind_param("iiss", $loaiId, $loaiId, $tenThietBi, $tenThietBiPattern);

if (!$stmt->execute()) {
    die("Không thể tải danh sách thiết bị: " . $stmt->error);
}

$result = $stmt->get_result();
if (!$result) {
    die("Không thể đọc danh sách thiết bị. Vui lòng kiểm tra cấu hình MySQL.");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thiết bị cho thuê</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        .header { background: #087b49; color: white; padding: 25px 30px; }
        .header h1 { margin: 0 0 10px; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .welcome { background: white; padding: 20px; border-radius: 10px; margin-bottom: 18px; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
        .welcome h2 { margin-top: 0; }
        .filter-bar { background: white; padding: 18px 20px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,.07); display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .filter-bar label { font-weight: bold; }
        .filter-hint { color: #64748b; font-size: 13px; flex-basis: 100%; }
        .filter-bar input[type="search"], .filter-bar select { min-width: 220px; max-width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; background: white; font-size: 15px; }
        .products { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; }
        .product { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,.08); display: flex; flex-direction: column; }
        /* Khung ảnh đồng nhất cho mọi thiết bị */
        .product-image-frame {
            width: 100%;
            height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #eef1f4;
        }
        .product-image-frame .product-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            padding: 10px;
        }
        .product-image-frame .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eef1f4;
            color: #64748b;
        }
        /* CSS display:flex ở placeholder không được làm mất tác dụng hidden */
        .product-image-frame .product-image[hidden],
        .product-image-frame .no-image[hidden] {
            display: none !important;
        }
        .product-info { padding: 20px; display: flex; flex-direction: column; flex: 1; }
        .product-info h2 { font-size: 20px; margin: 0 0 10px; }
        .category { color: #666; font-size: 14px; }
        .price { color: #087b49; font-size: 22px; font-weight: bold; margin: 15px 0; }
        .quantity { background: #e8f5ee; padding: 10px; border-radius: 6px; margin-top: 12px; }
        .status { font-size: 14px; color: #087b49; margin-top: 4px; }
        .product-actions { display: flex; gap: 9px; margin-top: 16px; }
        .btn { display: inline-block; text-align: center; background: #087b49; color: white; padding: 10px 14px; border-radius: 6px; text-decoration: none; flex: 1; font-weight: bold; font-size: 14px; border: 0; cursor: pointer; }
        .btn:hover { background: #065f38; }
        .btn-detail { background: #475569; }
        .btn-detail:hover { background: #334155; }
        .empty { background: white; padding: 30px; border-radius: 10px; text-align: center; color: #666; grid-column: 1 / -1; }
        .navigation { margin-top: 25px; }
        .navigation .btn { flex: initial; margin-right: 8px; }
        .btn-secondary { background: #666; }
        .btn-secondary:hover { background: #4b5563; }
        @media (max-width: 900px) { .products { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .products { grid-template-columns: 1fr; } .product-actions { flex-direction: column; } .filter-bar { align-items: stretch; } .filter-bar input[type="search"], .filter-bar select { width: 100%; } }
    </style>
</head>
<body>
<div class="header">
    <h1>Thiết bị cho thuê</h1>
    <div>Chào khách hàng: <strong><?php echo hDanhSach($_SESSION["ho_ten"] ?? "Khách thuê"); ?></strong></div>
</div>
<div class="container">
    <div class="welcome">
        <h2>Danh mục thiết bị</h2>
        <p>Xem thông tin, giá thuê và số lượng thiết bị hiện còn có thể thuê.</p>
    </div>

    <form class="filter-bar" method="GET" action="danh_sach_thiet_bi.php">
        <label for="ten_thiet_bi">Tìm theo tên thiết bị:</label>
        <input
            type="search"
            name="ten_thiet_bi"
            id="ten_thiet_bi"
            placeholder="Nhập tên thiết bị cần tìm..."
            value="<?php echo hDanhSach($tenThietBi); ?>"
            maxlength="150"
        >

        <label for="loai_id">Loại thiết bị:</label>
        <select name="loai_id" id="loai_id">
            <option value="0">Tất cả loại thiết bị</option>
            <?php foreach ($categories as $category): ?>
                <?php $categoryId = (int)$category["id"]; ?>
                <option value="<?php echo $categoryId; ?>" <?php echo ($loaiId === $categoryId) ? "selected" : ""; ?>>
                    <?php echo hDanhSach($category["ten_loai"]); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="filter-hint" aria-live="polite">Kết quả sẽ tự động cập nhật khi bạn nhập tên hoặc chọn loại thiết bị.</span>
        <noscript><button type="submit" class="btn">Tìm kiếm / lọc</button></noscript>
        <?php if ($loaiId > 0 || $tenThietBi !== ""): ?>
            <a href="danh_sach_thiet_bi.php" class="btn btn-secondary">Xóa tìm kiếm và bộ lọc</a>
        <?php endif; ?>
    </form>

    <div class="products" id="productsContainer" aria-live="polite">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <?php $idThietBi = (int)$row["id"]; ?>
                <article class="product">
                    <div class="product-image-frame">
                        <?php if (!empty($row["hinh_anh"])): ?>
                            <img
                                class="product-image"
                                src="<?php echo hDanhSach($row["hinh_anh"]); ?>"
                                alt="<?php echo hDanhSach($row["ten_thiet_bi"]); ?>"
                                onerror="this.hidden=true; this.nextElementSibling.hidden=false;"
                            >
                            <div class="no-image" hidden>Không tải được hình ảnh</div>
                        <?php else: ?>
                            <div class="no-image">Chưa có hình ảnh</div>
                        <?php endif; ?>
                    </div>

                    <div class="product-info">
                        <h2><?php echo hDanhSach($row["ten_thiet_bi"]); ?></h2>
                        <div class="category">Loại: <?php echo hDanhSach($row["ten_loai"]); ?></div>
                        <p>Mã thiết bị: <strong><?php echo hDanhSach($row["ma_thiet_bi"]); ?></strong></p>
                        <div class="price">
                            <?php echo number_format((float)$row["gia_thue_ngay"], 0, ",", "."); ?> đ/ngày
                        </div>
                        <?php if (!empty($row["mo_ta"])): ?>
                            <p><?php echo nl2br(hDanhSach($row["mo_ta"])); ?></p>
                        <?php endif; ?>
                        <div class="quantity">
                            Số lượng có thể thuê: <strong><?php echo (int)$row["so_luong_co_the_thue"]; ?></strong>
                            <div class="status"><?php echo hDanhSach(hienThiTinhTrang((string)$row["tinh_trang"])); ?></div>
                        </div>
                        <div class="product-actions">
                            <a class="btn" href="tao_don_dat_thue.php?thiet_bi_id=<?php echo $idThietBi; ?>">Đặt thuê</a>
                            <a class="btn btn-detail" href="chi_tiet_thiet_bi.php?id=<?php echo $idThietBi; ?>">Xem chi tiết</a>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty">
                <?php if ($tenThietBi !== "" && $loaiId > 0): ?>
                    <h3>Không tìm thấy thiết bị phù hợp</h3>
                    <p>Không có thiết bị khả dụng khớp với tên tìm kiếm và loại thiết bị đã chọn.</p>
                <?php elseif ($tenThietBi !== ""): ?>
                    <h3>Không tìm thấy thiết bị có tên phù hợp</h3>
                    <p>Vui lòng kiểm tra lại từ khóa hoặc thử tên thiết bị khác.</p>
                <?php elseif ($loaiId > 0): ?>
                    <h3>Không có thiết bị khả dụng thuộc loại này</h3>
                    <p>Vui lòng chọn loại thiết bị khác hoặc xóa bộ lọc.</p>
                <?php else: ?>
                    <h3>Hiện chưa có thiết bị khả dụng</h3>
                    <p>Vui lòng quay lại sau hoặc liên hệ cửa hàng.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="navigation">
        <a href="khachthue.php" class="btn">Trang khách thuê</a>
        <a href="logout.php" class="btn btn-secondary">Đăng xuất</a>
    </div>
</div>
<script>
(() => {
    const filterForm = document.querySelector('.filter-bar');
    const searchInput = document.getElementById('ten_thiet_bi');
    const categorySelect = document.getElementById('loai_id');
    const productsContainer = document.getElementById('productsContainer');

    if (!filterForm || !searchInput || !categorySelect || !productsContainer) {
        return;
    }

    let debounceTimer = null;
    let activeController = null;
    let latestRequestId = 0;

    async function filterProducts() {
        const params = new URLSearchParams();
        const keyword = searchInput.value.trim();
        const categoryId = categorySelect.value;

        if (keyword !== '') {
            params.set('ten_thiet_bi', keyword);
        }
        if (categoryId !== '' && categoryId !== '0') {
            params.set('loai_id', categoryId);
        }

        const requestUrl = new URL(filterForm.action, window.location.href);
        requestUrl.search = params.toString();

        // Hủy yêu cầu cũ nếu người dùng tiếp tục gõ trước khi yêu cầu trước hoàn tất.
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        const requestId = ++latestRequestId;

        try {
            const response = await fetch(requestUrl.toString(), {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeController.signal
            });

            if (!response.ok) {
                throw new Error('Không thể tải kết quả tìm kiếm.');
            }

            const html = await response.text();
            const parsedDocument = new DOMParser().parseFromString(html, 'text/html');
            const newProducts = parsedDocument.getElementById('productsContainer');

            if (!newProducts) {
                throw new Error('Không tìm thấy danh sách thiết bị trong kết quả trả về.');
            }

            // Chỉ áp dụng kết quả của yêu cầu mới nhất để tránh hiển thị sai thứ tự.
            if (requestId !== latestRequestId) {
                return;
            }

            productsContainer.innerHTML = newProducts.innerHTML;
            window.history.replaceState({}, '', requestUrl.pathname + requestUrl.search);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
            }
        }
    }

    // Chờ 200 ms sau lần gõ cuối để tránh gửi quá nhiều truy vấn khi gõ nhanh.
    searchInput.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(filterProducts, 200);
    });

    // Khi đổi loại thiết bị, lọc ngay lập tức và vẫn giữ từ khóa đang nhập.
    categorySelect.addEventListener('change', () => {
        window.clearTimeout(debounceTimer);
        filterProducts();
    });

    // Hỗ trợ nhấn Enter và trường hợp trình duyệt không chạy JavaScript.
    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        filterProducts();
    });
})();
</script>
</body>
</html>
<?php
$result->free();
$stmt->close();
$conn->close();
?>
