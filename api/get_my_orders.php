<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

// Nếu chưa đăng nhập thì trả về mảng rỗng
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "success", "data" => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$orders = [];

// Truy vấn lấy danh sách đơn hàng của riêng User này, sắp xếp mới nhất lên đầu
$stmt = $conn->prepare("SELECT id, status, total_amount, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

echo json_encode(["status" => "success", "data" => $orders]);
?>