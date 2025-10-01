<?php
// upload_image.php
session_start();
include("includes/db.php");

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(["error" => "Bạn cần đăng nhập để upload ảnh."]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Kiểm tra file
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["error" => "Upload không hợp lệ"]);
    exit;
}

// Thư mục lưu ảnh
$uploadDir = __DIR__ . "/uploads/blog_images/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Tạo tên file duy nhất
$ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
$filename = uniqid("blog_", true) . "." . strtolower($ext);
$targetPath = $uploadDir . $filename;

if (move_uploaded_file($_FILES['file']['tmp_name'], $targetPath)) {
    $url = "/FUNQI/uploads/blog_images/" . $filename; // đường dẫn public

    // Lưu vào DB
    $stmt = $conn->prepare("INSERT INTO blog_images (user_id, filename) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $filename);
    $stmt->execute();

    echo json_encode(["location" => $url]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Không thể lưu file"]);
}
