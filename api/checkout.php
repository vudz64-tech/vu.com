<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['cart']) || empty($data['name']) || empty($data['phone'])) {
    echo json_encode(["status" => "error", "message" => "Thiếu thông tin đơn hàng"]);
    exit;
}

// Bắt đầu Transaction để đảm bảo toàn vẹn dữ liệu
$conn->begin_transaction();

try {
    // 1. Tạo mã đơn hàng duy nhất (VD: ORD-1711234567)
    $order_id = "ORD-" . time();
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $total = $data['total'];
    $method = 'cash'; // Hiện tại web bạn đang fix cứng tiền mặt

    // 2. Lưu vào bảng orders
    $stmt1 = $conn->prepare("INSERT INTO orders (id, user_id, customer_name, customer_phone, total_amount, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt1->bind_param("sissis", $order_id, $user_id, $data['name'], $data['phone'], $total, $method);
    $stmt1->execute();

    // 3. Lưu từng món ăn vào bảng order_items
    $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_time, selected_option) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($data['cart'] as $item) {
        $stmt2->bind_param("siiis", $order_id, $item['id'], $item['quantity'], $item['price'], $item['selectedOption']);
        $stmt2->execute();
        
        // Cập nhật trừ tồn kho (Tùy chọn: Có thể viết thêm dòng UPDATE products SET stock = stock - ? WHERE id = ?)
    }

    // Xác nhận lưu toàn bộ
    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Đặt hàng thành công", "order_id" => $order_id]);

} catch (Exception $e) {
    // Lỗi xảy ra -> Hoàn tác mọi thứ
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => "Lỗi xử lý đơn hàng: " . $e->getMessage()]);
}
?>