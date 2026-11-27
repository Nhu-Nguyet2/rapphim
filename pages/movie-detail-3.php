<?php
require_once '../config/config.php';
require_once '../class/goc.php';
$conn = (new goc())->ketNoi();

$id = 3;

$phim = null;
$theLoai = [];
$suatChieu = [];
$danhGia = [];
$diemTrungBinh = 0;
$soLuongDanhGia = 0;

$sqlPhim = "SELECT MaPhim, TenPhim, MoTa, DaoDien, DienVien, ThoiLuong,
                   NgayKhoiChieu, DoTuoi, TrangThai, HinhAnh, Trailer,
                   LuotXem
            FROM phim
            WHERE MaPhim = $id";
$ketQuaPhim = mysqli_query($conn, $sqlPhim);
if (!$ketQuaPhim) {
    $sqlPhim = "SELECT MaPhim, TenPhim, MoTa, DaoDien, DienVien, ThoiLuong,
                       NgayKhoiChieu, DoTuoi, TrangThai, HinhAnh, Trailer
                FROM phim
                WHERE MaPhim = $id";
    $ketQuaPhim = mysqli_query($conn, $sqlPhim);
}
if ($ketQuaPhim && mysqli_num_rows($ketQuaPhim) > 0) {
    $phim = mysqli_fetch_assoc($ketQuaPhim);
}

