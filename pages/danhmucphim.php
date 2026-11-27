<?php
session_start();

// Sử dụng phương thức kết nối PDO duy nhất của hệ thống
require_once __DIR__ . '/../config/connect.php';

// 1. Lấy danh sách thể loại từ CSDL (Bảng 'theloai') để đổ vào dropdown
$stmt_categories = $pdo->query("SELECT MaTheLoai, TenTheLoai FROM theloai ORDER BY MaTheLoai ASC");
$theloai_list = $stmt_categories->fetchAll();

// 2. Tiếp nhận tham số lọc thể loại từ URL (Phương thức HTTP GET)
$selected_genre = isset($_GET['genre']) ? trim($_GET['genre']) : 'all';

// Ánh xạ từ khóa tiếng Anh (từ sơ đồ lưu đồ / URL) sang ID thể loại trong CSDL nếu có
$slug_map = [
    'action'    => 1, // Hành động
    'thriller'  => 2, // Giật gân
    'sci-fi'    => 3, // Viễn tưởng
    'comedy'    => 4, // Hài hước
    'drama'     => 5, // Tâm lý
    'anime'     => 6, // Hoạt hình
    'adventure' => 7, // Phiêu lưu
    'horror'    => 8, // Kinh dị / Tâm linh
];

$genre_id = null;
if ($selected_genre !== 'all' && $selected_genre !== '') {
    if (is_numeric($selected_genre)) {
        $genre_id = (int)$selected_genre;
    } elseif (isset($slug_map[strtolower($selected_genre)])) {
        $genre_id = $slug_map[strtolower($selected_genre)];
    }
}

// 3. Truy vấn danh sách phim ĐỘNG từ CSDL (Bảng 'phim' kết hợp 'phim_theloai' và 'theloai')
if ($genre_id !== null) {
    $sql_movies = "SELECT 
                        p.MaPhim,
                        p.TenPhim,
                        p.MoTa,
                        p.ThoiLuong,
                        p.HinhAnh,
                        p.DoTuoi,
                        p.TrangThai,
                        GROUP_CONCAT(DISTINCT tl.TenTheLoai ORDER BY tl.MaTheLoai ASC SEPARATOR ' / ') AS genre_name
                   FROM phim p
                   LEFT JOIN phim_theloai ptl ON p.MaPhim = ptl.MaPhim
                   LEFT JOIN theloai tl ON ptl.MaTheLoai = tl.MaTheLoai
                   WHERE p.MaPhim IN (
                       SELECT MaPhim FROM phim_theloai WHERE MaTheLoai = :genre_id
                   )
                   GROUP BY p.MaPhim
                   ORDER BY p.MaPhim ASC";
    $stmt_movies = $pdo->prepare($sql_movies);
    $stmt_movies->execute([':genre_id' => $genre_id]);
} else {
    $sql_movies = "SELECT 
                        p.MaPhim,
                        p.TenPhim,
                        p.MoTa,
                        p.ThoiLuong,
                        p.HinhAnh,
                        p.DoTuoi,
                        p.TrangThai,
                        GROUP_CONCAT(DISTINCT tl.TenTheLoai ORDER BY tl.MaTheLoai ASC SEPARATOR ' / ') AS genre_name
                   FROM phim p
                   LEFT JOIN phim_theloai ptl ON p.MaPhim = ptl.MaPhim
                   LEFT JOIN theloai tl ON ptl.MaTheLoai = tl.MaTheLoai
                   GROUP BY p.MaPhim
                   ORDER BY p.MaPhim ASC";
    $stmt_movies = $pdo->query($sql_movies);
}

// 4. Trích xuất tập kết quả vào mảng $filtered_movies (khớp chuẩn sơ đồ luồng dữ liệu)
$filtered_movies = $stmt_movies->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh Sách Phim - Movie Cinema</title>
    <!-- File CSS riêng biệt theo thiết kế JN Cinema -->
    <link rel="stylesheet" href="../css/common.css?v=3.0">
