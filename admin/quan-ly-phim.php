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

function luuTheLoai($maPhim, $chuoiTheLoai) {
    global $conn;
    $danhSach = explode(',', $chuoiTheLoai);
    foreach ($danhSach as $ten) {
        $ten = esc($ten);
        if ($ten === '') continue;
        $tim = mysqli_query($conn, "SELECT MaTheLoai FROM theloai WHERE TenTheLoai = '$ten'");
        if ($tim && mysqli_num_rows($tim) > 0) {
            $maTheLoai = (int) mysqli_fetch_assoc($tim)['MaTheLoai'];
        } else {
            mysqli_query($conn, "INSERT INTO theloai (TenTheLoai) VALUES ('$ten')");
            $maTheLoai = (int) mysqli_insert_id($conn);
        }
        mysqli_query($conn, "INSERT INTO phim_theloai (MaPhim, MaTheLoai) VALUES ($maPhim, $maTheLoai)");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $tenPhim = esc($_POST['tenphim'] ?? '');
    $theLoai = $_POST['theloai'] ?? '';
    $thoiLuong = (int) ($_POST['thoiluong'] ?? 0);
    $trangThai = $_POST['trangthai'] ?? 'Sắp chiếu';
    $moTa = esc($_POST['mota'] ?? '');
    $daoDien = esc($_POST['daodien'] ?? '');
    $dienVien = esc($_POST['dienvien'] ?? '');
    $ngayKhoiChieu = trim($_POST['ngaykhoichieu'] ?? '');
    $doTuoi = $_POST['dotuoi'] ?? 'P';
    $hinhAnh = esc($_POST['hinhanh'] ?? '');
    $trailer = esc($_POST['trailer'] ?? '');
    $doTuoiHopLe = ['P', 'T13', 'T16', 'T18'];
    if (!in_array($doTuoi, $doTuoiHopLe)) $doTuoi = 'P';
    $ngaySql = $ngayKhoiChieu !== '' ? "'" . esc($ngayKhoiChieu) . "'" : 'NULL';
    if ($action === 'create' && $tenPhim !== '') {
        mysqli_query($conn, "INSERT INTO phim (TenPhim, MoTa, DaoDien, DienVien, ThoiLuong, NgayKhoiChieu, DoTuoi, TrangThai, HinhAnh, Trailer) VALUES ('$tenPhim', '$moTa', '$daoDien', '$dienVien', $thoiLuong, $ngaySql, '$doTuoi', '$trangThai', '$hinhAnh', '$trailer')");
        luuTheLoai((int) mysqli_insert_id($conn), $theLoai);
    }
    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $tenPhim !== '') {
            mysqli_query($conn, "UPDATE phim SET TenPhim='$tenPhim', MoTa='$moTa', DaoDien='$daoDien', DienVien='$dienVien', ThoiLuong=$thoiLuong, NgayKhoiChieu=$ngaySql, DoTuoi='$doTuoi', TrangThai='$trangThai', HinhAnh='$hinhAnh', Trailer='$trailer' WHERE MaPhim=$id");
            mysqli_query($conn, "DELETE FROM phim_theloai WHERE MaPhim=$id");
            luuTheLoai($id, $theLoai);
        }
    }
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $dem = mysqli_query($conn, "SELECT COUNT(*) AS so_ve FROM ve v JOIN suatchieu sc ON v.MaSuatChieu = sc.MaSuatChieu WHERE sc.MaPhim = $id");
            $soVe = ($dem && ($dong = mysqli_fetch_assoc($dem))) ? (int) $dong['so_ve'] : 0;
            if ($soVe === 0) {
                mysqli_query($conn, "DELETE FROM phim WHERE MaPhim=$id");
            } else {
                header('Location: quan-ly-phim.php?xoa=that-bai&ve=' . $soVe);
                exit;
            }
        }
    }
    header('Location: quan-ly-phim.php');
    exit;
}

$dieuKien = '1 = 1';
if (isset($_GET['trangthai']) && $_GET['trangthai'] !== '') {
    $dieuKien .= " AND p.TrangThai = '" . esc($_GET['trangthai']) . "'";
}
if (isset($_GET['tukhoa']) && trim($_GET['tukhoa']) !== '') {
    $dieuKien .= " AND p.TenPhim LIKE '%" . esc($_GET['tukhoa']) . "%'";
}

$sql = "SELECT p.MaPhim, p.TenPhim, p.ThoiLuong, p.TrangThai,
               GROUP_CONCAT(t.TenTheLoai SEPARATOR ' / ') AS TheLoai
        FROM phim p
        LEFT JOIN phim_theloai pt ON p.MaPhim = pt.MaPhim
        LEFT JOIN theloai t ON pt.MaTheLoai = t.MaTheLoai
        WHERE $dieuKien
        GROUP BY p.MaPhim ORDER BY p.MaPhim ASC";
