<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Bạn không có quyền truy cập!");
}
require_once '../config/db.php';

// 1. NHẬN BỘ LỌC THỜI GIAN
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$date_cond = "";
$title_time = "HÔM NAY";

if ($filter === 'today') {
    $date_cond = "AND DATE(o.created_at) = CURDATE()";
    $title_time = "HÔM NAY (" . date('d/m/Y') . ")";
} elseif ($filter === 'week') {
    $date_cond = "AND DATE(o.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $title_time = "7 NGÀY QUA";
} elseif ($filter === 'month') {
    $date_cond = "AND MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE())";
    $title_time = "THÁNG " . date('m/Y');
} elseif ($filter === 'all') {
    $date_cond = "";
    $title_time = "TẤT CẢ THỜI GIAN";
}

// 2. LẤY SỐ LIỆU TỔNG QUAN (CHỈ TÍNH ĐƠN HOÀN THÀNH VÀO DOANH THU)
$rev_total = $conn->query("SELECT SUM(o.total_amount) as v FROM orders o WHERE o.status='completed' $date_cond")->fetch_assoc()['v'] ?? 0;
$ord_total = $conn->query("SELECT COUNT(o.id) as v FROM orders o WHERE 1=1 $date_cond")->fetch_assoc()['v'] ?? 0;
$pending = $conn->query("SELECT COUNT(o.id) as v FROM orders o WHERE o.status='pending' $date_cond")->fetch_assoc()['v'] ?? 0;
$low_stock = $conn->query("SELECT COUNT(id) as v FROM products WHERE stock < 5 AND is_active = 1")->fetch_assoc()['v'] ?? 0;

// 3. LẤY CHI TIẾT ĐƠN HÀNG
$sql_orders = "SELECT o.id, o.status, u.name as customer_name, u.phone as customer_phone, o.total_amount, o.created_at 
               FROM orders o 
               LEFT JOIN users u ON o.user_id = u.id 
               WHERE 1=1 $date_cond
               ORDER BY o.created_at DESC";
$result_orders = $conn->query($sql_orders);

