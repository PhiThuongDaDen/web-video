<?php
session_start();
include("includes/db.php");

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Bạn cần đăng nhập."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(["status" => "error", "message" => "Phương thức không hợp lệ"]);
    exit;
}

if (!isset($_POST['video_id']) || !isset($_POST['content'])) {
    echo json_encode(["status" => "error", "message" => "Dữ liệu không hợp lệ"]);
    exit;
}

$video_id = intval($_POST['video_id']);
$content = trim($_POST['content']);
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user'; // nếu có lưu role trong session

if (empty($content)) {
    echo json_encode(["status" => "error", "message" => "Nội dung bình luận không được để trống"]);
    exit;
}

try {
    // Thêm bình luận mới
    $stmt = $conn->prepare("INSERT INTO comments (video_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $video_id, $user_id, $content);
    
    if (!$stmt->execute()) {
        throw new Exception("Lỗi khi thêm bình luận");
    }

    // Lấy thông tin bình luận vừa thêm
    $comment_id = $stmt->insert_id;
    $q = $conn->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.user_id WHERE c.comment_id = ?");
    $q->bind_param("i", $comment_id);
    $q->execute();
    $newComment = $q->get_result()->fetch_assoc();

    // Xác định quyền
    $can_edit   = ($newComment['user_id'] == $user_id);
    $can_delete = ($newComment['user_id'] == $user_id || $user_role === 'admin');

    echo json_encode([
        "status" => "success", 
        "comment" => [
            "comment_id" => $newComment['comment_id'],
            "username"   => $newComment['username'],
            "content"    => htmlspecialchars($newComment['content']),
            "created_at" => date('d/m/Y H:i', strtotime($newComment['created_at'])),
            "can_edit"   => $can_edit,
            "can_delete" => $can_delete
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
