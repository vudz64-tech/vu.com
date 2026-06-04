<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit(json_encode(["status" => "error", "message" => "Từ chối truy cập"]));
}

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? null;
$status = $data['status'] ?? null;

if (!$id || !$status) {
    exit(json_encode(["status" => "error", "message" => "Thiếu dữ liệu ID hoặc Trạng thái"]));
}

$conn->begin_transaction();

try {
    // 1. Nếu trạng thái là 'cancelled', cộng lại kho hàng
    if ($status === 'cancelled') {
        // ĐÃ SỬA: bind_param dùng "s" cho ID chuỗi
        $item_query = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
        $item_query->bind_param("s", $id); 
        $item_query->execute();
        $items = $item_query->get_result();

        while ($row = $items->fetch_assoc()) {
            $p_id = $row['product_id'];
            $qty = $row['quantity'];
            $conn->query("UPDATE products SET stock = stock + $qty WHERE id = $p_id");
        }
    }

    // 2. Cập nhật trạng thái đơn hàng
    // ĐÃ SỬA: bind_param dùng "ss" vì ID là chuỗi (ORD-...)
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("ss", $status, $id);
    
    if (!$stmt->execute()) {
        throw new Exception("Lỗi Database: " . $conn->error);
    }

    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Đã cập nhật đơn hàng thành công!"]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>