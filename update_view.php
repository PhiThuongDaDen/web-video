<?php
session_start();
include("includes/db.php");

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$video_id = intval($data['video_id'] ?? 0);

if ($video_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid video ID']);
    exit;
}

// Kiểm tra session để tránh tăng view nhiều lần
$view_key = 'viewed_video_' . $video_id;
if (isset($_SESSION[$view_key]) && $_SESSION[$view_key] === true) {
    // Lấy view hiện tại từ DB chứ không trả session cũ
    $new_views = (int)$conn->query("SELECT views FROM videos WHERE video_id = $video_id")->fetch_assoc()['views'];
    echo json_encode(['status' => 'success', 'new_views' => $new_views]);
    exit;
}

// Tăng view trong database
$conn->query("UPDATE videos SET views = views + 1 WHERE video_id = $video_id");

// Lấy số view mới
$new_views = (int)$conn->query("SELECT views FROM videos WHERE video_id = $video_id")->fetch_assoc()['views'];

// Đánh dấu đã tăng view trong session
$_SESSION[$view_key] = true;

echo json_encode(['status' => 'success', 'new_views' => $new_views]);
