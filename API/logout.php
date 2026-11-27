<?php
session_start();
// Hủy toàn bộ dữ liệu Session
$_SESSION = [];
session_unset();
session_destroy();

// Điều hướng về trang đăng nhập
header("Location: ../pages/log-reg.php");
exit();
?>