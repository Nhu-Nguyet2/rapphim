-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th10 27, 2026 lúc 11:16 AM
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
-- Cơ sở dữ liệu: `quanlyrapphim`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danhgia`
--

CREATE TABLE `danhgia` (
  `MaDanhGia` int(11) NOT NULL,
  `MaNguoiDung` int(11) NOT NULL,
  `MaPhim` int(11) NOT NULL,
  `SoSao` int(11) DEFAULT NULL CHECK (`SoSao` between 1 and 5),
  `NoiDung` text DEFAULT NULL,
  `NgayDanhGia` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `danhgia`
--

INSERT INTO `danhgia` (`MaDanhGia`, `MaNguoiDung`, `MaPhim`, `SoSao`, `NoiDung`, `NgayDanhGia`) VALUES
(1, 1, 1, 5, 'Phim rất hay, kịch tính từ đầu đến cuối!', '2026-10-16 10:00:00'),
(2, 1, 2, 4, 'Kỹ xảo và âm thanh xuất sắc.', '2026-10-11 11:30:00'),
(11, 1, 3, 4, 'Phim mẫu minh họa: hài hước, ấm áp.', '2026-10-21 10:00:00'),
(16, 1, 4, 5, 'Phim mẫu minh họa: hoạt hình kinh điển, hình ảnh đẹp.', '2026-10-21 12:00:00'),
(21, 1, 5, 5, 'Phim mẫu minh họa: cảm động, khóc nhiều đoạn.', '2026-10-26 10:00:00'),
(26, 1, 6, 5, 'Phim mẫu minh họa: hành động hoành tráng.', '2026-10-26 12:00:00'),
(31, 1, 7, 4, 'Phim mẫu minh họa: phá án hấp dẫn.', '2026-10-26 14:00:00'),
(36, 1, 8, 5, 'Phim mẫu minh họa: phiêu lưu kỳ diệu, hợp mọi lứa tuổi.', '2026-10-26 16:00:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `donhang`
--

CREATE TABLE `donhang` (
  `MaDonHang` int(11) NOT NULL,
  `MaNguoiDung` int(11) NOT NULL,
  `MaKhuyenMai` int(11) DEFAULT NULL,
  `TienGoc` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TienGiam` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TongTien` decimal(10,2) NOT NULL DEFAULT 0.00,
  `PhuongThucThanhToan` varchar(30) DEFAULT NULL,
  `TrangThai` varchar(20) DEFAULT NULL,
  `ThoiGianTao` datetime DEFAULT current_timestamp(),
  `ThoiGianHetHan` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `donhang`
--

INSERT INTO `donhang` (`MaDonHang`, `MaNguoiDung`, `MaKhuyenMai`, `TienGoc`, `TienGiam`, `TongTien`, `PhuongThucThanhToan`, `TrangThai`, `ThoiGianTao`, `ThoiGianHetHan`) VALUES
(101, 1, NULL, 180000.00, 0.00, 180000.00, 'MoMo', 'Đã thanh toán', '2026-10-15 19:00:00', '2026-10-15 19:15:00'),
(102, 1, NULL, 90000.00, 0.00, 90000.00, 'MoMo', 'Đã thanh toán', '2026-10-10 20:30:00', '2026-10-10 20:45:00'),
(103, 1, NULL, 200000.00, 0.00, 200000.00, 'ZaloPay', 'Đã thanh toán', '2026-10-02 17:30:00', '2026-10-02 17:45:00'),
(104, 1, NULL, 270000.00, 0.00, 270000.00, 'MoMo', 'Đã thanh toán', '2026-09-25 13:45:00', '2026-09-25 14:00:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ghe`
--

