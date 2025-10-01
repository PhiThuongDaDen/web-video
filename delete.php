<?php
include 'includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Bạn chưa đăng nhập"]);
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($type === 'video') {
        $check = $conn->prepare("SELECT video_id FROM videos WHERE video_id=? AND uploaded_by=?");
        $check->bind_param("ii", $id, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $conn->query("DELETE FROM videos WHERE video_id=$id");
            echo json_encode(["status" => "success"]);
            exit;
        }
    }

    if ($type === 'comment') {
        $check = $conn->prepare("SELECT comment_id FROM comments WHERE comment_id=? AND user_id=?");
        $check->bind_param("ii", $id, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $conn->query("DELETE FROM comments WHERE comment_id=$id");
            echo json_encode(["status" => "success"]);
            exit;
        }
    }
}

http_response_code(400);
echo json_encode(["status" => "error", "message" => "Không hợp lệ"]);

