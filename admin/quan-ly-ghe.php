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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $maPhong = (int) ($_POST['maphong'] ?? 0);
    $maLoai = (int) ($_POST['maloaighe'] ?? 0);
    $soGhe = esc($_POST['soghe'] ?? '');

    if ($action === 'create' && $maPhong > 0 && $maLoai > 0 && $soGhe !== '') {
        mysqli_query($conn, "INSERT INTO ghe (MaPhong, MaLoaiGhe, SoGhe) VALUES ($maPhong, $maLoai, '$soGhe')");
    }
    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $maPhong > 0 && $maLoai > 0 && $soGhe !== '') {
            mysqli_query($conn, "UPDATE ghe SET MaPhong = $maPhong, MaLoaiGhe = $maLoai, SoGhe = '$soGhe' WHERE MaGhe = $id");
        }
    }
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $dem = mysqli_query($conn, "SELECT COUNT(*) AS so_ve FROM ve WHERE MaGhe = $id");
            $soVe = ($dem && ($dong = mysqli_fetch_assoc($dem))) ? (int) $dong['so_ve'] : 0;
            if ($soVe === 0) {
                mysqli_query($conn, "DELETE FROM ghe WHERE MaGhe = $id");
            }
        }
    }
    header('Location: quan-ly-ghe.php');
    exit;
}

$dieuKien = '1 = 1';
if (isset($_GET['maphong']) && (int) $_GET['maphong'] > 0) {
    $dieuKien .= ' AND g.MaPhong = ' . (int) $_GET['maphong'];
}
if (isset($_GET['maloaighe']) && (int) $_GET['maloaighe'] > 0) {
    $dieuKien .= ' AND g.MaLoaiGhe = ' . (int) $_GET['maloaighe'];
}
if (isset($_GET['tukhoa']) && trim($_GET['tukhoa']) !== '') {
    $dieuKien .= " AND g.SoGhe LIKE '%" . esc($_GET['tukhoa']) . "%'";
}

$sql = "SELECT g.MaGhe, g.MaPhong, pc.TenPhong, rc.TenRap,
               g.MaLoaiGhe, lg.TenLoaiGhe, lg.PhuThu, g.SoGhe
        FROM ghe g
        JOIN phongchieu pc ON g.MaPhong = pc.MaPhong
        JOIN rapchieu rc ON pc.MaRap = rc.MaRap
        JOIN loaighe lg ON g.MaLoaiGhe = lg.MaLoaiGhe
        WHERE $dieuKien
        ORDER BY g.MaPhong ASC, g.SoGhe ASC";
$danhSach = [];
$ketQua = mysqli_query($conn, $sql);
while ($dong = mysqli_fetch_assoc($ketQua)) { $danhSach[] = $dong; }

$kpi = ['tong_so' => 0, 'ghe_thuong' => 0, 'ghe_vip' => 0, 'ghe_doi' => 0];
$ketQuaKpi = mysqli_query($conn, "SELECT MaLoaiGhe, COUNT(*) AS so_luong FROM ghe GROUP BY MaLoaiGhe");
while ($dong = mysqli_fetch_assoc($ketQuaKpi)) {
    $kpi['tong_so'] += (int) $dong['so_luong'];
    if ((int) $dong['MaLoaiGhe'] === 1) $kpi['ghe_thuong'] = (int) $dong['so_luong'];
    elseif ((int) $dong['MaLoaiGhe'] === 2) $kpi['ghe_vip'] = (int) $dong['so_luong'];
    elseif ((int) $dong['MaLoaiGhe'] === 3) $kpi['ghe_doi'] = (int) $dong['so_luong'];
}

$dsPhong = [];
$kqPhong = mysqli_query($conn, "SELECT pc.MaPhong, pc.TenPhong, rc.TenRap FROM phongchieu pc JOIN rapchieu rc ON pc.MaRap = rc.MaRap ORDER BY pc.MaPhong ASC");
while ($d = mysqli_fetch_assoc($kqPhong)) { $dsPhong[] = $d; }
$dsLoaiGhe = [];
$phuThuTheoLoai = [];
$kqLoai = mysqli_query($conn, "SELECT MaLoaiGhe, TenLoaiGhe, PhuThu FROM loaighe ORDER BY MaLoaiGhe ASC");
while ($d = mysqli_fetch_assoc($kqLoai)) {
    $dsLoaiGhe[] = $d;
    $phuThuTheoLoai[(int) $d['MaLoaiGhe']] = $d['PhuThu'];
}

