<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Chỉ chấp nhận phương thức POST"]);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['email']) || !isset($data['password'])) {
    echo json_encode(["status" => "error", "message" => "Vui lòng nhập email và mật khẩu"]);
    exit;
}

// Kiểm tra user có tồn tại và đang active không
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
$stmt->bind_param("s", $data['email']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // So sánh mật khẩu
    if (password_verify($data['password'], $user['password'])) {
        
        // ĐÂY LÀ 3 DÒNG QUAN TRỌNG NHẤT: Đóng dấu ghi nhớ lên Server
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];

        echo json_encode([
            "status" => "success",
            "message" => "Đăng nhập thành công",
            "user" => [
                "id" => $user['id'],
                "name" => $user['name'],
                "email" => $user['email'],
                "role" => $user['role'] // Trả về role để JS điều hướng
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Mật khẩu không chính xác!"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Tài khoản không tồn tại hoặc đã bị khóa!"]);
}
?>