<?php
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__ . '/../config/connect.php';
/** @var PDO $conn */

function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- 1. Kiểm tra đăng nhập & quyền Admin (khớp API/DN.php và trang-chu.php) ----------
$ten_nguoi_dung = '';
$da_dang_nhap = false;
foreach (['fullname', 'hoten', 'HoTen', 'ten', 'tendangnhap', 'TenDangNhap', 'username', 'user'] as $k) {
    if (empty($_SESSION[$k])) continue;
    $v = $_SESSION[$k];
    if (is_array($v)) {
        $v = !empty($v['HoTen']) ? $v['HoTen'] : (!empty($v['TenDangNhap']) ? $v['TenDangNhap'] : 'bạn');
    }
    if (is_string($v)) {
        $ten_nguoi_dung = $v;
        $da_dang_nhap = true;
        break;
    }
}
if (!$da_dang_nhap && (!empty($_SESSION['user_id']) || !empty($_SESSION['MaNguoiDung']) || !empty($_SESSION['id']))) {
    $da_dang_nhap = true;
    $ten_nguoi_dung = 'bạn';
}
$la_admin = $da_dang_nhap && in_array(strtolower($_SESSION['role'] ?? ''), ['quantri', 'quantrivien', 'admin', '1'], true);

// ---------- 2. Xử lý đường dẫn Poster động từ DB (sửa được trong admin/quan-ly-phim.php) ----------
function urlPoster($hinhanh, $tenPhim = 'JN Cinema'): string {
    $hinhanh = trim((string)$hinhanh);

    // Ảnh SVG dự phòng nếu DB chưa có link ảnh
    $fallback = function() use ($tenPhim): string {
        $t = htmlspecialchars(mb_substr((string)$tenPhim, 0, 35, 'UTF-8'), ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450">'
             . '<rect width="300" height="450" fill="#4e342e"/>'
             . '<text x="150" y="225" text-anchor="middle" font-size="20" font-family="Arial" font-weight="bold" fill="#fff">'
             . $t . '</text></svg>';
        return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
    };

    if ($hinhanh === '') return $fallback();
    if (strpos($hinhanh, 'data:image') === 0) return $hinhanh;
    if (preg_match('#^(https?:)?//#i', $hinhanh)) {
        return (strpos($hinhanh, '//') === 0) ? 'https:' . $hinhanh : $hinhanh;
    }

    $hinhanh = str_replace('\\', '/', $hinhanh);
    $sach = ltrim(preg_replace('#^(\.\./|\./)+#', '', $hinhanh), '/');
    $tenFile = basename($sach);

    $cacThuMuc = [
        '../', '',
        '../uploads/', '../uploads/posters/', '../uploads/phim/',
        '../img/', '../images/', '../assets/img/', '../assets/images/',
        '../admin/uploads/', '../admin/img/'
    ];

    foreach ($cacThuMuc as $prefix) {
        foreach ([$sach, $tenFile] as $candidate) {
            if ($candidate === '') continue;
            if (is_file(__DIR__ . '/' . $prefix . $candidate)) {
                $parts = array_map('rawurlencode', explode('/', $candidate));
                return $prefix . implode('/', $parts);
            }
        }
    }

    return '../' . implode('/', array_map('rawurlencode', explode('/', $sach)));
}

// ---------- 3. Đảm bảo phòng chiếu có đủ 90 ghế chuẩn trong bảng ghe ----------
function damBaoCoGheTrongPhong(PDO $conn, int $maPhong): void {
    $st = $conn->prepare("SELECT COUNT(*) FROM ghe WHERE MaPhong = ?");
    $st->execute([$maPhong]);
    if ((int)$st->fetchColumn() > 0) return;

    $ins = $conn->prepare("INSERT IGNORE INTO ghe (MaPhong, MaLoaiGhe, SoGhe) VALUES (?, ?, ?)");
    foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $hang) {
        $loai = in_array($hang, ['D', 'E', 'F', 'G'], true) ? 2 : 1;
        for ($i = 1; $i <= 12; $i++) {
            $ins->execute([$maPhong, $loai, $hang . $i]);
        }
    }
    for ($i = 1; $i <= 11; $i += 2) {
        $ins->execute([$maPhong, 3, 'H' . $i . '-H' . ($i + 1)]);
    }
}

