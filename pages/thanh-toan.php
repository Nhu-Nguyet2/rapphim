<?php
// =====================================================================
// thanh-toan.php - Chức năng 6: Thanh toán & chốt đơn (WEB ĐỘNG: PHP + MySQL)
// Thay cho thanh-toan.html: đọc suất chiếu/ghế từ CSDL quanlyrapphim,
// và khi bấm "Xác nhận thanh toán" thì tự lưu đơn hàng + vé ngay trong file này.
// Cách gọi: thanh-toan.php?suat=1&ghe=70,71   (ghe = danh sách MaGhe)
// =====================================================================
session_start();
require_once __DIR__ . '/../config/connect.php';
/** @var PDO $conn */

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tien($n): string { return number_format((float)$n, 0, ',', '.') . 'đ'; }

// ---------- 1. Nhận tham số ----------
$maSuat = (int)($_REQUEST['suat'] ?? 0);
$dsGhe  = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_REQUEST['ghe'] ?? ''))))));
// Người đăng nhập (phần đăng nhập lưu vào session); chưa có thì tạm dùng người dùng số 1 để test
if (!isset($_SESSION['user_id'])) {
    header("Location: log-reg.php");
    exit();
}
$maNguoiDung = (int)($_SESSION['user_id'] ?? 1);

$PHUONG_THUC = ['MoMo', 'ZaloPay', 'Thẻ ngân hàng'];

$loi = '';
$suat = null;
$dsGheChon = [];
$tienGoc = 0;
$nd = ['HoTen' => '', 'Email' => '', 'SoDienThoai' => ''];

