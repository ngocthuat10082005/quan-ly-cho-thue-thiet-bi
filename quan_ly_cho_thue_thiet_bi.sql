-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 20, 2026 lúc 06:02 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `quan_ly_cho_thue_thiet_bi`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `boi_thuong`
--

CREATE TABLE `boi_thuong` (
  `id` int(11) NOT NULL,
  `tra_thiet_bi_id` int(11) NOT NULL,
  `ly_do` text NOT NULL,
  `so_tien` decimal(15,2) NOT NULL DEFAULT 0.00,
  `trang_thai` enum('chua_thu','da_thu','khau_tru_coc') NOT NULL DEFAULT 'chua_thu',
  `phuong_thuc_thu` enum('tien_mat','chuyen_khoan','khau_tru_coc') DEFAULT NULL,
  `ngay_thu` datetime DEFAULT NULL,
  `nhan_vien_thu` int(11) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `boi_thuong`
--

INSERT INTO `boi_thuong` (`id`, `tra_thiet_bi_id`, `ly_do`, `so_tien`, `trang_thai`, `phuong_thuc_thu`, `ngay_thu`, `nhan_vien_thu`, `ghi_chu`, `ngay_tao`) VALUES
(1, 2, 'Hỏng nhẹ: 1', 100000.00, 'da_thu', 'tien_mat', '2026-10-26 11:09:52', 1, 'Kiểm thử trả hàng có 1 chiếc hỏng nhẹ.', '2026-10-18 03:17:02'),
(2, 4, 'Hỏng nhẹ: 1', 50000.00, 'da_thu', 'tien_mat', '2026-11-02 18:10:29', 6, 'Kiểm thử thiết bị hỏng nhẹ', '2026-11-02 11:01:31'),
(3, 5, 'Bị mất: 1', 10000000.00, 'chua_thu', NULL, NULL, NULL, 'Kiểm thử thiết bị bị mất', '2026-11-02 11:11:31'),
(4, 6, 'Hỏng nhẹ: 1', 50000.00, 'da_thu', 'khau_tru_coc', '2026-11-05 18:02:37', 6, 'Kiểm thử khấu trừ tiền đặt cọc', '2026-11-05 11:01:25');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_dat_thue`
--

CREATE TABLE `chi_tiet_dat_thue` (
  `id` int(11) NOT NULL,
  `dat_thue_id` int(11) NOT NULL,
  `thiet_bi_id` int(11) NOT NULL,
  `so_luong` int(11) NOT NULL DEFAULT 1,
  `don_gia_thue` decimal(15,2) NOT NULL DEFAULT 0.00,
  `so_ngay` int(11) NOT NULL DEFAULT 1,
  `thanh_tien` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_dat_thue`
--

INSERT INTO `chi_tiet_dat_thue` (`id`, `dat_thue_id`, `thiet_bi_id`, `so_luong`, `don_gia_thue`, `so_ngay`, `thanh_tien`) VALUES
(1, 1, 2, 2, 250000.00, 1, 500000.00),
(2, 2, 2, 2, 250000.00, 1, 500000.00),
(3, 3, 2, 2, 250000.00, 1, 500000.00),
(4, 4, 2, 1, 250000.00, 1, 250000.00),
(5, 5, 2, 1, 250000.00, 1, 250000.00),
(6, 5, 3, 2, 150000.00, 1, 300000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_hoa_don`
--

CREATE TABLE `chi_tiet_hoa_don` (
  `id` int(11) NOT NULL,
  `hoa_don_id` int(11) NOT NULL,
  `thiet_bi_id` int(11) NOT NULL,
  `so_luong` int(11) NOT NULL DEFAULT 1,
  `don_gia` decimal(15,2) NOT NULL DEFAULT 0.00,
  `so_ngay` int(11) NOT NULL DEFAULT 1,
  `thanh_tien` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_hoa_don`
--

INSERT INTO `chi_tiet_hoa_don` (`id`, `hoa_don_id`, `thiet_bi_id`, `so_luong`, `don_gia`, `so_ngay`, `thanh_tien`) VALUES
(1, 1, 2, 2, 250000.00, 1, 500000.00),
(2, 2, 2, 2, 250000.00, 1, 500000.00),
(3, 3, 2, 1, 250000.00, 1, 250000.00),
(4, 4, 2, 1, 250000.00, 1, 250000.00),
(5, 5, 2, 1, 250000.00, 1, 250000.00),
(6, 6, 2, 1, 250000.00, 1, 250000.00),
(7, 7, 2, 1, 250000.00, 1, 250000.00),
(8, 8, 2, 1, 250000.00, 1, 250000.00),
(9, 8, 3, 2, 150000.00, 1, 300000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_hop_dong`
--

CREATE TABLE `chi_tiet_hop_dong` (
  `id` int(11) NOT NULL,
  `hop_dong_id` int(11) NOT NULL,
  `thiet_bi_id` int(11) NOT NULL,
  `so_luong` int(11) NOT NULL DEFAULT 1,
  `don_gia` decimal(15,2) NOT NULL DEFAULT 0.00,
  `so_ngay` int(11) NOT NULL DEFAULT 1,
  `thanh_tien` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_hop_dong`
--

INSERT INTO `chi_tiet_hop_dong` (`id`, `hop_dong_id`, `thiet_bi_id`, `so_luong`, `don_gia`, `so_ngay`, `thanh_tien`) VALUES
(1, 1, 2, 2, 250000.00, 1, 500000.00),
(2, 2, 2, 2, 250000.00, 1, 500000.00),
(3, 3, 2, 1, 250000.00, 1, 250000.00),
(4, 4, 2, 1, 250000.00, 1, 250000.00),
(5, 5, 2, 1, 250000.00, 1, 250000.00),
(6, 6, 2, 1, 250000.00, 1, 250000.00),
(7, 7, 2, 1, 250000.00, 1, 250000.00),
(8, 8, 2, 1, 250000.00, 1, 250000.00),
(9, 8, 3, 2, 150000.00, 1, 300000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dat_coc`
--

CREATE TABLE `dat_coc` (
  `id` int(11) NOT NULL,
  `hop_dong_id` int(11) NOT NULL,
  `so_tien` decimal(15,2) NOT NULL DEFAULT 0.00,
  `so_tien_da_khau_tru` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ngay_dat_coc` datetime DEFAULT current_timestamp(),
  `phuong_thuc` enum('tien_mat','chuyen_khoan') NOT NULL DEFAULT 'tien_mat',
  `trang_thai` enum('da_thu','da_hoan','khau_tru') NOT NULL DEFAULT 'da_thu',
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `dat_coc`
--

INSERT INTO `dat_coc` (`id`, `hop_dong_id`, `so_tien`, `so_tien_da_khau_tru`, `ngay_dat_coc`, `phuong_thuc`, `trang_thai`, `ghi_chu`) VALUES
(1, 6, 100000.00, 50000.00, '2026-11-05 17:56:03', 'tien_mat', 'da_thu', 'Đặt cọc cho hợp đồng HD202611051156039917');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dat_thue`
--

CREATE TABLE `dat_thue` (
  `id` int(11) NOT NULL,
  `ma_dat_thue` varchar(30) NOT NULL,
  `khach_thue_id` int(11) NOT NULL,
  `ngay_dat` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_nhan_du_kien` date NOT NULL,
  `ngay_tra_du_kien` date NOT NULL,
  `phuong_thuc_nhan` enum('tai_cua_hang','giao_tan_nha') NOT NULL DEFAULT 'tai_cua_hang',
  `dia_chi_giao_hang` varchar(255) DEFAULT NULL,
  `phi_giao_hang` decimal(15,2) NOT NULL DEFAULT 0.00,
  `trang_thai` enum('cho_xac_nhan','da_xac_nhan','da_huy','da_chuyen_hop_dong') NOT NULL DEFAULT 'cho_xac_nhan',
  `trang_thai_giao_hang` enum('khong_can_giao','cho_giao','dang_giao','da_giao') NOT NULL DEFAULT 'khong_can_giao',
  `ghi_chu` text DEFAULT NULL,
  `hop_dong_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `dat_thue`
--

INSERT INTO `dat_thue` (`id`, `ma_dat_thue`, `khach_thue_id`, `ngay_dat`, `ngay_nhan_du_kien`, `ngay_tra_du_kien`, `phuong_thuc_nhan`, `dia_chi_giao_hang`, `phi_giao_hang`, `trang_thai`, `trang_thai_giao_hang`, `ghi_chu`, `hop_dong_id`) VALUES
(1, 'DT202610091602166751', 1, '2026-10-09 21:02:16', '2026-10-09', '2026-10-10', 'tai_cua_hang', NULL, 0.00, 'da_chuyen_hop_dong', 'khong_can_giao', '', 1),
(2, 'DT202610180458561790', 1, '2026-10-18 09:58:56', '2026-10-18', '2026-10-18', 'tai_cua_hang', NULL, 0.00, 'da_chuyen_hop_dong', 'khong_can_giao', '', 2),
(3, 'DT202610221442415407', 1, '2026-10-22 19:42:41', '2026-10-22', '2026-10-22', 'tai_cua_hang', NULL, 0.00, 'da_huy', 'khong_can_giao', '', NULL),
(4, 'DT202610260604132936', 1, '2026-10-26 12:04:13', '2026-10-26', '2026-10-26', 'giao_tan_nha', 'Hòa Thuận', 30000.00, 'da_chuyen_hop_dong', 'da_giao', '', 3),
(5, 'DT202611271123025560', 1, '2026-11-27 17:23:02', '2026-12-01', '2026-12-02', 'tai_cua_hang', NULL, 0.00, 'da_chuyen_hop_dong', 'khong_can_giao', '', 8);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `giao_dich_boi_thuong_qr`
--

CREATE TABLE `giao_dich_boi_thuong_qr` (
  `id` int(11) NOT NULL,
  `boi_thuong_id` int(11) NOT NULL,
  `ma_tham_chieu` varchar(50) NOT NULL,
  `so_tien` decimal(15,2) NOT NULL DEFAULT 0.00,
  `noi_dung_chuyen_khoan` varchar(100) NOT NULL,
  `phuong_thuc` enum('qr_bidv') NOT NULL DEFAULT 'qr_bidv',
  `trang_thai` enum('cho_thanh_toan','da_xac_nhan','tu_choi','het_han') NOT NULL DEFAULT 'cho_thanh_toan',
  `ma_giao_dich_ngan_hang` varchar(100) DEFAULT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_xac_nhan` datetime DEFAULT NULL,
  `nguoi_xac_nhan` int(11) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `giao_dich_boi_thuong_qr`
--

INSERT INTO `giao_dich_boi_thuong_qr` (`id`, `boi_thuong_id`, `ma_tham_chieu`, `so_tien`, `noi_dung_chuyen_khoan`, `phuong_thuc`, `trang_thai`, `ma_giao_dich_ngan_hang`, `ngay_tao`, `ngay_xac_nhan`, `nguoi_xac_nhan`, `ghi_chu`) VALUES
(1, 3, 'BTQ331955B82', 10000000.00, 'BTQ331955B82', 'qr_bidv', 'cho_thanh_toan', NULL, '2026-11-17 11:37:04', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `giao_dich_thanh_toan_qr`
--

CREATE TABLE `giao_dich_thanh_toan_qr` (
  `id` int(11) NOT NULL,
  `hoa_don_id` int(11) NOT NULL,
  `ma_tham_chieu` varchar(50) NOT NULL,
  `so_tien` decimal(15,2) NOT NULL DEFAULT 0.00,
  `noi_dung_chuyen_khoan` varchar(100) NOT NULL,
  `phuong_thuc` enum('qr_bidv') NOT NULL DEFAULT 'qr_bidv',
  `trang_thai` enum('cho_thanh_toan','da_xac_nhan','tu_choi','het_han') NOT NULL DEFAULT 'cho_thanh_toan',
  `ma_giao_dich_ngan_hang` varchar(100) DEFAULT NULL,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_xac_nhan` datetime DEFAULT NULL,
  `nguoi_xac_nhan` int(11) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `giao_dich_thanh_toan_qr`
--

INSERT INTO `giao_dich_thanh_toan_qr` (`id`, `hoa_don_id`, `ma_tham_chieu`, `so_tien`, `noi_dung_chuyen_khoan`, `phuong_thuc`, `trang_thai`, `ma_giao_dich_ngan_hang`, `ngay_tao`, `ngay_xac_nhan`, `nguoi_xac_nhan`, `ghi_chu`) VALUES
(1, 3, 'TT3D71DF5', 280000.00, 'TT3D71DF5', 'qr_bidv', 'cho_thanh_toan', NULL, '2026-10-28 08:05:00', NULL, NULL, NULL),
(2, 6, 'TTQ6192F4D8E', 250000.00, 'TTQ6192F4D8E', 'qr_bidv', 'cho_thanh_toan', NULL, '2026-11-07 14:35:24', NULL, NULL, NULL),
(3, 7, 'TTQ77AD5CAE4', 250000.00, 'TTQ77AD5CAE4', 'qr_bidv', 'cho_thanh_toan', NULL, '2026-11-21 14:03:56', NULL, NULL, NULL),
(4, 8, 'TTQ8D3E4ACA8', 550000.00, 'TTQ8D3E4ACA8', 'qr_bidv', 'da_xac_nhan', 'DEMO-20261203-001', '2026-12-02 09:00:11', '2026-12-03 14:52:42', 5, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hoa_don`
--

CREATE TABLE `hoa_don` (
  `id` int(11) NOT NULL,
  `ma_hoa_don` varchar(50) NOT NULL,
  `hop_dong_id` int(11) NOT NULL,
  `nhan_vien_id` int(11) NOT NULL,
  `ngay_lap` datetime DEFAULT current_timestamp(),
  `tong_tien` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tien_dat_coc` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tien_boi_thuong` decimal(15,2) NOT NULL DEFAULT 0.00,
  `thanh_toan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `trang_thai` enum('chua_thanh_toan','da_thanh_toan','thanh_toan_mot_phan') NOT NULL DEFAULT 'chua_thanh_toan',
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `hoa_don`
--

INSERT INTO `hoa_don` (`id`, `ma_hoa_don`, `hop_dong_id`, `nhan_vien_id`, `ngay_lap`, `tong_tien`, `tien_dat_coc`, `tien_boi_thuong`, `thanh_toan`, `trang_thai`, `ghi_chu`) VALUES
(1, 'HDN202610110315113450', 1, 1, '2026-10-11 08:15:11', 500000.00, 0.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo từ đơn đặt thuê DT202610091602166751. Kiểm thử lập hợp đồng'),
(2, 'HDN202610180512479062', 2, 1, '2026-10-18 10:12:47', 500000.00, 0.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo từ đơn đặt thuê DT202610180458561790. Kiểm thử trả thiết bị hỏng'),
(3, 'HDN202610270537039093', 3, 1, '2026-10-27 11:37:03', 280000.00, 0.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo từ đơn đặt thuê DT202610260604132936'),
(4, 'HDN202610281036464924', 4, 6, '2026-10-28 16:36:46', 250000.00, 0.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo trực tiếp tại cửa hàng cho hợp đồng HD202610281036468851. Kiểm thử lập hợp đồng tại quầy'),
(5, 'HDN202611021152582051', 5, 5, '2026-11-02 17:52:58', 250000.00, 0.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo trực tiếp tại cửa hàng cho hợp đồng HD202611021152585890'),
(6, 'HDN202611051156036737', 6, 6, '2026-11-05 17:56:03', 250000.00, 100000.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo trực tiếp tại cửa hàng cho hợp đồng HD202611051156039917. Kiểm thử khấu trừ tiền đặt cọc khi trả thiết bị hỏng nhẹ.'),
(7, 'HDN202611070837598447', 7, 6, '2026-11-07 14:37:59', 250000.00, 0.00, 0.00, 0.00, 'chua_thanh_toan', 'Tạo trực tiếp tại cửa hàng cho hợp đồng HD202611070837596932'),
(8, 'HDN202612010727554490', 8, 5, '2026-12-01 13:27:55', 550000.00, 0.00, 0.00, 550000.00, 'da_thanh_toan', 'Tạo từ đơn đặt thuê DT202611271123025560. Hợp đồng kiểm thử đồ án');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hop_dong`
--

CREATE TABLE `hop_dong` (
  `id` int(11) NOT NULL,
  `ma_hop_dong` varchar(50) NOT NULL,
  `khach_thue_id` int(11) NOT NULL,
  `nhan_vien_id` int(11) DEFAULT NULL,
  `ngay_bat_dau` date NOT NULL,
  `ngay_ket_thuc` date NOT NULL,
  `tien_thue` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tien_dat_coc` decimal(15,2) NOT NULL DEFAULT 0.00,
  `trang_thai` enum('cho_duyet','dang_thue','da_tra','da_huy') NOT NULL DEFAULT 'cho_duyet',
  `ghi_chu` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `hop_dong`
--

INSERT INTO `hop_dong` (`id`, `ma_hop_dong`, `khach_thue_id`, `nhan_vien_id`, `ngay_bat_dau`, `ngay_ket_thuc`, `tien_thue`, `tien_dat_coc`, `trang_thai`, `ghi_chu`, `ngay_tao`) VALUES
(1, 'HD202610110315119987', 1, 1, '2026-10-09', '2026-10-10', 500000.00, 0.00, 'da_tra', 'Ghi chú khi tiếp nhận: Kiểm thử lập hợp đồng', '2026-10-11 01:15:11'),
(2, 'HD202610180512471177', 1, 1, '2026-10-18', '2026-10-18', 500000.00, 0.00, 'da_tra', 'Ghi chú khi tiếp nhận: Kiểm thử trả thiết bị hỏng', '2026-10-18 03:12:47'),
(3, 'HD202610270537039025', 1, 1, '2026-10-26', '2026-10-26', 250000.00, 0.00, 'da_tra', '', '2026-10-27 04:37:03'),
(4, 'HD202610281036468851', 2, 6, '2026-10-28', '2026-10-29', 250000.00, 0.00, 'da_tra', 'Kiểm thử lập hợp đồng tại quầy', '2026-10-28 09:36:46'),
(5, 'HD202611021152585890', 2, 5, '2026-11-04', '2026-11-05', 250000.00, 0.00, 'da_tra', '', '2026-11-02 10:52:58'),
(6, 'HD202611051156039917', 2, 6, '2026-11-05', '2026-11-06', 250000.00, 100000.00, 'da_tra', 'Kiểm thử khấu trừ tiền đặt cọc khi trả thiết bị hỏng nhẹ.', '2026-11-05 10:56:03'),
(7, 'HD202611070837596932', 2, 6, '2026-11-07', '2026-11-08', 250000.00, 0.00, 'dang_thue', '', '2026-11-07 07:37:59'),
(8, 'HD202612010727551452', 1, 5, '2026-12-01', '2026-12-02', 550000.00, 0.00, 'da_tra', 'Ghi chú khi tiếp nhận: Hợp đồng kiểm thử đồ án', '2026-12-01 06:27:55');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khach_thue`
--

CREATE TABLE `khach_thue` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `cmnd_cccd` varchar(20) NOT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `khach_thue`
--

INSERT INTO `khach_thue` (`id`, `user_id`, `so_dien_thoai`, `cmnd_cccd`, `dia_chi`, `ghi_chu`, `ngay_tao`) VALUES
(1, 4, '0382233445', '084205001234', 'Tâp Sơn, Vĩnh Long', NULL, '2026-10-07 03:42:55'),
(2, 7, '0900000001', '084205000001', 'Trà Vinh', NULL, '2026-10-28 10:04:37');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loai_thiet_bi`
--

CREATE TABLE `loai_thiet_bi` (
  `id` int(11) NOT NULL,
  `ten_loai` varchar(100) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `loai_thiet_bi`
--

INSERT INTO `loai_thiet_bi` (`id`, `ten_loai`, `mo_ta`, `ngay_tao`) VALUES
(1, 'Máy ảnh kỹ thuật số', 'Thiết bị máy ảnh dùng cho thuê', '2026-10-07 16:00:23'),
(2, 'Máy quay', 'Thiết bị máy quay dùng cho thuê.', '2026-10-07 16:08:30');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thiet_bi`
--

CREATE TABLE `thiet_bi` (
  `id` int(11) NOT NULL,
  `ma_thiet_bi` varchar(50) NOT NULL,
  `ten_thiet_bi` varchar(150) NOT NULL,
  `loai_id` int(11) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `gia_thue_ngay` decimal(15,2) NOT NULL DEFAULT 0.00,
  `gia_tri_thiet_bi` decimal(15,2) NOT NULL DEFAULT 0.00,
  `so_luong_tong` int(11) NOT NULL DEFAULT 0,
  `so_luong_da_dat` int(11) NOT NULL DEFAULT 0,
  `so_luong_dang_thue` int(11) NOT NULL DEFAULT 0,
  `so_luong_hong` int(11) NOT NULL DEFAULT 0,
  `tinh_trang` enum('dang_ranh','dang_thue','hong','bao_tri') NOT NULL DEFAULT 'dang_ranh',
  `hinh_anh` varchar(255) DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thiet_bi`
--

INSERT INTO `thiet_bi` (`id`, `ma_thiet_bi`, `ten_thiet_bi`, `loai_id`, `mo_ta`, `gia_thue_ngay`, `gia_tri_thiet_bi`, `so_luong_tong`, `so_luong_da_dat`, `so_luong_dang_thue`, `so_luong_hong`, `tinh_trang`, `hinh_anh`, `ngay_tao`) VALUES
(2, 'TB001', 'Máy ảnh Canon EOS', 1, 'Máy ảnh Canon dùng cho nhu cầu chụp ảnh sự kiện.', 250000.00, 10000000.00, 7, 0, 1, 3, 'dang_ranh', 'uploads/thiet_bi/may-anh-canon.jpg', '2026-10-09 06:40:53'),
(3, 'TB002', 'Máy ảnh Sony', 1, 'Máy ảnh Sony phục vụ chụp ảnh và quay video', 150000.00, 12000000.00, 3, 0, 0, 0, 'dang_ranh', 'uploads/thiet_bi/may-anh-sony.jpg', '2026-11-21 17:10:39');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tra_thiet_bi`
--

CREATE TABLE `tra_thiet_bi` (
  `id` int(11) NOT NULL,
  `hop_dong_id` int(11) NOT NULL,
  `thiet_bi_id` int(11) NOT NULL,
  `so_luong_binh_thuong` int(11) NOT NULL DEFAULT 0,
  `so_luong_hong_nhe` int(11) NOT NULL DEFAULT 0,
  `so_luong_hong_nang` int(11) NOT NULL DEFAULT 0,
  `so_luong_mat` int(11) NOT NULL DEFAULT 0,
  `ngay_tra` datetime DEFAULT current_timestamp(),
  `tinh_trang_khi_tra` enum('binh_thuong','hong_nhe','hong_nang','mat') NOT NULL DEFAULT 'binh_thuong',
  `tien_phat` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tra_thiet_bi`
--

INSERT INTO `tra_thiet_bi` (`id`, `hop_dong_id`, `thiet_bi_id`, `so_luong_binh_thuong`, `so_luong_hong_nhe`, `so_luong_hong_nang`, `so_luong_mat`, `ngay_tra`, `tinh_trang_khi_tra`, `tien_phat`, `ghi_chu`) VALUES
(1, 1, 2, 2, 0, 0, 0, '2026-10-11 15:49:36', 'binh_thuong', 0.00, ''),
(2, 2, 2, 1, 1, 0, 0, '2026-10-18 10:17:02', 'hong_nhe', 100000.00, 'Kiểm thử trả hàng có 1 chiếc hỏng nhẹ.'),
(3, 4, 2, 1, 0, 0, 0, '2026-11-02 18:15:25', 'binh_thuong', 0.00, 'Kiểm thử trả đủ thiết bị tại quầy'),
(4, 3, 2, 0, 1, 0, 0, '2026-11-02 18:01:31', 'hong_nhe', 50000.00, 'Kiểm thử thiết bị hỏng nhẹ'),
(5, 5, 2, 0, 0, 0, 1, '2026-11-02 18:11:31', 'mat', 10000000.00, 'Kiểm thử thiết bị bị mất'),
(6, 6, 2, 0, 1, 0, 0, '2026-11-05 18:01:25', 'hong_nhe', 50000.00, 'Kiểm thử khấu trừ tiền đặt cọc'),
(7, 8, 2, 1, 0, 0, 0, '2026-12-03 14:41:40', 'binh_thuong', 0.00, ''),
(8, 8, 3, 2, 0, 0, 0, '2026-12-03 14:41:40', 'binh_thuong', 0.00, '');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `ten_dang_nhap` varchar(50) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `vai_tro` enum('admin','nhanvien','khachthue') NOT NULL DEFAULT 'khachthue',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `ho_ten`, `ten_dang_nhap`, `mat_khau`, `email`, `vai_tro`, `ngay_tao`) VALUES
(1, 'Quản trị cửa hàng', 'admin', '$2y$12$gl5JMJul9TuoAghcIO.vdu.EBct3sQZAZySpoJ00QnDt4xafEsXt2', 'admin@gmail.com', 'admin', '2026-10-07 03:24:39'),
(2, 'Nguyễn Văn Nhân Viên', 'nhanvien', '$2y$12$N9RDG25V48eqBZA70ZLrruEywK8lFw4Y1YBfr4R1aJUcMHkALZx1S', 'nhanvien@gmail.com', 'nhanvien', '2026-10-07 03:24:39'),
(3, 'Nguyễn Văn Khách', 'khachthue', '$2y$12$cc0UYuSUTVBfTw1UvyXVNOHn22xHLiNPBUPe58V3Y35Qm8zAjNmPS', 'khach@gmail.com', 'khachthue', '2026-10-07 03:24:39'),
(4, 'Nguyễn Văn 1', 'khachthue1', '$2y$10$6WQAFlq78uurAJvPv0wFOulSFwGjIAYNpJMT5f8bD/9vmZWRrMi0a', 'khachthue1@gmail.com', 'khachthue', '2026-10-07 03:42:55'),
(5, 'Admin thứ hai', 'admin2', '$2y$10$GlL5AogISL2.zA1rAaib.OSpRNqv4Aqy/GbJWKLK.F9n5aw0AF84a', 'admin2@gmail.com', 'admin', '2026-10-07 09:43:24'),
(6, 'Nguyễn Văn Nhân Viên 2', 'nhanvien2', '$2y$10$2RhnlOYtHsx2uB8LLpfURetwBHAO19P1he8qLKzReUIGyxFUmZ/Z6', 'nhanvien2@gmail.com', 'nhanvien', '2026-10-07 09:50:05'),
(7, 'Khach Thu 1', 'Khachthu1', '$2y$10$nsWdoX6.xl0BJjGMHywgUOw6MxqMJTOpeQlVKTA3x2u9l11bCOz2y', NULL, 'khachthue', '2026-10-28 10:04:37');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `boi_thuong`
--
ALTER TABLE `boi_thuong`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tra_thiet_bi_id` (`tra_thiet_bi_id`),
  ADD KEY `fk_boi_thuong_nhan_vien_thu` (`nhan_vien_thu`);

--
-- Chỉ mục cho bảng `chi_tiet_dat_thue`
--
ALTER TABLE `chi_tiet_dat_thue`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dat_thue_thiet_bi` (`dat_thue_id`,`thiet_bi_id`),
  ADD KEY `fk_chi_tiet_dat_thue_thiet_bi` (`thiet_bi_id`);

--
-- Chỉ mục cho bảng `chi_tiet_hoa_don`
--
ALTER TABLE `chi_tiet_hoa_don`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_chi_tiet_hoa_don` (`hoa_don_id`),
  ADD KEY `fk_chi_tiet_hoa_don_thiet_bi` (`thiet_bi_id`);

--
-- Chỉ mục cho bảng `chi_tiet_hop_dong`
--
ALTER TABLE `chi_tiet_hop_dong`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_chi_tiet_hop_dong` (`hop_dong_id`,`thiet_bi_id`),
  ADD KEY `fk_chi_tiet_thiet_bi` (`thiet_bi_id`);

--
-- Chỉ mục cho bảng `dat_coc`
--
ALTER TABLE `dat_coc`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `hop_dong_id` (`hop_dong_id`);

--
-- Chỉ mục cho bảng `dat_thue`
--
ALTER TABLE `dat_thue`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_dat_thue` (`ma_dat_thue`),
  ADD UNIQUE KEY `hop_dong_id` (`hop_dong_id`),
  ADD KEY `fk_dat_thue_khach` (`khach_thue_id`);

--
-- Chỉ mục cho bảng `giao_dich_boi_thuong_qr`
--
ALTER TABLE `giao_dich_boi_thuong_qr`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_btqr_ma_tham_chieu` (`ma_tham_chieu`),
  ADD UNIQUE KEY `uq_btqr_ma_giao_dich_ngan_hang` (`ma_giao_dich_ngan_hang`),
  ADD KEY `idx_btqr_boi_thuong_id` (`boi_thuong_id`),
  ADD KEY `idx_btqr_nguoi_xac_nhan` (`nguoi_xac_nhan`);

--
-- Chỉ mục cho bảng `giao_dich_thanh_toan_qr`
--
ALTER TABLE `giao_dich_thanh_toan_qr`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ma_tham_chieu` (`ma_tham_chieu`),
  ADD UNIQUE KEY `uq_ma_giao_dich_ngan_hang` (`ma_giao_dich_ngan_hang`),
  ADD KEY `idx_hoa_don_id` (`hoa_don_id`),
  ADD KEY `fk_qr_nguoi_xac_nhan` (`nguoi_xac_nhan`);

--
-- Chỉ mục cho bảng `hoa_don`
--
ALTER TABLE `hoa_don`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_hoa_don` (`ma_hoa_don`),
  ADD UNIQUE KEY `hop_dong_id` (`hop_dong_id`),
  ADD KEY `fk_hoa_don_nhan_vien` (`nhan_vien_id`);

--
-- Chỉ mục cho bảng `hop_dong`
--
ALTER TABLE `hop_dong`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_hop_dong` (`ma_hop_dong`),
  ADD KEY `fk_hop_dong_khach` (`khach_thue_id`),
  ADD KEY `fk_hop_dong_nhan_vien` (`nhan_vien_id`);

--
-- Chỉ mục cho bảng `khach_thue`
--
ALTER TABLE `khach_thue`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `cmnd_cccd` (`cmnd_cccd`);

--
-- Chỉ mục cho bảng `loai_thiet_bi`
--
ALTER TABLE `loai_thiet_bi`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `thiet_bi`
--
ALTER TABLE `thiet_bi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_thiet_bi` (`ma_thiet_bi`),
  ADD KEY `fk_thiet_bi_loai` (`loai_id`);

--
-- Chỉ mục cho bảng `tra_thiet_bi`
--
ALTER TABLE `tra_thiet_bi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tra_thiet_bi` (`hop_dong_id`,`thiet_bi_id`),
  ADD KEY `fk_tra_thiet_bi_thiet_bi` (`thiet_bi_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ten_dang_nhap` (`ten_dang_nhap`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `boi_thuong`
--
ALTER TABLE `boi_thuong`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_dat_thue`
--
ALTER TABLE `chi_tiet_dat_thue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_hoa_don`
--
ALTER TABLE `chi_tiet_hoa_don`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_hop_dong`
--
ALTER TABLE `chi_tiet_hop_dong`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `dat_coc`
--
ALTER TABLE `dat_coc`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `dat_thue`
--
ALTER TABLE `dat_thue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `giao_dich_boi_thuong_qr`
--
ALTER TABLE `giao_dich_boi_thuong_qr`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `giao_dich_thanh_toan_qr`
--
ALTER TABLE `giao_dich_thanh_toan_qr`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `hoa_don`
--
ALTER TABLE `hoa_don`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `hop_dong`
--
ALTER TABLE `hop_dong`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `khach_thue`
--
ALTER TABLE `khach_thue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `loai_thiet_bi`
--
ALTER TABLE `loai_thiet_bi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `thiet_bi`
--
ALTER TABLE `thiet_bi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `tra_thiet_bi`
--
ALTER TABLE `tra_thiet_bi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `boi_thuong`
--
ALTER TABLE `boi_thuong`
  ADD CONSTRAINT `fk_boi_thuong_nhan_vien_thu` FOREIGN KEY (`nhan_vien_thu`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_boi_thuong_tra_thiet_bi` FOREIGN KEY (`tra_thiet_bi_id`) REFERENCES `tra_thiet_bi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_dat_thue`
--
ALTER TABLE `chi_tiet_dat_thue`
  ADD CONSTRAINT `fk_chi_tiet_dat_thue_don` FOREIGN KEY (`dat_thue_id`) REFERENCES `dat_thue` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_chi_tiet_dat_thue_thiet_bi` FOREIGN KEY (`thiet_bi_id`) REFERENCES `thiet_bi` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_hoa_don`
--
ALTER TABLE `chi_tiet_hoa_don`
  ADD CONSTRAINT `fk_chi_tiet_hoa_don` FOREIGN KEY (`hoa_don_id`) REFERENCES `hoa_don` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_chi_tiet_hoa_don_thiet_bi` FOREIGN KEY (`thiet_bi_id`) REFERENCES `thiet_bi` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_hop_dong`
--
ALTER TABLE `chi_tiet_hop_dong`
  ADD CONSTRAINT `fk_chi_tiet_hop_dong` FOREIGN KEY (`hop_dong_id`) REFERENCES `hop_dong` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_chi_tiet_thiet_bi` FOREIGN KEY (`thiet_bi_id`) REFERENCES `thiet_bi` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `dat_coc`
--
ALTER TABLE `dat_coc`
  ADD CONSTRAINT `fk_dat_coc_hop_dong` FOREIGN KEY (`hop_dong_id`) REFERENCES `hop_dong` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `dat_thue`
--
ALTER TABLE `dat_thue`
  ADD CONSTRAINT `fk_dat_thue_hop_dong` FOREIGN KEY (`hop_dong_id`) REFERENCES `hop_dong` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dat_thue_khach` FOREIGN KEY (`khach_thue_id`) REFERENCES `khach_thue` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `giao_dich_boi_thuong_qr`
--
ALTER TABLE `giao_dich_boi_thuong_qr`
  ADD CONSTRAINT `fk_btqr_boi_thuong` FOREIGN KEY (`boi_thuong_id`) REFERENCES `boi_thuong` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_btqr_nguoi_xac_nhan` FOREIGN KEY (`nguoi_xac_nhan`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `giao_dich_thanh_toan_qr`
--
ALTER TABLE `giao_dich_thanh_toan_qr`
  ADD CONSTRAINT `fk_qr_hoa_don` FOREIGN KEY (`hoa_don_id`) REFERENCES `hoa_don` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qr_nguoi_xac_nhan` FOREIGN KEY (`nguoi_xac_nhan`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `hoa_don`
--
ALTER TABLE `hoa_don`
  ADD CONSTRAINT `fk_hoa_don_hop_dong` FOREIGN KEY (`hop_dong_id`) REFERENCES `hop_dong` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hoa_don_nhan_vien` FOREIGN KEY (`nhan_vien_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `hop_dong`
--
ALTER TABLE `hop_dong`
  ADD CONSTRAINT `fk_hop_dong_khach` FOREIGN KEY (`khach_thue_id`) REFERENCES `khach_thue` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hop_dong_nhan_vien` FOREIGN KEY (`nhan_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `khach_thue`
--
ALTER TABLE `khach_thue`
  ADD CONSTRAINT `fk_khach_thue_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `thiet_bi`
--
ALTER TABLE `thiet_bi`
  ADD CONSTRAINT `fk_thiet_bi_loai` FOREIGN KEY (`loai_id`) REFERENCES `loai_thiet_bi` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `tra_thiet_bi`
--
ALTER TABLE `tra_thiet_bi`
  ADD CONSTRAINT `fk_tra_thiet_bi_hop_dong` FOREIGN KEY (`hop_dong_id`) REFERENCES `hop_dong` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tra_thiet_bi_thiet_bi` FOREIGN KEY (`thiet_bi_id`) REFERENCES `thiet_bi` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
