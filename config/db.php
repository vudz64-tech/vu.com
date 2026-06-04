<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'jollibee_db1'; 

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Lỗi kết nối CSDL"]));
}
$conn->set_charset("utf8mb4");
?>