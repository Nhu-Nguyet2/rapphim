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

function sqlVeCoBan() {
    return "SELECT v.MaVe, v.MaDonHang, dh.TrangThai AS TrangThaiDonHang,
                   dh.PhuongThucThanhToan, nd.HoTen, nd.Email,
                   v.MaSuatChieu, sc.ThoiGianBatDau, sc.ThoiGianKetThuc,
                   p.TenPhim, pc.TenPhong, rc.TenRap,
                   v.MaGhe, g.SoGhe, lg.TenLoaiGhe, v.GiaVe
            FROM ve v
            JOIN donhang dh ON v.MaDonHang = dh.MaDonHang
            JOIN nguoidung nd ON dh.MaNguoiDung = nd.MaNguoiDung
            JOIN suatchieu sc ON v.MaSuatChieu = sc.MaSuatChieu
            JOIN phim p ON sc.MaPhim = p.MaPhim
            JOIN phongchieu pc ON sc.MaPhong = pc.MaPhong
            JOIN rapchieu rc ON pc.MaRap = rc.MaRap
            JOIN ghe g ON v.MaGhe = g.MaGhe
            JOIN loaighe lg ON g.MaLoaiGhe = lg.MaLoaiGhe";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maDonHang = (int) ($_POST['madonhang'] ?? 0);
    $maSuat = (int) ($_POST['masuat'] ?? 0);
    $maGhe = (int) ($_POST['maghe'] ?? 0);
    $giaVe = (float) ($_POST['giave'] ?? 0);

    if ($action === 'create' && $maDonHang > 0 && $maSuat > 0 && $maGhe > 0 && $giaVe >= 0) {
        mysqli_query($conn, "INSERT INTO ve (MaDonHang, MaSuatChieu, MaGhe, GiaVe) VALUES ($maDonHang, $maSuat, $maGhe, $giaVe)");
    }
    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $maDonHang > 0 && $maSuat > 0 && $maGhe > 0 && $giaVe >= 0) {
            mysqli_query($conn, "UPDATE ve SET MaDonHang = $maDonHang, MaSuatChieu = $maSuat, MaGhe = $maGhe, GiaVe = $giaVe WHERE MaVe = $id");
        }
    }
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) mysqli_query($conn, "DELETE FROM ve WHERE MaVe = $id");
    }
    header('Location: quan-ly-ve.php');
    exit;
}

$dieuKien = '1 = 1';
if (isset($_GET['masuat']) && (int) $_GET['masuat'] > 0) {
    $dieuKien .= ' AND v.MaSuatChieu = ' . (int) $_GET['masuat'];
}
if (isset($_GET['trangthai']) && trim($_GET['trangthai']) !== '') {
    $dieuKien .= " AND dh.TrangThai = '" . esc($_GET['trangthai']) . "'";
}
if (isset($_GET['tukhoa']) && trim($_GET['tukhoa']) !== '') {
    $tuKhoa = esc($_GET['tukhoa']);
    $dieuKien .= " AND (CAST(v.MaVe AS CHAR) LIKE '%$tuKhoa%' OR p.TenPhim LIKE '%$tuKhoa%' OR nd.HoTen LIKE '%$tuKhoa%' OR nd.Email LIKE '%$tuKhoa%')";
}

$sql = sqlVeCoBan() . " WHERE $dieuKien ORDER BY v.MaVe ASC";
$danhSach = [];
$ketQua = mysqli_query($conn, $sql);
while ($dong = mysqli_fetch_assoc($ketQua)) { $danhSach[] = $dong; }

$kpi = ['tong_so' => 0, 'tong_tien' => 0, 'so_donhang' => 0, 'so_suat' => 0];
$ketQuaKpi = mysqli_query($conn, "SELECT COUNT(*) AS tong_so, SUM(GiaVe) AS tong_tien, COUNT(DISTINCT MaDonHang) AS so_donhang, COUNT(DISTINCT MaSuatChieu) AS so_suat FROM ve");
if ($ketQuaKpi && ($dong = mysqli_fetch_assoc($ketQuaKpi))) {
    $kpi['tong_so'] = (int) $dong['tong_so'];
    $kpi['tong_tien'] = $dong['tong_tien'] === null ? 0 : (float) $dong['tong_tien'];
    $kpi['so_donhang'] = (int) $dong['so_donhang'];
    $kpi['so_suat'] = (int) $dong['so_suat'];
}

