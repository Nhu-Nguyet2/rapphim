<?php
// DN.php - Xử lý đăng nhập và phân quyền người dùng
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/connect.php';

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true) ?? $_POST;

$userOrEmail = trim($data['username'] ?? '');
$password    = trim($data['password'] ?? '');

if (empty($userOrEmail) || empty($password)) {
    echo json_encode([
        "status" => "error", 
        "message" => "Vui lòng nhập tên đăng nhập/email và mật khẩu!"
    ]);
    exit();
}

// Truy vấn tài khoản từ bảng nguoidung
$stmt = $conn->prepare("SELECT * FROM nguoidung WHERE TenDangNhap = ? OR Email = ? LIMIT 1");
$stmt->execute([$userOrEmail, $userOrEmail]);
$user = $stmt->fetch();

// So khớp mật khẩu đã băm bằng password_verify
if ($user && password_verify($password, $user['MatKhauHash'])) {
    $_SESSION['user_id']   = $user['MaNguoiDung'];
    $_SESSION['username']  = $user['TenDangNhap'];
    $_SESSION['fullname']  = $user['HoTen'];
    $_SESSION['role']      = $user['VaiTro'];

    // Phân quyền: Kiểm tra Quản trị viên
    $isAdmin = in_array(strtolower($user['VaiTro']), ['quantri', 'quantrivien', 'admin', '1']);

    echo json_encode([
        "status" => "success",
        "message" => "Đăng nhập thành công!",
        "data" => [
            "fullname" => $user['HoTen'],
            "role"     => $user['VaiTro'],
            "is_admin" => $isAdmin,
            "redirect" => "../pages/trang-chu.php"
        ]
    ]);
} else {
    echo json_encode([
        "status" => "error", 
        "message" => "Tên đăng nhập hoặc mật khẩu không chính xác!"
    ]);
}
?>