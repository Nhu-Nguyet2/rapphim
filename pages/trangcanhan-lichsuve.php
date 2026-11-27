<?php
session_start();

// Sử dụng phương thức kết nối PDO duy nhất của hệ thống
require_once __DIR__ . '/../config/connect.php';

// Lấy ID Người Dùng từ Session (hỗ trợ session từ login DN.php, mặc định là 1 nếu chưa đăng nhập để xem demo)
$maNguoiDung = $_SESSION['user_id'] ?? $_SESSION['MaNguoiDung'] ?? $_SESSION['MaKH'] ?? 1;

// 1. Truy vấn thông tin người dùng từ bảng 'nguoidung'
$sql_user = "SELECT MaNguoiDung, TenDangNhap, HoTen, Email, SoDienThoai, VaiTro, LoaiThanhVien 
             FROM nguoidung 
             WHERE MaNguoiDung = ?";
$stmt_user = $pdo->prepare($sql_user);
$stmt_user->execute([$maNguoiDung]);
$user_db = $stmt_user->fetch();

// 2. Tính điểm thưởng tích lũy ĐỘNG từ tổng chi tiêu các đơn hàng đã thanh toán (bảng 'donhang')
// Cứ 1.000 VNĐ chi tiêu tích lũy = 1 điểm thưởng
$sql_points = "SELECT COALESCE(SUM(TongTien), 0) FROM donhang WHERE MaNguoiDung = ? AND TrangThai = 'Đã thanh toán'";
$stmt_points = $pdo->prepare($sql_points);
$stmt_points->execute([$maNguoiDung]);
$tongTienDaChi = (float)$stmt_points->fetchColumn();
$diemThuongDong = (int)floor($tongTienDaChi / 1000);

// 3. Đếm số lượng Voucher/Khuyến mãi còn hiệu lực ĐỘNG từ bảng 'khuyenmai'
$sql_voucher = "SELECT COUNT(*) FROM khuyenmai WHERE SoLuongCon > 0 AND (NgayKetThuc IS NULL OR NgayKetThuc >= CURDATE())";
$stmt_voucher = $pdo->query($sql_voucher);
$soVoucherDong = (int)$stmt_voucher->fetchColumn();

// Đóng gói mảng dữ liệu người dùng hiển thị
if ($user_db) {
    $user = [
        'MaNguoiDung'   => $user_db['MaNguoiDung'],
        'HoTen'         => $user_db['HoTen'] ?: 'Khách hàng',
        'Email'         => $user_db['Email'] ?: 'Chưa cập nhật',
        'SoDienThoai'   => $user_db['SoDienThoai'] ?: 'Chưa cập nhật',
        'HinhAnh'       => 'https://media-blog.jobsgo.vn/blog/wp-content/uploads/2025/12/avatar-vo-tri-cute-image-1-3.jpg',
        'DiemThuong'    => $diemThuongDong,
        'HangThanhVien' => $user_db['LoaiThanhVien'] ?: 'MEMBER',
        'SoVoucher'     => $soVoucherDong
    ];
} else {
    $user = [
        'MaNguoiDung'   => 0,
        'HoTen'         => 'Khách vãng lai',
        'Email'         => 'Chưa cập nhật',
        'SoDienThoai'   => 'Chưa cập nhật',
        'HinhAnh'       => 'https://media-blog.jobsgo.vn/blog/wp-content/uploads/2025/12/avatar-vo-tri-cute-image-1-3.jpg',
        'DiemThuong'    => 0,
        'HangThanhVien' => 'MEMBER',
        'SoVoucher'     => 0
    ];
}

// 4. Thống kê tổng số vé đã thanh toán của người dùng (Bảng 've' kết hợp 'donhang')
$sql_count_ve = "SELECT COUNT(v.MaVe) as TongVe 
                 FROM ve v 
                 JOIN donhang dh ON v.MaDonHang = dh.MaDonHang 
                 WHERE dh.MaNguoiDung = ? AND dh.TrangThai = 'Đã thanh toán'";
$stmt_count_ve = $pdo->prepare($sql_count_ve);
$stmt_count_ve->execute([$maNguoiDung]);
$tongVe = (int)$stmt_count_ve->fetchColumn();

