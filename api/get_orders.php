<?php
session_start();
// Chặn bảo mật: Chỉ có Staff và Admin mới được phép kéo danh sách đơn hàng
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Truy cập bị từ chối"]);
    exit;
}

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

// Lấy danh sách đơn hàng và thông tin khách
$sql = "SELECT o.*, u.email as customer_email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC";

$result = $conn->query($sql);
$orders = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Đổi tên biến cho khớp với Javascript của Frontend
        $row['order_status'] = $row['status'];
        $row['order_date'] = $row['created_at'];
        $row['total_amount'] = (int)$row['total_amount'];
        
        // Lấy chi tiết các món ăn trong đơn hàng này (từ bảng order_items)
        $order_id = $row['id'];
        $items_sql = "SELECT oi.quantity, p.name 
                      FROM order_items oi 
                      JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = '$order_id'";
        $items_res = $conn->query($items_sql);
        
        $items_text = [];
        if ($items_res && $items_res->num_rows > 0) {
            while($item = $items_res->fetch_assoc()) {
                $items_text[] = $item['name'] . " x" . $item['quantity'];
            }
        }
        // Gộp thành chuỗi (VD: "Gà Rán x2, Mỳ Ý x1")
        $row['order_items'] = implode(", ", $items_text);
        
        $orders[] = $row;
    }
}

echo json_encode([
    "status" => "success",
    "data" => $orders
], JSON_UNESCAPED_UNICODE);
?>