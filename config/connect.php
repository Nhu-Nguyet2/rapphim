<?php
// connect.php - Phương thức kết nối CSDL PDO duy nhất, ổn định và tối ưu cho toàn hệ thống
require_once __DIR__ . '/config.php';

try {
    $dsn = "mysql:host=" . DBHOST . ";dbname=" . DBNAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DBUSER, DBPASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Alias $conn để tương thích với các file API/tìm kiếm dùng biến $conn
    $conn = $pdo;
} catch (PDOException $e) {
    $isJson = false;
    foreach (headers_list() as $h) {
        if (stripos($h, 'application/json') !== false) {
            $isJson = true;
            break;
        }
    }
    if ($isJson) {
        echo json_encode([
            "status" => "error",
            "message" => "Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage()
        ]);
    } else {
        die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
    }
    exit();
}
