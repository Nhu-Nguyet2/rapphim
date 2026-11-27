<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../pages/log-reg.php");
    exit();
}
if (!in_array(strtolower($_SESSION['role'] ?? ''), ['quantri', 'quantrivien', 'admin', '1'])) {
    header("Location: ../pages/trang-chu.php");
    exit();
}
require_once '../config/config.php';
require_once '../class/goc.php';
$conn = (new goc())->ketNoi();

function esc($chuoi) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($chuoi));
}

function chuanHoaDatetime($val) {
    $val = trim($val);
    $val = str_replace('T', ' ', $val);
    if (strlen($val) === 16) {
        $val .= ':00';
    }
    return $val;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maPhim = (int) ($_POST['maphim'] ?? 0);
    $maPhong = (int) ($_POST['maphong'] ?? 0);
    $batDau = chuanHoaDatetime($_POST['batdau'] ?? '');
    $ketThuc = chuanHoaDatetime($_POST['ketthuc'] ?? '');
    $dinhDang = esc($_POST['dinhdang'] ?? '2D');
    $ngonNgu = esc($_POST['ngonngu'] ?? 'Phụ đề Tiếng Việt');
    $gia = (float) ($_POST['gia'] ?? 0);
    $hopLe = $maPhim > 0 && $maPhong > 0 && $batDau !== '' && $ketThuc !== '' && strtotime($ketThuc) > strtotime($batDau) && $gia >= 0;

    if ($action === 'create' && $hopLe) {
        mysqli_query($conn, "INSERT INTO suatchieu (MaPhim, MaPhong, ThoiGianBatDau, ThoiGianKetThuc, DinhDang, NgonNgu, GiaCoBan) VALUES ($maPhim, $maPhong, '" . esc($batDau) . "', '" . esc($ketThuc) . "', '$dinhDang', '$ngonNgu', $gia)");
    }
    if ($action === 'update' && $hopLe) {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            mysqli_query($conn, "UPDATE suatchieu SET MaPhim = $maPhim, MaPhong = $maPhong, ThoiGianBatDau = '" . esc($batDau) . "', ThoiGianKetThuc = '" . esc($ketThuc) . "', DinhDang = '$dinhDang', NgonNgu = '$ngonNgu', GiaCoBan = $gia WHERE MaSuatChieu = $id");
        }
    }
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $dem = mysqli_query($conn, "SELECT COUNT(*) AS so_ve FROM ve WHERE MaSuatChieu = $id");
            $soVe = ($dem && ($dong = mysqli_fetch_assoc($dem))) ? (int) $dong['so_ve'] : 0;
            if ($soVe === 0) {
                mysqli_query($conn, "DELETE FROM suatchieu WHERE MaSuatChieu = $id");
            }
        }
    }
    header('Location: quan-ly-suat-chieu.php');
    exit;
}

$dieuKien = '1 = 1';
if (isset($_GET['maphim']) && (int) $_GET['maphim'] > 0) {
    $dieuKien .= ' AND sc.MaPhim = ' . (int) $_GET['maphim'];
}
if (isset($_GET['maphong']) && (int) $_GET['maphong'] > 0) {
    $dieuKien .= ' AND sc.MaPhong = ' . (int) $_GET['maphong'];
}
if (isset($_GET['tukhoa']) && trim($_GET['tukhoa']) !== '') {
    $dieuKien .= " AND p.TenPhim LIKE '%" . esc($_GET['tukhoa']) . "%'";
}

$sql = "SELECT sc.MaSuatChieu, sc.MaPhim, p.TenPhim, sc.MaPhong,
               pc.TenPhong, rc.TenRap, sc.ThoiGianBatDau, sc.ThoiGianKetThuc,
               sc.DinhDang, sc.NgonNgu, sc.GiaCoBan
        FROM suatchieu sc
        JOIN phim p ON sc.MaPhim = p.MaPhim
        JOIN phongchieu pc ON sc.MaPhong = pc.MaPhong
        JOIN rapchieu rc ON pc.MaRap = rc.MaRap
        WHERE $dieuKien
        ORDER BY sc.ThoiGianBatDau ASC";
$danhSach = [];
$ketQua = mysqli_query($conn, $sql);
while ($dong = mysqli_fetch_assoc($ketQua)) { $danhSach[] = $dong; }

$kpi = ['tong_so' => 0, 'so_phim' => 0, 'so_phong' => 0, 'gia_trung_binh' => 0];
$ketQuaKpi = mysqli_query($conn, "SELECT COUNT(*) AS tong_so, COUNT(DISTINCT MaPhim) AS so_phim, COUNT(DISTINCT MaPhong) AS so_phong, AVG(GiaCoBan) AS gia_trung_binh FROM suatchieu");
if ($ketQuaKpi && ($dong = mysqli_fetch_assoc($ketQuaKpi))) {
    $kpi['tong_so'] = (int) $dong['tong_so'];
    $kpi['so_phim'] = (int) $dong['so_phim'];
    $kpi['so_phong'] = (int) $dong['so_phong'];
    $kpi['gia_trung_binh'] = $dong['gia_trung_binh'] === null ? 0 : (float) $dong['gia_trung_binh'];
}

