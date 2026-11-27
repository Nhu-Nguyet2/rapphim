<?php
// DK.php - Tiếp nhận dữ liệu đăng ký và lưu vào CSDL quanlyrapphim
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/connect.php';

// 1. Đọc dữ liệu JSON thô gửi từ fetch() của log-reg.html
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true) ?? $_POST;

$username = trim($data['username'] ?? '');
$email    = trim($data['email'] ?? '');
$phone    = trim($data['phone'] ?? '');
$password = trim($data['password'] ?? '');

// 2. Kiểm tra tính hợp lệ cơ bản
if (empty($username) || empty($email) || empty($phone) || empty($password)) {
    echo json_encode([
        "status" => "error",
        "message" => "Vui lòng điền đầy đủ tất cả các trường thông tin!"
    ]);
    exit();
}

try {
    // 3. Kiểm tra xem TenDangNhap hoặc Email đã tồn tại trong CSDL chưa
    $stmtCheck = $conn->prepare("SELECT MaNguoiDung FROM nguoidung WHERE TenDangNhap = ? OR Email = ? LIMIT 1");
    $stmtCheck->execute([$username, $email]);

    if ($stmtCheck->fetch()) {
        echo json_encode([
            "status" => "error",
            "message" => "Tên đăng nhập hoặc Email này đã tồn tại trên hệ thống!"
        ]);
        exit();
    }

    // 4. Băm mật khẩu bằng Bcrypt trước khi lưu trữ
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // 5. Thêm bản ghi tài khoản mới vào bảng nguoidung
    $sql = "INSERT INTO nguoidung (TenDangNhap, MatKhauHash, HoTen, Email, SoDienThoai, VaiTro, LoaiThanhVien) 
            VALUES (?, ?, ?, ?, ?, 'NguoiDung', 'MEMBER')";
    $stmtInsert = $conn->prepare($sql);
    $stmtInsert->execute([$username, $hashedPassword, $username, $email, $phone]);

    echo json_encode([
        "status" => "success",
        "message" => "Đăng ký tài khoản thành công! Hãy đăng nhập để tiếp tục."
    ]);
} catch (PDOException $e) {
    error_log("Lỗi đăng ký CSDL (DK.php): " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => "Có lỗi xảy ra trong quá trình xử lý, vui lòng thử lại sau!"
    ]);
}
?>