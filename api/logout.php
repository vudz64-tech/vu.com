<?php
session_start();
session_unset(); // Xóa mọi biến session
session_destroy(); // Phá hủy session
header('Content-Type: application/json');
echo json_encode(["status" => "success", "message" => "Đã đăng xuất an toàn"]);
?>