// XUẤT EXCEL
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Bao_Cao_Jollibee_" . $filter . "_" . date('d_m_Y') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta http-equiv="Content-type" content="text/html;charset=utf-8" />';
echo '<style>
        table { border-collapse: collapse; font-family: Arial, sans-serif; }
        th { background-color: #E31C23; color: #FFFFFF; font-weight: bold; font-size: 14px; padding: 10px; border: 1px solid #000000; text-align: center; }
        td { font-size: 13px; padding: 8px; border: 1px solid #dddddd; vertical-align: middle; }
        .title { font-size: 24px; font-weight: bold; color: #E31C23; text-align: center; border: none; padding-bottom: 10px; }
        .section-title { font-size: 16px; font-weight: bold; background-color: #f1f5f9; color: #1e293b; padding: 10px; text-align: left; border: 1px solid #000000; }
        .text-center { text-align: center; }
        .text-string { mso-number-format:"\@"; text-align: center; } 
        .money { mso-number-format:"\#\,\#\#0\ \₫"; text-align: right; font-weight: bold; color: #E31C23; }
        .box-header { background-color: #f8fafc; font-weight: bold; text-transform: uppercase; border: 1px solid #000000; text-align: center; color: #475569;}
        .box-value { font-size: 18px; font-weight: bold; text-align: center; border: 1px solid #000000;}
        .box-money { font-size: 18px; font-weight: bold; text-align: center; border: 1px solid #000000; color: #E31C23;}
        .summary-row td { background-color: #fff1f2; font-weight: bold; border-top: 2px solid #E31C23; }
      </style></head><body>';

echo '<table>';
echo '<tr><td colspan="6" class="title">BÁO CÁO KẾT QUẢ KINH DOANH JOLLIBEE</td></tr>';
echo '<tr><td colspan="6" class="text-center" style="font-size: 16px; font-weight: bold; color: #E31C23; border: none;">KỲ BÁO CÁO: ' . $title_time . '</td></tr>';
echo '<tr><td colspan="6" class="text-center" style="border: none;">Thời gian xuất: ' . date('d/m/Y H:i:s') . '</td></tr>';
echo '<tr><td colspan="6" style="border: none;"></td></tr>';

// PHẦN 1: CHỈ SỐ TỔNG QUAN
echo '<tr><td colspan="6" class="section-title">1. TỔNG QUAN TRONG KỲ</td></tr>';
echo '<tr>
        <td colspan="2" class="box-header">Doanh Thu (Đã chốt)</td>
        <td class="box-header">Tổng Đơn Hàng</td>
        <td class="box-header">Đơn Chờ Xử Lý</td>
        <td colspan="2" class="box-header">Sản Phẩm Sắp Hết</td>
      </tr>';
echo '<tr>
        <td colspan="2" class="box-money">' . $rev_total . '</td>
        <td class="box-value" style="color: #10b981;">' . $ord_total . '</td>
        <td class="box-value" style="color: #f59e0b;">' . $pending . '</td>
        <td colspan="2" class="box-value" style="color: #E31C23;">' . $low_stock . '</td>
      </tr>';
echo '<tr><td colspan="6" style="border: none;"></td></tr>';

// PHẦN 2: CHI TIẾT ĐƠN HÀNG
echo '<tr><td colspan="6" class="section-title">2. CHI TIẾT ĐƠN HÀNG TRONG KỲ</td></tr>';
echo '<tr>
        <th style="width: 100px;">Mã Đơn</th>
        <th style="width: 200px;">Khách Hàng</th>
        <th style="width: 120px;">Số Điện Thoại</th>
        <th style="width: 150px;">Tổng Tiền</th>
        <th style="width: 120px;">Trạng Thái</th>
        <th style="width: 150px;">Thời Gian Đặt</th>
      </tr>';

if ($result_orders && $result_orders->num_rows > 0) {
    while ($row = $result_orders->fetch_assoc()) {
        $order_id = is_numeric($row['id']) ? "ORD" . str_pad($row['id'], 5, '0', STR_PAD_LEFT) : $row['id'];

        $status_text = 'Đã hủy'; $status_color = '#E31C23';
        if ($row['status'] === 'completed') { $status_text = 'Hoàn thành'; $status_color = '#10b981'; } 
        elseif ($row['status'] === 'pending') { $status_text = 'Chờ xử lý'; $status_color = '#f59e0b'; }

        echo '<tr>';
        echo '<td class="text-center"><b>' . htmlspecialchars($order_id) . '</b></td>';
        echo '<td>' . htmlspecialchars($row['customer_name'] ? $row['customer_name'] : 'Khách tại quầy') . '</td>';
        echo '<td class="text-string">' . htmlspecialchars($row['customer_phone'] ? $row['customer_phone'] : 'N/A') . '</td>';
        echo '<td class="money">' . $row['total_amount'] . '</td>';
        echo '<td class="text-center" style="color: '.$status_color.'; font-weight: bold;">' . $status_text . '</td>';
        echo '<td class="text-center">' . date('d/m/Y H:i', strtotime($row['created_at'])) . '</td>';
        echo '</tr>';
    }
    
    // ĐÂY CHÍNH LÀ DÒNG TỔNG CỘNG ĐƯỢC THÊM VÀO CUỐI BẢNG
    echo '<tr class="summary-row">';
    echo '<td colspan="3" style="text-align: right; font-size: 15px; text-transform: uppercase;">Tổng Doanh Thu (Chỉ tính đơn Hoàn thành):</td>';
    echo '<td class="money" style="font-size: 18px;">' . $rev_total . '</td>';
    echo '<td colspan="2"></td>';
    echo '</tr>';

} else {
    echo '<tr><td colspan="6" class="text-center">Không có đơn hàng nào trong khoảng thời gian này.</td></tr>';
}

echo '</table></body></html>';
?>