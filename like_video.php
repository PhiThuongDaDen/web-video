<?php
session_start();
include("includes/db.php");

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status"=>"error","message"=>"Bạn cần đăng nhập"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$video_id = intval($data['video_id']);
$type = $data['type']; // 'like' hoặc 'dislike'
$user_id = $_SESSION['user_id'];

if (!in_array($type, ['like','dislike'])) {
    echo json_encode(["status"=>"error","message"=>"Dữ liệu không hợp lệ"]);
    exit;
}

// Nếu đã like/dislike trước đó thì cập nhật
$stmt = $conn->prepare("SELECT id, type FROM video_likes WHERE user_id=? AND video_id=? LIMIT 1");
$stmt->bind_param("ii", $user_id, $video_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    if ($row['type'] === $type) {
        // Nếu nhấn lại cùng loại thì xóa (unlike/dislike)
        $conn->query("DELETE FROM video_likes WHERE id=".$row['id']);
    } else {
        // Nếu khác loại thì update
        $stmt = $conn->prepare("UPDATE video_likes SET type=? WHERE id=?");
        $stmt->bind_param("si", $type, $row['id']);
        $stmt->execute();
    }
} else {
    // Nếu chưa có thì insert mới
    $stmt = $conn->prepare("INSERT INTO video_likes(user_id, video_id, type) VALUES(?,?,?)");
    $stmt->bind_param("iis", $user_id, $video_id, $type);
    $stmt->execute();
}

// Trả về số lượng mới
$likeCount = $conn->query("SELECT COUNT(*) FROM video_likes WHERE video_id=$video_id AND type='like'")->fetch_row()[0];
$dislikeCount = $conn->query("SELECT COUNT(*) FROM video_likes WHERE video_id=$video_id AND type='dislike'")->fetch_row()[0];

echo json_encode(["status"=>"success","likeCount"=>$likeCount,"dislikeCount"=>$dislikeCount]);
