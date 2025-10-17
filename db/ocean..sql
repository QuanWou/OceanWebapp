

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";




CREATE TABLE `anh_san_pham` (
  `id` bigint(20) NOT NULL,
  `san_pham_id` bigint(20) NOT NULL,
  `bien_the_id` bigint(20) DEFAULT NULL,
  `duong_dan` varchar(1024) NOT NULL,
  `mo_ta` varchar(255) DEFAULT NULL,
  `thu_tu` int(11) DEFAULT 0,
  `anh_chinh` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `anh_san_pham`
--

INSERT INTO `anh_san_pham` (`id`, `san_pham_id`, `bien_the_id`, `duong_dan`, `mo_ta`, `thu_tu`, `anh_chinh`) VALUES
(7, 5, NULL, 'assets/img/anh07.jpg', 'Minji Dress', 1, 1),
(8, 6, NULL, 'assets/img/anh08.jpg', 'Amelie Kate Dress', 1, 1),
(9, 7, NULL, 'assets/img/anh09.jpg', 'Mabel Dress', 1, 1),
(10, 8, NULL, 'assets/img/anh10.jpg', 'Karen Dress', 1, 1),
(11, 9, NULL, 'assets/img/anh11.jpg', 'Hazel Dress', 1, 1),
(12, 10, NULL, 'assets/img/anh12.jpg', 'Yasmin Dress', 1, 1),
(13, 11, NULL, 'assets/img/anh13.jpg', 'Carina Dress', 1, 1),
(14, 12, NULL, 'assets/img/anh14.jpg', 'Erza Dress', 1, 1),
(15, 13, NULL, 'assets/img/anh15.jpg', 'Dotie Dress', 1, 1),
(16, 14, NULL, 'assets/img/anh16.jpg', 'Garment Dress', 1, 1),
(17, 15, NULL, 'assets/img/anh17.jpg', 'Emily Dress', 1, 1),
(18, 16, NULL, 'assets/img/anh18.jpg', 'Louisa Dress', 1, 1),
(19, 17, NULL, 'assets/img/anh19.jpg', 'Ariel Dress', 1, 1),
(20, 18, NULL, 'assets/img/anh20.jpg', 'Vanessa Dress', 1, 1),
(21, 19, NULL, 'assets/img/anh21.jpg', 'Flora Dress', 1, 1),
(22, 20, NULL, 'assets/img/anh22.jpg', 'Daphne Dress', 1, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bien_the_san_pham`
--

CREATE TABLE `bien_the_san_pham` (
  `id` bigint(20) NOT NULL,
  `san_pham_id` bigint(20) NOT NULL,
  `ma_sku` varchar(150) DEFAULT NULL,
  `mau_sac` varchar(100) DEFAULT NULL,
  `kich_thuoc` varchar(50) DEFAULT NULL,
  `gia` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trong_luong` decimal(8,2) DEFAULT NULL,
  `trang_thai` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `bien_the_san_pham`
--

INSERT INTO `bien_the_san_pham` (`id`, `san_pham_id`, `ma_sku`, `mau_sac`, `kich_thuoc`, `gia`, `trong_luong`, `trang_thai`) VALUES
(6, 5, 'MINJI-DRESS-STD', NULL, NULL, 299000.00, NULL, 1),
(7, 6, 'AMELIE-KATE-DRESS-STD', NULL, NULL, 249000.00, NULL, 1),
(8, 7, 'MABEL-DRESS-STD', NULL, NULL, 299000.00, NULL, 1),
(9, 8, 'KAREN-DRESS-STD', NULL, NULL, 399000.00, NULL, 1),
(10, 9, 'HAZEL-DRESS-STD', NULL, NULL, 359000.00, NULL, 1),
(11, 10, 'YASMIN-DRESS-STD', NULL, NULL, 399000.00, NULL, 1),
(12, 11, 'CARINA-DRESS-STD', NULL, NULL, 274000.00, NULL, 1),
(13, 12, 'ERZA-DRESS-STD', NULL, NULL, 299000.00, NULL, 1),
(14, 13, 'DOTIE-DRESS-STD', NULL, NULL, 379000.00, NULL, 1),
(15, 14, 'GARMENT-DRESS-STD', NULL, NULL, 499000.00, NULL, 1),
(16, 15, 'EMILY-DRESS-STD', NULL, NULL, 299000.00, NULL, 1),
(17, 16, 'LOUISA-DRESS-STD', NULL, NULL, 399000.00, NULL, 1),
(18, 17, 'ARIEL-DRESS-STD', NULL, NULL, 359000.00, NULL, 1),
(19, 18, 'VANESSA-DRESS-STD', NULL, NULL, 399000.00, NULL, 1),
(20, 19, 'FLORA-DRESS-STD', NULL, NULL, 274000.00, NULL, 1),
(21, 20, 'DAPHNE-DRESS-STD', NULL, NULL, 299000.00, NULL, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `carousel_banner`
--

CREATE TABLE `carousel_banner` (
  `id` bigint(20) NOT NULL,
  `tieu_de` varchar(255) NOT NULL,
  `mo_ta` varchar(255) DEFAULT NULL,
  `anh` varchar(512) NOT NULL,
  `nut_text` varchar(100) DEFAULT NULL,
  `nut_url` varchar(512) DEFAULT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `hoat_dong` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `carousel_banner`
--

INSERT INTO `carousel_banner` (`id`, `tieu_de`, `mo_ta`, `anh`, `nut_text`, `nut_url`, `thu_tu`, `hoat_dong`) VALUES
(10, 'Bộ sưu tập mới', 'Phong cách tối giản, chất liệu thoáng mát.', 'assets/img/anh02.jpg', 'Xem ngay', 'index.php?page=products', 0, 1),
(11, 'Sale cuối tuần', 'Giảm đến 50% một số mặt hàng.', 'assets/img/anh03.jpg', 'Xem ngay', 'index.php?page=products', 1, 1),
(12, 'Sản phẩm hot', 'Khám phá những mẫu đang được yêu thích nhất.', 'assets/img/anh04.jpg', 'Xem ngay', 'index.php?page=products', 2, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cau_hinh_site`
--

CREATE TABLE `cau_hinh_site` (
  `id` bigint(20) NOT NULL,
  `ten_site` varchar(255) NOT NULL DEFAULT 'OCEAN',
  `logo_duong_dan` varchar(512) DEFAULT NULL,
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `ngay_cap_nhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `cau_hinh_site`
--

INSERT INTO `cau_hinh_site` (`id`, `ten_site`, `logo_duong_dan`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 'OCEAN', NULL, '2025-10-17 18:04:28', '2025-10-17 18:04:28');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_don_hang`
--

CREATE TABLE `chi_tiet_don_hang` (
  `id` bigint(20) NOT NULL,
  `don_hang_id` bigint(20) NOT NULL,
  `bien_the_id` bigint(20) NOT NULL,
  `so_luong` int(11) NOT NULL,
  `don_gia` decimal(12,2) NOT NULL,
  `thanh_tien` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Bẫy `chi_tiet_don_hang`
--
DELIMITER $$
CREATE TRIGGER `ct_dh_after_delete` AFTER DELETE ON `chi_tiet_don_hang` FOR EACH ROW BEGIN
  UPDATE don_hang dh
  LEFT JOIN (SELECT don_hang_id, SUM(thanh_tien) AS tong FROM chi_tiet_don_hang WHERE don_hang_id = OLD.don_hang_id) x
    ON x.don_hang_id = dh.id
  SET dh.tong_tien = COALESCE(x.tong,0)
  WHERE dh.id = OLD.don_hang_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `ct_dh_after_insert` AFTER INSERT ON `chi_tiet_don_hang` FOR EACH ROW BEGIN
  UPDATE don_hang dh
  JOIN (SELECT don_hang_id, SUM(thanh_tien) AS tong FROM chi_tiet_don_hang WHERE don_hang_id = NEW.don_hang_id) x
    ON x.don_hang_id = dh.id
  SET dh.tong_tien = x.tong;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `ct_dh_after_update` AFTER UPDATE ON `chi_tiet_don_hang` FOR EACH ROW BEGIN
  UPDATE don_hang dh
  JOIN (SELECT don_hang_id, SUM(thanh_tien) AS tong FROM chi_tiet_don_hang WHERE don_hang_id = NEW.don_hang_id) x
    ON x.don_hang_id = dh.id
  SET dh.tong_tien = x.tong;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `ct_dh_before_ins` BEFORE INSERT ON `chi_tiet_don_hang` FOR EACH ROW BEGIN
  SET NEW.thanh_tien = NEW.so_luong * NEW.don_gia;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_gio_hang`
--

CREATE TABLE `chi_tiet_gio_hang` (
  `id` bigint(20) NOT NULL,
  `gio_hang_id` bigint(20) NOT NULL,
  `bien_the_id` bigint(20) NOT NULL,
  `so_luong` int(11) NOT NULL DEFAULT 1,
  `don_gia` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `collection_box`
--

CREATE TABLE `collection_box` (
  `id` bigint(20) NOT NULL,
  `tieu_de` varchar(255) DEFAULT NULL,
  `mo_ta` text DEFAULT NULL,
  `anh` varchar(512) DEFAULT NULL,
  `nut_text` varchar(100) DEFAULT NULL,
  `nut_url` varchar(255) DEFAULT NULL,
  `thu_tu` int(11) DEFAULT 0,
  `hoat_dong` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dang_ky_email`
--

CREATE TABLE `dang_ky_email` (
  `id` bigint(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `ngay_tao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dang_ky_sms`
--

CREATE TABLE `dang_ky_sms` (
  `id` bigint(20) NOT NULL,
  `quoc_gia` varchar(10) DEFAULT 'VN',
  `so_dien_thoai` varchar(32) NOT NULL,
  `kenh` enum('sms','whatsapp') NOT NULL DEFAULT 'sms',
  `ngay_tao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_gia`
--

CREATE TABLE `danh_gia` (
  `id` bigint(20) NOT NULL,
  `san_pham_id` bigint(20) NOT NULL,
  `nguoi_dung_id` bigint(20) NOT NULL,
  `diem` int(11) NOT NULL CHECK (`diem` >= 1 and `diem` <= 5),
  `tieu_de` varchar(255) DEFAULT NULL,
  `noi_dung` text DEFAULT NULL,
  `trang_thai` enum('cho_duyet','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_duyet',
  `ngay_tao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_muc`
--

CREATE TABLE `danh_muc` (
  `id` bigint(20) NOT NULL,
  `ten_danh_muc` varchar(255) NOT NULL,
  `cha_id` bigint(20) DEFAULT NULL,
  `duong_dan` varchar(255) DEFAULT NULL,
  `mo_ta` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `danh_muc`
--

INSERT INTO `danh_muc` (`id`, `ten_danh_muc`, `cha_id`, `duong_dan`, `mo_ta`) VALUES
(1, 'Nam', NULL, 'nam', NULL),
(2, 'Nữ', NULL, 'nu', NULL),
(3, 'Đầm', 2, 'dam', NULL),
(4, 'Nữ', NULL, 'nu', NULL),
(5, 'Đầm', 2, 'dam', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dieu_huong`
--

CREATE TABLE `dieu_huong` (
  `id` bigint(20) NOT NULL,
  `vi_tri` enum('header','footer') NOT NULL,
  `nhom_footer_id` bigint(20) DEFAULT NULL,
  `ten` varchar(255) NOT NULL,
  `url` varchar(512) NOT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `hoat_dong` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `dieu_huong`
--

INSERT INTO `dieu_huong` (`id`, `vi_tri`, `nhom_footer_id`, `ten`, `url`, `thu_tu`, `hoat_dong`) VALUES
(1, 'header', NULL, 'Trang chủ', 'index.php?page=home', 0, 1),
(2, 'header', NULL, 'Sản phẩm', 'index.php?page=products', 1, 1),
(3, 'header', NULL, 'Giỏ hàng', 'index.php?page=cart', 2, 1),
(4, 'header', NULL, 'Thanh toán', 'index.php?page=checkout', 3, 1),
(5, 'footer', 1, 'About OCEAN', '#', 0, 1),
(6, 'footer', 1, 'Fashion Blogger', '#', 1, 1),
(7, 'footer', 1, 'Careers', '#', 2, 1),
(8, 'footer', 2, 'Shipping Info', '#', 0, 1),
(9, 'footer', 2, 'Returns', '#', 1, 1),
(10, 'footer', 2, 'Refund', '#', 2, 1),
(11, 'footer', 2, 'How To Order', '#', 3, 1),
(12, 'footer', 2, 'How To Track', '#', 4, 1),
(13, 'footer', 2, 'Size Guide', '#', 5, 1),
(14, 'footer', 2, 'Social Responsibility', '#', 6, 1),
(15, 'footer', 2, 'OCEAN VIP', '#', 7, 1),
(16, 'footer', 3, 'Contact us', '#', 0, 1),
(17, 'footer', 3, 'Payment Method', '#', 1, 1),
(18, 'footer', 3, 'Bonus Point', '#', 2, 1),
(19, 'footer', 3, 'FAQ', '#', 3, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `don_hang`
--

CREATE TABLE `don_hang` (
  `id` bigint(20) NOT NULL,
  `nguoi_dung_id` bigint(20) DEFAULT NULL,
  `ma_don_hang` varchar(100) NOT NULL,
  `trang_thai` enum('cho_xu_ly','dang_giao','hoan_thanh','da_huy','hoan_tien') NOT NULL DEFAULT 'cho_xu_ly',
  `tong_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `dia_chi_giao` text DEFAULT NULL,
  `dia_chi_thanh_toan` text DEFAULT NULL,
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `ngay_cap_nhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `don_hang_khuyen_mai`
--

CREATE TABLE `don_hang_khuyen_mai` (
  `id` bigint(20) NOT NULL,
  `don_hang_id` bigint(20) NOT NULL,
  `khuyen_mai_id` bigint(20) NOT NULL,
  `so_tien_giam` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `footer_nhom`
--

CREATE TABLE `footer_nhom` (
  `id` bigint(20) NOT NULL,
  `tieu_de` varchar(255) NOT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `hoat_dong` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `footer_nhom`
--

INSERT INTO `footer_nhom` (`id`, `tieu_de`, `thu_tu`, `hoat_dong`) VALUES
(1, 'COMPANY INFO', 0, 1),
(2, 'HELP & SUPPORT', 1, 1),
(3, 'CUSTOMER CARE', 2, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `gio_hang`
--

CREATE TABLE `gio_hang` (
  `id` bigint(20) NOT NULL,
  `nguoi_dung_id` bigint(20) DEFAULT NULL,
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `ngay_cap_nhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `kho`
--

CREATE TABLE `kho` (
  `id` bigint(20) NOT NULL,
  `ten_kho` varchar(255) NOT NULL,
  `dia_chi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `kho`
--

INSERT INTO `kho` (`id`, `ten_kho`, `dia_chi`) VALUES
(1, 'Kho HN', 'Hà Nội'),
(2, 'Kho HCM', 'TP.HCM');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khuyen_mai`
--

CREATE TABLE `khuyen_mai` (
  `id` bigint(20) NOT NULL,
  `ma_khuyen_mai` varchar(100) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `loai_giam` varchar(20) DEFAULT NULL,
  `gia_tri_giam` decimal(12,2) DEFAULT NULL,
  `don_hang_toi_thieu` decimal(12,2) DEFAULT 0.00,
  `bat_dau` datetime DEFAULT NULL,
  `ket_thuc` datetime DEFAULT NULL,
  `hoat_dong` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `mang_xa_hoi`
--

CREATE TABLE `mang_xa_hoi` (
  `id` bigint(20) NOT NULL,
  `ten` varchar(100) NOT NULL,
  `url` varchar(512) NOT NULL,
  `icon_duong_dan` varchar(512) NOT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `hoat_dong` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `mang_xa_hoi`
--

INSERT INTO `mang_xa_hoi` (`id`, `ten`, `url`, `icon_duong_dan`, `thu_tu`, `hoat_dong`) VALUES
(1, 'Facebook', 'https://www.facebook.com/yourpage', 'assets/img/facebook.svg', 0, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `media_anh`
--

CREATE TABLE `media_anh` (
  `id` bigint(20) NOT NULL,
  `ten_file` varchar(255) NOT NULL,
  `duong_dan` varchar(512) NOT NULL,
  `loai` enum('product','banner','social','payment','other') NOT NULL DEFAULT 'other',
  `alt_text` varchar(255) DEFAULT NULL,
  `kich_thuoc_w` int(11) DEFAULT NULL,
  `kich_thuoc_h` int(11) DEFAULT NULL,
  `dung_luong_b` int(11) DEFAULT NULL,
  `checksum_md5` char(32) DEFAULT NULL,
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `ngay_cap_nhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `media_anh`
--

INSERT INTO `media_anh` (`id`, `ten_file`, `duong_dan`, `loai`, `alt_text`, `kich_thuoc_w`, `kich_thuoc_h`, `dung_luong_b`, `checksum_md5`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 'anh02.jpg', 'assets/img/anh02.jpg', 'banner', 'anh02', 735, 418, 101530, '741a469ab3953bffc26b08236d17ded6', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(2, 'anh03.jpg', 'assets/img/anh03.jpg', 'banner', 'anh03', 1024, 585, 88145, '1811e0341ed2366757313e693c7d9dd6', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(3, 'anh04.jpg', 'assets/img/anh04.jpg', 'banner', 'anh04', 1024, 672, 90358, 'c9c927798622c447f1c931484f2e0257', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(4, 'anh05.jpg', 'assets/img/anh05.jpg', 'banner', 'anh05', 596, 800, 107929, 'e2e73c53015e1ce6c7693ab3fe81d324', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(5, 'anh06.jpg', 'assets/img/anh06.jpg', 'product', 'anh06', 593, 800, 108003, 'ecc40625210a30d9fd05ed2a76db34c6', '2025-10-18 01:11:54', '2025-10-18 01:11:54'),
(6, 'anh07.jpg', 'assets/img/anh07.jpg', 'product', 'anh07', 595, 800, 80017, '4729267d22c6d526ebae53c484b30de4', '2025-10-18 01:11:54', '2025-10-18 01:11:54'),
(7, 'anh08.jpg', 'assets/img/anh08.jpg', 'product', 'anh08', 585, 734, 78815, 'b07569613ccbaeb53d724defa4996770', '2025-10-18 01:11:54', '2025-10-18 01:11:54'),
(8, 'anh09.jpg', 'assets/img/anh09.jpg', 'product', 'anh09', 762, 958, 132904, '79ccee27e4255b559ffd8b757671b925', '2025-10-18 01:11:54', '2025-10-18 01:11:54'),
(9, 'anh10.jpg', 'assets/img/anh10.jpg', 'banner', 'anh10', 586, 733, 95051, 'd3897a1462bc47a14909b1132df25358', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(10, 'anh11.jpg', 'assets/img/anh11.jpg', 'banner', 'anh11', 581, 736, 85378, 'a18ec764c2410fb13efe12a8db2782cc', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(11, 'anh12.jpg', 'assets/img/anh12.jpg', 'banner', 'anh12', 757, 949, 143031, 'd908ae9ddd2e8d4dee465fb7336085ee', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(12, 'anh13.jpg', 'assets/img/anh13.jpg', 'banner', 'anh13', 759, 953, 91309, '827d43c8c6ab4b1a030b8716e280c13b', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(13, 'anh14.jpg', 'assets/img/anh14.jpg', 'banner', 'anh14', 751, 950, 128526, '788d1acc1b4732fcad7c966c26eace09', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(14, 'anh15.jpg', 'assets/img/anh15.jpg', 'banner', 'anh15', 595, 800, 81664, '95a6665aacf9ec0136adade50baa4a31', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(15, 'anh16.jpg', 'assets/img/anh16.jpg', 'banner', 'anh16', 595, 800, 86047, '2b50aa703c4b09543d92fabfa2589c8e', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(16, 'anh17.jpg', 'assets/img/anh17.jpg', 'banner', 'anh17', 589, 759, 101412, 'dedc6affcbdcf2f13d833820e781658c', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(17, 'anh18.jpg', 'assets/img/anh18.jpg', 'banner', 'anh18', 764, 953, 117246, '30a9ad3a16327d64356d96ad8247596e', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(18, 'anh19.jpg', 'assets/img/anh19.jpg', 'banner', 'anh19', 766, 945, 77894, '09b6736ca02027a251b8531254887f49', '2025-10-18 01:11:54', '2025-10-18 01:30:40'),
(19, 'anh20.jpg', 'assets/img/anh20.jpg', 'banner', 'anh20', 760, 1024, 216566, 'ebd62e6a98c2cf6aa94bd1a4e731e383', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(20, 'anh21.jpg', 'assets/img/anh21.jpg', 'banner', 'anh21', 530, 728, 72408, '08c3109244c889b38fa69afe7934a760', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(21, 'anh22.jpg', 'assets/img/anh22.jpg', 'banner', 'anh22', 764, 950, 70661, 'bc9320d8adc699872096cc55e7de6ef4', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(22, 'anh23.jpg', 'assets/img/anh23.jpg', 'banner', 'anh23', 764, 940, 226416, '71c335ab7a79fea1c868a00466773f37', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(23, 'anh24.jpg', 'assets/img/anh24.jpg', 'banner', 'anh24', 764, 930, 126040, '90d82355a417c4d775685d4784cd029f', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(24, 'anh25.jpg', 'assets/img/anh25.jpg', 'banner', 'anh25', 762, 932, 103781, '6be6a7dfcb210098e759411d250429d2', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(25, 'anh26.jpg', 'assets/img/anh26.jpg', 'banner', 'anh26', 764, 952, 177696, '08485ce7609c1c55f9e7ae87ca337314', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(26, 'anh27.jpg', 'assets/img/anh27.jpg', 'banner', 'anh27', 596, 738, 77082, '444247d72e6a976b4677d2b439fd0a2a', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(27, 'anh28.jpg', 'assets/img/anh28.jpg', 'banner', 'anh28', 760, 956, 119749, '334ef7afc6edbdfb025516ae59027eb1', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(28, 'anh29.jpg', 'assets/img/anh29.jpg', 'banner', 'anh29', 596, 734, 74589, '1c3f7a693eb635492ef4e0efe3a35f7a', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(29, 'anh31.jpg', 'assets/img/anh31.jpg', 'banner', 'anh31', 596, 750, 96794, '5aeb78f55d7d734109e4bb92edf7df57', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(30, 'anh32.jpg', 'assets/img/anh32.jpg', 'banner', 'anh32', 764, 926, 97663, 'da61b96dde82db45ef42a8adcca4bd08', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(31, 'anh33.jpg', 'assets/img/anh33.jpg', 'banner', 'anh33', 764, 950, 98680, '20af353bdaf7df5536a216af35dce790', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(32, 'anh34.jpg', 'assets/img/anh34.jpg', 'banner', 'anh34', 764, 954, 134765, 'e78f042b25046e30cc639eb073af6e14', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(33, 'facebook.svg', 'assets/img/facebook.svg', 'social', 'facebook', NULL, NULL, 435, '31b6575a23fd81361e748dd42150f7a9', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(34, 'icon1.webp', 'assets/img/icon1.webp', 'payment', 'icon1', 120, 80, 1694, '856391ad5d5cd3eb52687f5ae64e6239', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(35, 'icon2.webp', 'assets/img/icon2.webp', 'payment', 'icon2', 120, 80, 2122, '41357ba01dfeb0ca6c3878c673deb1e8', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(36, 'icon3.webp', 'assets/img/icon3.webp', 'payment', 'icon3', 120, 80, 1974, 'a39d14b85aa892055e09fa695561de1c', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(37, 'instagram.svg', 'assets/img/instagram.svg', 'social', 'instagram', NULL, NULL, 1596, 'cdb6e5b60d46df03732723d79bfb6d64', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(38, 'jcb.svg', 'assets/img/jcb.svg', 'payment', 'jcb', NULL, NULL, 6805, '7084ee984901d93f862477544c29c19f', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(39, 'mb.png', 'assets/img/mb.png', 'payment', 'mb', 91, 38, 1498, '2db5e0760c5c09ae10c17b886ecf3c9f', '2025-10-18 01:11:55', '2025-10-18 01:30:40'),
(40, 'momo.png', 'assets/img/momo.png', 'other', 'momo', 225, 225, 2923, '0fdc90212736cb1b7348b394c21dda30', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(41, 'momo1.webp', 'assets/img/momo1.webp', 'other', 'momo1', 1024, 1024, 15578, '802006270eb467ebd7e974ba54e90395', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(42, 'paypal.png', 'assets/img/paypal.png', 'payment', 'paypal', 600, 600, 7375, 'cc68e7866fe7c4ab8411975197e7cfa8', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(43, 'tiktok.svg', 'assets/img/tiktok.svg', 'social', 'tiktok', NULL, NULL, 275, '585d517a03e900f74cbdaf3a10416c86', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(44, 'twitter-x.svg', 'assets/img/twitter-x.svg', 'other', 'twitter-x', NULL, NULL, 301, '0874d24f4ef119e1ed122d2a7e0d0576', '2025-10-18 01:11:55', '2025-10-18 01:11:55'),
(45, 'youtube.svg', 'assets/img/youtube.svg', 'social', 'youtube', NULL, NULL, 893, 'c65b61617209b4700ff5c3a5cd72adda', '2025-10-18 01:11:55', '2025-10-18 01:30:40');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `id` bigint(20) NOT NULL,
  `vai_tro_id` bigint(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `ho_ten` varchar(255) DEFAULT NULL,
  `so_dien_thoai` varchar(50) DEFAULT NULL,
  `dia_chi_mac_dinh` text DEFAULT NULL,
  `trang_thai` tinyint(1) DEFAULT 1,
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `ngay_cap_nhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`id`, `vai_tro_id`, `email`, `mat_khau`, `ho_ten`, `so_dien_thoai`, `dia_chi_mac_dinh`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 2, '2344@gmail.com', '$2y$10$5JwLtbbqXsFDoxUVQXP1Ouw5QHOTs1Qb6eo5sNKxHmYVgK.yXVWtC', 'Trung Quan', NULL, NULL, 1, '2025-10-18 01:05:18', '2025-10-18 01:05:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phuong_thuc_thanh_toan`
--

CREATE TABLE `phuong_thuc_thanh_toan` (
  `id` bigint(20) NOT NULL,
  `ten` varchar(100) NOT NULL,
  `icon_duong_dan` varchar(512) NOT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `hoat_dong` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `phuong_thuc_thanh_toan`
--

INSERT INTO `phuong_thuc_thanh_toan` (`id`, `ten`, `icon_duong_dan`, `thu_tu`, `hoat_dong`) VALUES
(1, 'VISA', 'assets/img/icon1.webp', 0, 1),
(2, 'Mastercard', 'assets/img/icon2.webp', 1, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `san_pham`
--

CREATE TABLE `san_pham` (
  `id` bigint(20) NOT NULL,
  `danh_muc_id` bigint(20) DEFAULT NULL,
  `ten_san_pham` varchar(255) NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `thuong_hieu` varchar(100) DEFAULT NULL,
  `ma_sku_co_so` varchar(100) DEFAULT NULL,
  `trang_thai` tinyint(1) DEFAULT 1,
  `ngay_tao` datetime DEFAULT current_timestamp(),
  `ngay_cap_nhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `san_pham`
--

INSERT INTO `san_pham` (`id`, `danh_muc_id`, `ten_san_pham`, `mo_ta`, `thuong_hieu`, `ma_sku_co_so`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 3, 'Minji Dress', 'Đầm tối giản tôn dáng', 'LocalBrand', 'MINJI', 1, '2025-10-17 18:04:28', '2025-10-17 18:04:28'),
(2, 3, 'Amelie Kate Dress', 'Đầm hai dây cổ vuông', 'LocalBrand', 'AMELIE', 1, '2025-10-17 18:04:28', '2025-10-17 18:04:28'),
(3, 3, 'Mabel Dress', 'Đầm dạ tiệc corset', 'LocalBrand', 'MABEL', 1, '2025-10-17 18:04:28', '2025-10-17 18:04:28'),
(4, 3, 'Karen Dress', 'Đầm mini cúp ngực', 'LocalBrand', 'KAREN', 1, '2025-10-17 18:04:28', '2025-10-17 18:04:28'),
(5, 3, 'Minji Dress', NULL, NULL, 'MINJI-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(6, 3, 'Amelie Kate Dress', NULL, NULL, 'AMELIE-KATE-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(7, 3, 'Mabel dress', NULL, NULL, 'MABEL-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(8, 3, 'Karen Dress', NULL, NULL, 'KAREN-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(9, 3, 'Hazel Dress', NULL, NULL, 'HAZEL-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(10, 3, 'Yasmin dress', NULL, NULL, 'YASMIN-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(11, 3, 'Carina dress', NULL, NULL, 'CARINA-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(12, 3, 'Erza dress', NULL, NULL, 'ERZA-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(13, 3, 'Dotie Dress', NULL, NULL, 'DOTIE-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(14, 3, 'Garment Dress', NULL, NULL, 'GARMENT-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(15, 3, 'Emily Dress', NULL, NULL, 'EMILY-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(16, 3, 'Louisa dress', NULL, NULL, 'LOUISA-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(17, 3, 'Ariel Dress', NULL, NULL, 'ARIEL-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(18, 3, 'Vanessa Dress', NULL, NULL, 'VANESSA-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(19, 3, 'Flora dress', NULL, NULL, 'FLORA-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56'),
(20, 3, 'Daphne Dress', NULL, NULL, 'DAPHNE-DRESS', 1, '2025-10-18 01:37:56', '2025-10-18 01:37:56');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thanh_toan`
--

CREATE TABLE `thanh_toan` (
  `id` bigint(20) NOT NULL,
  `don_hang_id` bigint(20) NOT NULL,
  `so_tien` decimal(12,2) NOT NULL,
  `phuong_thuc` varchar(50) DEFAULT NULL,
  `trang_thai` enum('cho_xu_ly','thanh_cong','that_bai','hoan_tien') NOT NULL DEFAULT 'cho_xu_ly',
  `ma_giao_dich` varchar(255) DEFAULT NULL,
  `ket_qua_gateway` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ket_qua_gateway`)),
  `ngay_tao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ton_kho`
--

CREATE TABLE `ton_kho` (
  `kho_id` bigint(20) NOT NULL,
  `bien_the_id` bigint(20) NOT NULL,
  `so_luong` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `vai_tro`
--

CREATE TABLE `vai_tro` (
  `id` bigint(20) NOT NULL,
  `ten_vai_tro` varchar(50) NOT NULL,
  `mo_ta` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `vai_tro`
--

INSERT INTO `vai_tro` (`id`, `ten_vai_tro`, `mo_ta`) VALUES
(1, 'admin', 'Quan tri'),
(2, 'customer', 'Khach hang');

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_san_pham_min_price_img`
-- (See below for the actual view)
--
CREATE TABLE `v_san_pham_min_price_img` (
`id` bigint(20)
,`ten_san_pham` varchar(255)
,`gia_thap_nhat` decimal(12,2)
,`anh_dai_dien` text
);

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_san_pham_min_price_img`
--
DROP TABLE IF EXISTS `v_san_pham_min_price_img`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_san_pham_min_price_img`  AS SELECT `sp`.`id` AS `id`, `sp`.`ten_san_pham` AS `ten_san_pham`, min(`bt`.`gia`) AS `gia_thap_nhat`, coalesce(max(case when `a`.`anh_chinh` = 1 then `a`.`duong_dan` end),max(`a`.`duong_dan`)) AS `anh_dai_dien` FROM ((`san_pham` `sp` left join `bien_the_san_pham` `bt` on(`bt`.`san_pham_id` = `sp`.`id` and `bt`.`trang_thai` = 1)) left join `anh_san_pham` `a` on(`a`.`san_pham_id` = `sp`.`id`)) WHERE `sp`.`trang_thai` = 1 GROUP BY `sp`.`id`, `sp`.`ten_san_pham` ;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `anh_san_pham`
--
ALTER TABLE `anh_san_pham`
  ADD PRIMARY KEY (`id`),
  ADD KEY `san_pham_id` (`san_pham_id`),
  ADD KEY `bien_the_id` (`bien_the_id`),
  ADD KEY `idx_anh_san_pham_main` (`san_pham_id`,`anh_chinh`,`thu_tu`);

--
-- Chỉ mục cho bảng `bien_the_san_pham`
--
ALTER TABLE `bien_the_san_pham`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_sku` (`ma_sku`),
  ADD KEY `san_pham_id` (`san_pham_id`),
  ADD KEY `idx_bien_the_san_pham_sku` (`ma_sku`),
  ADD KEY `idx_bien_the_san_pham_price` (`san_pham_id`,`gia`);

--
-- Chỉ mục cho bảng `carousel_banner`
--
ALTER TABLE `carousel_banner`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `cau_hinh_site`
--
ALTER TABLE `cau_hinh_site`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `don_hang_id` (`don_hang_id`),
  ADD KEY `bien_the_id` (`bien_the_id`);

--
-- Chỉ mục cho bảng `chi_tiet_gio_hang`
--
ALTER TABLE `chi_tiet_gio_hang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gio_hang_id` (`gio_hang_id`),
  ADD KEY `bien_the_id` (`bien_the_id`);

--
-- Chỉ mục cho bảng `collection_box`
--
ALTER TABLE `collection_box`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `dang_ky_email`
--
ALTER TABLE `dang_ky_email`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `dang_ky_sms`
--
ALTER TABLE `dang_ky_sms`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `danh_gia`
--
ALTER TABLE `danh_gia`
  ADD PRIMARY KEY (`id`),
  ADD KEY `san_pham_id` (`san_pham_id`),
  ADD KEY `nguoi_dung_id` (`nguoi_dung_id`),
  ADD KEY `idx_danh_gia_sp_date` (`san_pham_id`,`ngay_tao`);

--
-- Chỉ mục cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cha_id` (`cha_id`);

--
-- Chỉ mục cho bảng `dieu_huong`
--
ALTER TABLE `dieu_huong`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nhom_footer_id` (`nhom_footer_id`);

--
-- Chỉ mục cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_don_hang` (`ma_don_hang`),
  ADD KEY `nguoi_dung_id` (`nguoi_dung_id`);

--
-- Chỉ mục cho bảng `don_hang_khuyen_mai`
--
ALTER TABLE `don_hang_khuyen_mai`
  ADD PRIMARY KEY (`id`),
  ADD KEY `don_hang_id` (`don_hang_id`),
  ADD KEY `khuyen_mai_id` (`khuyen_mai_id`);

--
-- Chỉ mục cho bảng `footer_nhom`
--
ALTER TABLE `footer_nhom`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `gio_hang`
--
ALTER TABLE `gio_hang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nguoi_dung_id` (`nguoi_dung_id`);

--
-- Chỉ mục cho bảng `kho`
--
ALTER TABLE `kho`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_khuyen_mai` (`ma_khuyen_mai`);

--
-- Chỉ mục cho bảng `mang_xa_hoi`
--
ALTER TABLE `mang_xa_hoi`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `media_anh`
--
ALTER TABLE `media_anh`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_media_anh_duong_dan` (`duong_dan`),
  ADD KEY `idx_loai` (`loai`);

--
-- Chỉ mục cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `vai_tro_id` (`vai_tro_id`);

--
-- Chỉ mục cho bảng `phuong_thuc_thanh_toan`
--
ALTER TABLE `phuong_thuc_thanh_toan`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  ADD PRIMARY KEY (`id`),
  ADD KEY `danh_muc_id` (`danh_muc_id`),
  ADD KEY `idx_san_pham_danhmuc_trangthai` (`danh_muc_id`,`trang_thai`);

--
-- Chỉ mục cho bảng `thanh_toan`
--
ALTER TABLE `thanh_toan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `don_hang_id` (`don_hang_id`);

--
-- Chỉ mục cho bảng `ton_kho`
--
ALTER TABLE `ton_kho`
  ADD PRIMARY KEY (`kho_id`,`bien_the_id`),
  ADD KEY `bien_the_id` (`bien_the_id`),
  ADD KEY `idx_ton_kho_variant` (`bien_the_id`,`kho_id`);

--
-- Chỉ mục cho bảng `vai_tro`
--
ALTER TABLE `vai_tro`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ten_vai_tro` (`ten_vai_tro`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `anh_san_pham`
--
ALTER TABLE `anh_san_pham`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT cho bảng `bien_the_san_pham`
--
ALTER TABLE `bien_the_san_pham`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT cho bảng `carousel_banner`
--
ALTER TABLE `carousel_banner`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `cau_hinh_site`
--
ALTER TABLE `cau_hinh_site`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `chi_tiet_gio_hang`
--
ALTER TABLE `chi_tiet_gio_hang`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `collection_box`
--
ALTER TABLE `collection_box`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `dang_ky_email`
--
ALTER TABLE `dang_ky_email`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `dang_ky_sms`
--
ALTER TABLE `dang_ky_sms`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `danh_gia`
--
ALTER TABLE `danh_gia`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `dieu_huong`
--
ALTER TABLE `dieu_huong`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `don_hang_khuyen_mai`
--
ALTER TABLE `don_hang_khuyen_mai`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `footer_nhom`
--
ALTER TABLE `footer_nhom`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `gio_hang`
--
ALTER TABLE `gio_hang`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `kho`
--
ALTER TABLE `kho`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `mang_xa_hoi`
--
ALTER TABLE `mang_xa_hoi`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `media_anh`
--
ALTER TABLE `media_anh`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=181;

--
-- AUTO_INCREMENT cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `phuong_thuc_thanh_toan`
--
ALTER TABLE `phuong_thuc_thanh_toan`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `thanh_toan`
--
ALTER TABLE `thanh_toan`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `vai_tro`
--
ALTER TABLE `vai_tro`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `anh_san_pham`
--
ALTER TABLE `anh_san_pham`
  ADD CONSTRAINT `anh_san_pham_ibfk_1` FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `anh_san_pham_ibfk_2` FOREIGN KEY (`bien_the_id`) REFERENCES `bien_the_san_pham` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `bien_the_san_pham`
--
ALTER TABLE `bien_the_san_pham`
  ADD CONSTRAINT `bien_the_san_pham_ibfk_1` FOREIGN KEY (`san_pham_id`) REFERENCES `san_pham` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD CONSTRAINT `chi_tiet_don_hang_ibfk_1` FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chi_tiet_don_hang_ibfk_2` FOREIGN KEY (`bien_the_id`) REFERENCES `bien_the_san_pham` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chi_tiet_gio_hang`
--
ALTER TABLE `chi_tiet_gio_hang`
  ADD CONSTRAINT `chi_tiet_gio_hang_ibfk_1` FOREIGN KEY (`gio_hang_id`) REFERENCES `gio_hang` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chi_tiet_gio_hang_ibfk_2` FOREIGN KEY (`bien_the_id`) REFERENCES `bien_the_san_pham` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  ADD CONSTRAINT `danh_muc_ibfk_1` FOREIGN KEY (`cha_id`) REFERENCES `danh_muc` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD CONSTRAINT `don_hang_ibfk_1` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `don_hang_khuyen_mai`
--
ALTER TABLE `don_hang_khuyen_mai`
  ADD CONSTRAINT `don_hang_khuyen_mai_ibfk_1` FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `don_hang_khuyen_mai_ibfk_2` FOREIGN KEY (`khuyen_mai_id`) REFERENCES `khuyen_mai` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `gio_hang`
--
ALTER TABLE `gio_hang`
  ADD CONSTRAINT `gio_hang_ibfk_1` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  ADD CONSTRAINT `san_pham_ibfk_1` FOREIGN KEY (`danh_muc_id`) REFERENCES `danh_muc` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `thanh_toan`
--
ALTER TABLE `thanh_toan`
  ADD CONSTRAINT `thanh_toan_ibfk_1` FOREIGN KEY (`don_hang_id`) REFERENCES `don_hang` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `ton_kho`
--
ALTER TABLE `ton_kho`
  ADD CONSTRAINT `ton_kho_ibfk_1` FOREIGN KEY (`kho_id`) REFERENCES `kho` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `ton_kho_ibfk_2` FOREIGN KEY (`bien_the_id`) REFERENCES `bien_the_san_pham` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
