<?php
session_start();

// Chặn truy cập nếu chưa đăng nhập hoặc không phải Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../pages/log-reg.php");
    exit();
}
if (!in_array(strtolower($_SESSION['role'] ?? ''), ['quantrivien', 'admin', '1', 'quantri'])) {
    header("Location: ../pages/trang-chu.php");
    exit();
}

// Sử dụng phương thức kết nối PDO duy nhất của hệ thống
require_once __DIR__ . '/../config/connect.php';

$success_msg = '';
$error_msg = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $success_msg = "Đã xóa người dùng khỏi cơ sở dữ liệu thành công!";
}

// 1. Chức năng XÓA người dùng ĐỘNG qua tham số GET
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $del_id = (int)$_GET['id'];
    if ($del_id > 0) {
        if ($del_id === 1) {
            $error_msg = "Không thể xóa tài khoản Quản trị viên gốc (ID = 1)!";
        } else {
            try {
                $stmt_del = $pdo->prepare("DELETE FROM nguoidung WHERE MaNguoiDung = ?");
                $stmt_del->execute([$del_id]);
                header("Location: admin-quanlynguoidung.php?msg=deleted");
                exit;
            } catch (PDOException $e) {
                $error_msg = "Lỗi khi xóa người dùng (có thể do ràng buộc dữ liệu đơn hàng/vé): " . $e->getMessage();
            }
        }
    }
}