$danhSach = [];
$ketQua = mysqli_query($conn, $sql);
while ($dong = mysqli_fetch_assoc($ketQua)) { $danhSach[] = $dong; }

$kpi = ['tong_so' => 0, 'dang_chieu' => 0, 'sap_chieu' => 0];
$ketQuaKpi = mysqli_query($conn, "SELECT TrangThai, COUNT(*) AS so_luong FROM phim GROUP BY TrangThai");
while ($dong = mysqli_fetch_assoc($ketQuaKpi)) {
    $kpi['tong_so'] += (int) $dong['so_luong'];
    if ($dong['TrangThai'] === 'Đang chiếu') $kpi['dang_chieu'] = (int) $dong['so_luong'];
    if ($dong['TrangThai'] === 'Sắp chiếu') $kpi['sap_chieu'] = (int) $dong['so_luong'];
}

$phimSua = null;
if (isset($_GET['edit'])) {
    $idSua = (int) $_GET['edit'];
    $kqSua = mysqli_query($conn, "SELECT * FROM phim WHERE MaPhim = $idSua");
    if ($kqSua && mysqli_num_rows($kqSua) > 0) {
        $phimSua = mysqli_fetch_assoc($kqSua);
        $kqTL = mysqli_query($conn, "SELECT t.TenTheLoai FROM theloai t JOIN phim_theloai pt ON t.MaTheLoai = pt.MaTheLoai WHERE pt.MaPhim = $idSua ORDER BY t.TenTheLoai");
        $arrTL = [];
        while ($d = mysqli_fetch_assoc($kqTL)) $arrTL[] = $d['TenTheLoai'];
        $phimSua['TheLoai'] = implode(', ', $arrTL);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINE+ Admin | Quản lý phim</title>
    <link rel="stylesheet" href="../css/quan-ly-phim.css">
</head>
<body>

<div class="layout">
    <div class="sidebar">
        <a class="logo" href="../pages/trang-chu.php">🎬 CINE+ ADMIN</a>
        <div class="nav-group">
            <div class="nav-label">QUẢN LÝ</div>
            <a class="nav-item active" href="quan-ly-phim.php"><span class="dot"></span> Quản lý phim</a>
            <a class="nav-item" href="quan-ly-suat-chieu.php"><span class="dot"></span> Quản lý suất chiếu</a>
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
                <h1>Quản lý phim</h1>
                <p>Danh sách phim của hệ thống rạp</p>
            </div>
            <a class="btn-add" href="#modalPhim">+ Thêm phim mới</a>
        </div>

<?php if (isset($_GET['xoa']) && $_GET['xoa'] === 'that-bai'): ?>
        <div class="thong-bao-loi">Không xóa được phim này vì đã bán <?php echo (int) ($_GET['ve'] ?? 0); ?> vé.</div>
<?php endif; ?>

        <div class="kpi-row">
            <div class="kpi-box"><div class="num"><?php echo $kpi['tong_so']; ?></div><div class="lbl">Tổng số phim</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['dang_chieu']; ?></div><div class="lbl">Đang chiếu</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['sap_chieu']; ?></div><div class="lbl">Sắp chiếu</div></div>
        </div>

        <form method="get" action="quan-ly-phim.php">
            <div class="toolbar">
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" name="tukhoa" placeholder="Tìm tên phim..." value="<?php echo htmlspecialchars($_GET['tukhoa'] ?? ''); ?>">
                </div>
                <select class="filter" name="trangthai">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Đang chiếu" <?php if (($_GET['trangthai'] ?? '') === 'Đang chiếu') echo 'selected'; ?>>Đang chiếu</option>
                    <option value="Sắp chiếu" <?php if (($_GET['trangthai'] ?? '') === 'Sắp chiếu') echo 'selected'; ?>>Sắp chiếu</option>
                    <option value="Ngừng chiếu" <?php if (($_GET['trangthai'] ?? '') === 'Ngừng chiếu') echo 'selected'; ?>>Ngừng chiếu</option>
                </select>
                <button type="submit" class="btn-primary">Lọc</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Tên phim</th><th>Thể loại</th><th>Thời lượng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
<?php foreach ($danhSach as $p): ?>
                    <tr>
                        <td><div class="movie-cell"><div class="title"><?php echo htmlspecialchars($p['TenPhim']); ?></div></div></td>
                        <td><?php echo htmlspecialchars($p['TheLoai'] ?: '—'); ?></td>
                        <td><?php echo (int) $p['ThoiLuong']; ?> phút</td>
                        <td><span class="badge <?php echo $p['TrangThai'] === 'Đang chiếu' ? 'showing' : ($p['TrangThai'] === 'Sắp chiếu' ? 'coming' : 'ended'); ?>"><?php echo htmlspecialchars($p['TrangThai']); ?></span></td>
                        <td class="row-actions">
                            <a class="icon-btn" href="quan-ly-phim.php?edit=<?php echo (int) $p['MaPhim']; ?>#modalPhim">✎</a>
                            <form method="post" action="quan-ly-phim.php" style="display:inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $p['MaPhim']; ?>">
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

<div class="modal-overlay" id="modalPhim">
    <div class="modal-box">
        <form method="post" action="quan-ly-phim.php" id="formPhim">
            <input type="hidden" name="action" value="<?php echo $phimSua ? 'update' : 'create'; ?>">
            <input type="hidden" id="phimId" name="id" value="<?php echo $phimSua ? (int) $phimSua['MaPhim'] : ''; ?>">
            <div class="modal-header">
                <h3 id="modalTitle"><?php echo $phimSua ? 'Sửa phim' : 'Thêm phim mới'; ?></h3>
                <a class="modal-close" href="#">✕</a>
            </div>
            <div class="form-group">
                <label>Tên phim</label>
                <input type="text" id="tenPhim" name="tenphim" value="<?php echo htmlspecialchars($phimSua['TenPhim'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Thể loại</label>
                <input type="text" id="theLoai" name="theloai" placeholder="Ví dụ: Hành động, Giật gân" value="<?php echo htmlspecialchars($phimSua['TheLoai'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Thời lượng (phút)</label>
                <input type="number" id="thoiLuong" name="thoiluong" min="1" value="<?php echo $phimSua ? (int) $phimSua['ThoiLuong'] : ''; ?>">
            </div>
            <div class="form-group">
                <label>Trạng thái</label>
                <select id="trangThai" name="trangthai">
                    <option value="Đang chiếu" <?php if (($phimSua['TrangThai'] ?? '') === 'Đang chiếu') echo 'selected'; ?>>Đang chiếu</option>
                    <option value="Sắp chiếu" <?php if (($phimSua['TrangThai'] ?? '') === 'Sắp chiếu') echo 'selected'; ?>>Sắp chiếu</option>
                    <option value="Ngừng chiếu" <?php if (($phimSua['TrangThai'] ?? '') === 'Ngừng chiếu') echo 'selected'; ?>>Ngừng chiếu</option>
                </select>
            </div>
            <div class="form-group">
                <label>Mô tả (nội dung phim)</label>
                <textarea name="mota" rows="4" placeholder="Tóm tắt nội dung phim..."><?php echo htmlspecialchars($phimSua['MoTa'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>Đạo diễn</label>
                <input type="text" name="daodien" value="<?php echo htmlspecialchars($phimSua['DaoDien'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Diễn viên (cách nhau bằng dấu phẩy)</label>
                <input type="text" name="dienvien" placeholder="Ví dụ: Trương Nghệ Hưng, Kim Thần" value="<?php echo htmlspecialchars($phimSua['DienVien'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Ngày khởi chiếu</label>
                <input type="date" name="ngaykhoichieu" value="<?php echo htmlspecialchars($phimSua['NgayKhoiChieu'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Độ tuổi</label>
                <select name="dotuoi">
                    <option value="P" <?php if (($phimSua['DoTuoi'] ?? 'P') === 'P') echo 'selected'; ?>>P — Mọi lứa tuổi</option>
                    <option value="T13" <?php if (($phimSua['DoTuoi'] ?? '') === 'T13') echo 'selected'; ?>>T13 — Từ 13 tuổi</option>
                    <option value="T16" <?php if (($phimSua['DoTuoi'] ?? '') === 'T16') echo 'selected'; ?>>T16 — Từ 16 tuổi</option>
                    <option value="T18" <?php if (($phimSua['DoTuoi'] ?? '') === 'T18') echo 'selected'; ?>>T18 — Từ 18 tuổi</option>
                </select>
            </div>
            <div class="form-group">
                <label>Link poster (ảnh)</label>
                <input type="text" name="hinhanh" placeholder="https://... (link ảnh trực tiếp)" value="<?php echo htmlspecialchars($phimSua['HinhAnh'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Link trailer (YouTube)</label>
                <input type="text" name="trailer" placeholder="https://youtu.be/..." value="<?php echo htmlspecialchars($phimSua['Trailer'] ?? ''); ?>">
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