try {
    // ---------- 2. Lấy thông tin suất chiếu + ghế ----------
    if ($maSuat > 0 && $dsGhe) {
        $st = $conn->prepare(
            "SELECT sc.*, p.TenPhim, p.HinhAnh, r.TenRap, pc.TenPhong,
                    (SELECT ROUND(AVG(dg.SoSao), 1) FROM danhgia dg WHERE dg.MaPhim = p.MaPhim) AS DiemTB
               FROM suatchieu sc
               JOIN phim p ON p.MaPhim = sc.MaPhim
               JOIN phongchieu pc ON pc.MaPhong = sc.MaPhong
               JOIN rapchieu r ON r.MaRap = pc.MaRap
              WHERE sc.MaSuatChieu = ?");
        $st->execute([$maSuat]);
        $suat = $st->fetch() ?: null;

        if ($suat) {
            $in = implode(',', array_fill(0, count($dsGhe), '?'));
            $st = $conn->prepare(
                "SELECT g.MaGhe, g.SoGhe, lg.PhuThu
                   FROM ghe g JOIN loaighe lg ON lg.MaLoaiGhe = g.MaLoaiGhe
                  WHERE g.MaPhong = ? AND g.MaGhe IN ($in) ORDER BY g.MaGhe");
            $st->execute(array_merge([$suat['MaPhong']], $dsGhe));
            $dsGheChon = $st->fetchAll();

            // Có ghế không thuộc phòng chiếu của suất này
            if (count($dsGheChon) !== count($dsGhe)) { $suat = null; }
        }
        if ($suat) {
            foreach ($dsGheChon as &$g) {
                $g['GiaVe'] = (float)$suat['GiaCoBan'] + (float)$g['PhuThu'];
                $tienGoc += $g['GiaVe'];
            }
            unset($g);

            // Ghế đã có người mua trong suất này chưa?
            $st = $conn->prepare("SELECT COUNT(*) FROM ve WHERE MaSuatChieu = ? AND MaGhe IN ($in)");
            $st->execute(array_merge([$maSuat], $dsGhe));
            if ($st->fetchColumn() > 0) {
                $loi = 'Một số ghế bạn chọn đã có người đặt. Vui lòng chọn ghế khác.';
                $suat = null;
            }
        }
    }

    // Thông tin người dùng để điền sẵn vào form
    $st = $conn->prepare("SELECT HoTen, Email, SoDienThoai FROM nguoidung WHERE MaNguoiDung = ?");
    $st->execute([$maNguoiDung]);
    $nd = $st->fetch() ?: $nd;

    // ---------- 3. Bấm "Xác nhận thanh toán" ----------
    if ($suat && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $nd['HoTen']       = trim($_POST['hoten'] ?? '');
        $nd['Email']       = trim($_POST['email'] ?? '');
        $nd['SoDienThoai'] = trim($_POST['sdt'] ?? '');
        $makm = trim($_POST['makm'] ?? '');
        $pttt = $_POST['pttt'] ?? '';

        if ($nd['HoTen'] === '' || !filter_var($nd['Email'], FILTER_VALIDATE_EMAIL)) {
            $loi = 'Vui lòng nhập họ tên và email hợp lệ.';
        } elseif (!in_array($pttt, $PHUONG_THUC, true)) {
            $loi = 'Vui lòng chọn phương thức thanh toán.';
        } else {
            $conn->beginTransaction();
            try {
                // Mã khuyến mãi (không bắt buộc)
                $maKM = null;
                $tienGiam = 0;
                if ($makm !== '') {
                    $st = $conn->prepare("SELECT * FROM khuyenmai WHERE MaCode = ? FOR UPDATE");
                    $st->execute([$makm]);
                    $km = $st->fetch();
                    $homNay = date('Y-m-d');
                    if (!$km) {
                        throw new RuntimeException('Mã khuyến mãi không tồn tại.');
                    } elseif ($homNay < $km['NgayBatDau'] || $homNay > $km['NgayKetThuc']) {
                        throw new RuntimeException('Mã khuyến mãi đã hết hạn hoặc chưa đến ngày áp dụng.');
                    } elseif ((int)$km['SoLuongCon'] <= 0) {
                        throw new RuntimeException('Mã khuyến mãi đã hết lượt sử dụng.');
                    } elseif ($km['MaCode'] === 'CUOITUAN' && (int)date('N', strtotime($suat['ThoiGianBatDau'])) < 6) {
                        throw new RuntimeException('Mã CUOITUAN chỉ áp dụng cho suất chiếu thứ 7 và Chủ Nhật.');
                    }
                    $maKM = (int)$km['MaKhuyenMai'];
                    $tienGiam = round($tienGoc * (int)$km['PhanTramGiam'] / 100);
                    $conn->prepare("UPDATE khuyenmai SET SoLuongCon = SoLuongCon - 1 WHERE MaKhuyenMai = ?")->execute([$maKM]);
                }
                $tongTien = $tienGoc - $tienGiam;

                // Chưa có cổng thanh toán thật nên coi như thanh toán thành công ngay
                $conn->prepare(
                    "INSERT INTO donhang (MaNguoiDung, MaKhuyenMai, TienGoc, TienGiam, TongTien,
                                          PhuongThucThanhToan, TrangThai, ThoiGianTao, ThoiGianHetHan)
                     VALUES (?, ?, ?, ?, ?, ?, 'Đã thanh toán', NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE))"
                )->execute([$maNguoiDung, $maKM, $tienGoc, $tienGiam, $tongTien, $pttt]);
                $maDonHang = (int)$conn->lastInsertId();

                $ins = $conn->prepare("INSERT INTO ve (MaDonHang, MaSuatChieu, MaGhe, GiaVe) VALUES (?, ?, ?, ?)");
                foreach ($dsGheChon as $g) {
                    $ins->execute([$maDonHang, $maSuat, $g['MaGhe'], $g['GiaVe']]);
                }
                $conn->commit();

                header('Location: trangcanhan-lichsuve.php?donhang=' . $maDonHang);
                exit;
            } catch (RuntimeException $e) {
                $conn->rollBack();
                $loi = $e->getMessage();
            } catch (PDOException $e) {
                $conn->rollBack();
                // 23000 = trùng (MaSuatChieu, MaGhe): ghế vừa bị người khác mua
                $loi = $e->getCode() === '23000'
                    ? 'Một số ghế bạn chọn vừa có người đặt. Vui lòng chọn ghế khác.'
                    : 'Lỗi lưu đơn hàng: ' . $e->getMessage();
            }
        }
    }
} catch (PDOException $e) {
    $loi = 'Lỗi truy vấn CSDL: ' . $e->getMessage();
}