</head>
<body>

    <!-- 1. HEADER / NAVIGATION -->
    <header>
        <ul class="nav-menu">
            <li><a href="trang-chu.php" class="nav-link">Trang chủ</a></li>
            <li><a href="danhmucphim.php" class="nav-link active">Phim chiếu</a></li>
            <li><a href="search.php" class="nav-link">Tìm kiếm</a></li>
            <li><a href="chon-ghe.php" class="nav-link">Chọn ghế</a></li>
            <li><a href="chon-ghe.php" class="nav-link">Thanh toán</a></li>
            <li><a href="trangcanhan-lichsuve.php" class="nav-link">Trang cá nhân</a></li>
            <li><a href="log-reg.php" class="nav-link">Đăng nhập</a></li>
        </ul>
    </header>

    <!-- 2. BANNER TẠO ĐIỂM NHẤN CAO CẤP -->
    <section class="promo-banner">
        <h1>🎬 THẾ GIỚI ĐIỆN ẢNH JN CINEMA</h1>
        <p>Đặt vé trực tuyến nhanh chóng · Chọn vị trí ghế đẹp nhất · Nhận ưu đãi Bắp & Nước cực hấp dẫn</p>
    </section>

    <!-- 3. CONTENT CHÍNH -->
    <main class="container">
        
        <div class="section-header">
            <h2>DANH SÁCH PHIM ĐANG CHIẾU</h2>

            <!-- Thanh lọc thể loại: kết hợp Form GET và nút Lọc khớp đúng sơ đồ lưu đồ -->
            <form action="danhmucphim.php" method="GET" class="filter-form">
                <div class="filter-box">
                    <label for="genre-select">Thể loại:</label>
                    <select name="genre" class="filter-select" id="genre-select">
                        <option value="all" <?= ($selected_genre === 'all' || empty($selected_genre)) ? 'selected' : '' ?>>Tất cả thể loại</option>
                        <?php foreach ($theloai_list as $tl): ?>
                            <option value="<?= htmlspecialchars($tl['MaTheLoai']) ?>" 
                                <?= ($selected_genre == $tl['MaTheLoai'] || (isset($slug_map[$selected_genre]) && $slug_map[$selected_genre] == $tl['MaTheLoai'])) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tl['TenTheLoai']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-filter">Lọc</button>
            </form>
        </div>

        <!-- 4. LƯỚI DANH SÁCH PHIM ĐỘNG (4 CỘT) -->
        <div class="movie-grid">
            <?php if (!empty($filtered_movies)): ?>
                <?php foreach ($filtered_movies as $movie): ?>
                    <div class="movie-card">
                        <img src="<?= htmlspecialchars($movie['HinhAnh']) ?>" 
                             alt="<?= htmlspecialchars($movie['TenPhim']) ?>" 
                             class="movie-poster"
                             onerror="this.src='https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQE9Bwz4umPJ4Ma20vp5kcEIYQlCh2PILw6znNtHL48a8t3J4wwbofNvzo&s=10'">
                        <div class="movie-info">
                            <h3 class="movie-title"><?= htmlspecialchars($movie['TenPhim']) ?></h3>
                            <p class="movie-meta">
                                Thể loại: <?= htmlspecialchars($movie['genre_name'] ?: 'Đang cập nhật') ?> | 
                                <?= htmlspecialchars($movie['ThoiLuong'] ? $movie['ThoiLuong'] . ' phút' : 'Đang cập nhật') ?>
                            </p>
                            <div class="card-buttons">
                                <a href="movie-detail-<?= (int)$movie['MaPhim'] ?>.php" class="btn-detail">Chi tiết phim</a>
                                <a href="chon-ghe.php?maphim=<?= (int)$movie['MaPhim'] ?>" class="btn-booking">Đặt vé ngay</a>
                            </div>
                        </div>   
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #777; font-size: 15px;">
                    Hiện chưa có phim nào thuộc thể loại này trong cơ sở dữ liệu.
                </p>
            <?php endif; ?>
        </div>

        <!-- 5. THANH TIỆN ÍCH DƯỚI LƯỚI PHIM -->
        <div class="features-bar">
            <div class="feature-item">
                <h4>⚡ Đặt Vé Nhanh Chóng</h4>
                <p>Chỉ với 3 bước đơn giản trên mọi thiết bị</p>
            </div>
            <div class="feature-item">
                <h4>🍿 Ưu Đãi Bắp Nước</h4>
                <p>Giảm ngay 20% khi mua kèm combo vé</p>
            </div>
            <div class="feature-item">
                <h4>🎞️ Trải Nghiệm Đỉnh Cao</h4>
                <p>Hệ thống âm thanh Dolby Atmos chuẩn rạp</p>
            </div>
            <div class="feature-item">
                <h4>⭐ Tích Điểm Thành Viên</h4>
                <p>Đổi quà & nhận vé xem phim miễn phí</p>
            </div>
        </div>

    </main>

    <!-- 6. FOOTER JN CINEMA -->
    <footer class="jn-footer">
        <div class="footer-container">
            <!-- Cột 1: Logo & Giới thiệu -->
            <div class="footer-col footer-col-brand">
                <div class="footer-logo">
                    <span class="logo-icon">▶</span>
                    <span class="logo-text"><strong>JN</strong> Cinema</span>
                </div>
                <p class="footer-desc">
                    JN Cinema - nơi mỗi suất chiếu là một khoảnh khắc đáng nhớ. Đặt vé nhanh, chọn ghế yêu thích, nhận ưu đãi mỗi tuần.
                </p>
            </div>

            <!-- Cột 2: Khám phá -->
            <div class="footer-col">
                <h4 class="footer-title">Khám phá</h4>
                <ul class="footer-links">
                    <li><a href="danhmucphim.php">Danh sách phim</a></li>
                    <li><a href="search.php">Tìm kiếm phim</a></li>
                    <li><a href="movie-detail-1.php">Chi tiết phim</a></li>
                    <li><a href="trangcanhan-lichsuve.php">Trang cá nhân & lịch sử vé</a></li>
                </ul>
            </div>

            <!-- Cột 3: Hỗ trợ khách hàng -->
            <div class="footer-col">
                <h4 class="footer-title">Hỗ trợ khách hàng</h4>
                <ul class="footer-links">
                    <li><a href="#">Câu hỏi thường gặp</a></li>
                    <li><a href="#">Điều khoản sử dụng</a></li>
                    <li><a href="#">Chính sách bảo mật</a></li>
                    <li><a href="chon-ghe.php">Thanh toán</a></li>
                    <li><a href="../admin/admin-quanlynguoidung.php">Quản trị · Thống kê</a></li>
                </ul>
            </div>

            <!-- Cột 4: Liên hệ -->
            <div class="footer-col">
                <h4 class="footer-title">Liên hệ</h4>
                <ul class="footer-info">
                    <li>Hotline: 1900 0000</li>
                    <li>Email: hotro@jncinema.vn</li>
                    <li>Giờ làm việc: 8:00 - 22:00</li>
                </ul>
            </div>
        </div>

        <!-- Thanh Bản quyền phía dưới -->
        <div class="footer-bottom">
            <div class="footer-bottom-container">
                <span>© 2026 JN Cinema. Sản phẩm bài tập thiết kế website - Nhóm 7.</span>
                <span>Thiết kế website xem phim</span>
            </div>
        </div>
    </footer>

</body>
</html>