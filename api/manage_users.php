<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit(json_encode(["status" => "error", "message" => "Từ chối truy cập"]));
}

require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? null;
$action = $data['action'] ?? '';

if ($action === 'update') {
    $name = $data['name'];
    $role = $data['role'];
    $status = $data['status']; // Nhận trạng thái Khóa/Mở
    $password = $data['password'];

    // GÓC KHUẤT: Ngăn Admin tự hạ cấp hoặc tự khóa chính mình
    if ($id == $_SESSION['user_id']) {
        if ($role !== 'admin') {
            exit(json_encode(["status" => "error", "message" => "Bảo mật: Bạn không thể tự hạ cấp chính mình!"]));
        }
        if ($status === 'locked') {
            exit(json_encode(["status" => "error", "message" => "Bảo mật: Bạn không thể tự khóa tài khoản của mình!"]));
        }
    }

    if (!empty($password)) {
        // Nếu có nhập mật khẩu mới
        $hashed_pass = md5($password); // Dùng md5 theo hệ thống hiện tại của bạn
        $stmt = $conn->prepare("UPDATE users SET name = ?, role = ?, status = ?, password = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $name, $role, $status, $hashed_pass, $id);
    } else {
        // Nếu để trống mật khẩu -> Giữ nguyên
        $stmt = $conn->prepare("UPDATE users SET name = ?, role = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $role, $status, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Cập nhật tài khoản thành công!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Lỗi DB: " . $conn->error]);
    }
}
?>