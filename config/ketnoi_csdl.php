<?php
// File dự phòng cho các module cũ dùng mysqli - dùng chung thông số từ config.php
require_once __DIR__ . '/config.php';

$conn = null;
try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @mysqli_connect(DBHOST, DBUSER, DBPASS, DBNAME);
    if ($conn) {
        mysqli_set_charset($conn, "utf8mb4");
    }
} catch (Throwable $e) {
    $conn = null;
}