// ---------- 4. Nhận tham số từ trang-chu.php, movie-detail-*.php hoặc khi đổi bộ lọc ----------
$maSuatReq = (int)($_REQUEST['suat'] ?? $_REQUEST['suat_chieu'] ?? $_REQUEST['MaSuatChieu'] ?? 0);
$maPhimReq = (int)($_REQUEST['maphim'] ?? $_REQUEST['MaPhim'] ?? 0);
$rapReq    = trim((string)($_REQUEST['rap'] ?? ''));
$ngayReq   = trim((string)($_REQUEST['ngay'] ?? $_REQUEST['ngaychieu'] ?? ''));
$gioReq    = trim((string)($_REQUEST['chonghe_submit'] ?? ''));

// Chuẩn hóa ngày dd/mm/yyyy -> Y-m-d nếu gửi từ form trang-chu.php
if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $ngayReq, $m)) {
    $ngayReq = $m[3] . '-' . $m[2] . '-' . $m[1];
}

// Nếu có truyền mã suất chiếu cụ thể, ưu tiên xác định mã phim từ suất đó
if ($maSuatReq > 0 && $maPhimReq <= 0) {
    $st = $conn->prepare("SELECT MaPhim FROM suatchieu WHERE MaSuatChieu = ? LIMIT 1");
    $st->execute([$maSuatReq]);
    $maPhimReq = (int)($st->fetchColumn() ?: 0);
}
if ($maPhimReq <= 0 && !empty($_SESSION['maphim_dangchon'])) {
    $maPhimReq = (int)$_SESSION['maphim_dangchon'];
}

// ---------- 5. Lấy thông tin phim từ CSDL ----------
function layPhim(PDO $conn, int $maPhim): ?array {
    $sql = "SELECT p.*, GROUP_CONCAT(t.TenTheLoai SEPARATOR ' / ') AS TheLoai
            FROM phim p
            LEFT JOIN phim_theloai pt ON p.MaPhim = pt.MaPhim
            LEFT JOIN theloai t ON pt.MaTheLoai = t.MaTheLoai "
         . ($maPhim > 0 ? "WHERE p.MaPhim = ? " : "")
         . "GROUP BY p.MaPhim ORDER BY p.MaPhim ASC LIMIT 1";
    $st = $conn->prepare($sql);
    $st->execute($maPhim > 0 ? [$maPhim] : []);
    return $st->fetch() ?: null;
}

$phim = layPhim($conn, $maPhimReq);
if (!$phim && $maPhimReq > 0) {
    $phim = layPhim($conn, 0);
}
if (!$phim) {
    die('Chưa có dữ liệu phim trong cơ sở dữ liệu.');
}
$maPhim = (int)$phim['MaPhim'];
$_SESSION['maphim_dangchon'] = $maPhim;

$ten_phim = $phim['TenPhim'];
$chi_tiet = ($phim['TheLoai'] ?: 'Đang cập nhật') . ' | ' . (int)$phim['ThoiLuong'] . ' phút | ' . $phim['DoTuoi'];
$poster_url = urlPoster($phim['HinhAnh'] ?? $phim['Poster'] ?? '', $ten_phim);

