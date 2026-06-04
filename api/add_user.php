<?php
session_start();
// GÓC KHUẤT 1: Bảo vệ API tuyệt đối. Không phải Admin cấm vào!
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403); // Mã lỗi Forbidden (Cấm)
    echo json_encode(["status" => "error", "message" => "Truy cập trái phép. Báo động đã được ghi lại."]);
    exit;
}

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Chỉ chấp nhận POST"]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['name']) || empty($data['email']) || empty($data['password']) || empty($data['role'])) {
    echo json_encode(["status" => "error", "message" => "Vui lòng điền đủ thông tin"]);
    exit;
}

// Lọc quyền, chỉ cho phép tạo staff hoặc admin
$allowed_roles = ['staff', 'admin'];
if (!in_array($data['role'], $allowed_roles)) {
    echo json_encode(["status" => "error", "message" => "Chức vụ không hợp lệ"]);
    exit;
}

// Kiểm tra Email đã tồn tại chưa
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $data['email']);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email này đã được sử dụng!"]);
    exit;
}

// Thêm vào Database với mật khẩu mã hóa
$stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
$hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
$stmt->bind_param("ssss", $data['name'], $data['email'], $hashed_password, $data['role']);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Đã tạo tài khoản ".$data['role']." thành công!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Lỗi Database: " . $conn->error]);
}
?>