// 5. Tiếp nhận tham số lọc lịch sử vé từ URL qua phương thức GET
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// 6. Truy vấn danh sách lịch sử đặt vé kết hợp nhiều bảng CSDL
$sql_history = "SELECT dh.MaDonHang as MaVe, dh.TongTien, dh.TrangThai, dh.MaDonHang as MaCodeQR, 
                       p.TenPhim, p.HinhAnh as Poster, 
                       rc.TenRap, 
                       sc.ThoiGianBatDau as ThoiGianChieu,
                       GROUP_CONCAT(g.SoGhe ORDER BY g.SoGhe SEPARATOR ', ') AS DanhSachGhe
                FROM ve v
                JOIN donhang dh ON v.MaDonHang = dh.MaDonHang
                JOIN suatchieu sc ON v.MaSuatChieu = sc.MaSuatChieu
                JOIN phim p ON sc.MaPhim = p.MaPhim
                JOIN phongchieu pc ON sc.MaPhong = pc.MaPhong
                JOIN rapchieu rc ON pc.MaRap = rc.MaRap
                JOIN ghe g ON v.MaGhe = g.MaGhe
                WHERE dh.MaNguoiDung = ?";

$params = [$maNguoiDung];

// Bổ sung điều kiện lọc theo thời gian suất chiếu
if ($filter === 'upcoming') {
    $sql_history .= " AND sc.ThoiGianBatDau >= NOW()";
} elseif ($filter === 'watched') {
    $sql_history .= " AND sc.ThoiGianBatDau < NOW()";
}

$sql_history .= " GROUP BY dh.MaDonHang, sc.MaSuatChieu ORDER BY sc.ThoiGianBatDau DESC";

$stmt_history = $pdo->prepare($sql_history);
$stmt_history->execute($params);
$history_list = $stmt_history->fetchAll();

// Tính toán tỷ lệ phần trăm thăng hạng thành viên động
$diemToNextTier = 2000;
$phanTramTier = min(100, round(($user['DiemThuong'] / $diemToNextTier) * 100));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang Cá Nhân & Lịch Sử Vé - JN Cinema</title>
    <!-- Font Awesome cho icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- File CSS riêng cho trang cá nhân & lịch sử vé -->
    <link rel="stylesheet" href="../css/trangcanhan-lichsuve.css?v=2.0">
