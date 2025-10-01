<?php
session_start();
include("includes/db.php");

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0); // tránh echo warning phá JSON

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Bạn chưa đăng nhập"]);
    exit;
}

$comment_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$user_id    = $_SESSION['user_id'];
$role       = $_SESSION['role'] ?? 'user';

if ($comment_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Thiếu ID bình luận"]);
    exit;
}

// Kiểm tra comment có tồn tại
$stmt = $conn->prepare("SELECT user_id FROM comments WHERE comment_id = ?");
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Bình luận không tồn tại"]);
    exit;
}

$comment = $res->fetch_assoc();

// Nếu là admin hoặc chính chủ thì xoá
if ($role === 'admin' || $comment['user_id'] == $user_id) {
    $del = $conn->prepare("DELETE FROM comments WHERE comment_id = ?");
    $del->bind_param("i", $comment_id);

    if ($del->execute()) {
        echo json_encode(["status" => "success", "message" => "Đã xoá bình luận"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Không thể xoá"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Bạn không có quyền xoá bình luận này"]);
}
exit;
