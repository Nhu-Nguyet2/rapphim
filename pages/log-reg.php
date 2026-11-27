<?php
session_start();
// Nếu người dùng đã đăng nhập từ trước, tự động chuyển thẳng vào trang chủ
if (isset($_SESSION['user_id'])) {
    header("Location: trang-chu.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập & Đăng Ký - Movie Cinema</title>
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Kết nối CSS theo đúng cấu trúc thư mục ngang cấp (../css/) -->
    <link rel="stylesheet" href="../css/common.css">
    <link rel="stylesheet" href="../css/log-reg.css">
</head>
<body>
    <div class="auth-wrapper">
        <!-- Header thông tin rạp -->
        <div class="auth-header-info">
            <h1 class="brand-title"><i class="fa-solid fa-film"></i> MOVIE CINEMA</h1>
            <p class="brand-sub">Đăng nhập hoặc đăng ký tài khoản thành viên để đặt vé nhanh chóng</p>
        </div>

        <!-- Hộp chức năng Auth -->
        <div class="auth-card">
            <!-- Tabs chuyển đổi -->
            <div class="auth-tabs">
                <button type="button" class="tab-btn active" id="tab-login-btn" onclick="switchTab('login')">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> Đăng nhập
                </button>
                <button type="button" class="tab-btn" id="tab-register-btn" onclick="switchTab('register')">
                    <i class="fa-solid fa-user-plus"></i> Đăng ký tài khoản
                </button>
            </div>

            <div class="auth-card-body">
                <!-- FORM ĐĂNG NHẬP -->
                <form id="form-login" onsubmit="handleLogin(event)">
                    <div class="form-group">
                        <label for="login-user">Tên đăng nhập hoặc Email <span class="required">*</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-user input-icon"></i>
                            <input type="text" id="login-user" required placeholder="admin / khachhang">
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="label-row">
                            <label for="login-pass">Mật khẩu <span class="required">*</span></label>
                            <a href="#" class="link-forgot">Quên mật khẩu?</a>
                        </div>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="login-pass" required placeholder="••••••••">
                        </div>
                    </div>

                    <div class="checkbox-wrap">
                        <input type="checkbox" id="remember-me">
                        <label for="remember-me">Ghi nhớ đăng nhập trên thiết bị này</label>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fa-solid fa-arrow-right-to-bracket"></i> Đăng Nhập
                    </button>
                </form>

                <!-- FORM ĐĂNG KÝ -->
                <form id="form-register" class="hidden-view" onsubmit="handleRegister(event)">
                    <div class="form-group">
                        <label for="reg-username">Username (Tên đăng nhập) <span class="required">*</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-id-badge input-icon"></i>
                            <input type="text" id="reg-username" required placeholder="user">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg-email">Email <span class="required">*</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-envelope input-icon"></i>
                            <input type="email" id="reg-email" required placeholder="EMAIL">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg-phone">Số điện thoại <span class="required">*</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-phone input-icon"></i>
                            <input type="tel" id="reg-phone" pattern="[0-9]{10}" required placeholder="0912345678">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg-password">Mật khẩu <span class="required">*</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-key input-icon"></i>
                            <input type="password" id="reg-password" minlength="6" required placeholder="Tối thiểu 6 ký tự">
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fa-solid fa-paper-plane"></i> Đăng Ký
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            const loginBtn = document.getElementById('tab-login-btn');
            const regBtn = document.getElementById('tab-register-btn');
            const formLogin = document.getElementById('form-login');
            const formRegister = document.getElementById('form-register');

            if (tab === 'login') {
                loginBtn.classList.add('active');
                regBtn.classList.remove('active');
                formLogin.classList.remove('hidden-view');
                formRegister.classList.add('hidden-view');
            } else {
                regBtn.classList.add('active');
                loginBtn.classList.remove('active');
                formRegister.classList.remove('hidden-view');
                formLogin.classList.add('hidden-view');
            }
        }

        // Xử lý Đăng Nhập
        async function handleLogin(e) {
            e.preventDefault();
            const username = document.getElementById('login-user').value.trim();
            const password = document.getElementById('login-pass').value.trim();

            try {
                const response = await fetch('../API/DN.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password })
                });
                const result = await response.json();

                if (result.status === 'success') {
                    alert("Đăng nhập thành công với tài khoản: " + username + "!\nĐang chuyển sang Trang chủ...");
                    window.location.href = "trang-chu.php";
                } else {
                    alert("Đăng nhập thất bại: " + result.message);
                }
            } catch (err) {
                alert("Lỗi kết nối máy chủ đăng nhập!");
                console.error(err);
            }
        }

        // Xử lý Đăng Ký
        async function handleRegister(e) {
            e.preventDefault();
            const payload = {
                username: document.getElementById('reg-username').value.trim(),
                email:    document.getElementById('reg-email').value.trim(),
                phone:    document.getElementById('reg-phone').value.trim(),
                password: document.getElementById('reg-password').value.trim()
            };

            try {
                const response = await fetch('../API/DK.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();

                if (result.status === 'success') {
                    alert(result.message);
                    switchTab('login');
                    document.getElementById('login-user').value = payload.username;
                } else {
                    alert("Đăng ký không thành công: " + result.message);
                }
            } catch (err) {
                alert("Lỗi kết nối máy chủ đăng ký!");
                console.error(err);
            }
        }
    </script>
</body>
</html>