</head>
<body>

    <!-- HEADER NAVIGATION -->
    <header>
        <div class="logo">
            <i class="fa-solid fa-film"></i> MOVIE CINEMA
        </div>
        <nav>
            <ul>
                <li><a href="trang-chu.php">Trang chủ</a></li>
                <li><a href="danhmucphim.php">Phim chiếu</a></li>
                <li><a href="chon-ghe.php">Chọn ghế</a></li>
                <li><a href="trangcanhan-lichsuve.php" class="active">Trang cá nhân</a></li>
                <li><a href="../admin/admin-quanlynguoidung.php">Quản trị</a></li>
                <li><a href="log-reg.php">Đăng nhập</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        
        <!-- THÔNG TIN TÀI KHOẢN -->
        <h2 class="section-title"><i class="fa-solid fa-user-gear"></i> Thông Tin Tài Khoản</h2>
        
        <div class="profile-card">
            <!-- Cột trái: Thông tin cá nhân -->
            <div class="user-main-info">
                <div class="avatar-box">
                    <img src="<?= htmlspecialchars($user['HinhAnh']) ?>" alt="Avatar" class="avatar">
                </div>
                <div class="user-details">
                    <h2><?= htmlspecialchars($user['HoTen']) ?></h2>
                    <p><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($user['Email']) ?></p>
                    <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($user['SoDienThoai']) ?></p>
                    <span class="badge-vip"><i class="fa-solid fa-crown"></i> <?= htmlspecialchars($user['HangThanhVien']) ?></span>
                    
                    <div class="profile-actions">
                        <a href="trangcanhan-lichsuve.php" class="btn-outline"><i class="fa-solid fa-rotate-right"></i> Làm mới</a>
                        <a href="../API/logout.php" class="btn-outline"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
                    </div>
                </div>
            </div>

            <!-- Cột phải: Thống kê & Tiến trình hạng -->
            <div class="user-stats-grid">
                <div class="stats-boxes">
                    <div class="stat-box">
                       <div class="num"><?= $tongVe ?></div>
                       <div class="label">Vé đã mua</div>
                    </div>
                    <div class="stat-box">
                        <div class="num"><?= number_format($user['DiemThuong']) ?></div>
                        <div class="label">Điểm thưởng</div>
                    </div>
                    <div class="stat-box">
                        <div class="num"><?= $user['SoVoucher'] ?></div>
                        <div class="label">Voucher khả dụng</div>
                    </div>
                </div>

                <div class="tier-progress">
                    <div class="tier-text">
                        <span>Hạng hiện tại: <?= htmlspecialchars($user['HangThanhVien']) ?></span>
                        <span>Tiến trình lên DIAMOND (<?= $phanTramTier ?>%)</span>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width: <?= $phanTramTier ?>%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LỊCH SỬ ĐẶT VÉ -->
        <div class="history-header">
            <h2 class="section-title"><i class="fa-solid fa-ticket"></i> Lịch Sử Đặt Vé</h2>
            <!-- Các liên kết truyền tham số lọc qua URL (GET) -->
            <div class="filter-tabs">
                <a href="?filter=all" class="tab-btn <?= $filter === 'all' ? 'active' : '' ?>">Tất cả</a>
                <a href="?filter=upcoming" class="tab-btn <?= $filter === 'upcoming' ? 'active' : '' ?>">Sắp chiếu</a>
                <a href="?filter=watched" class="tab-btn <?= $filter === 'watched' ? 'active' : '' ?>">Đã xem</a>
            </div>
        </div>

        <div class="ticket-list">
            <?php if (!empty($history_list)): ?>
                <?php foreach ($history_list as $ticket): ?>
                    <div class="ticket-card">
                        <img src="<?= htmlspecialchars($ticket['Poster']) ?>" 
                             alt="<?= htmlspecialchars($ticket['TenPhim']) ?>" 
                             class="poster-img"
                             onerror="this.src='https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQE9Bwz4umPJ4Ma20vp5kcEIYQlCh2PILw6znNtHL48a8t3J4wwbofNvzo&s=10'">
                        <div class="ticket-info">
                            <h3><?= htmlspecialchars($ticket['TenPhim']) ?></h3>
                            <p><i class="fa-solid fa-location-dot"></i> <strong>Rạp:</strong> <?= htmlspecialchars($ticket['TenRap']) ?></p>
                            <p><i class="fa-regular fa-clock"></i> <strong>Suất chiếu:</strong> <?= htmlspecialchars($ticket['ThoiGianChieu']) ?></p>
                            <p><i class="fa-solid fa-couch"></i> <strong>Ghế:</strong> <?= htmlspecialchars($ticket['DanhSachGhe']) ?></p>
                            <p><i class="fa-solid fa-money-bill-wave"></i> <strong>Tổng tiền:</strong> <?= number_format($ticket['TongTien'], 0, ',', '.') ?> VNĐ</p>
                            <p><i class="fa-solid fa-shield-check"></i> <strong>Trạng thái:</strong> <span class="status-badge status-paid"><?= htmlspecialchars($ticket['TrangThai']) ?></span></p>
                        </div>
                        <div class="ticket-right-action">
                            <span class="ticket-code">Mã đơn #<?= htmlspecialchars($ticket['MaCodeQR']) ?></span>
                            <a href="danhmucphim.php" class="btn-review"><i class="fa-regular fa-star"></i> Đặt thêm vé</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #777; font-size: 15px;">
                    Hiện bạn chưa có lịch sử đặt vé nào ở mục này.
                </p>
            <?php endif; ?>
        </div>

    </div>

    <!-- FOOTER -->
    <footer>
        <div class="footer-grid">
            <div>
                <div class="logo" style="margin-bottom: 12px;">
                    <i class="fa-solid fa-film"></i> JN Cinema
                </div>
                <p style="font-size: 13px; line-height: 1.6;">JN Cinema - Nơi mỗi suất chiếu là một khoảnh khắc đáng nhớ. Đặt vé nhanh, chọn ghế yêu thích, nhận ưu đãi mỗi tuần.</p>
            </div>
            <div class="footer-col">
                <h4>Khám phá</h4>
                <ul>
                    <li><a href="danhmucphim.php">Danh sách phim</a></li>
                    <li><a href="chon-ghe.php">Chọn ghế rạp chiếu</a></li>
                    <li><a href="trangcanhan-lichsuve.php">Trang cá nhân & lịch sử vé</a></li>
                    <li><a href="../admin/admin-quanlynguoidung.php">Quản trị người dùng</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Hỗ trợ khách hàng</h4>
                <ul>
                    <li><a href="#">Câu hỏi thường gặp</a></li>
                    <li><a href="#">Điều khoản sử dụng</a></li>
                    <li><a href="#">Chính sách bảo mật</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Liên hệ</h4>
                <ul>
                    <li>Hotline: 1900 0000</li>
                    <li>Email: hotro@jncinema.vn</li>
                    <li>Giờ làm việc: 8:00 - 22:00</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            © 2026 JN Cinema. All rights reserved.
        </div>
    </footer>

</body>
</html>