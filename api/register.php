<?php
session_start();
// Tạm thời bật 2 dòng này để soi lỗi nếu có. Khi nào web chạy ngon thì xóa đi nhé!
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Chỉ chấp nhận phương thức POST"]);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['email']) || !isset($data['password']) || !isset($data['name'])) {
    echo json_encode(["status" => "error", "message" => "Vui lòng điền đủ thông tin"]);
    exit;
}

// 1. Kiểm tra Email đã tồn tại
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $data['email']);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email này đã được đăng ký!"]);
    exit;
}

// 2. Thêm vào Database
$stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')");
$hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
$stmt->bind_param("ssss", $data['name'], $data['email'], $data['phone'], $hashed_password);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Đăng ký thành công!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Lỗi hệ thống: " . $conn->error]);
}
?>