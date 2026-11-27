<?php
// =====================================================================
// search.php - Chức năng 5: Tìm kiếm / lọc phim (WEB ĐỘNG: PHP + MySQL)
// Thay cho search.html + search-api.js + api_search_filter.php:
// PHP truy vấn CSDL quanlyrapphim và dựng sẵn HTML ngay trên server.
// Lọc theo: từ khóa, thể loại, trạng thái phim, rạp có chiếu, ngày chiếu.
// =====================================================================
require_once __DIR__ . '/../config/connect.php';
/** @var PDO $conn */

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$MAU_POSTER = [
    ['#7a5522', '#1b1209'], ['#7a1412', '#120707'], ['#1f6b3a', '#0d2a18'], ['#1b7f94', '#0c3040'],
    ['#8a1111', '#2a0505'], ['#4f6f78', '#1d2a2e'], ['#1d5a6e', '#0b1d26'], ['#e08a3c', '#8a3d12'],
];
$SAP_XEP = [
    'moi'     => ['Mới khởi chiếu', 'p.NgayKhoiChieu DESC'],
    'xem'     => ['Xem nhiều nhất', 'p.LuotXem DESC'],
    'banchay' => ['Bán chạy nhất',  'VeDaBan DESC'],
    'ten'     => ['Tên A - Z',      'p.TenPhim ASC'],
];

// ---------- 1. Nhận tham số (GET) ----------
$tuKhoa    = trim((string)($_GET['q'] ?? ''));
$maTheLoai = (int)($_GET['theloai'] ?? 0);
$trangThai = trim((string)($_GET['trangthai'] ?? ''));
$maRap     = (int)($_GET['rap'] ?? 0);
$ngay      = trim((string)($_GET['ngay'] ?? ''));
$sapXep    = (string)($_GET['sapxep'] ?? 'moi');
if (!isset($SAP_XEP[$sapXep])) { $sapXep = 'moi'; }

$d = DateTime::createFromFormat('Y-m-d', $ngay);
if (!$d || $d->format('Y-m-d') !== $ngay) { $ngay = ''; }

$loi = '';
$dsPhim = $dsTheLoai = $dsRap = $dsTrangThai = $suatTheoPhim = [];
try {
    // ---------- 2. Dữ liệu cho các ô lọc ----------
    $dsTheLoai = $conn->query(
        "SELECT tl.MaTheLoai, tl.TenTheLoai, COUNT(ptl.MaPhim) AS SoPhim
           FROM theloai tl LEFT JOIN phim_theloai ptl ON ptl.MaTheLoai = tl.MaTheLoai
          GROUP BY tl.MaTheLoai, tl.TenTheLoai ORDER BY tl.TenTheLoai")->fetchAll();
    $dsRap = $conn->query("SELECT MaRap, TenRap FROM rapchieu ORDER BY TenRap")->fetchAll();
    $dsTrangThai = $conn->query(
        "SELECT DISTINCT TrangThai FROM phim WHERE TrangThai IS NOT NULL AND TrangThai <> '' ORDER BY TrangThai"
    )->fetchAll(PDO::FETCH_COLUMN);
    if ($trangThai !== '' && !in_array($trangThai, $dsTrangThai, true)) { $trangThai = ''; }

    // ---------- 3. Truy vấn phim theo bộ lọc ----------
    $where = [];
    $params = [];
    if ($tuKhoa !== '') {
        $mau = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $tuKhoa) . '%';
        $where[] = "(p.TenPhim LIKE :k1 ESCAPE '!' OR p.DaoDien LIKE :k2 ESCAPE '!' OR p.DienVien LIKE :k3 ESCAPE '!')";
        $params[':k1'] = $params[':k2'] = $params[':k3'] = $mau;
    }
    if ($maTheLoai > 0) {
        $where[] = "EXISTS (SELECT 1 FROM phim_theloai x WHERE x.MaPhim = p.MaPhim AND x.MaTheLoai = :tl)";
        $params[':tl'] = $maTheLoai;
    }
    if ($trangThai !== '') {
        $where[] = "p.TrangThai = :tt";
        $params[':tt'] = $trangThai;
    }
    // Điều kiện suất chiếu (rạp + ngày): cùng nằm trên MỘT suất chiếu
    $scCond = '';
    $scParams = [];
    if ($maRap > 0)  { $scCond .= ' AND px.MaRap = :rap'; $scParams[':rap'] = $maRap; }
    if ($ngay !== '') {
        $scCond .= ' AND sx.ThoiGianBatDau >= :tu AND sx.ThoiGianBatDau < :den';
        $scParams[':tu']  = $ngay . ' 00:00:00';
        $scParams[':den'] = (new DateTime($ngay))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }
    if ($scCond !== '') {
        $where[] = "EXISTS (SELECT 1 FROM suatchieu sx JOIN phongchieu px ON px.MaPhong = sx.MaPhong
                            WHERE sx.MaPhim = p.MaPhim$scCond)";
        $params += $scParams;
    }

    $sql = "SELECT p.MaPhim, p.TenPhim, p.ThoiLuong, p.NgayKhoiChieu, p.DoTuoi, p.TrangThai, p.HinhAnh, p.LuotXem,
                   (SELECT GROUP_CONCAT(tl.TenTheLoai ORDER BY tl.TenTheLoai SEPARATOR ', ')
                      FROM phim_theloai ptl JOIN theloai tl ON tl.MaTheLoai = ptl.MaTheLoai
                     WHERE ptl.MaPhim = p.MaPhim) AS TheLoai,
                   (SELECT COUNT(*) FROM suatchieu sc WHERE sc.MaPhim = p.MaPhim) AS SoSuat,
                   (SELECT COUNT(*) FROM ve v
                      JOIN donhang dh  ON dh.MaDonHang  = v.MaDonHang
                      JOIN suatchieu s ON s.MaSuatChieu = v.MaSuatChieu
                     WHERE s.MaPhim = p.MaPhim AND dh.TrangThai = 'Đã thanh toán') AS VeDaBan
              FROM phim p"
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY ' . $SAP_XEP[$sapXep][1] . ', p.MaPhim DESC';
    $st = $conn->prepare($sql);
    $st->execute($params);
    $dsPhim = $st->fetchAll();

    // Suất chiếu (đúng rạp/ngày đang lọc) của các phim tìm được
    $suatTheoPhim = [];
    if ($dsPhim && $scCond !== '') {
        $in = implode(',', array_map('intval', array_column($dsPhim, 'MaPhim')));
        $st2 = $conn->prepare(
            "SELECT sx.MaPhim, sx.ThoiGianBatDau, r.TenRap, px.TenPhong
               FROM suatchieu sx
               JOIN phongchieu px ON px.MaPhong = sx.MaPhong
               JOIN rapchieu r    ON r.MaRap = px.MaRap
              WHERE sx.MaPhim IN ($in)$scCond
              ORDER BY sx.ThoiGianBatDau");
        $st2->execute($scParams);
        foreach ($st2->fetchAll() as $row) { $suatTheoPhim[$row['MaPhim']][] = $row; }
    }
} catch (PDOException $e) {
    $loi = 'Lỗi truy vấn CSDL: ' . $e->getMessage();
}