// 2. Chức năng THÊM người dùng mới ĐỘNG qua Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_add_user'])) {
    $hoTen = trim($_POST['hoten'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $soDienThoai = trim($_POST['sodienthoai'] ?? '');
    $matKhauRaw = trim($_POST['matkhau'] ?? '');
    $loaiThanhVien = trim($_POST['hangthanhvien'] ?? 'MEMBER');
    $vaiTro = trim($_POST['vaitro'] ?? 'NguoiDung');
    $tenDangNhap = trim($_POST['tendangnhap'] ?? '');
    
    // Nếu để trống tên đăng nhập, tự động lấy tiền tố email
    if (empty($tenDangNhap)) {
        $parts = explode('@', $email);
        $tenDangNhap = $parts[0];
    }

    if (empty($hoTen) || empty($email) || empty($matKhauRaw)) {
        $error_msg = "Vui lòng nhập đầy đủ các thông tin bắt buộc (Họ tên, Email, Mật khẩu)!";
    } else {
        // Kiểm tra trùng Email hoặc Tên đăng nhập trong bảng 'nguoidung'
        $stmt_check = $pdo->prepare("SELECT MaNguoiDung FROM nguoidung WHERE Email = ? OR TenDangNhap = ?");
        $stmt_check->execute([$email, $tenDangNhap]);
        
        if ($stmt_check->rowCount() > 0) {
            $error_msg = "Lỗi: Email hoặc Tên đăng nhập này đã tồn tại trong hệ thống CSDL!";
        } else {
            $matKhauHash = password_hash($matKhauRaw, PASSWORD_DEFAULT);
            $sql_insert = "INSERT INTO nguoidung (TenDangNhap, MatKhauHash, HoTen, Email, SoDienThoai, VaiTro, LoaiThanhVien)
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $pdo->prepare($sql_insert);
            if ($stmt_insert->execute([$tenDangNhap, $matKhauHash, $hoTen, $email, $soDienThoai, $vaiTro, $loaiThanhVien])) {
                $success_msg = "Thêm người dùng mới vào CSDL thành công!";
            } else {
                $error_msg = "Có lỗi xảy ra khi lưu vào CSDL!";
            }
        }
    }
}

// 3. Lấy thống kê số liệu người dùng ĐỘNG từ CSDL
$sql_total_users = "SELECT COUNT(*) FROM nguoidung";
$total_users = (int)$pdo->query($sql_total_users)->fetchColumn();

// Đếm người dùng theo vai trò/trạng thái trong CSDL
$active_users = (int)$pdo->query("SELECT COUNT(*) FROM nguoidung WHERE VaiTro != 'Khoa'")->fetchColumn();
$locked_users = (int)$pdo->query("SELECT COUNT(*) FROM nguoidung WHERE VaiTro = 'Khoa'")->fetchColumn();

// Tổng số lượt vé đặt trong CSDL
$sql_total_tickets = "SELECT COUNT(*) FROM ve";
$total_tickets = (int)$pdo->query($sql_total_tickets)->fetchColumn();

// 4. Lấy toàn bộ danh sách người dùng ĐỘNG từ bảng 'nguoidung'
$sql_all_users = "SELECT MaNguoiDung, TenDangNhap, HoTen, Email, SoDienThoai, VaiTro, LoaiThanhVien 
                  FROM nguoidung 
                  ORDER BY MaNguoiDung DESC";
$users_list = $pdo->query($sql_all_users)->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý người dùng - Admin JN Cinema</title>
    <!-- File CSS riêng cho trang quản trị người dùng -->
    <link rel="stylesheet" href="../css/admin-quanlynguoidung.css?v=2.0">
</head>
<body>

    <header>
        <div class="header-title">JN CINEMA - HỆ THỐNG QUẢN TRỊ</div>
        <nav class="header-nav">
            <a href="../pages/trang-chu.php" class="header-link">Trang chủ</a>
            <a href="../pages/danhmucphim.php" class="header-link">Phim chiếu</a>
            <a href="../pages/trangcanhan-lichsuve.php" class="header-link">Trang cá nhân</a>
            <a href="quan-ly-phim.php" class="header-link">Quản lý phim</a>
            <a href="admin-quanlynguoidung.php" class="header-link active-link">Quản lý người dùng</a>
            <a href="statistics.php" class="header-link">Thống kê</a>
            <a href="../API/logout.php" class="header-link">Đăng xuất</a>
        </nav>
    </header>

    <div class="container">
        
        <div class="page-header">
            <h1 class="page-title">Quản Lý Người Dùng & Khách Hàng</h1>
            <p class="page-subtitle">Dữ liệu được truy vấn và cập nhật trực tiếp thời gian thực từ cơ sở dữ liệu MySQL</p>
        </div>

        <!-- THÔNG BÁO PHẢN HỒI KẾT QUẢ XỬ LÝ -->
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error">
                ⚠️ <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <!-- THẺ THỐNG KÊ SỐ LIỆU ĐỘNG -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Tổng người dùng</div>
                <div class="stat-number"><?= number_format($total_users) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Đang hoạt động</div>
                <div class="stat-number"><?= number_format($active_users) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tài khoản khóa</div>
                <div class="stat-number"><?= number_format($locked_users) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tổng lượt đặt vé</div>
                <div class="stat-number"><?= number_format($total_tickets) ?></div>
            </div>
        </div>

        <!-- FORM THÊM NGƯỜI DÙNG MỚI -->
        <div class="form-section">
            <h2 class="form-title">➕ Thêm người dùng mới</h2>
            <form action="admin-quanlynguoidung.php" method="POST">
                <div class="form-grid">
                    
                    <div class="form-group">
                        <label for="hoten">Họ và tên <span class="required">*</span></label>
                        <input type="text" id="hoten" name="hoten" placeholder="Ví dụ: Nguyễn Văn A" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" placeholder="Ví dụ: nguyenvana@gmail.com" required>
                    </div>

                    <div class="form-group">
                        <label for="tendangnhap">Tên đăng nhập (Username)</label>
                        <input type="text" id="tendangnhap" name="tendangnhap" placeholder="Để trống sẽ tự động lấy từ email">
                    </div>

                    <div class="form-group">
                        <label for="matkhau">Mật khẩu khởi tạo <span class="required">*</span></label>
                        <input type="password" id="matkhau" name="matkhau" placeholder="Nhập mật khẩu an toàn" required>
                    </div>

                    <div class="form-group">
                        <label for="sodienthoai">Số điện thoại</label>
                        <input type="text" id="sodienthoai" name="sodienthoai" placeholder="Ví dụ: 0912345678">
                    </div>

                    <div class="form-group">
                        <label for="vaitro">Vai trò</label>
                        <select id="vaitro" name="vaitro">
                            <option value="NguoiDung">NguoiDung (Khách hàng)</option>
                            <option value="Admin">Admin (Quản trị viên)</option>
                            <option value="Khoa">Khoa (Bị khóa quyền)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="hangthanhvien">Hạng thành viên</label>
                        <select id="hangthanhvien" name="hangthanhvien">
                            <option value="MEMBER">MEMBER (Tiêu chuẩn)</option>
                            <option value="VIP">VIP (Cao cấp)</option>
                            <option value="VVIP">VVIP (Đặc biệt)</option>
                        </select>
                    </div>

                </div>
                
                <button type="submit" name="btn_add_user" class="btn-submit">Lưu Người Dùng Vào CSDL</button>
            </form>
        </div>

        <!-- BẢNG DANH SÁCH NGƯỜI DÙNG ĐỘNG TỪ BẢNG 'nguoidung' -->
        <div class="table-section">
            <h2 class="form-title">📋 Danh sách người dùng hiện có trong hệ thống (<?= count($users_list) ?>)</h2>
            <div class="table-responsive">
                <table class="user-table">
                    <thead>
                        <tr>
                            <th>Mã ND</th>
                            <th>Họ và tên</th>
                            <th>Tên đăng nhập</th>
                            <th>Email</th>
                            <th>Số điện thoại</th>
                            <th>Vai trò</th>
                            <th>Hạng</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users_list)): ?>
                            <?php foreach ($users_list as $u): ?>
                                <tr>
                                    <td><strong>#<?= htmlspecialchars($u['MaNguoiDung']) ?></strong></td>
                                    <td><?= htmlspecialchars($u['HoTen'] ?: 'Chưa cập nhật') ?></td>
                                    <td><code><?= htmlspecialchars($u['TenDangNhap']) ?></code></td>
                                    <td><?= htmlspecialchars($u['Email']) ?></td>
                                    <td><?= htmlspecialchars($u['SoDienThoai'] ?: 'Chưa có') ?></td>
                                    <td>
                                        <span class="badge-role badge-role-<?= strtolower($u['VaiTro']) ?>">
                                            <?= htmlspecialchars($u['VaiTro']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-tier badge-tier-<?= strtolower($u['LoaiThanhVien'] ?: 'member') ?>">
                                            <?= htmlspecialchars($u['LoaiThanhVien'] ?: 'MEMBER') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['MaNguoiDung'] == 1): ?>
                                            <span class="text-muted" title="Quản trị viên mặc định">Hệ thống</span>
                                        <?php else: ?>
                                            <a href="admin-quanlynguoidung.php?action=delete&id=<?= $u['MaNguoiDung'] ?>" 
                                               class="btn-delete"
                                               onclick="return confirm('Bạn có chắc chắn muốn xóa người dùng #<?= $u['MaNguoiDung'] ?> - <?= addslashes($u['HoTen']) ?> không? Hành động này không thể hoàn tác!');">
                                                Xóa
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 20px; color: #777;">
                                    Hiện chưa có người dùng nào trong cơ sở dữ liệu.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>