$dsPhim = [];
$kqPhim = mysqli_query($conn, "SELECT MaPhim, TenPhim FROM phim ORDER BY MaPhim ASC");
while ($d = mysqli_fetch_assoc($kqPhim)) { $dsPhim[] = $d; }
$dsPhong = [];
$kqPhong = mysqli_query($conn, "SELECT pc.MaPhong, pc.TenPhong, rc.TenRap FROM phongchieu pc JOIN rapchieu rc ON pc.MaRap = rc.MaRap ORDER BY pc.MaPhong ASC");
while ($d = mysqli_fetch_assoc($kqPhong)) { $dsPhong[] = $d; }

$suatSua = null;
if (isset($_GET['edit'])) {
    $idSua = (int) $_GET['edit'];
    $kqSua = mysqli_query($conn, "SELECT MaSuatChieu, MaPhim, MaPhong, ThoiGianBatDau, ThoiGianKetThuc, DinhDang, NgonNgu, GiaCoBan FROM suatchieu WHERE MaSuatChieu = $idSua");
    if ($kqSua && mysqli_num_rows($kqSua) > 0) {
        $suatSua = mysqli_fetch_assoc($kqSua);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINE+ Admin | Quản lý suất chiếu</title>
    <link rel="stylesheet" href="../css/quan-ly-suat-chieu.css">
<style>
.kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px; }
.kpi-box { background: var(--panel); border: 1px solid var(--line); border-radius: 8px; padding: 16px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); }
.kpi-box .num { font-size: 28px; font-weight: bold; color: var(--gold); line-height: 1.2; }
.kpi-box .lbl { font-size: 13px; color: var(--muted); margin-top: 4px; }
</style>
</head>
<body>

<div class="layout">
    <div class="sidebar">
        <a class="logo" href="../pages/trang-chu.php">🎬 CINE+ ADMIN</a>
        <div class="nav-group">
            <div class="nav-label">QUẢN LÝ</div>
            <a class="nav-item" href="quan-ly-phim.php"><span class="dot"></span> Quản lý phim</a>
            <a class="nav-item active" href="quan-ly-suat-chieu.php"><span class="dot"></span> Quản lý suất chiếu</a>
            <a class="nav-item" href="quan-ly-ghe.php"><span class="dot"></span> Quản lý ghế</a>
            <a class="nav-item" href="quan-ly-ve.php"><span class="dot"></span> Quản lý vé</a>
            <a class="nav-item" href="admin-quanlynguoidung.php"><span class="dot"></span> Quản lý người dùng</a>
            <a class="nav-item" href="statistics.php"><span class="dot"></span> Thống kê</a>
        </div>
        <div class="admin-card">
            <b>CinePlus Management</b>
            <span>Hệ thống quản trị rạp</span>
        </div>
        <div class="nav-group">
            <a class="nav-item" href="../API/logout.php"><span class="dot"></span> Đăng xuất</a>
        </div>
    </div>

    <div class="content">
        <div class="page-head">
            <div>
                <h1>Quản lý suất chiếu</h1>
                <p>Danh sách suất chiếu trong ngày</p>
            </div>
            <a class="btn-add" href="#modalSuat">+ Thêm suất chiếu</a>
        </div>

        <div class="kpi-row">
            <div class="kpi-box"><div class="num"><?php echo $kpi['tong_so']; ?></div><div class="lbl">Tổng suất chiếu</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['so_phim']; ?></div><div class="lbl">Số phim có suất chiếu</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['so_phong']; ?></div><div class="lbl">Số phòng có suất chiếu</div></div>
            <div class="kpi-box"><div class="num"><?php echo number_format($kpi['gia_trung_binh'], 0, ',', '.'); ?>đ</div><div class="lbl">Giá vé trung bình</div></div>
        </div>

        <form method="get" action="quan-ly-suat-chieu.php">
            <div class="toolbar">
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" name="tukhoa" placeholder="Tìm theo tên phim..." value="<?php echo htmlspecialchars($_GET['tukhoa'] ?? ''); ?>">
                </div>
                <select class="filter" name="maphim">
                    <option value="">Tất cả phim</option>
<?php foreach ($dsPhim as $ph): ?>
                    <option value="<?php echo (int) $ph['MaPhim']; ?>" <?php if ((int) ($_GET['maphim'] ?? 0) === (int) $ph['MaPhim']) echo 'selected'; ?>><?php echo htmlspecialchars($ph['TenPhim']); ?></option>
<?php endforeach; ?>
                </select>
                <select class="filter" name="maphong">
                    <option value="">Tất cả phòng</option>
<?php foreach ($dsPhong as $ph): ?>
                    <option value="<?php echo (int) $ph['MaPhong']; ?>" <?php if ((int) ($_GET['maphong'] ?? 0) === (int) $ph['MaPhong']) echo 'selected'; ?>><?php echo htmlspecialchars($ph['TenPhong'] . ' - ' . $ph['TenRap']); ?></option>