$dsDonHang = [];
$kqDH = mysqli_query($conn, "SELECT dh.MaDonHang, nd.HoTen, dh.TongTien, dh.TrangThai, dh.PhuongThucThanhToan FROM donhang dh JOIN nguoidung nd ON dh.MaNguoiDung = nd.MaNguoiDung ORDER BY dh.MaDonHang ASC");
while ($d = mysqli_fetch_assoc($kqDH)) { $dsDonHang[] = $d; }
$dsSuat = [];
$kqSuat = mysqli_query($conn, "SELECT sc.MaSuatChieu, sc.MaPhong, p.TenPhim, sc.ThoiGianBatDau, pc.TenPhong, rc.TenRap FROM suatchieu sc JOIN phim p ON sc.MaPhim = p.MaPhim JOIN phongchieu pc ON sc.MaPhong = pc.MaPhong JOIN rapchieu rc ON pc.MaRap = rc.MaRap ORDER BY sc.ThoiGianBatDau ASC");
while ($d = mysqli_fetch_assoc($kqSuat)) { $dsSuat[] = $d; }
$dsGhe = [];
$kqGhe = mysqli_query($conn, "SELECT g.MaGhe, g.SoGhe, g.MaPhong, pc.TenPhong, lg.TenLoaiGhe FROM ghe g JOIN phongchieu pc ON g.MaPhong = pc.MaPhong JOIN loaighe lg ON g.MaLoaiGhe = lg.MaLoaiGhe ORDER BY g.MaPhong ASC, g.SoGhe ASC");
while ($d = mysqli_fetch_assoc($kqGhe)) { $dsGhe[] = $d; }

