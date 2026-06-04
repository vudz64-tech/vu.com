<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit(json_encode(["status" => "error", "message" => "Truy cập bị chặn"]));
}

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if ($action === 'add' || $action === 'edit') {
    $name = $data['name'];
    $category = $data['category'];
    $price = (int)$data['price'];
    $stock = (int)$data['stock'];
    $image = $data['image'] ?? '🍔'; // Link ảnh hoặc emoji
    $id = $data['id'] ?? null;

    if ($action === 'add') {
        // SQL dùng cột 'image'
        $stmt = $conn->prepare("INSERT INTO products (name, category, price, stock, image, is_active) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("ssiis", $name, $category, $price, $stock, $image);
    } else {
        // SQL dùng cột 'image' - Đây là chỗ lúc nãy bị lỗi Unknown column 'icon'
        $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, stock=?, image=? WHERE id=?");
        $stmt->bind_param("ssiisi", $name, $category, $price, $stock, $image, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Đã lưu thay đổi!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Lỗi DB: " . $conn->error]);
    }
    exit;
}

if ($action === 'delete') {
    $stmt = $conn->prepare("UPDATE products SET is_active=0 WHERE id=?");
    $stmt->bind_param("i", $data['id']);
    echo json_encode($stmt->execute() ? ["status" => "success"] : ["status" => "error"]);
    exit;
}
?>