$locSuat = ($maRap > 0 || $ngay !== '');   // chỉ hiện suất chiếu khi lọc theo rạp / ngày
$coLoc = ($tuKhoa !== '' || $maTheLoai || $trangThai !== '' || $maRap || $ngay !== '' || $sapXep !== 'moi');

// Link chip thể loại: đổi thể loại, giữ nguyên các bộ lọc còn lại
function linkTheLoai(int $id): string {
    $cur = array_filter([
        'q' => $_GET['q'] ?? '', 'trangthai' => $_GET['trangthai'] ?? '', 'rap' => $_GET['rap'] ?? '',
        'ngay' => $_GET['ngay'] ?? '', 'sapxep' => $_GET['sapxep'] ?? '',
    ], fn($v) => $v !== '' && $v !== '0');
    if ($id > 0) { $cur['theloai'] = $id; }
    return 'search.php' . ($cur ? '?' . http_build_query($cur) : '');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm kiếm phim - JN Cinema</title>
    <link rel="stylesheet" href="../css/jn-common.css">
    <link rel="stylesheet" href="../css/search.css">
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
                    <li><a href="danhmucphim.php">Phim</a></li>
                    <li><a href="trang-chu.php#lichchieu">Lịch chiếu</a></li>
                    <li><a href="trang-chu.php#lichchieu">Rạp</a></li>
                    <li><a href="trang-chu.php#khuyenmai">Khuyến mãi</a></li>
                    <li><a href="trang-chu.php">Bắp nước</a></li>
                    <li><a href="search.php" class="active">Tìm kiếm</a></li>
                </ul>
            </nav>
            <a href="danhmucphim.php" class="btn btn-amber">Đặt vé</a>
        </div>
    </header>

    <main class="search-page">
        <div class="container">

            <div class="section-head">
                <div>
                    <h1>Tìm kiếm phim</h1>
                    <p>Tìm theo tên phim, đạo diễn, diễn viên và lọc theo thể loại, trạng thái, rạp, ngày chiếu.</p>
                </div>
            </div>

            <!-- Ô TÌM KIẾM + BỘ LỌC (gửi bằng GET lên chính search.php) -->
            <form class="filter-box" method="get" action="search.php" aria-label="Bộ lọc phim">
                <div class="search-row" role="search">
                    <label class="sr-only" for="inpQ">Từ khóa</label>
                    <input type="search" id="inpQ" name="q" value="<?= h($tuKhoa) ?>" placeholder="Nhập tên phim, đạo diễn hoặc diễn viên..." autocomplete="off">
                    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                </div>

                <p class="filter-label">Thể loại</p>
                <div class="genre-chips" role="group" aria-label="Thể loại">
                    <a class="chip<?= $maTheLoai === 0 ? ' active' : '' ?>" href="<?= h(linkTheLoai(0)) ?>">Tất cả</a>
                    <?php foreach ($dsTheLoai as $t): ?>
                        <a class="chip<?= $maTheLoai === (int)$t['MaTheLoai'] ? ' active' : '' ?>"
                           href="<?= h(linkTheLoai((int)$t['MaTheLoai'])) ?>"><?= h($t['TenTheLoai']) ?> (<?= (int)$t['SoPhim'] ?>)</a>
                    <?php endforeach; ?>
                </div>
                <?php if ($maTheLoai > 0): ?><input type="hidden" name="theloai" value="<?= $maTheLoai ?>"><?php endif; ?>

                <div class="filter-grid">
                    <div class="field">
                        <label for="selTrangThai">Trạng thái</label>
                        <select id="selTrangThai" name="trangthai">
                            <option value="">Tất cả</option>
                            <?php foreach ($dsTrangThai as $t): ?>
                                <option value="<?= h($t) ?>"<?= $t === $trangThai ? ' selected' : '' ?>><?= h($t) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="selRap">Rạp</label>
                        <select id="selRap" name="rap">
                            <option value="0">Tất cả rạp</option>
                            <?php foreach ($dsRap as $r): ?>
                                <option value="<?= (int)$r['MaRap'] ?>"<?= $maRap === (int)$r['MaRap'] ? ' selected' : '' ?>><?= h($r['TenRap']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="inpNgay">Ngày chiếu</label>
                        <input type="date" id="inpNgay" name="ngay" value="<?= h($ngay) ?>">
                    </div>
                    <div class="field">
                        <label for="selSapXep">Sắp xếp</label>
                        <select id="selSapXep" name="sapxep">
                            <?php foreach ($SAP_XEP as $k => $v): ?>
                                <option value="<?= h($k) ?>"<?= $k === $sapXep ? ' selected' : '' ?>><?= h($v[0]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Lọc phim</button>
                </div>
            </form>

            <div class="result-bar">
                <span role="status" aria-live="polite">
                    <?php if ($loi): ?>Có lỗi xảy ra<?php elseif (!$dsPhim): ?>Không có kết quả<?php else: ?>Tìm thấy <?= count($dsPhim) ?> phim<?php endif; ?>
                </span>
                <?php if ($coLoc): ?><a href="search.php" class="btn btn-ghost">Xóa bộ lọc</a><?php endif; ?>
            </div>

            <?php if ($loi): ?>
                <div class="empty-box"><h3>Không tải được dữ liệu</h3><p><?= h($loi) ?></p></div>
            <?php elseif (!$dsPhim): ?>
                <div class="empty-box">
                    <div class="empty-icon" aria-hidden="true">&#127910;</div>
                    <h3>Không tìm thấy phim phù hợp</h3>
                    <p>Thử đổi từ khóa hoặc bỏ bớt bộ lọc nhé.</p>
                    <a href="search.php" class="btn btn-primary">Xóa bộ lọc</a>
                </div>
            <?php else: ?>
            <section class="movie-grid" aria-label="Kết quả tìm kiếm">
                <?php foreach ($dsPhim as $p):
                    $id = (int)$p['MaPhim'];
                    $mau = $MAU_POSTER[($id - 1) % count($MAU_POSTER)];
                    $sapChieu = $p['TrangThai'] === 'Sắp chiếu';
                    $coSuat = (int)$p['SoSuat'] > 0;   // có suất chiếu trong CSDL thì mới đặt vé được
                ?>
                <article class="movie-card">
                    <div class="poster" style="--g1:<?= $mau[0] ?>;--g2:<?= $mau[1] ?>">
                        <span class="poster-fallback"><?= h($p['TenPhim']) ?></span>
                        <?php if ($p['HinhAnh']): ?>
                            <img src="<?= h($p['HinhAnh']) ?>" referrerpolicy="no-referrer" loading="lazy" alt="Poster <?= h($p['TenPhim']) ?>" onerror="this.remove()">
                        <?php endif; ?>
                        <?php if ($p['DoTuoi']): ?><span class="badge-age"><?= h($p['DoTuoi']) ?></span><?php endif; ?>
                        <?php if ($sapChieu): ?><span class="badge-soon">Sắp chiếu</span><?php endif; ?>
                    </div>
                    <div class="movie-body">
                        <h3 class="movie-title"><?= h($p['TenPhim']) ?></h3>
                        <p class="movie-meta"><?= h($p['TheLoai'] ?: 'Đang cập nhật') ?></p>
                        <p class="movie-meta"><?= $p['ThoiLuong'] ? (int)$p['ThoiLuong'] . ' phút' : '' ?><?= $p['NgayKhoiChieu'] ? ' · Khởi chiếu ' . h(date('d/m/Y', strtotime($p['NgayKhoiChieu']))) : '' ?></p>
                        <?php if ($locSuat): ?>
                            <?php foreach (array_slice($suatTheoPhim[$id] ?? [], 0, 3) as $sc): ?>
                                <p class="movie-meta" style="margin-bottom:2px">&#128337; <?= h(date('H:i d/m', strtotime($sc['ThoiGianBatDau']))) ?> · <?= h($sc['TenRap']) ?> · <?= h($sc['TenPhong']) ?></p>
                            <?php endforeach; ?>
                            <?php if (count($suatTheoPhim[$id] ?? []) > 3): ?><p class="movie-meta" style="margin-bottom:2px">+<?= count($suatTheoPhim[$id]) - 3 ?> suất chiếu khác</p><?php endif; ?>
                        <?php endif; ?>
                        <p class="movie-stats"><span><?= number_format((int)$p['LuotXem'], 0, ',', '.') ?> lượt xem</span><span><?= number_format((int)$p['VeDaBan'], 0, ',', '.') ?> vé đã bán</span></p>
                        <div class="card-actions">
                            <a class="btn btn-ghost" href="movie-detail-<?= $id ?>.php">Chi tiết</a>
                            <?php if ($sapChieu): ?>
                                <span class="btn btn-primary" aria-disabled="true" style="opacity:.5;cursor:not-allowed">Sắp chiếu</span>
                            <?php elseif ($coSuat): ?>
                                <a class="btn btn-primary" href="chon-ghe.php?maphim=<?= $id ?>">Đặt vé</a>
                            <?php else: ?>
                                <span class="btn btn-primary" aria-disabled="true" style="opacity:.5;cursor:not-allowed">Chưa có suất</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>

        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a class="logo" href="trang-chu.php" aria-label="JN Cinema - Trang chủ">
                <svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18" fill="#f2b866"/><path d="M14 10 L30 20 L14 30 Z" fill="#4A3B32"/><path d="M6 20 H12" stroke="#4A3B32" stroke-width="3" stroke-linecap="round"/></svg>
                <span>JN<b>Cinema</b></span>
            </a>
                    <p>JN Cinema - nơi mỗi suất chiếu là một khoảnh khắc đáng nhớ. Đặt vé nhanh, chọn ghế yêu thích, nhận ưu đãi mỗi tuần.</p>
                    <div class="socials">
                        <a href="#" aria-label="Facebook">f</a>
                        <a href="#" aria-label="YouTube">&#9654;</a>
                        <a href="#" aria-label="TikTok">t</a>
                    </div>
                </div>
                <div>
                    <h4>Khám phá</h4>
                    <ul>
                        <li><a href="danhmucphim.php">Danh sách phim</a></li>
                        <li><a href="search.php">Tìm kiếm phim</a></li>
                        <li><a href="movie-detail-1.php">Chi tiết phim</a></li>
                        <li><a href="trangcanhan-lichsuve.php">Trang cá nhân &amp; lịch sử vé</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Hỗ trợ khách hàng</h4>
                    <ul>
                        <li><a href="#">Câu hỏi thường gặp</a></li>
                        <li><a href="#">Điều khoản sử dụng</a></li>
                        <li><a href="#">Chính sách bảo mật</a></li>
                        <li><a href="chon-ghe.php">Thanh toán</a></li>
                        <li><a href="../admin/quan-ly-phim.php">Quản trị</a> · <a href="../admin/statistics.php">Thống kê</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Liên hệ</h4>
                    <ul>
                        <li>Hotline: 1900 0000</li>
                        <li>Email: hotro@jncinema.vn</li>
                        <li>Giờ làm việc: 8:00 - 22:00</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; 2026 JN Cinema. Sản phẩm bài tập thiết kế website - Nhóm 7.</span>
                <span>Thiết kế website xem phim</span>
            </div>
        </div>
    </footer>

    <script>
    /* Đổi trạng thái / rạp / ngày / sắp xếp là lọc ngay */
    document.querySelectorAll(".filter-grid select, .filter-grid input[type=date]").forEach(function (el) {
        el.addEventListener("change", function () { el.form.submit(); });
    });
    /* Menu bấm được trên điện thoại */
    (function () {
        var btn = document.getElementById("navToggle"), nav = document.getElementById("mainNav");
        if (btn && nav) btn.addEventListener("click", function () { btn.setAttribute("aria-expanded", nav.classList.toggle("open")); });
    })();
    </script>
</body>
</html>