CREATE TABLE `ghe` (
  `MaGhe` int(11) NOT NULL,
  `MaPhong` int(11) NOT NULL,
  `MaLoaiGhe` int(11) NOT NULL,
  `SoGhe` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `ghe`
--

INSERT INTO `ghe` (`MaGhe`, `MaPhong`, `MaLoaiGhe`, `SoGhe`) VALUES
(1, 12, 1, 'A1'),
(2, 12, 1, 'A2'),
(3, 12, 1, 'A3'),
(4, 12, 1, 'A4'),
(5, 12, 1, 'A5'),
(6, 12, 1, 'A6'),
(7, 12, 1, 'A7'),
(8, 12, 1, 'A8'),
(9, 12, 1, 'A9'),
(10, 12, 1, 'A10'),
(11, 12, 1, 'A11'),
(12, 12, 1, 'A12'),
(13, 12, 1, 'B1'),
(14, 12, 1, 'B2'),
(15, 12, 1, 'B3'),
(16, 12, 1, 'B4'),
(17, 12, 1, 'B5'),
(18, 12, 1, 'B6'),
(19, 12, 1, 'B7'),
(20, 12, 1, 'B8'),
(21, 12, 1, 'B9'),
(22, 12, 1, 'B10'),
(23, 12, 1, 'B11'),
(24, 12, 1, 'B12'),
(25, 12, 1, 'C1'),
(26, 12, 1, 'C2'),
(27, 12, 1, 'C3'),
(28, 12, 1, 'C4'),
(29, 12, 1, 'C5'),
(30, 12, 1, 'C6'),
(31, 12, 1, 'C7'),
(32, 12, 1, 'C8'),
(33, 12, 1, 'C9'),
(34, 12, 1, 'C10'),
(35, 12, 1, 'C11'),
(36, 12, 1, 'C12'),
(37, 12, 2, 'D1'),
(38, 12, 2, 'D2'),
(39, 12, 2, 'D3'),
(40, 12, 2, 'D4'),
(41, 12, 2, 'D5'),
(42, 12, 2, 'D6'),
(43, 12, 2, 'D7'),
(44, 12, 2, 'D8'),
(45, 12, 2, 'D9'),
(46, 12, 2, 'D10'),
(47, 12, 2, 'D11'),
(48, 12, 2, 'D12'),
(49, 12, 2, 'E1'),
(50, 12, 2, 'E2'),
(51, 12, 2, 'E3'),
(52, 12, 2, 'E4'),
(53, 12, 2, 'E5'),
(54, 12, 2, 'E6'),
(55, 12, 2, 'E7'),
(56, 12, 2, 'E8'),
(57, 12, 2, 'E9'),
(58, 12, 2, 'E10'),
(59, 12, 2, 'E11'),
(60, 12, 2, 'E12'),
(61, 12, 2, 'F1'),
(62, 12, 2, 'F2'),
(63, 12, 2, 'F3'),
(64, 12, 2, 'F4'),
(65, 12, 2, 'F5'),
(66, 12, 2, 'F6'),
(67, 12, 2, 'F7'),
(68, 12, 2, 'F8'),
(69, 12, 2, 'F9'),
(70, 12, 2, 'F10'),
(71, 12, 2, 'F11'),
(72, 12, 2, 'F12'),
(73, 12, 2, 'G1'),
(74, 12, 2, 'G2'),
(75, 12, 2, 'G3'),
(76, 12, 2, 'G4'),
(77, 12, 2, 'G5'),
(78, 12, 2, 'G6'),
(79, 12, 2, 'G7'),
(80, 12, 2, 'G8'),
(81, 12, 2, 'G9'),
(82, 12, 2, 'G10'),
(83, 12, 2, 'G11'),
(84, 12, 2, 'G12'),
(85, 12, 3, 'H1-H2'),
(86, 12, 3, 'H3-H4'),
(87, 12, 3, 'H5-H6'),
(88, 12, 3, 'H7-H8'),
(89, 12, 3, 'H9-H10'),
(90, 12, 3, 'H11-H12');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khuyenmai`
--

CREATE TABLE `khuyenmai` (
  `MaKhuyenMai` int(11) NOT NULL,
  `MaCode` varchar(30) NOT NULL,
  `TenKhuyenMai` varchar(100) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `PhanTramGiam` int(11) NOT NULL,
  `NgayBatDau` date DEFAULT NULL,
  `NgayKetThuc` date DEFAULT NULL,
  `SoLuongCon` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `khuyenmai`
--

INSERT INTO `khuyenmai` (`MaKhuyenMai`, `MaCode`, `TenKhuyenMai`, `MoTa`, `PhanTramGiam`, `NgayBatDau`, `NgayKetThuc`, `SoLuongCon`) VALUES
(1, 'HSSV2026', 'Ưu đãi Học sinh - Sinh viên', 'Giảm 20% tổng hóa đơn cho HSSV (yêu cầu thẻ)', 20, '2026-10-01', '2026-12-31', 100),
(2, 'CUOITUAN', 'Cuối tuần xả stress', 'Giảm 10% áp dụng cho tất cả các suất chiếu thứ 7 và Chủ Nhật', 10, '2026-10-01', '2026-11-30', 500);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loaighe`
--

CREATE TABLE `loaighe` (
  `MaLoaiGhe` int(11) NOT NULL,
  `TenLoaiGhe` varchar(50) NOT NULL,
  `PhuThu` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `loaighe`
--

INSERT INTO `loaighe` (`MaLoaiGhe`, `TenLoaiGhe`, `PhuThu`) VALUES
(1, 'Ghế thường', 0.00),
(2, 'Ghế VIP', 20000.00),
(3, 'Ghế đôi', 100000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoidung`
--

CREATE TABLE `nguoidung` (
  `MaNguoiDung` int(11) NOT NULL,
  `TenDangNhap` varchar(50) NOT NULL,
  `MatKhauHash` varchar(255) NOT NULL,
  `HoTen` varchar(100) DEFAULT NULL,
  `Email` varchar(100) NOT NULL,
  `SoDienThoai` varchar(15) DEFAULT NULL,
  `VaiTro` varchar(20) NOT NULL DEFAULT 'NguoiDung',
  `LoaiThanhVien` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoidung`
--

INSERT INTO `nguoidung` (`MaNguoiDung`, `TenDangNhap`, `MatKhauHash`, `HoTen`, `Email`, `SoDienThoai`, `VaiTro`, `LoaiThanhVien`) VALUES
(1, 'nhunguyet', '$2y$10$pTqiTVISZ7nWI8nAv1jmQeZO6pVruTEjLf4UwnoKRk.8hFhPQjTG2', 'Trương Võ Như Nguyệt', '2531540101@vaa.edu.vn', '0867398249', 'NguoiDung', 'VIP'),
(6, 'admin', '$2y$10$pTqiTVISZ7nWI8nAv1jmQeZO6pVruTEjLf4UwnoKRk.8hFhPQjTG2', 'admin', 'admin@gmail.com', '0789432122', 'QuanTri', 'VIP');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phim`
--

CREATE TABLE `phim` (
  `MaPhim` int(11) NOT NULL,
  `TenPhim` varchar(255) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `DaoDien` varchar(100) DEFAULT NULL,
  `DienVien` varchar(255) DEFAULT NULL,
  `ThoiLuong` int(11) DEFAULT NULL,
  `NgayKhoiChieu` date DEFAULT NULL,
  `DoTuoi` varchar(10) DEFAULT NULL,
  `TrangThai` varchar(20) DEFAULT NULL,
  `HinhAnh` varchar(255) DEFAULT NULL,
  `Trailer` varchar(255) DEFAULT NULL,
  `LuotXem` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phim`
--

INSERT INTO `phim` (`MaPhim`, `TenPhim`, `MoTa`, `DaoDien`, `DienVien`, `ThoiLuong`, `NgayKhoiChieu`, `DoTuoi`, `TrangThai`, `HinhAnh`, `Trailer`, `LuotXem`) VALUES
(1, 'Trại Buôn Người', 'Bị dụ dỗ bởi những lời mời làm việc lương cao ở nước ngoài, một lập trình viên tài năng và một nữ người mẫu rơi vào cạm bẫy của tổ chức cờ bạc lừa đảo xuyên quốc gia khét tiếng. Bị giam cầm và ngược đãi trong \"trại buôn người\", họ buộc phải lập kế hoạch giải cứu chính mình và lật tẩy đường dây tội ác tinh vi trước khi quá muộn.', 'Thân Áo', 'Trương Nghệ Hưng, Kim Thần, Vương Truyền Quân', 90, '2026-10-01', 'T18', 'Đang chiếu', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQE9Bwz4umPJ4Ma20vp5kcEIYQlCh2PILw6znNtHL48a8t3J4wwbofNvzo&s=10', 'https://youtu.be/xGiimAKN0TM?si=sy368GCyCA1Jmd2T', 12850),
(2, 'Vùng Đất Quỷ Dữ', 'Thảm họa sinh học kinh hoàng bùng nổ, biến thành phố sầm uất thành vùng đất chết tràn ngập những sinh vật đột biến gớm ghiếc và thây ma khát máu. Một đội đặc nhiệm tinh nhuệ nhận lệnh thâm nhập vào khu vực bị cách ly để tìm kiếm dữ liệu bí mật và đối mặt với vũ khí sinh học nguy hiểm nhất từng được tạo ra.', 'Zach Cregger', 'Milla Jovovich, Kaya Scodelario, Robbie Amell', 100, '2026-10-05', 'T18', 'Đang chiếu', 'https://upload.wikimedia.org/wikipedia/vi/1/15/ResidentEvil2026poster.jpg?utm_source=vi.wikipedia.org&utm_campaign=index&utm_content=original', 'https://youtu.be/2flaT7JNc-U?si=vbRoSNoCMLQtIa2N', 15420),
(3, 'Lên Hương', 'Một gia đình làm nghề sản xuất nhang truyền thống nhiều đời đang trên bờ vực phá sản thì bất ngờ nhận được cơ hội đầu tư triệu đô lạ lùng. Giữa vòng xoáy tiền tài, danh vọng và những trò cười trớ trêu khi \"lên hương\", các thành viên dần nhận ra giá trị cốt lõi của mái ấm và tình người.', 'Vũ Ngọc Đãng', 'NSND Hồng Vân, Thu Trang, Kiều Minh Tuấn', 105, '2026-10-10', 'T16', 'Đang chiếu', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTWfr7BPC_TpWRlwswjuY97poPmTCTIX5JL_9Ns9pkJrc6Qi18l-ahPDv0&s=10', 'https://youtu.be/tMu23yKJ9_c?si=eKQG9ULLjVGfUL3C', 9320),
(4, 'Laputa: Lâu Đài Trên Không', 'Cậu bé thợ mỏ Pazu tình cờ đỡ được Sheeta – cô gái mang viên đá pha lê lơ lửng rơi từ bầu trời xuống. Cả hai cùng bước vào cuộc phiêu lưu vĩ đại để tìm kiếm Laputa, tòa lâu đài huyền thoại bay giữa các tầng mây, vượt qua sự truy lùng ráo riết của băng hải tặc Dola và lực lượng quân đội mật thám.', 'Hayao Miyazaki', 'Mayumi Tanaka, Keiko Yokozawa, Minori Terada', 99, '2026-10-12', 'P', 'Đang chiếu', 'https://static-cgv.vncdn.vn/media/catalog/product/cache/1/image/c5f0a1eff4c394a251036189ccddaacd/o/u/outlined_poster_castle-in-the-sky.jpg', 'https://youtu.be/0P8vhBmiA14?si=M5xSCgnUY7bipzZT', 28900),
(5, 'Mãi Nợ Một Lời Tạm Biệt', 'Một tác phẩm điện ảnh gia đình đẫm nước mắt kể về hành trình gắn kết muộn màng giữa người cháu trai và người bà trong những ngày tháng cuối cùng. Bộ phim là khúc ca trầm lắng về sự hy sinh thầm lặng của bậc sinh thành và nỗi nuối tiếc khôn nguôi khi những lời tạm biệt mãi chưa kịp cất lên.', 'Pat Boonnitipat', 'Billkin Putthipong, Usha Seamkhum, Tu Tontawan', 115, '2026-10-15', 'T16', 'Đang chiếu', 'https://cinestar.com.vn/_next/image/?url=https%3A%2F%2Fapi-website.cinestar.com.vn%2Fmedia%2Fwysiwyg%2FPosters%2F09-2026%2Fmai-no_1.jpg&w=3840&q=75', 'https://youtu.be/ck5rOLF1u98?si=lkFGHppL8BIbW_3j', 21300),
(6, 'Cổ Thuật Hắc Ngải', 'Nhà báo Fon điều tra vụ bùa ngải hàng loạt năm xưa, trong khi nhóm 4 YouTuber trẻ liên tiếp gặp hiện tượng kinh hoàng sau chuyến đi nước ngoài.', 'Peiji Goh, Yong Choon Lin', 'Kao Supassara, Philip Keung, Glenn Yong, Bront Palarae', 110, '2026-09-11', 'T16', 'Đang chiếu', 'https://photo-baomoi.bmcdn.me/1a5fcad18f9a66c43f8b.jpg', 'https://youtu.be/xS78twDlk2Q?si=iyKYi1l2MsEjbuIC', 18400),
(7, 'Quỷ Quyệt: Ranh Giới Vô Định', 'Gemma, một bà mẹ trẻ, cùng con gái Maya sống trong ngôi nhà thời thơ ấu của mình, bỗng phát hiện mình có thể du hành tới cõi vô định — nơi trú ngụ của những linh hồn lạc lối.', 'Jacob Chase', 'Amelia Eve, Brandon Perea, Maisie Richardson-Sellers, Lin Shaye', 108, '2026-08-21', 'T16', 'Đang chiếu', 'https://static-cgv.vncdn.vn/media/catalog/product/cache/1/image/c5f0a1eff4c394a251036189ccddaacd/i/s/is6_intl_online_1080x1350_tsr_bluehands_02_1_.jpg', 'https://youtu.be/cQnIhxd5aQM?si=TbWjXU5QgbJAXdpL', 15200),
(8, 'Scotty: Giải Cứu Hoàng Thượng', 'Scotty, một chú mèo hoang nhanh trí, bất ngờ bị kéo vào cuộc phiêu lưu cùng Katie, một cô mèo nhà kiêu kỳ, để vượt qua hiểm nguy và hiểu được ý nghĩa thật sự của mái ấm.', 'Mohammad Pirzadi', 'William Hope, Stuart Milligan, Phil Cornwell, Walles Hamonde', 95, '2026-10-02', 'P', 'Đang chiếu', 'https://starlight.vn/Areas/Admin/Content/Fileuploads/images/POSTER2026/Scotty-giai-cuu-hoang-thuong.jpg', 'https://youtu.be/B6z2QdwrJ8A?si=dw1-nTgqt81x2RLM', 19800);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phim_theloai`
--

CREATE TABLE `phim_theloai` (
  `MaPhim` int(11) NOT NULL,
  `MaTheLoai` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phim_theloai`
--

INSERT INTO `phim_theloai` (`MaPhim`, `MaTheLoai`) VALUES
(1, 1),
(1, 2),
(1, 9),
(2, 1),
(2, 3),
(2, 8),
(3, 4),
(3, 5),
(3, 10),
(4, 6),
(4, 7),
(4, 12),
(5, 5),
(5, 10),
(5, 11),
(6, 8),
(7, 2),
(7, 13),
(8, 4),
(8, 6);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phongchieu`
--

CREATE TABLE `phongchieu` (
  `MaPhong` int(11) NOT NULL,
  `MaRap` int(11) NOT NULL,
  `TenPhong` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phongchieu`
--

INSERT INTO `phongchieu` (`MaPhong`, `MaRap`, `TenPhong`) VALUES
(1, 1, 'Phòng 01'),
(2, 1, 'Phòng 02'),
(3, 1, 'Phòng 03'),
(4, 1, 'Phòng 04'),
(5, 2, 'Phòng 01'),
(6, 2, 'Phòng 02'),
(7, 2, 'Phòng 03'),
(8, 2, 'Phòng 04'),
(9, 3, 'Phòng 01'),
(10, 3, 'Phòng 02'),
(11, 3, 'Phòng 03'),
(12, 3, 'Phòng 04'),
(13, 4, 'Phòng 01'),
(14, 4, 'Phòng 02'),
(15, 4, 'Phòng 03'),
(16, 4, 'Phòng 04'),
(17, 5, 'Phòng 01'),
(18, 5, 'Phòng 02'),
(19, 5, 'Phòng 03'),
(20, 5, 'Phòng 04'),
(21, 6, 'Phòng 01'),
(22, 6, 'Phòng 02'),
(23, 6, 'Phòng 03'),
(24, 6, 'Phòng 04'),
(25, 7, 'Phòng 01'),
(26, 7, 'Phòng 02'),
(27, 7, 'Phòng 03'),
(28, 7, 'Phòng 04');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rapchieu`
--

CREATE TABLE `rapchieu` (
  `MaRap` int(11) NOT NULL,
  `TenRap` varchar(100) NOT NULL,
  `DiaChi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `rapchieu`
--

INSERT INTO `rapchieu` (`MaRap`, `TenRap`, `DiaChi`) VALUES
(1, 'JN Cinema Gò Vấp', 'Gò Vấp, TP.HCM'),
(2, 'JN Cinema Thủ Đức', 'Thủ Đức, TP.HCM'),
(3, 'JN Cinema Quận 1', 'Quận 1, TP.HCM'),
(4, 'JN Cinema Cầu Giấy', 'Cầu Giấy, Hà Nội'),
(5, 'JN Cinema Hoàn Kiếm', 'Hoàn Kiếm, Hà Nội'),
(6, 'JN Cinema Hải Châu', 'Hải Châu, Đà Nẵng'),
(7, 'JN Cinema Ninh Kiều', 'Ninh Kiều, Cần Thơ');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `suatchieu`
--

CREATE TABLE `suatchieu` (
  `MaSuatChieu` int(11) NOT NULL,
  `MaPhim` int(11) NOT NULL,
  `MaPhong` int(11) NOT NULL,
  `ThoiGianBatDau` datetime NOT NULL,
  `ThoiGianKetThuc` datetime NOT NULL,
  `DinhDang` varchar(20) DEFAULT NULL,
  `NgonNgu` varchar(30) DEFAULT NULL,
  `GiaCoBan` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `suatchieu`
--

INSERT INTO `suatchieu` (`MaSuatChieu`, `MaPhim`, `MaPhong`, `ThoiGianBatDau`, `ThoiGianKetThuc`, `DinhDang`, `NgonNgu`, `GiaCoBan`) VALUES
(1, 1, 12, '2026-10-27 20:00:00', '2026-10-27 21:55:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(2, 2, 11, '2026-10-27 17:30:00', '2026-10-27 19:30:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(3, 1, 5, '2026-10-28 09:30:00', '2026-10-28 11:25:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(4, 3, 6, '2026-10-28 14:45:00', '2026-10-28 16:30:00', '2D', 'Lồng tiếng', 80000.00),
(5, 1, 1, '2026-10-29 17:30:00', '2026-10-29 19:25:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(6, 2, 2, '2026-10-29 20:00:00', '2026-10-29 22:00:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(7, 4, 13, '2026-10-30 12:00:00', '2026-10-30 14:04:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(8, 5, 14, '2026-10-30 17:30:00', '2026-10-30 19:20:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(9, 1, 17, '2026-10-31 12:00:00', '2026-10-31 13:55:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(10, 2, 18, '2026-10-31 22:15:00', '2026-11-01 00:15:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(11, 3, 21, '2026-10-31 09:30:00', '2026-10-31 11:15:00', '2D', 'Lồng tiếng', 80000.00),
(13, 1, 25, '2026-10-27 14:45:00', '2026-10-27 16:40:00', '2D', 'Phụ đề Tiếng Việt', 80000.00),
(14, 5, 26, '2026-10-27 20:00:00', '2026-10-27 21:50:00', '2D', 'Phụ đề Tiếng Việt', 80000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `theloai`
--

CREATE TABLE `theloai` (
  `MaTheLoai` int(11) NOT NULL,
  `TenTheLoai` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `theloai`
--

INSERT INTO `theloai` (`MaTheLoai`, `TenTheLoai`) VALUES
(1, 'Hành động'),
(2, 'Giật gân'),
(3, 'Viễn tưởng'),
(4, 'Hài hước'),
(5, 'Tâm lý'),
(6, 'Hoạt hình'),
(7, 'Phiêu lưu'),
(8, 'Kinh dị / Tâm linh'),
(9, 'Tội phạm'),
(10, 'Gia đình'),
(11, 'Tình cảm'),
(12, 'Kỳ ảo'),
(13, 'Kinh dị');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ve`
--

CREATE TABLE `ve` (
  `MaVe` int(11) NOT NULL,
  `MaDonHang` int(11) NOT NULL,
  `MaSuatChieu` int(11) NOT NULL,
  `MaGhe` int(11) NOT NULL,
  `GiaVe` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `ve`
--

INSERT INTO `ve` (`MaVe`, `MaDonHang`, `MaSuatChieu`, `MaGhe`, `GiaVe`) VALUES
(440192, 104, 4, 28, 90000.00),
(440193, 104, 4, 29, 90000.00),
(440194, 104, 4, 30, 90000.00),
(551092, 103, 3, 59, 100000.00),
(551093, 103, 3, 60, 100000.00),
(772311, 102, 2, 41, 90000.00),
(884920, 101, 1, 68, 90000.00),
(884921, 101, 1, 69, 90000.00);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  ADD PRIMARY KEY (`MaDanhGia`),
  ADD UNIQUE KEY `uq_dg_nguoidung_phim` (`MaNguoiDung`,`MaPhim`),
  ADD KEY `fk_dg_phim` (`MaPhim`);

--
-- Chỉ mục cho bảng `donhang`
--
ALTER TABLE `donhang`
  ADD PRIMARY KEY (`MaDonHang`),
  ADD KEY `fk_dh_nguoidung` (`MaNguoiDung`),
  ADD KEY `fk_dh_khuyenmai` (`MaKhuyenMai`);

--
-- Chỉ mục cho bảng `ghe`
--
ALTER TABLE `ghe`
  ADD PRIMARY KEY (`MaGhe`),
  ADD UNIQUE KEY `uq_ghe_phong_soghe` (`MaPhong`,`SoGhe`),
  ADD KEY `fk_ghe_loaighe` (`MaLoaiGhe`);

--
-- Chỉ mục cho bảng `khuyenmai`
--
ALTER TABLE `khuyenmai`
  ADD PRIMARY KEY (`MaKhuyenMai`),
  ADD UNIQUE KEY `MaCode` (`MaCode`);

--
-- Chỉ mục cho bảng `loaighe`
--
ALTER TABLE `loaighe`
  ADD PRIMARY KEY (`MaLoaiGhe`);

--
-- Chỉ mục cho bảng `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`MaNguoiDung`),
  ADD UNIQUE KEY `TenDangNhap` (`TenDangNhap`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Chỉ mục cho bảng `phim`
--
ALTER TABLE `phim`
  ADD PRIMARY KEY (`MaPhim`);

--
-- Chỉ mục cho bảng `phim_theloai`
--
ALTER TABLE `phim_theloai`
  ADD PRIMARY KEY (`MaPhim`,`MaTheLoai`),
  ADD KEY `fk_ptl_theloai` (`MaTheLoai`);

--
-- Chỉ mục cho bảng `phongchieu`
--
ALTER TABLE `phongchieu`
  ADD PRIMARY KEY (`MaPhong`),
  ADD KEY `fk_phong_rap` (`MaRap`);

--
-- Chỉ mục cho bảng `rapchieu`
--
ALTER TABLE `rapchieu`
  ADD PRIMARY KEY (`MaRap`);

--
-- Chỉ mục cho bảng `suatchieu`
--
ALTER TABLE `suatchieu`
  ADD PRIMARY KEY (`MaSuatChieu`),
  ADD KEY `fk_sc_phim` (`MaPhim`),
  ADD KEY `fk_sc_phong` (`MaPhong`);

--
-- Chỉ mục cho bảng `theloai`
--
ALTER TABLE `theloai`
  ADD PRIMARY KEY (`MaTheLoai`);

--
-- Chỉ mục cho bảng `ve`
--
ALTER TABLE `ve`
  ADD PRIMARY KEY (`MaVe`),
  ADD UNIQUE KEY `uq_ve_suat_ghe` (`MaSuatChieu`,`MaGhe`),
  ADD KEY `fk_ve_donhang` (`MaDonHang`),
  ADD KEY `fk_ve_ghe` (`MaGhe`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  MODIFY `MaDanhGia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT cho bảng `donhang`
--
ALTER TABLE `donhang`
  MODIFY `MaDonHang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT cho bảng `ghe`
--
ALTER TABLE `ghe`
  MODIFY `MaGhe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT cho bảng `khuyenmai`
--
ALTER TABLE `khuyenmai`
  MODIFY `MaKhuyenMai` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `loaighe`
--
ALTER TABLE `loaighe`
  MODIFY `MaLoaiGhe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `MaNguoiDung` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `phim`
--
ALTER TABLE `phim`
  MODIFY `MaPhim` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `phongchieu`
--
ALTER TABLE `phongchieu`
  MODIFY `MaPhong` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT cho bảng `rapchieu`
--
ALTER TABLE `rapchieu`
  MODIFY `MaRap` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `suatchieu`
--
ALTER TABLE `suatchieu`
  MODIFY `MaSuatChieu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT cho bảng `theloai`
--
ALTER TABLE `theloai`
  MODIFY `MaTheLoai` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `ve`
--
ALTER TABLE `ve`
  MODIFY `MaVe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=884922;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  ADD CONSTRAINT `fk_dg_nguoidung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `nguoidung` (`MaNguoiDung`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dg_phim` FOREIGN KEY (`MaPhim`) REFERENCES `phim` (`MaPhim`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `donhang`
--
ALTER TABLE `donhang`
  ADD CONSTRAINT `fk_dh_khuyenmai` FOREIGN KEY (`MaKhuyenMai`) REFERENCES `khuyenmai` (`MaKhuyenMai`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dh_nguoidung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `nguoidung` (`MaNguoiDung`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `ghe`
--
ALTER TABLE `ghe`
  ADD CONSTRAINT `fk_ghe_loaighe` FOREIGN KEY (`MaLoaiGhe`) REFERENCES `loaighe` (`MaLoaiGhe`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ghe_phong` FOREIGN KEY (`MaPhong`) REFERENCES `phongchieu` (`MaPhong`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `phim_theloai`
--
ALTER TABLE `phim_theloai`
  ADD CONSTRAINT `fk_ptl_phim` FOREIGN KEY (`MaPhim`) REFERENCES `phim` (`MaPhim`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ptl_theloai` FOREIGN KEY (`MaTheLoai`) REFERENCES `theloai` (`MaTheLoai`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `phongchieu`
--
ALTER TABLE `phongchieu`
  ADD CONSTRAINT `fk_phong_rap` FOREIGN KEY (`MaRap`) REFERENCES `rapchieu` (`MaRap`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `suatchieu`
--
ALTER TABLE `suatchieu`
  ADD CONSTRAINT `fk_sc_phim` FOREIGN KEY (`MaPhim`) REFERENCES `phim` (`MaPhim`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sc_phong` FOREIGN KEY (`MaPhong`) REFERENCES `phongchieu` (`MaPhong`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `ve`
--
ALTER TABLE `ve`
  ADD CONSTRAINT `fk_ve_donhang` FOREIGN KEY (`MaDonHang`) REFERENCES `donhang` (`MaDonHang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ve_ghe` FOREIGN KEY (`MaGhe`) REFERENCES `ghe` (`MaGhe`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ve_suatchieu` FOREIGN KEY (`MaSuatChieu`) REFERENCES `suatchieu` (`MaSuatChieu`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
