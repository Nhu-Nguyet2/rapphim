<?php
// api_statistics.php - Tổng hợp số liệu thống kê doanh thu và Top phim
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/connect.php';

try {
    // 1. Thống kê KPI tổng quan
    // Tổng doanh thu từ các đơn hàng thành công
    $stmtRev = $conn->query("SELECT COALESCE(SUM(TongTien), 0) AS total_revenue 
                             FROM donhang 
                             WHERE TrangThai = 'Đã thanh toán'");
    $totalRevenue = (float)$stmtRev->fetch()['total_revenue'];

    // Tổng số lượng vé đã xuất bán
    $stmtTickets = $conn->query("SELECT COUNT(v.MaVe) AS total_tickets 
                                 FROM ve v 
                                 JOIN donhang dh ON v.MaDonHang = dh.MaDonHang 
                                 WHERE dh.TrangThai = 'Đã thanh toán'");
    $totalTickets = (int)$stmtTickets->fetch()['total_tickets'];

    // Tổng số lượng khách hàng
    $stmtUsers = $conn->query("SELECT COUNT(MaNguoiDung) AS total_users 
                               FROM nguoidung 
                               WHERE VaiTro NOT IN ('QuanTriVien', 'Admin', '1')");
    $totalUsers = (int)$stmtUsers->fetch()['total_users'];

    // 2. Biến động doanh thu theo 7 ngày gần nhất
    $sqlDaily = "SELECT DATE_FORMAT(ThoiGianTao, '%d/%m') as ngay, 
                        ROUND(COALESCE(SUM(TongTien), 0) / 1000000, 2) as doanh_thu_trieu
                 FROM donhang 
                 WHERE TrangThai = 'Đã thanh toán' 
                 GROUP BY DATE(ThoiGianTao) 
                 ORDER BY DATE(ThoiGianTao) ASC 
                 LIMIT 7";
    $dailyRevenue = $conn->query($sqlDaily)->fetchAll(PDO::FETCH_ASSOC);

    // 3. Cơ cấu tỷ lệ doanh thu theo phòng chiếu & loại ghế
    $sqlFormat = "SELECT 
                    CASE 
                        WHEN lg.TenLoaiGhe LIKE '%Sweetbox%' THEN 'Sweetbox'
                        ELSE sc.DinhDang 
                    END AS loai_hinh,
                    COALESCE(SUM(v.GiaVe), 0) AS doanh_thu
                  FROM ve v
                  JOIN donhang dh ON v.MaDonHang = dh.MaDonHang
                  JOIN suatchieu sc ON v.MaSuatChieu = sc.MaSuatChieu
                  JOIN ghe g ON v.MaGhe = g.MaGhe
                  JOIN loaighe lg ON g.MaLoaiGhe = lg.MaLoaiGhe
                  WHERE dh.TrangThai = 'Đã thanh toán'
                  GROUP BY loai_hinh";
    $formatRevenue = $conn->query($sqlFormat)->fetchAll(PDO::FETCH_ASSOC);

    // 4. Bảng xếp hạng Top 5 phim có doanh thu cao nhất
    $sqlTop = "SELECT p.MaPhim AS ma_phim,
                      p.TenPhim AS ten_phim,
                      COALESCE(GROUP_CONCAT(DISTINCT tl.TenTheLoai SEPARATOR ' / '), 'Chưa phân loại') AS the_loai,
                      COUNT(v.MaVe) AS so_ve_ban,
                      COALESCE(SUM(v.GiaVe), 0) AS tong_doanh_thu
               FROM phim p
               LEFT JOIN phim_theloai ptl ON p.MaPhim = ptl.MaPhim
               LEFT JOIN theloai tl ON ptl.MaTheLoai = tl.MaTheLoai
               LEFT JOIN suatchieu sc ON p.MaPhim = sc.MaPhim
               LEFT JOIN ve v ON sc.MaSuatChieu = v.MaSuatChieu
               LEFT JOIN donhang dh ON v.MaDonHang = dh.MaDonHang AND dh.TrangThai = 'Đã thanh toán'
               GROUP BY p.MaPhim, p.TenPhim
               ORDER BY tong_doanh_thu DESC 
               LIMIT 5";
    $topMovies = $conn->query($sqlTop)->fetchAll(PDO::FETCH_ASSOC);

    // Tổng doanh thu theo vé (cùng nguồn với tong_doanh_thu từng phim) làm mẫu số
    // cho % đóng góp — để các % cộng lại = 100%. Không dùng $totalRevenue
    // (SUM TongTien từ donhang) vì 2 nguồn có thể lệch nhau.
    $sqlTotalVe = "SELECT COALESCE(SUM(v.GiaVe), 0) AS total_ve
                   FROM phim p
                   LEFT JOIN suatchieu sc ON p.MaPhim = sc.MaPhim
                   LEFT JOIN ve v ON sc.MaSuatChieu = v.MaSuatChieu
                   LEFT JOIN donhang dh ON v.MaDonHang = dh.MaDonHang AND dh.TrangThai = 'Đã thanh toán'";
    $totalVe = (float)$conn->query($sqlTotalVe)->fetch()['total_ve'];

    // Tính tỷ lệ % đóng góp của từng phim vào tổng doanh thu
    foreach ($topMovies as &$m) {
        $m['tong_doanh_thu'] = (float)$m['tong_doanh_thu'];
        $m['so_ve_ban'] = (int)$m['so_ve_ban'];
        $m['ti_le_dong_gop'] = $totalVe > 0 ? round(($m['tong_doanh_thu'] / $totalVe) * 100, 1) : 0;
    }

    echo json_encode([
        "status" => "success",
        "data" => [
            "kpi" => [
                "revenue" => $totalRevenue,
                "tickets" => $totalTickets,
                "users"   => $totalUsers
            ],
            "daily_revenue"  => $dailyRevenue,
            "format_revenue" => $formatRevenue,
            "top_movies"     => $topMovies
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error", 
        "message" => $e->getMessage()
    ]);
}
?>