// ---------- 6. Lấy tất cả suất chiếu của phim này từ CSDL ----------
$stSuat = $conn->prepare("
    SELECT sc.MaSuatChieu, sc.MaPhim, sc.MaPhong, sc.ThoiGianBatDau, sc.ThoiGianKetThuc,
           sc.DinhDang, sc.NgonNgu, sc.GiaCoBan,
           pc.TenPhong, r.MaRap, r.TenRap
    FROM suatchieu sc
    JOIN phongchieu pc ON pc.MaPhong = sc.MaPhong
    JOIN rapchieu r ON r.MaRap = pc.MaRap
    WHERE sc.MaPhim = ?
    ORDER BY sc.ThoiGianBatDau ASC, r.MaRap ASC
");
$stSuat->execute([$maPhim]);
$tatCaSuat = $stSuat->fetchAll();

// Chọn suất chiếu hiện tại khớp nhất với tham số người dùng truyền vào
$suatHienTai = null;
if ($tatCaSuat) {
    if ($maSuatReq > 0) {
        foreach ($tatCaSuat as $sc) {
            if ((int)$sc['MaSuatChieu'] === $maSuatReq) {
                $suatHienTai = $sc;
                break;
            }
        }
    }
    if (!$suatHienTai) {
        $bestScore = -1;
        foreach ($tatCaSuat as $sc) {
            $score = 0;
            if ($rapReq !== '' && ($sc['TenRap'] === $rapReq || (string)$sc['MaRap'] === $rapReq)) $score += 4;
            if ($ngayReq !== '' && date('Y-m-d', strtotime($sc['ThoiGianBatDau'])) === $ngayReq) $score += 2;
            if ($gioReq !== '' && date('H:i', strtotime($sc['ThoiGianBatDau'])) === $gioReq) $score += 1;
            if ($score > $bestScore) {
                $bestScore = $score;
                $suatHienTai = $sc;
            }
        }
    }
}

// Tạo danh sách Rạp -> Ngày -> Suất chiếu để hiển thị bộ lọc động
$dsRap = [];
$dsNgay = [];
$dsSuatTheoNgay = [];
$tenThu = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

if ($suatHienTai) {
    $maRapChon = (int)$suatHienTai['MaRap'];
    $ngayChonYmd = date('Y-m-d', strtotime($suatHienTai['ThoiGianBatDau']));

    foreach ($tatCaSuat as $sc) {
        $dsRap[(int)$sc['MaRap']] = $sc['TenRap'];
        if ((int)$sc['MaRap'] === $maRapChon) {
            $d = date('Y-m-d', strtotime($sc['ThoiGianBatDau']));
            $ts = strtotime($d);
            $dsNgay[$d] = $tenThu[(int)date('w', $ts)] . ' - ' . date('d/m/Y', $ts);
            if ($d === $ngayChonYmd) {
                $dsSuatTheoNgay[] = $sc;
            }
        }
    }
}

// ---------- 7. Lấy loại ghế & sơ đồ ghế + trạng thái đã đặt từ CSDL ----------
$dsLoaiGhe = [];
foreach ($conn->query("SELECT MaLoaiGhe, TenLoaiGhe, PhuThu FROM loaighe ORDER BY MaLoaiGhe ASC") as $lg) {
    $dsLoaiGhe[(int)$lg['MaLoaiGhe']] = $lg;
}

$dsGheTheoHang = [];
$giaCoBan = $suatHienTai ? (float)$suatHienTai['GiaCoBan'] : 80000;

if ($suatHienTai) {
    $maPhongHienTai = (int)$suatHienTai['MaPhong'];
    $maSuatHienTai  = (int)$suatHienTai['MaSuatChieu'];

    damBaoCoGheTrongPhong($conn, $maPhongHienTai);

    $stGhe = $conn->prepare("
        SELECT g.MaGhe, g.SoGhe, g.MaLoaiGhe, lg.TenLoaiGhe, lg.PhuThu,
               CASE WHEN v.MaVe IS NOT NULL THEN 1 ELSE 0 END AS DaDat
        FROM ghe g
        JOIN loaighe lg ON lg.MaLoaiGhe = g.MaLoaiGhe
        LEFT JOIN ve v ON v.MaGhe = g.MaGhe AND v.MaSuatChieu = ?
        WHERE g.MaPhong = ?
        ORDER BY LEFT(g.SoGhe, 1) ASC, CAST(SUBSTRING(g.SoGhe, 2) AS UNSIGNED) ASC
    ");
    $stGhe->execute([$maSuatHienTai, $maPhongHienTai]);
    while ($g = $stGhe->fetch()) {
        $hang = strtoupper(substr($g['SoGhe'], 0, 1));
        $g['GiaGhe'] = $giaCoBan + (float)$g['PhuThu'];
        $dsGheTheoHang[$hang][] = $g;
    }
}

$so_luong_ve = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? count($_SESSION['cart']) : 0;
$chuoiGioSuat = $suatHienTai
    ? date('H:i', strtotime($suatHienTai['ThoiGianBatDau'])) . ' - ' . date('H:i', strtotime($suatHienTai['ThoiGianKetThuc']))
    : 'Chưa có suất chiếu';
$chuoiNgaySuat = $suatHienTai ? date('d/m/Y', strtotime($suatHienTai['ThoiGianBatDau'])) : '--/--/----';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chọn Ghế - <?php echo h($ten_phim); ?> - JN Cinema</title>
    <link rel="stylesheet" href="../css/jn-common.css">
    <link rel="stylesheet" href="../css/chon-ghe.css">
    <script>
        function posterLoi(img) {
            img.onerror = null;
            const ten = (img.alt || 'JN Cinema').slice(0, 40);
            const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450">'
                + '<rect width="300" height="450" fill="#4e342e"/>'
                + '<text x="150" y="225" text-anchor="middle" font-size="20" font-family="Arial" font-weight="bold" fill="#fff">'
                + ten.replace(/&/g, '&amp;').replace(/</g, '&lt;')
                + '</text></svg>';
            img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
        }
    </script>
</head>
<body>

    <header class="jn-header">
        <a href="trang-chu.php" class="logo">🎥 JN Cinema</a>
        <nav>
            <ul>
                <li><a href="trang-chu.php">Trang chủ</a></li>
                <li><a href="trang-chu.php#phim-hot">Phim</a></li>
                <li><a href="trang-chu.php#lichchieu">Lịch chiếu</a></li>
                <li><a href="trang-chu.php#khuyenmai">Khuyến mãi</a></li>
                <?php if ($da_dang_nhap): ?>
                    <li><a href="trangcanhan-lichsuve.php">Xin chào, <?php echo h($ten_nguoi_dung); ?></a></li>
                    <li><a href="trang-chu.php?dangxuat=1">Đăng xuất</a></li>
                <?php else: ?>
                    <li><a href="log-reg.php">Đăng nhập</a></li>
                    <li><a href="log-reg.php?tab=register">Đăng ký</a></li>
                <?php endif; ?>
                <li><a href="chon-ghe.php" class="btn-nav-datve">Giỏ vé (<?php echo $so_luong_ve; ?>)</a></li>
                <?php if ($la_admin): ?>
                    <li><a href="../admin/quan-ly-phim.php" class="btn-nav-datve">Chỉnh sửa phim</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="progress-bar">
        <div class="step active"><div class="step-circle">✔</div> Chọn phim</div>
        <div class="line"></div>
        <div class="step active"><div class="step-circle">2</div> Chọn ghế</div>
        <div class="line"></div>
        <div class="step"><div class="step-circle">3</div> Bắp nước</div>
        <div class="line"></div>
        <div class="step"><div class="step-circle">4</div> Thanh toán</div>
    </div>

    <!-- Form GET gửi đúng tham số suat & ghe sang thanh-toan.php -->
    <form action="thanh-toan.php" method="GET" id="form-datve">
        <input type="hidden" name="suat" value="<?php echo $suatHienTai ? (int)$suatHienTai['MaSuatChieu'] : 0; ?>">
        <input type="hidden" name="ghe" id="input-maghe" value="">

        <div class="main-content">
            <div class="left-panel">
                <div class="movie-header">
                    <h2><?php echo h($ten_phim); ?></h2>
                    <p><?php echo h($chi_tiet); ?></p>
                </div>

                <?php if (!$suatHienTai): ?>
                    <div class="screen-area">
                        <p>Phim <strong><?php echo h($ten_phim); ?></strong> hiện chưa có suất chiếu nào trong hệ thống. Vui lòng chọn phim khác ở <a href="trang-chu.php">Trang chủ</a>.</p>
                    </div>
                <?php else: ?>
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="select-rap">Rạp chiếu</label>
                            <select id="select-rap">
                                <?php foreach ($dsRap as $idRap => $tenRap): ?>
                                    <option value="<?php echo $idRap; ?>"<?php echo $idRap === (int)$suatHienTai['MaRap'] ? ' selected' : ''; ?>>
                                        <?php echo h($tenRap); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="select-ngay">Ngày chiếu</label>
                            <select id="select-ngay">
                                <?php foreach ($dsNgay as $giaTri => $nhan): ?>
                                    <option value="<?php echo h($giaTri); ?>"<?php echo $giaTri === date('Y-m-d', strtotime($suatHienTai['ThoiGianBatDau'])) ? ' selected' : ''; ?>>
                                        <?php echo h($nhan); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="time-slots">
                        <?php foreach ($dsSuatTheoNgay as $sc):
                            $active = ((int)$sc['MaSuatChieu'] === (int)$suatHienTai['MaSuatChieu']) ? ' active' : '';
                            $gioText = date('H:i', strtotime($sc['ThoiGianBatDau'])) . ' - ' . date('H:i', strtotime($sc['ThoiGianKetThuc']));
                        ?>
                            <a href="chon-ghe.php?maphim=<?php echo $maPhim; ?>&suat=<?php echo (int)$sc['MaSuatChieu']; ?>" class="time-btn<?php echo $active; ?>">
                                <?php echo h($gioText); ?>
                                <span><?php echo h($sc['DinhDang'] . ' ' . $sc['NgonNgu']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="screen-area">
                        <div class="screen-line">MÀN HÌNH</div>

                        <div class="seat-map">
                            <?php foreach ($dsGheTheoHang as $hang => $cacGhe):
                                $chiaNua = max(1, (int)ceil(count($cacGhe) / 2));
                                $blocks = array_chunk($cacGhe, $chiaNua);
                            ?>
                                <div class="seat-row">
                                    <div class="row-label"><?php echo h($hang); ?></div>
                                    <?php foreach ($blocks as $block): ?>
                                        <div class="seat-block">
                                            <?php foreach ($block as $g):
                                                $cls = ['seat'];
                                                if ((int)$g['MaLoaiGhe'] === 2) $cls[] = 'vip';
                                                if ((int)$g['MaLoaiGhe'] === 3) $cls[] = 'couple';
                                                if ((int)$g['DaDat'] === 1)     $cls[] = 'booked';
                                            ?>
                                                <div class="<?php echo implode(' ', $cls); ?>"
                                                     data-id="<?php echo (int)$g['MaGhe']; ?>"
                                                     data-name="<?php echo h($g['SoGhe']); ?>"
                                                     data-price="<?php echo (int)$g['GiaGhe']; ?>">
                                                    <?php echo h($g['SoGhe']); ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="row-label"><?php echo h($hang); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="legend">
                            <div class="legend-item">
                                <div class="legend-box seat"></div>
                                Ghế thường - <?php echo number_format($giaCoBan + (float)($dsLoaiGhe[1]['PhuThu'] ?? 0), 0, ',', '.'); ?>đ
                            </div>
                            <div class="legend-item">
                                <div class="legend-box seat vip"></div>
                                Ghế VIP - <?php echo number_format($giaCoBan + (float)($dsLoaiGhe[2]['PhuThu'] ?? 20000), 0, ',', '.'); ?>đ
                            </div>
                            <div class="legend-item">
                                <div class="legend-box seat couple"></div>
                                Ghế đôi - <?php echo number_format($giaCoBan + (float)($dsLoaiGhe[3]['PhuThu'] ?? 100000), 0, ',', '.'); ?>đ
                            </div>
                            <div class="legend-item">
                                <div class="legend-box seat selected"></div>
                                Đang chọn
                            </div>
                            <div class="legend-item">
                                <div class="legend-box seat booked"></div>
                                Đã đặt
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="right-panel">
                <div class="ticket-header">
                    <img src="<?php echo h($poster_url); ?>"
                         alt="<?php echo h($ten_phim); ?>"
                         referrerpolicy="no-referrer"
                         onerror="posterLoi(this)">
                    <div>
                        <h3><?php echo h($ten_phim); ?></h3>
                        <p><?php echo h($chi_tiet); ?></p>
                    </div>
                </div>

                <div class="ticket-info">
                    <div class="info-row">
                        <span>Rạp</span>
                        <span id="info-rap"><?php echo $suatHienTai ? h($suatHienTai['TenRap']) : 'Chưa có'; ?></span>
                    </div>
                    <div class="info-row">
                        <span>Phòng chiếu</span>
                        <span><?php echo $suatHienTai ? h($suatHienTai['TenPhong']) : 'Chưa có'; ?></span>
                    </div>
                    <div class="info-row">
                        <span>Ngày</span>
                        <span id="info-ngay"><?php echo h($chuoiNgaySuat); ?></span>
                    </div>
                    <div class="info-row">
                        <span>Suất chiếu</span>
                        <span><?php echo h($chuoiGioSuat); ?></span>
                    </div>
                    <div class="info-row">
                        <span>Ghế</span>
                        <span id="ds-ghe-chon">Chưa chọn</span>
                    </div>
                </div>

                <div class="ticket-footer">
                    <div class="total-price">
                        <span>Tổng tiền</span>
                        <span class="amount" id="tong-tien">0 VNĐ</span>
                    </div>
                    <div class="info-row">
                        <span>Thời gian giữ ghế</span>
                        <span id="countdown-timer">10:00</span>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn-bochon" id="btn-reset">Bỏ chọn</button>
                        <button type="button" class="btn-xacnhan" id="btn-submit" disabled>Xác nhận đặt vé</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hộp thoại xác nhận hóa đơn trước khi chuyển sang thanh-toan.php -->
        <div class="modal-overlay" id="bill-modal">
            <div class="modal-box">
                <div class="modal-header"><h3>Xác nhận hóa đơn</h3></div>
                <div class="modal-body">
                    <p><strong>Phim:</strong> <?php echo h($ten_phim); ?></p>
                    <p><strong>Rạp:</strong> <?php echo $suatHienTai ? h($suatHienTai['TenRap'] . ' | ' . $suatHienTai['TenPhong']) : ''; ?></p>
                    <p><strong>Suất chiếu:</strong> <?php echo h($chuoiGioSuat); ?> | Ngày <?php echo h($chuoiNgaySuat); ?></p>
                    <p><strong>Ghế đã chọn:</strong> <span id="bill-ghe"></span></p>
                    <hr>
                    <p><strong>Tổng thanh toán:</strong> <span id="bill-tongtien"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-dong" id="btn-dong-modal">Đóng / Chọn lại</button>
                    <button type="submit" class="btn-thanhtoan">Tiếp tục Thanh toán</button>
                </div>
            </div>
        </div>
    </form>

    <footer class="jn-footer">
        <div class="footer-col">
            <div class="footer-logo">🎥 JN Cinema</div>
            <p>JN Cinema tự hào mang đến trải nghiệm điện ảnh đẳng cấp với hệ thống máy chiếu sắc nét, âm thanh sống động và dịch vụ hàng đầu tại Việt Nam.</p>
        </div>
        <div class="footer-col">
            <h3>Hệ thống rạp</h3>
            <ul>
                <li><a href="trang-chu.php#lichchieu">JN Quận 1</a></li>
                <li><a href="trang-chu.php#lichchieu">JN Gò Vấp</a></li>
                <li><a href="trang-chu.php#lichchieu">JN Thủ Đức</a></li>
                <li><a href="trang-chu.php#lichchieu">JN Cầu Giấy</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>Hỗ trợ khách hàng</h3>
            <ul>
                <li><a href="#">Chính sách đổi trả vé</a></li>
                <li><a href="#">Câu hỏi thường gặp (FAQ)</a></li>
                <li><a href="#">Điều khoản sử dụng</a></li>
                <li><a href="#">Bảo mật thông tin</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>Liên hệ</h3>
            <ul>
                <li>📍 123 Đường Điện Biên Phủ, Q.Bình Thạnh, TP.HCM</li>
                <li>📞 Hotline: 1900 1000</li>
                <li>✉️ Email: cskh@jncinema.vn</li>
            </ul>
        </div>
    </footer>
    <div class="copyright">&copy; 2026 Bản quyền thuộc về Nhóm Phát Triển JN Cinema.</div>

    <script>
        const daDangNhap = <?php echo $da_dang_nhap ? 'true' : 'false'; ?>;
        const maPhim = <?php echo $maPhim; ?>;
        const seats = document.querySelectorAll('.seat-map .seat:not(.booked)');
        const dsGheEl = document.getElementById('ds-ghe-chon');
        const tongTienEl = document.getElementById('tong-tien');
        const btnSubmit = document.getElementById('btn-submit');
        const inputMaGhe = document.getElementById('input-maghe');
        const modal = document.getElementById('bill-modal');
        const selectRap = document.getElementById('select-rap');
        const selectNgay = document.getElementById('select-ngay');

        // Đổi rạp hoặc ngày chiếu -> tải lại đúng suất chiếu & ghế của phòng từ DB
        if (selectRap) {
            selectRap.addEventListener('change', () => {
                window.location.href = 'chon-ghe.php?maphim=' + maPhim + '&rap=' + encodeURIComponent(selectRap.value);
            });
        }
        if (selectNgay) {
            selectNgay.addEventListener('change', () => {
                const rapVal = selectRap ? selectRap.value : '';
                window.location.href = 'chon-ghe.php?maphim=' + maPhim
                    + '&rap=' + encodeURIComponent(rapVal)
                    + '&ngay=' + encodeURIComponent(selectNgay.value);
            });
        }

        // Lưu danh sách ghế đang chọn theo MaGhe (khớp thanh-toan.php)
        const selectedSeats = new Map();

        function updateTicketSummary() {
            const ids = Array.from(selectedSeats.keys());
            const names = Array.from(selectedSeats.values()).map(s => s.name);
            const total = Array.from(selectedSeats.values()).reduce((sum, s) => sum + s.price, 0);

            if (ids.length > 0) {
                dsGheEl.innerText = names.join(', ');
                tongTienEl.innerText = total.toLocaleString('vi-VN') + ' VNĐ';
                btnSubmit.classList.add('active');
                btnSubmit.disabled = false;
                inputMaGhe.value = ids.join(',');
            } else {
                dsGheEl.innerText = 'Chưa chọn';
                tongTienEl.innerText = '0 VNĐ';
                btnSubmit.classList.remove('active');
                btnSubmit.disabled = true;
                inputMaGhe.value = '';
            }
        }

        function boChonTatCa() {
            seats.forEach(s => s.classList.remove('selected'));
            selectedSeats.clear();
            updateTicketSummary();
        }

        seats.forEach(seat => {
            seat.addEventListener('click', () => {
                const id = seat.dataset.id;
                const name = seat.dataset.name;
                const price = parseInt(seat.dataset.price, 10) || 0;

                if (selectedSeats.has(id)) {
                    seat.classList.remove('selected');
                    selectedSeats.delete(id);
                } else {
                    if (selectedSeats.size >= 8) {
                        alert('Bạn chỉ có thể chọn tối đa 8 ghế mỗi lần đặt.');
                        return;
                    }
                    seat.classList.add('selected');
                    selectedSeats.set(id, { name, price });
                }
                updateTicketSummary();
            });
        });

        const btnReset = document.getElementById('btn-reset');
        if (btnReset) btnReset.addEventListener('click', boChonTatCa);

        if (btnSubmit) {
            btnSubmit.addEventListener('click', () => {
                if (selectedSeats.size === 0) return;
                if (!daDangNhap) {
                    alert('Vui lòng đăng nhập để đặt vé.');
                    window.location.href = 'log-reg.php';
                    return;
                }
                const names = Array.from(selectedSeats.values()).map(s => s.name);
                const total = Array.from(selectedSeats.values()).reduce((sum, s) => sum + s.price, 0);
                document.getElementById('bill-ghe').innerText = names.join(', ');
                document.getElementById('bill-tongtien').innerText = total.toLocaleString('vi-VN') + ' VNĐ';
                modal.style.display = 'flex';
            });
        }

        const btnDongModal = document.getElementById('btn-dong-modal');
        if (btnDongModal) {
            btnDongModal.addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }

        // Đếm ngược giữ ghế 10 phút
        let timeLeft = 10 * 60;
        const timerEl = document.getElementById('countdown-timer');
        const timer = setInterval(() => {
            timeLeft--;
            const mm = String(Math.floor(timeLeft / 60)).padStart(2, '0');
            const ss = String(timeLeft % 60).padStart(2, '0');
            if (timerEl) timerEl.innerText = mm + ':' + ss;
            if (timeLeft <= 0) {
                clearInterval(timer);
                alert('Hết thời gian giữ ghế! Vui lòng chọn lại ghế.');
                boChonTatCa();
                modal.style.display = 'none';
            }
        }, 1000);
    </script>
</body>
</html>