<?php endforeach; ?>
                </select>
                <button type="submit" class="btn-primary">Lọc</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Phim</th><th>Phòng</th><th>Bắt đầu</th><th>Kết thúc</th><th>Định dạng · Ngôn ngữ</th><th>Giá vé</th><th>Thao tác</th></tr></thead>
                <tbody>
<?php foreach ($danhSach as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['TenPhim']); ?></td>
                        <td><?php echo htmlspecialchars($s['TenPhong'] . ' - ' . $s['TenRap']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($s['ThoiGianBatDau'])); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($s['ThoiGianKetThuc'])); ?></td>
                        <td><?php echo htmlspecialchars($s['DinhDang'] . ' · ' . $s['NgonNgu']); ?></td>
                        <td><?php echo number_format($s['GiaCoBan'], 0, ',', '.'); ?>đ</td>
                        <td class="row-actions">
                            <a class="icon-btn" href="quan-ly-suat-chieu.php?edit=<?php echo (int) $s['MaSuatChieu']; ?>#modalSuat">✎</a>
                            <form method="post" action="quan-ly-suat-chieu.php" style="display:inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $s['MaSuatChieu']; ?>">
                                <button type="submit" class="icon-btn danger">🗑</button>
                            </form>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modalSuat">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="modalTitleSuat"><?php echo $suatSua ? 'Sửa suất chiếu' : 'Thêm suất chiếu'; ?></h3>
            <a class="modal-close" href="#">✕</a>
        </div>
        <form method="post" action="quan-ly-suat-chieu.php" id="formSuat">
            <input type="hidden" name="action" value="<?php echo $suatSua ? 'update' : 'create'; ?>">
            <input type="hidden" id="suatId" name="id" value="<?php echo $suatSua ? (int) $suatSua['MaSuatChieu'] : ''; ?>">
            <div class="form-group">
                <label>Phim</label>
                <select id="maPhim" name="maphim" required>
                    <option value="">-- Chọn phim --</option>
<?php foreach ($dsPhim as $ph): ?>
                    <option value="<?php echo (int) $ph['MaPhim']; ?>" <?php if ($suatSua && (int) $suatSua['MaPhim'] === (int) $ph['MaPhim']) echo 'selected'; ?>><?php echo htmlspecialchars($ph['TenPhim']); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Phòng</label>
                <select id="maPhong" name="maphong" required>
                    <option value="">-- Chọn phòng --</option>
<?php foreach ($dsPhong as $ph): ?>
                    <option value="<?php echo (int) $ph['MaPhong']; ?>" <?php if ($suatSua && (int) $suatSua['MaPhong'] === (int) $ph['MaPhong']) echo 'selected'; ?>><?php echo htmlspecialchars($ph['TenPhong'] . ' - ' . $ph['TenRap']); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Giờ bắt đầu</label>
                <input type="datetime-local" id="batDau" name="batdau" required value="<?php echo $suatSua ? date('Y-m-d\TH:i', strtotime($suatSua['ThoiGianBatDau'])) : ''; ?>">
            </div>
            <div class="form-group">
                <label>Giờ kết thúc</label>
                <input type="datetime-local" id="ketThuc" name="ketthuc" required value="<?php echo $suatSua ? date('Y-m-d\TH:i', strtotime($suatSua['ThoiGianKetThuc'])) : ''; ?>">
            </div>
            <div class="form-group">
                <label>Định dạng</label>
                <select id="dinhDang" name="dinhdang">
                    <option <?php if (($suatSua['DinhDang'] ?? '2D') === '2D') echo 'selected'; ?>>2D</option>
                    <option <?php if (($suatSua['DinhDang'] ?? '') === '3D') echo 'selected'; ?>>3D</option>
                    <option <?php if (($suatSua['DinhDang'] ?? '') === 'IMAX') echo 'selected'; ?>>IMAX</option>
                </select>
            </div>
            <div class="form-group">
                <label>Ngôn ngữ</label>
                <select id="ngonNgu" name="ngonngu">
                    <option <?php if (($suatSua['NgonNgu'] ?? 'Phụ đề Tiếng Việt') === 'Phụ đề Tiếng Việt') echo 'selected'; ?>>Phụ đề Tiếng Việt</option>
                    <option <?php if (($suatSua['NgonNgu'] ?? '') === 'Lồng tiếng') echo 'selected'; ?>>Lồng tiếng</option>
                </select>
            </div>
            <div class="form-group">
                <label>Giá vé cơ bản (đồng)</label>
                <input type="number" id="gia" name="gia" min="0" step="1000" required value="<?php echo $suatSua ? (int) $suatSua['GiaCoBan'] : ''; ?>">
            </div>
            <div class="modal-footer">
                <a class="btn-secondary" href="#">Hủy</a>
                <button type="submit" class="btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
