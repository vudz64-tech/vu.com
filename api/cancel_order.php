<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$order_id = $data['id'] ?? null;

if (!$order_id) {
    exit(json_encode(["status" => "error", "message" => "Yêu cầu không hợp lệ: Thiếu mã đơn hàng!"]));
}

// Kiểm tra xem đơn hàng có tồn tại và đang pending không
$check = $conn->prepare("SELECT status FROM orders WHERE id = ?");
// ĐỔI "i" THÀNH "s" VÌ MÃ ĐƠN HÀNG LÀ CHUỖI (VD: ORD123)
$check->bind_param("s", $order_id); 
$check->execute();
$res = $check->get_result();

if ($res->num_rows === 0) {
    exit(json_encode(["status" => "error", "message" => "Không tìm thấy đơn hàng!"]));
}

$order = $res->fetch_assoc();
if ($order['status'] !== 'pending') {
    exit(json_encode(["status" => "error", "message" => "Chỉ có thể hủy đơn hàng đang chờ xử lý!"]));
}

// Cập nhật trạng thái thành cancelled
$update = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
// ĐỔI "i" THÀNH "s"
$update->bind_param("s", $order_id);

if ($update->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "Lỗi hệ thống: Không thể cập nhật cơ sở dữ liệu."]);
}
?>