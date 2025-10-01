<?php
session_start();
include("includes/db.php");

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0); // tránh lỗi echo ra HTML phá JSON

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Bạn chưa đăng nhập"]);
    exit;
}

// Lấy dữ liệu từ AJAX
$comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
$content    = isset($_POST['content']) ? trim($_POST['content']) : '';
$user_id    = $_SESSION['user_id'];
$role       = $_SESSION['role'] ?? 'user';

if ($comment_id <= 0 || $content === '') {
    echo json_encode(["status" => "error", "message" => "Dữ liệu không hợp lệ"]);
    exit;
}

// Kiểm tra comment có tồn tại không
$stmt = $conn->prepare("SELECT user_id FROM comments WHERE comment_id = ?");
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Bình luận không tồn tại"]);
    exit;
}

$comment = $res->fetch_assoc();

// Chỉ admin hoặc chính chủ được sửa
if ($role === 'admin' || $comment['user_id'] == $user_id) {
    $update = $conn->prepare("UPDATE comments SET content = ? WHERE comment_id = ?");
    $update->bind_param("si", $content, $comment_id);

    if ($update->execute()) {
        echo json_encode([
            "status" => "success",
            "content" => htmlspecialchars($content)
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Không thể sửa bình luận"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Bạn không có quyền sửa bình luận này"]);
}
exit;
?>