$gheSua = null;
if (isset($_GET['edit'])) {
    $idSua = (int) $_GET['edit'];
    $kqSua = mysqli_query($conn, "SELECT MaGhe, MaPhong, MaLoaiGhe, SoGhe FROM ghe WHERE MaGhe = $idSua");
    if ($kqSua && mysqli_num_rows($kqSua) > 0) {
        $gheSua = mysqli_fetch_assoc($kqSua);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CINE+ Admin | Quản lý ghế phòng chiếu</title>
    <link rel="stylesheet" href="../css/quan-ly-ghe.css">
</head>
<body>

<div class="layout">
    <div class="sidebar">
        <a class="logo" href="../pages/trang-chu.php">🎬 CINE+ ADMIN</a>
        <div class="nav-group">
            <div class="nav-label">QUẢN LÝ</div>
            <a class="nav-item" href="quan-ly-phim.php"><span class="dot"></span> Quản lý phim</a>
            <a class="nav-item" href="quan-ly-suat-chieu.php"><span class="dot"></span> Quản lý suất chiếu</a>
            <a class="nav-item active" href="quan-ly-ghe.php"><span class="dot"></span> Quản lý ghế</a>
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
                <h1>Quản lý ghế phòng chiếu</h1>
                <p>Danh sách cấu hình ghế và phụ thu theo phòng chiếu</p>
            </div>
            <a class="btn-add" href="#modalGhe">+ Thêm ghế mới</a>
        </div>

        <div class="kpi-row">
            <div class="kpi-box"><div class="num"><?php echo $kpi['tong_so']; ?></div><div class="lbl">Tổng số ghế cấu hình</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['ghe_thuong']; ?></div><div class="lbl">Ghế thường (Standard)</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['ghe_vip']; ?></div><div class="lbl">Ghế VIP (+20k)</div></div>
            <div class="kpi-box"><div class="num"><?php echo $kpi['ghe_doi']; ?></div><div class="lbl">Ghế đôi Sweetbox (+100k)</div></div>
        </div>

        <form method="get" action="quan-ly-ghe.php">
            <div class="toolbar">
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" name="tukhoa" placeholder="Tìm theo số ghế (ví dụ: A1, B5, D1-D2)..." value="<?php echo htmlspecialchars($_GET['tukhoa'] ?? ''); ?>">
                </div>
                <select class="filter" name="maphong">
                    <option value="">Tất cả phòng chiếu</option>
<?php foreach ($dsPhong as $ph): ?>
                    <option value="<?php echo (int) $ph['MaPhong']; ?>" <?php if ((int) ($_GET['maphong'] ?? 0) === (int) $ph['MaPhong']) echo 'selected'; ?>><?php echo htmlspecialchars($ph['TenPhong'] . ' - ' . $ph['TenRap']); ?></option>
<?php endforeach; ?>
                </select>
                <select class="filter" name="maloaighe">
                    <option value="">Tất cả loại ghế</option>
<?php foreach ($dsLoaiGhe as $lg): ?>
                    <option value="<?php echo (int) $lg['MaLoaiGhe']; ?>" <?php if ((int) ($_GET['maloaighe'] ?? 0) === (int) $lg['MaLoaiGhe']) echo 'selected'; ?>><?php echo htmlspecialchars($lg['TenLoaiGhe'] . ' (+' . number_format($lg['PhuThu'], 0, ',', '.') . 'đ)'); ?></option>
<?php endforeach; ?>
                </select>
                <button type="submit" class="btn-primary">Lọc</button>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã ghế</th>
                        <th>Phòng chiếu</th>
                        <th>Vị trí / Số ghế</th>
                        <th>Loại ghế</th>
                        <th>Phụ thu</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($danhSach as $g): ?>
                    <tr>
                        <td><?php echo (int) $g['MaGhe']; ?></td>
                        <td><?php echo htmlspecialchars($g['TenPhong'] . ' - ' . $g['TenRap']); ?></td>
                        <td><?php echo htmlspecialchars($g['SoGhe']); ?></td>
                        <td><?php echo htmlspecialchars($g['TenLoaiGhe']); ?></td>
                        <td><?php echo number_format($g['PhuThu'], 0, ',', '.'); ?>đ</td>
                        <td class="row-actions">
                            <a class="icon-btn" href="quan-ly-ghe.php?edit=<?php echo (int) $g['MaGhe']; ?>#modalGhe">✎</a>
                            <form method="post" action="quan-ly-ghe.php" style="display:inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $g['MaGhe']; ?>">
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

<div class="modal-overlay" id="modalGhe">
    <div class="modal-box">
        <form method="post" action="quan-ly-ghe.php" id="formGhe">
            <input type="hidden" name="action" value="<?php echo $gheSua ? 'update' : 'create'; ?>">
            <input type="hidden" id="gheId" name="id" value="<?php echo $gheSua ? (int) $gheSua['MaGhe'] : ''; ?>">
            <div class="modal-header">
                <h3 id="modalTitleGhe"><?php echo $gheSua ? 'Sửa ghế phòng chiếu' : 'Thêm ghế phòng chiếu'; ?></h3>
                <a class="modal-close" href="#">✕</a>
            </div>
            <div class="form-group">
                <label>Phòng chiếu *</label>
                <select id="maPhongGhe" name="maphong" required>
                    <option value="">-- Chọn phòng chiếu --</option>
<?php foreach ($dsPhong as $ph): ?>
                    <option value="<?php echo (int) $ph['MaPhong']; ?>" <?php if ($gheSua && (int) $gheSua['MaPhong'] === (int) $ph['MaPhong']) echo 'selected'; ?>><?php echo htmlspecialchars($ph['TenPhong'] . ' - ' . $ph['TenRap']); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Số ghế / Vị trí tọa độ *</label>
                <input type="text" id="soGhe" name="soghe" required maxlength="10" placeholder="Ví dụ: C10, B5, D1-D2..." value="<?php echo htmlspecialchars($gheSua['SoGhe'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Phân loại ghế *</label>
                <select id="maLoaiGhe" name="maloaighe" required>
                    <option value="">-- Chọn loại ghế --</option>
<?php foreach ($dsLoaiGhe as $lg): ?>
                    <option value="<?php echo (int) $lg['MaLoaiGhe']; ?>" <?php if ($gheSua && (int) $gheSua['MaLoaiGhe'] === (int) $lg['MaLoaiGhe']) echo 'selected'; ?>><?php echo htmlspecialchars($lg['TenLoaiGhe'] . ' (+' . number_format($lg['PhuThu'], 0, ',', '.') . 'đ)'); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Phụ thu loại ghế (chỉ hiển thị, lấy từ bảng loại ghế)</label>
                <input type="text" id="phuThuHienThi" readonly value="<?php echo $gheSua ? number_format($phuThuTheoLoai[(int) $gheSua['MaLoaiGhe']] ?? 0, 0, ',', '.') . 'đ' : ''; ?>">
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