if ($suat) {
    $ts     = strtotime($suat['ThoiGianBatDau']);
    $tenGhe = implode(', ', array_column($dsGheChon, 'SoGhe'));
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán - CINE+</title>
    <link rel="stylesheet" href="../css/thanh-toan.css">
</head>

<body>

    <!-- HEADER -->
    <header>

        <div class="logo">
            <a href="trang-chu.php"> TRANG CHỦ </a>
        </div>

        <div class="payment-title">
            Thanh toán
        </div>

         <div class="payment-title">
            <a href="trangcanhan-lichsuve.php">  Lịch sử </a>
        </div>

    </header>


    <!-- NỘI DUNG -->
    <main>

        <h1>Thanh toán đặt vé</h1>

        <?php if ($loi): ?>
            <p style="text-align:center;color:#b00020;margin-bottom:20px;"><?= h($loi) ?></p>
        <?php endif; ?>

        <?php if (!$suat): ?>
            <p style="text-align:center;">
                Không có thông tin đặt vé hợp lệ.
                <a href="trang-chu.php">Quay về trang chủ</a>
            </p>
        <?php else: ?>

        <form method="post" action="thanh-toan.php">
        <input type="hidden" name="suat" value="<?= $maSuat ?>">
        <input type="hidden" name="ghe" value="<?= h(implode(',', $dsGhe)) ?>">

        <div class="payment-container">

            <!-- THÔNG TIN VÉ -->
            <section class="ticket">

                <h2>Thông tin vé</h2>

                <div class="movie">

                    <div class="poster">
                        <img
                            src="<?= h($suat['HinhAnh']) ?>"
                            alt="Poster phim <?= h($suat['TenPhim']) ?>"
                        >
                    </div>

                    <div>
                        <h3><?= h($suat['TenPhim']) ?></h3>
                        <p>⭐ <?= $suat['DiemTB'] !== null ? h($suat['DiemTB']) . '/5' : 'Chưa có đánh giá' ?></p>
                    </div>

                </div>


                <div class="ticket-info">

                    <p>
                        📍 <strong>Rạp:</strong>
                        <?= h($suat['TenRap']) ?> - <?= h($suat['TenPhong']) ?>
                    </p>

                    <p>
                        📅 <strong>Ngày:</strong>
                        <?= date('d/m/Y', $ts) ?>
                    </p>

                    <p>
                        🕐 <strong>Suất:</strong>
                        <?= date('H:i', $ts) ?> (<?= h($suat['DinhDang']) ?>, <?= h($suat['NgonNgu']) ?>)
                    </p>

                    <p>
                        💺 <strong>Ghế:</strong>
                        <?= h($tenGhe) ?>
                    </p>

                </div>


                <div class="price">

                    <span>Vé × <?= count($dsGheChon) ?></span>

                    <strong><?= tien($tienGoc) ?></strong>

                </div>

            </section>



            <!-- THANH TOÁN -->
            <section class="payment">

                <h2>Thông tin thanh toán</h2>


                <label>Họ và tên</label>

                <input
                    type="text"
                    name="hoten"
                    placeholder="Nhập họ và tên"
                    value="<?= h($nd['HoTen']) ?>"
                    required
                >


                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Nhập email"
                    value="<?= h($nd['Email']) ?>"
                    required
                >


                <label>Số điện thoại</label>

                <input
                    type="text"
                    name="sdt"
                    placeholder="Nhập số điện thoại"
                    value="<?= h($nd['SoDienThoai']) ?>"
                >


                <label>Mã khuyến mãi (nếu có)</label>

                <input
                    type="text"
                    name="makm"
                    placeholder="Ví dụ: HSSV2026, CUOITUAN"
                    value="<?= h($_POST['makm'] ?? '') ?>"
                >


                <h3 class="method-title">
                    Phương thức thanh toán
                </h3>


                <div class="method">

                    <?php $ptChon = $_POST['pttt'] ?? 'MoMo'; foreach ($PHUONG_THUC as $pt): ?>
                    <label>
                        <input type="radio" name="pttt" value="<?= h($pt) ?>"<?= $pt === $ptChon ? ' checked' : '' ?>>
                        <?= h($pt) ?>
                    </label>
                    <?php endforeach; ?>

                </div>


                <div class="total">

                    <span>Tổng thanh toán</span>

                    <strong><?= tien($tienGoc) ?></strong>

                </div>
                <p style="font-size:13px;color:#666;margin-top:8px;">Mã khuyến mãi (nếu có) sẽ được trừ khi xác nhận thanh toán.</p>


                <button type="submit" class="pay-button">
                    Xác nhận thanh toán
                </button>

            </section>

        </div>

        </form>

        <?php endif; ?>

    </main>

</body>
</html>
