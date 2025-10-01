<?php
session_start();
include("includes/db.php");

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn cần đăng nhập']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$blog_id = isset($data['blog_id']) ? (int)$data['blog_id'] : 0;
$type = isset($data['type']) ? $data['type'] : '';

if ($blog_id <= 0 || !in_array($type, ['like','dislike'])) {
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

$user_id = $_SESSION['user_id'];

/* Xóa like/dislike cũ (nếu có) */
$conn->query("DELETE FROM blog_likes WHERE user_id=$user_id AND blog_id=$blog_id");

/* Thêm like/dislike mới */
$stmt = $conn->prepare("INSERT INTO blog_likes (user_id, blog_id, type) VALUES (?,?,?)");
$stmt->bind_param("iis", $user_id, $blog_id, $type);
$stmt->execute();

/* Đếm lại */
$likeCount = $conn->query("SELECT COUNT(*) FROM blog_likes WHERE blog_id=$blog_id AND type='like'")->fetch_row()[0];
$dislikeCount = $conn->query("SELECT COUNT(*) FROM blog_likes WHERE blog_id=$blog_id AND type='dislike'")->fetch_row()[0];

echo json_encode([
    'status' => 'success',
    'likeCount' => $likeCount,
    'dislikeCount' => $dislikeCount
]);
