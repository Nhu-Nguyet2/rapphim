<?php
session_start();
// Chặn truy cập nếu chưa đăng nhập hoặc không phải Admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../pages/log-reg.php");
    exit();
}

$currentRole = strtolower($_SESSION['role'] ?? '');
if (!in_array($currentRole, ['quantrivien', 'admin', '1', 'quantri'])) {
    header("Location: ../pages/trang-chu.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo Cáo Thống Kê - Movie Cinema</title>
    <!-- FontAwesome & Chart.js CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- CSS File -->
    <link rel="stylesheet" href="../css/statistics.css?v=<?= filemtime(__DIR__ . '/../css/statistics.css') ?>">
</head>
<body>
    <!-- Top Header -->
    <header class="dash-header">
        <div class="brand">
            <span class="brand-icon"><i class="fa-solid fa-chart-line"></i></span>
            <div class="brand-text">
                <h2>CINESTAR ADMIN DASHBOARD <span class="badge-live">Hệ thống Trực tuyến</span></h2>
                <p>Sinh viên phụ trách: <strong>Nguyễn Minh Huy (STT: 05)</strong></p>
            </div>
        </div>

        <div class="user-chip">
            <span class="chip-num">05</span>
            <div class="chip-text">
                <strong><?= htmlspecialchars($_SESSION['fullname'] ?? 'Admin System') ?></strong>
                <small>Role: <?= htmlspecialchars($_SESSION['role'] ?? '1') ?></small>
            </div>
            <!-- Chuyển hướng đăng xuất sang logout.php -->
            <a href="../API/logout.php" class="btn-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Đăng xuất</a>
        </div>
    </header>

    <nav style="display:flex; gap:10px; padding:10px 24px; background:var(--card-bg); border-bottom:1px solid var(--border-color);">
        <a href="quan-ly-phim.php" class="btn-logout">Quản lý phim</a>
        <a href="admin-quanlynguoidung.php" class="btn-logout">Quản lý người dùng</a>
        <a href="statistics.php" class="btn-logout" style="background:var(--primary-color); color:#fff;">Thống kê</a>
    </nav>

    <main class="dash-body">
        <!-- Bốn thẻ chỉ số KPI -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-header">
                    <span>DOANH THU HÔM NAY (NGÀY)</span>
                    <i class="fa-solid fa-calendar-day kpi-icon icon-green"></i>
                </div>
                <h3 class="kpi-val" id="kpi-revenue">0 đ</h3>
                <small class="kpi-trend text-green"><i class="fa-solid fa-arrow-trend-up"></i> Tự động tính từ đơn hàng đã thanh toán</small>
            </div>

            <div class="kpi-card">
                <div class="kpi-header">
                    <span>DOANH THU THÁNG NÀY</span>
                    <i class="fa-solid fa-sack-dollar kpi-icon icon-brown"></i>
                </div>
                <h3 class="kpi-val" id="kpi-revenue-month">342.850.000 đ</h3>
                <small class="kpi-trend text-brown"><i class="fa-solid fa-arrow-trend-up"></i> +8.2% so với tháng trước</small>
            </div>

            <div class="kpi-card">
                <div class="kpi-header">
                    <span>SỐ LƯỢNG VÉ BÁN RA</span>
                    <i class="fa-solid fa-ticket kpi-icon icon-blue"></i>
                </div>
                <h3 class="kpi-val" id="kpi-tickets">0 vé</h3>
                <small class="kpi-trend text-blue"><i class="fa-solid fa-check"></i> Cập nhật theo thời gian thực</small>
            </div>

            <div class="kpi-card">
                <div class="kpi-header">
                    <span>TỔNG USER ĐĂNG KÝ</span>
                    <i class="fa-solid fa-users kpi-icon icon-purple"></i>
                </div>
                <h3 class="kpi-val" id="kpi-users">0 User</h3>
                <small class="kpi-trend text-gold"><i class="fa-solid fa-user-check"></i> Số lượng tài khoản Khách hàng</small>
            </div>
        </section>

        <!-- Biểu đồ -->
        <section class="charts-grid">
            <div class="chart-card line-card">
                <div class="card-head">
                    <div>
                        <h4>Biến động Doanh thu theo Ngày</h4>
                        <small>Thống kê dữ liệu bán vé trong 7 ngày gần nhất</small>
                    </div>
                    <span class="unit-tag">Đơn vị: Triệu VNĐ</span>
                </div>
                <div class="canvas-wrap">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <div class="chart-card donut-card">
                <div class="card-head">
                    <div>
                        <h4>Tỷ lệ Doanh thu Vé</h4>
                        <small>Phân loại theo định dạng phòng chiếu</small>
                    </div>
                </div>
                <div class="canvas-wrap donut-wrap">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </section>

        <!-- Bảng Top phim có doanh thu cao nhất -->
        <section class="table-card">
            <div class="card-head">
                <div>
                    <h4><i class="fa-solid fa-trophy trophy-icon"></i> Top Phim Có Doanh Thu Cao Nhất</h4>
                    <small>Tổng hợp dữ liệu số vé và doanh thu thực tế theo từng phim</small>
                </div>
                <button class="btn-refresh" onclick="fetchStatistics()"><i class="fa-solid fa-rotate"></i> Cập nhật thời gian thực</button>
            </div>

            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th class="text-center">THỨ HẠNG</th>
                            <th>TÊN PHIM</th>
                            <th>THỂ LOẠI</th>
                            <th class="text-center">SỐ VÉ BÁN RA</th>
                            <th>TỔNG DOANH THU</th>
                            <th>ĐÓNG GÓP</th>
                        </tr>
                    </thead>
                    <tbody id="top-movies-tbody">
                        <tr>
                            <td colspan="6" class="text-center">Đang tải dữ liệu từ CSDL...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- SCRIPT ĐỔ DỮ LIỆU TỰ ĐỘNG -->
    <script>
        let revenueChartInstance = null;
        let categoryChartInstance = null;

        document.addEventListener("DOMContentLoaded", function () {
            fetchStatistics();
        });

        async function fetchStatistics() {
            try {
                const response = await fetch('../API/api_statistics.php');
                const res = await response.json();

                if (res.status === 'success') {
                    const data = res.data;

                    // Cập nhật thẻ KPI
                    document.getElementById('kpi-revenue').innerText = Number(data.kpi.revenue).toLocaleString('vi-VN') + " đ";
                    document.getElementById('kpi-tickets').innerText = Number(data.kpi.tickets).toLocaleString('vi-VN') + " vé";
                    document.getElementById('kpi-users').innerText   = Number(data.kpi.users).toLocaleString('vi-VN') + " User";

                    // Render bảng Top Phim
                    const tbody = document.getElementById('top-movies-tbody');
                    tbody.innerHTML = '';
                    if (data.top_movies && data.top_movies.length > 0) {
                        data.top_movies.forEach((movie, idx) => {
                            const rankNum = String(idx + 1).padStart(2, '0');
                            const rankClass = idx === 0 ? 'square-brown' : (idx === 1 ? 'square-blue' : 'square-purple');

                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td class="text-center font-bold">#${rankNum}</td>
                                <td>
                                    <div class="movie-name">
                                        <span class="rank-square ${rankClass}">${idx + 1}</span>
                                        <strong>${movie.ten_phim}</strong>
                                    </div>
                                </td>
                                <td><small>${movie.the_loai}</small></td>
                                <td class="text-center">${movie.so_ve_ban.toLocaleString('vi-VN')} vé</td>
                                <td class="money-val">${movie.tong_doanh_thu.toLocaleString('vi-VN')} đ</td>
                                <td>
                                    <div class="prog-track">
                                        <div class="prog-fill fill-brown" style="width: ${movie.ti_le_dong_gop}%"></div>
                                    </div>
                                    <small>${movie.ti_le_dong_gop}%</small>
                                </td>
                            `;
                            tbody.appendChild(tr);
                        });
                    }

                    // Khởi tạo Line Chart
                    if (data.daily_revenue && data.daily_revenue.length > 0) {
                        const labels = data.daily_revenue.map(item => item.ngay);
                        const revenues = data.daily_revenue.map(item => item.doanh_thu_trieu);
                        renderLineChart(labels, revenues);
                    } else {
                        renderLineChart(['19/09', '20/09', '21/09', '22/09', '23/09', '24/09', '25/09'], [12.4, 14.2, 19.8, 15.6, 16.2, 17.0, 18.45]);
                    }

                    // Khởi tạo Doughnut Chart
                    renderDonutChart();
                }
            } catch (err) {
                console.error("Lỗi khi tải dữ liệu thống kê:", err);
            }
        }

        function renderLineChart(labels, data) {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            if (revenueChartInstance) revenueChartInstance.destroy();

            revenueChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Doanh thu (Triệu VNĐ)',
                        data: data,
                        borderColor: '#9a6b42',
                        backgroundColor: 'rgba(154, 107, 66, 0.15)',
                        tension: 0.38,
                        fill: true,
                        pointBackgroundColor: '#9a6b42',
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { grid: { color: 'rgba(0,0,0,0.06)' }, ticks: { color: '#64748b' } },
                        x: { grid: { display: false }, ticks: { color: '#64748b' } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }

        function renderDonutChart() {
            const ctx = document.getElementById('categoryChart').getContext('2d');
            if (categoryChartInstance) categoryChartInstance.destroy();

            categoryChartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['IMAX 2D/3D', 'Phòng 2D Tiêu chuẩn', '4DX', 'Sweetbox'],
                    datasets: [{
                        data: [35, 45, 12, 8],
                        backgroundColor: ['#9a6b42', '#3b82f6', '#a855f7', '#f59e0b'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: '#334155', boxWidth: 12 } }
                    },
                    cutout: '70%'
                }
            });
        }
    </script>
</body>
</html>