if ($phim) {
    $kqTL = mysqli_query($conn, "SELECT t.TenTheLoai FROM theloai t JOIN phim_theloai pt ON t.MaTheLoai = pt.MaTheLoai WHERE pt.MaPhim = $id ORDER BY t.TenTheLoai");
    while ($d = mysqli_fetch_assoc($kqTL)) { $theLoai[] = $d['TenTheLoai']; }

    $kqSuat = mysqli_query($conn, "SELECT sc.MaSuatChieu, sc.ThoiGianBatDau, sc.ThoiGianKetThuc,
                                           sc.DinhDang, sc.NgonNgu, sc.GiaCoBan,
                                           pc.TenPhong, rc.TenRap, rc.DiaChi
                                    FROM suatchieu sc
                                    JOIN phongchieu pc ON sc.MaPhong = pc.MaPhong
                                    JOIN rapchieu rc ON pc.MaRap = rc.MaRap
                                    WHERE sc.MaPhim = $id
                                    ORDER BY sc.ThoiGianBatDau ASC");
    while ($d = mysqli_fetch_assoc($kqSuat)) { $suatChieu[] = $d; }

    $kqDiem = mysqli_query($conn, "SELECT AVG(SoSao) AS diem_trung_binh, COUNT(*) AS so_luong FROM danhgia WHERE MaPhim = $id");
    if ($kqDiem && ($d = mysqli_fetch_assoc($kqDiem))) {
        $diemTrungBinh = $d['diem_trung_binh'] === null ? 0 : round((float) $d['diem_trung_binh'], 1);
        $soLuongDanhGia = (int) $d['so_luong'];
    }

    $kqDG = mysqli_query($conn, "SELECT dg.SoSao, dg.NoiDung, dg.NgayDanhGia, nd.HoTen
                                  FROM danhgia dg
                                  JOIN nguoidung nd ON dg.MaNguoiDung = nd.MaNguoiDung
                                  WHERE dg.MaPhim = $id
                                  ORDER BY dg.NgayDanhGia DESC");
    while ($d = mysqli_fetch_assoc($kqDG)) { $danhGia[] = $d; }
}

$suatTheoNgay = [];
foreach ($suatChieu as $s) {
    $ngay = substr($s['ThoiGianBatDau'], 0, 10);
    $suatTheoNgay[$ngay][] = $s;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <link rel="stylesheet" href="../css/common.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi Tiết Phim<?php echo $phim ? ' - ' . htmlspecialchars($phim['TenPhim']) : ''; ?></title>
    <link rel="stylesheet" href="../css/movie-detail.css">
</head>
<body>
    <div class="topbar">
        <div class="container">
            <span class="hotline">Hotline hỗ trợ: 1900 0000 (8:00 - 22:00)</span>
            <div class="topbar-links">
                <a href="trangcanhan-lichsuve.php">Vé của tôi</a>
                <a href="log-reg.php">Đăng nhập</a>
                <a href="log-reg.php">Đăng ký</a>
            </div>
        </div>
    </div>

    <header class="site-header">
        <div class="container">
            <a class="logo" href="trang-chu.php" aria-label="JN Cinema - Trang chủ">
                <svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18" fill="#f2b866"/><path d="M14 10 L30 20 L14 30 Z" fill="#4A3B32"/><path d="M6 20 H12" stroke="#4A3B32" stroke-width="3" stroke-linecap="round"/></svg>
                <span>JN<b>Cinema</b></span>
            </a>
            <button class="nav-toggle" id="navToggle" aria-label="Mở menu" aria-expanded="false">&#9776;</button>
            <nav class="main-nav" id="mainNav" aria-label="Menu chính">
                <ul>
                    <li><a href="trang-chu.php">Trang chủ</a></li>
                    <li><a href="danhmucphim.php" class="active">Phim</a></li>
                    <li><a href="trang-chu.php#lich-chieu">Lịch chiếu</a></li>
                    <li><a href="trang-chu.php#rap">Rạp</a></li>
                    <li><a href="trang-chu.php#khuyen-mai">Khuyến mãi</a></li>
                    <li><a href="trang-chu.php#bap-nuoc">Bắp nước</a></li>
                    <li><a href="search.php">Tìm kiếm</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <main>

<?php if (!$phim): ?>
    <section class="diadao">
        <div class="info">
            <h1 class="title">Không tìm thấy phim</h1>
            <p class="desc">Phim bạn tìm không có trong database. Vui lòng quay lại danh sách phim.</p>
            <div class="cta-row">
                <a class="btn-book" href="danhmucphim.php">Quay lại danh sách phim</a>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="diadao">
        <div class="media">
            <div class="poster">
<?php
if (!empty($phim['HinhAnh'])) echo '               <img src="' . htmlspecialchars($phim['HinhAnh']) . '" alt="Poster phim ' . htmlspecialchars($phim['TenPhim']) . '">' . "\n";
?>
            </div>
            <a class="trailer-btn" href="<?php echo htmlspecialchars($phim['Trailer'] ?: '#'); ?>" target="_blank" rel="noopener"><span class="play">▶</span> Xem trailer</a>
        </div>
        <div class="info">
            <div class="genre-tags">
<?php foreach ($theLoai as $t): ?>
                <span><?php echo htmlspecialchars($t); ?></span>
<?php endforeach; ?>
            </div>

            <h1 class="title"><?php echo htmlspecialchars($phim['TenPhim']); ?></h1>
            <span class="age-badge"><?php echo htmlspecialchars($phim['DoTuoi']); ?></span>
            <p class="subtitle">Khởi chiếu <?php echo htmlspecialchars(substr($phim['NgayKhoiChieu'], 0, 4)); ?><?php if (!empty($suatChieu) && !empty($suatChieu[0]['NgonNgu'])) echo ' · ' . htmlspecialchars($suatChieu[0]['NgonNgu']); ?></p>

            <div class="meta-row">
                <div class="meta-item">
                    <div class="label">Đạo diễn</div>
                    <div class="value"><?php echo htmlspecialchars($phim['DaoDien']); ?></div>
                </div>
                <div class="meta-item">
                    <div class="label">Diễn viên</div>
                    <div class="value"><?php echo htmlspecialchars($phim['DienVien']); ?></div>
                </div>
                <div class="meta-item">
                    <div class="label">Thời lượng</div>
                    <div class="value"><?php echo (int) $phim['ThoiLuong']; ?> phút</div>
                </div>
                <div class="meta-item">
                    <div class="label">Định dạng</div>
                    <div class="value"><?php
if (!empty($suatChieu)) {
    echo htmlspecialchars($suatChieu[0]['DinhDang'] ?: '2D');
    if (!empty($suatChieu[0]['NgonNgu'])) echo ', ' . htmlspecialchars($suatChieu[0]['NgonNgu']);
} else {
    echo '2D, Phụ đề';
}
?></div>
                </div>
            </div>

            <div class="rating">
                <div class="score"><?php echo $soLuongDanhGia > 0 ? number_format($diemTrungBinh * 2, 1, '.', '') : '—'; ?></div>
                <div>
                    <div class="stars"><?php echo $soLuongDanhGia > 0 ? str_repeat('★', (int) round($diemTrungBinh)) . str_repeat('☆', 5 - (int) round($diemTrungBinh)) : '☆☆☆☆☆'; ?></div>
                    <div class="count"><?php
if ($soLuongDanhGia > 0) {
    if (!empty($phim['LuotXem'])) echo number_format($phim['LuotXem'], 0, ',', '.') . ' lượt xem · ';
    echo $soLuongDanhGia . ' đánh giá';
} else {
    echo !empty($phim['LuotXem']) ? number_format($phim['LuotXem'], 0, ',', '.') . ' lượt xem' : 'Chưa có đánh giá';
}
?></div>
                </div>
            </div>

            <p class="desc"><?php echo htmlspecialchars($phim['MoTa']); ?></p>

            <div class="cast">
                <div class="label">Diễn viên chính</div>
                <div class="cast-list">
<?php foreach (explode(',', $phim['DienVien']) as $dv): $dv = trim($dv); if ($dv === '') continue; ?>
                    <span class="cast-chip"><?php echo htmlspecialchars($dv); ?></span>
<?php endforeach; ?>
                </div>
            </div>

            <div class="cta-row">
                <a class="btn-book" href="chon-ghe.php?maphim=<?php echo $id; ?>">Đặt vé ngay</a>
                <button type="button" class="btn-wishlist" aria-label="Thêm vào danh sách yêu thích">♡</button>
            </div>
        </div>
    </section>

    <section class="showtimes">
        <h2>Lịch chiếu</h2>
<?php if (empty($suatChieu)): ?>
        <p class="no-showtimes">Chưa có suất chiếu cho phim này trong database.</p>
<?php else: foreach ($suatTheoNgay as $ngay => $dsNgay): ?>
        <div class="showtime-day">
            <div class="showtime-date">Ngày <?php echo date('d/m/Y', strtotime($ngay)); ?></div>
            <div class="showtime-list">
<?php foreach ($dsNgay as $s): ?>
                <span class="showtime-chip"><?php echo htmlspecialchars($s['TenRap'] . ' - ' . $s['TenPhong'] . ' · ' . substr($s['ThoiGianBatDau'], 11, 5) . ' · ' . ($s['DinhDang'] ?: '2D') . ' · ' . number_format($s['GiaCoBan'], 0, ',', '.') . 'đ'); ?></span>
<?php endforeach; ?>
            </div>
        </div>
<?php endforeach; endif; ?>
    </section>

    <section class="reviews">
        <h2>Đánh giá từ khán giả</h2>
<?php if (empty($danhGia)): ?>
        <div class="no-reviews-card">Chưa có đánh giá cho phim này.</div>
<?php else: foreach ($danhGia as $dg): ?>
        <div class="review-card">
            <div class="review-head">
                <span class="review-name"><?php echo htmlspecialchars($dg['HoTen'] ?: 'Khán giả'); ?></span>
                <span class="review-stars"><?php echo str_repeat('★', (int) $dg['SoSao']) . str_repeat('☆', 5 - (int) $dg['SoSao']); ?></span>
            </div>
            <p class="review-text"><?php echo htmlspecialchars($dg['NoiDung']); ?></p>
        </div>
<?php endforeach; endif; ?>
    </section>
<?php endif; ?>

    </main>
    <footer>© 2026 CINE+ · Đây là layout demo dùng dữ liệu mẫu</footer>
</body>
</html>