$veSua = null;
if (isset($_GET['edit'])) {
    $idSua = (int) $_GET['edit'];
    $kqSua = mysqli_query($conn, sqlVeCoBan() . " WHERE v.MaVe = $idSua");
    if ($kqSua && mysqli_num_rows($kqSua) > 0) {
        $veSua = mysqli_fetch_assoc($kqSua);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINE+ Admin | Quản lý vé & Đặt chỗ</title>
    <link rel="stylesheet" href="../css/quan-ly-ve.css">
</head>
<body>

<div class="layout">
    <div class="sidebar">
        <a class="logo" href="../pages/trang-chu.php">🎬 CINE+ ADMIN</a>
        <div class="nav-group">
            <div class="nav-label">QUẢN LÝ</div>
            <a class="nav-item" href="quan-ly-phim.php"><span class="dot"></span> Quản lý phim</a>
            <a class="nav-item" href="quan-ly-suat-chieu.php"><span class="dot"></span> Quản lý suất chiếu</a>
            <a class="nav-item" href="quan-ly-ghe.php"><span class="dot"></span> Quản lý ghế</a>
            <a class="nav-item active" href="quan-ly-ve.php"><span class="dot"></span> Quản lý vé</a>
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
                <h1>Quản lý vé & Đặt chỗ</h1>
                <p>Theo dõi vé phát hành liên kết với Khách hàng, Suất chiếu và Ghế ngồi</p>
            </div>
            <a class="btn-add" href="#modalVe">+ Xuất vé tại quầy</a>
        </div>

        <div class="kpi-row">
            <div class="kpi-box"><div class="num"><?php echo $kpi['tong_so']; ?></div><div class="lbl">Tổng số vé</div></div>
            <div class="kpi-box"><div class="num"><?php echo number_format($kpi['tong_tien'], 0, ',', '.'); ?>đ</div><div class="lbl">Tổng tiền vé</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['so_donhang']; ?></div><div class="lbl">Số đơn hàng có vé</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['so_suat']; ?></div><div class="lbl">Số suất chiếu có vé</div></div>
        </div>

        <form method="get" action="quan-ly-ve.php">
            <div class="toolbar">
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" name="tukhoa" placeholder="Tìm theo mã vé (#VE), tên khách hàng, email, phim..." value="<?php echo htmlspecialchars($_GET['tukhoa'] ?? ''); ?>">
                </div>
                <select class="filter" name="trangthai">
                    <option value="">Tất cả trạng thái đơn hàng</option>
                    <option value="Đã thanh toán" <?php if (($_GET['trangthai'] ?? '') === 'Đã thanh toán') echo 'selected'; ?>>Đã thanh toán</option>
                    <option value="Chờ thanh toán" <?php if (($_GET['trangthai'] ?? '') === 'Chờ thanh toán') echo 'selected'; ?>>Chờ thanh toán</option>
                    <option value="Đã hủy" <?php if (($_GET['trangthai'] ?? '') === 'Đã hủy') echo 'selected'; ?>>Đã hủy</option>
                </select>
                <select class="filter" name="masuat">
                    <option value="">Tất cả suất chiếu</option>
<?php foreach ($dsSuat as $sc): ?>
                    <option value="<?php echo (int) $sc['MaSuatChieu']; ?>" <?php if ((int) ($_GET['masuat'] ?? 0) === (int) $sc['MaSuatChieu']) echo 'selected'; ?>><?php echo htmlspecialchars($sc['TenPhim'] . ' - ' . date('d/m/Y H:i', strtotime($sc['ThoiGianBatDau'])) . ' - ' . $sc['TenPhong']); ?></option>
<?php endforeach; ?>
                </select>
                <button type="submit" class="btn-primary">Lọc</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã vé</th>
                        <th>Khách hàng (Người đặt)</th>
                        <th>Phim & Suất chiếu</th>
                        <th>Phòng & Ghế</th>
                        <th>Giá vé</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($danhSach as $v): ?>
                    <tr>
                        <td>#VE<?php echo (int) $v['MaVe']; ?></td>
                        <td><?php echo htmlspecialchars($v['HoTen']); ?><br><small><?php echo htmlspecialchars($v['Email']); ?></small></td>
                        <td><?php echo htmlspecialchars($v['TenPhim']); ?><br><small><?php echo date('d/m/Y H:i', strtotime($v['ThoiGianBatDau'])); ?></small></td>
                        <td><?php echo htmlspecialchars($v['TenPhong'] . ' - ' . $v['TenRap']); ?><br><small><?php echo htmlspecialchars($v['SoGhe'] . ' (' . $v['TenLoaiGhe'] . ')'); ?></small></td>
                        <td><?php echo number_format($v['GiaVe'], 0, ',', '.'); ?>đ</td>
                        <td><span class="badge <?php echo $v['TrangThaiDonHang'] === 'Đã thanh toán' ? 'paid' : ($v['TrangThaiDonHang'] === 'Chờ thanh toán' ? 'pending' : 'cancelled'); ?>"><?php echo htmlspecialchars($v['TrangThaiDonHang']); ?></span></td>
                        <td class="row-actions">
                            <a class="icon-btn" href="quan-ly-ve.php?edit=<?php echo (int) $v['MaVe']; ?>#modalVe">✎</a>
                            <form method="post" action="quan-ly-ve.php" style="display:inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $v['MaVe']; ?>">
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

<div class="modal-overlay" id="modalVe">
    <div class="modal-box">
        <form method="post" action="quan-ly-ve.php" id="formVe">
            <input type="hidden" name="action" value="<?php echo $veSua ? 'update' : 'create'; ?>">
            <input type="hidden" id="veId" name="id" value="<?php echo $veSua ? (int) $veSua['MaVe'] : ''; ?>">
            <div class="modal-header">
                <h3 id="modalTitleVe"><?php echo $veSua ? 'Sửa vé' : 'Xuất vé mới tại quầy'; ?></h3>
                <a class="modal-close" href="#">✕</a>
            </div>
            <div class="form-group">
                <label>Đơn hàng (Khách hàng) *</label>
                <select id="maDonHang" name="madonhang" required>
                    <option value="">-- Chọn đơn hàng --</option>
<?php foreach ($dsDonHang as $dh): ?>
                    <option value="<?php echo (int) $dh['MaDonHang']; ?>" <?php if ($veSua && (int) $veSua['MaDonHang'] === (int) $dh['MaDonHang']) echo 'selected'; ?>><?php echo 'Đơn #' . (int) $dh['MaDonHang'] . ' - ' . htmlspecialchars($dh['HoTen']) . ' (' . number_format($dh['TongTien'], 0, ',', '.') . 'đ)'; ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Trạng thái đơn hàng (chỉ hiển thị, thuộc về đơn hàng)</label>
                <input type="text" id="dhTrangThai" readonly value="<?php echo htmlspecialchars($veSua['TrangThaiDonHang'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Phương thức thanh toán (chỉ hiển thị, thuộc về đơn hàng)</label>
                <input type="text" id="dhPhuongThuc" readonly value="<?php echo htmlspecialchars($veSua['PhuongThucThanhToan'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Suất chiếu (Phim & Giờ) *</label>
                <select id="maSuatVe" name="masuat" required>
                    <option value="">-- Chọn suất chiếu --</option>
<?php foreach ($dsSuat as $sc): ?>
                    <option value="<?php echo (int) $sc['MaSuatChieu']; ?>" <?php if ($veSua && (int) $veSua['MaSuatChieu'] === (int) $sc['MaSuatChieu']) echo 'selected'; ?>><?php echo htmlspecialchars($sc['TenPhim'] . ' - ' . date('d/m/Y H:i', strtotime($sc['ThoiGianBatDau'])) . ' - ' . $sc['TenPhong']); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Ghế ngồi *</label>
                <select id="maGheVe" name="maghe" required>
                    <option value="">-- Chọn ghế --</option>
<?php foreach ($dsGhe as $g): ?>
                    <option value="<?php echo (int) $g['MaGhe']; ?>" <?php if ($veSua && (int) $veSua['MaGhe'] === (int) $g['MaGhe']) echo 'selected'; ?>><?php echo htmlspecialchars($g['TenPhong'] . ' - Ghế ' . $g['SoGhe'] . ' (' . $g['TenLoaiGhe'] . ')'); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Giá vé (đồng) *</label>
                <input type="number" id="giaVe" name="giave" required min="0" step="1000" placeholder="Giá vé" value="<?php echo $veSua ? (int) $veSua['GiaVe'] : ''; ?>">
            </div>
            <div class="modal-footer">
                <a class="btn-secondary" href="#">Hủy</a>
                <button type="submit" class="btn-primary">Lưu &amp; Xuất vé</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
