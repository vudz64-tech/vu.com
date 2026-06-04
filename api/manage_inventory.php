<?php
// ... code bảo mật session ...
require_once '../config/db.php';
$data = json_decode(file_get_contents('php://input'), true);

$id = $data['id'];
$quantity = (int)$data['quantity'];

// CỘNG DỒN: Dùng SQL để cộng thêm vào giá trị hiện tại
$stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
$stmt->bind_param("ii", $quantity, $id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Đã nhập thêm $quantity vào kho"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}
?>