<?php
session_start();
include("includes/db.php");
include("includes/header.php");

// Bật báo lỗi (tạm thời để debug, khi chạy production bạn có thể tắt)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Kiểm tra id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Video không tồn tại.</div></div>";
    include("includes/footer.php");
    exit;
}
$video_id = (int) $_GET['id'];

/* ===== Lấy thông tin video (lấy full_name từ users) ===== */
$sql = "SELECT v.*, u.full_name
        FROM videos v
        JOIN users u ON v.uploaded_by = u.user_id
        WHERE v.video_id = ?
        LIMIT 1";

$cat_stmt = $conn->prepare("
    SELECT c.category_id, c.name_catagory 
    FROM categories c
    JOIN video_categories vc ON c.category_id = vc.category_id
    WHERE vc.video_id = ?
");
$cat_stmt->bind_param("i", $video_id);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result();

$categories = [];
while ($row = $cat_result->fetch_assoc()) {
    $categories[] = [
        'id' => $row['category_id'],
        'name' => $row['name_catagory']
    ];
}
$cat_stmt->close();



$stmt = $conn->prepare($sql);
if (!$stmt) {
    // Nếu prepare lỗi, in ra lỗi DB để debug
    die("Prepare failed (video): " . $conn->error);
}
$stmt->bind_param("i", $video_id);
$stmt->execute();
$result = $stmt->get_result();
$video = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$video) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Video không tồn tại.</div></div>";
    include("includes/footer.php");
    exit;
}

/* ===== Lấy video gợi ý (sửa username -> full_name) ===== */
$recommended_sql = "
    SELECT v.video_id, v.title, v.thumbnail, v.duration, v.views, v.uploaded_at, u.full_name
    FROM videos v
    LEFT JOIN users u ON v.uploaded_by = u.user_id
    WHERE v.video_id != ?
    ORDER BY RAND()
    LIMIT 6
";

$stmt_rec = $conn->prepare($recommended_sql);
if (!$stmt_rec) {
    die("Prepare failed (recommended): " . $conn->error);
}
$stmt_rec->bind_param("i", $video_id);
$stmt_rec->execute();
$result_recommended = $stmt_rec->get_result();
$stmt_rec->close();

/* Lưu view ban đầu vào session (giữ nguyên) */
if (!isset($_SESSION['viewed_videos'])) {
    $_SESSION['viewed_videos'] = [];
}
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($video['title']) ?> - FunQi</title>
</head>
<body>
<div class="container video-container">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <!-- Video Player -->
            <div class="video-player-container">
              <video controls autoplay class="w-100" poster="/FUNQI/uploads/thumbnails/<?= htmlspecialchars($video['thumbnail']) ?>">
                <source src="/FUNQI/uploads/videos/<?= htmlspecialchars($video['filename']) ?>" type="video/mp4">
                Trình duyệt của bạn không hỗ trợ video HTML5.
              </video>
            </div>
            
            <!-- Video Info -->
            <div class="video-info">
                <h1 class="video-title"><?= htmlspecialchars($video['title']) ?></h1>
                
                <div class="video-meta">
                    <div>
                        <span class="text-muted2">
                            Người đăng: <?= htmlspecialchars($video['full_name']) ?>
                        </span>
                    </div>
                    <div class="video-stats">
                        <span class="video-stat">
                            <?= date('d/m/Y H:i', strtotime($video['uploaded_at'])) ?>
                        </span>
                        <span class="video-stat views-count">
                            <?= number_format($video['views']) ?> lượt xem
                        </span>
                    </div>
                </div>

                <div class="video-actions" style="margin-top:10px;">
    <button class="btn btn-like" id="likeBtn">👍 
        <span id="likeCount">
            <?= $conn->query("SELECT COUNT(*) FROM video_likes WHERE video_id=$video_id AND type='like'")->fetch_row()[0] ?>
        </span>
    </button>
    <button class="btn btn-like" id="dislikeBtn">👎 
        <span id="dislikeCount">
            <?= $conn->query("SELECT COUNT(*) FROM video_likes WHERE video_id=$video_id AND type='dislike'")->fetch_row()[0] ?>
        </span>
    </button>
</div>
                
                <?php if (!empty($video['description'])): ?>
                    <div class="video-description">
                        <?= nl2br(htmlspecialchars($video['description'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($categories)): ?>
    <div class="video-category">
        <strong>Thể loại:</strong>
        <?php foreach ($categories as $cat): ?>
            <a class="category-link" href="index.php?category_id=<?= urlencode($cat['id']) ?>" 
               style="margin-right:8px; text-decoration:none; color:#0073e6;">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

            </div>
            
            <!-- Comments Section -->
            <div class="comments-section">
                <h3 class="comments-title">
                    Bình luận
                    <span class="badge bg-secondary"><?= $conn->query("SELECT COUNT(*) FROM comments WHERE video_id = $video_id")->fetch_row()[0] ?></span>
                </h3>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <form id="commentForm" class="comment-form">
                        <div class="form-floating mb-3">
                            <textarea name="content" class="form-control" placeholder="Viết bình luận..." id="commentTextarea" style="height: 100px" required></textarea>
                            <label for="commentTextarea">Bình luận của bạn</label>
                        </div>
                        <button type="submit" class="btn btn-danger">Gửi bình luận</button>
                        <input type="hidden" name="video_id" value="<?= $video_id ?>">
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <a href="/FUNQI/login.php" class="alert-link">Đăng nhập</a> để bình luận.
                    </div>
                <?php endif; ?>
                
                <div class="comment-list" id="commentList">
                    <?php
                    $stmt = $conn->prepare("SELECT c.*, u.full_name FROM comments c 
                        JOIN users u ON c.user_id=u.user_id 
                        WHERE c.video_id=? 
                        ORDER BY c.created_at DESC");

                    $stmt->bind_param("i", $video_id);
                    $stmt->execute();
                    $comments = $stmt->get_result();
                    
                    if ($comments->num_rows > 0) {
                    while($c = $comments->fetch_assoc()) {
                        echo '<div class="comment-item" id="comment-'.$c['comment_id'].'">';
                        echo '<div class="comment-header">';
                        echo '<span class="comment-author">'.htmlspecialchars($c['full_name']).'</span>';
                        echo '<span class="comment-time">'.date('d/m/Y H:i', strtotime($c['created_at'])).'</span>';

// Nhóm nút hành động
if (isset($_SESSION['user_id']) && 
    ((isset($_SESSION['role']) && $_SESSION['role'] === 'admin') || $_SESSION['user_id'] == $c['user_id'])) {
    echo '<div class="btn-group btn-group-sm ms-2" role="group">';
    echo '<button class="btn btn-danger delete-comment" data-id="'.$c['comment_id'].'">Xóa</button>';
    // chỉ chủ comment mới có nút sửa
    if ($_SESSION['user_id'] == $c['user_id']) {
        echo '<button class="btn btn-warning edit-comment" data-id="'.$c['comment_id'].'">Sửa</button>';
    }
    echo '</div>';
}


                        echo '</div>'; // đóng comment-header
                        echo '<div class="comment-content" data-original="'.htmlspecialchars($c['content']).'"><span>'.nl2br(htmlspecialchars($c['content'])).'</span></div>';

                        echo '</div>';
}


                    } else {
                        echo '<p class="text-muted2">Chưa có bình luận nào.</p>';
                    }
                    ?>
                </div>
            </div>
            
            <!-- de  xuat video -->
            <?php if ($result_recommended && $result_recommended->num_rows > 0): ?>
            <div class="recommended-section">
                <h3 class="recommended-title">
                    Video đề xuất
                    
                </h3>
                
                <div class="recommended-grid">
                    <?php while($rec_video = $result_recommended->fetch_assoc()): ?>
                    <div class="recommended-card">
                        <a href="watch.php?id=<?= $rec_video['video_id'] ?>" class="text-decoration-none text-dark">
                            <div class="recommended-thumbnail">
                                <img src="/FUNQI/uploads/thumbnails/<?= htmlspecialchars($rec_video['thumbnail']) ?>" 
                                     alt="<?= htmlspecialchars($rec_video['title']) ?>"
                                     onerror="this.src='assets/placeholder-thumbnail.jpg'">
                                <span class="recommended-duration"><?= htmlspecialchars($rec_video['duration']) ?></span>
                            </div>
                            <div class="recommended-info">
                                <h5 class="recommended-card-title"><?= htmlspecialchars($rec_video['title']) ?></h5>
                                <div class="recommended-meta">
                                    <span class="recommend-user-title"><?= htmlspecialchars($rec_video['full_name'] ?? 'Người dùng') ?></span>
                                    <span class="recommend-view-title"><?= number_format($rec_video['views']) ?> lượt xem</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById("commentForm")?.addEventListener("submit", function(e) {
    e.preventDefault();
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.innerHTML = 'Đang gửi...';
    submitBtn.disabled = true;

    fetch("post_comment.php", { method: "POST", body: new FormData(form) })
.then(res => res.json())
.then(data => {
    if(data.status === 'success') {
        const c = data.comment;
const commentHTML = `
    <div class="comment-item" id="comment-${c.comment_id}">
        <div class="comment-header">
            <span class="comment-author">${c.username}</span>
            <span class="comment-time">${c.created_at}</span>
            ${(c.can_delete || c.can_edit) ? `
                <div class="btn-group btn-group-sm ms-2" role="group">
                    ${c.can_delete ? `<button class="btn btn-danger delete-comment" data-id="${c.comment_id}">Xóa</button>` : ""}
                    ${c.can_edit ? `<button class="btn btn-warning edit-comment" data-id="${c.comment_id}">Sửa</button>` : ""}
                </div>
            ` : ""}
        </div>
        <div class="comment-content"><span>${c.content}</span></div>
    </div>
`;
        const commentList = document.getElementById("commentList");
        const noCommentMsg = commentList.querySelector(".text-muted");
        if (noCommentMsg) noCommentMsg.remove();
        commentList.insertAdjacentHTML("afterbegin", commentHTML);

        const badge = document.querySelector(".comments-title .badge");
        if (badge) badge.textContent = parseInt(badge.textContent) + 1;
        form.reset();
    } else alert("Lỗi: " + data.message);
})
    .catch(err => alert("Có lỗi xảy ra: " + err.message))
    .finally(() => {
        submitBtn.innerHTML = originalBtnText;
        submitBtn.disabled = false;
    });
});

// --- Tracking view 1/5 video ---
document.addEventListener('DOMContentLoaded', function() {
    const video = document.querySelector('video');
    let hasCountedView = <?= in_array($video_id, $_SESSION['viewed_videos']) ? 'true' : 'false' ?>;

    video.addEventListener('timeupdate', function() {
        if (hasCountedView) return;

        // Kiểm tra tab active
        if (document.hidden) return;

        // Kiểm tra video visible
        const rect = video.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) return;

        if (video.currentTime >= video.duration / 5) {
            fetch('update_view.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ video_id: <?= $video_id ?> })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    hasCountedView = true;
                    const viewElement = document.querySelector('.views-count');
                    if (viewElement) viewElement.textContent = parseInt(data.new_views) + " lượt xem";
                }
            });
        }
    });
});
</script>

<script>
const loggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

function updateLikeDislike(video_id, type) {
    fetch("like_video.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ video_id: video_id, type: type })
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === "success") {
            document.getElementById("likeCount").textContent = data.likeCount;
            document.getElementById("dislikeCount").textContent = data.dislikeCount;
        } else {
            alert(data.message);
        }
    });
}

document.getElementById("likeBtn").addEventListener("click", function() {
    if (!loggedIn) {
        alert("Bạn cần đăng nhập để thực hiện.");
        return;
    }
    updateLikeDislike(<?= $video_id ?>, "like");
});

document.getElementById("dislikeBtn").addEventListener("click", function() {
    if (!loggedIn) {
        alert("Bạn cần đăng nhập để thực hiện.");
        return;
    }
    updateLikeDislike(<?= $video_id ?>, "dislike");
});
</script>



<?php include("includes/footer.php"); ?>
<script>
document.addEventListener("click", function(e) {
    if (e.target.classList.contains("delete-comment")) {
        if (!confirm("Bạn có chắc chắn muốn xóa bình luận này?")) return;
        let commentId = e.target.dataset.id;

        fetch("delete_comment.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "id=" + commentId
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                document.getElementById("comment-" + commentId).remove();

                // giảm số badge
                const badge = document.querySelector(".comments-title .badge");
                if (badge) badge.textContent = Math.max(0, parseInt(badge.textContent) - 1);
            } else {
                alert(data.message);
            }
        })
        .catch(err => alert("Lỗi: " + err));
    }
});

</script>

<script>
// --- Xử lý SỬA bình luận bằng event delegation ---
document.addEventListener("click", function(e) {
    // Nhấn nút "Sửa"
    if (e.target.classList.contains("edit-comment")) {
        let commentId = e.target.dataset.id;
        let contentDiv = document.querySelector("#comment-" + commentId + " .comment-content");
        let span = contentDiv.querySelector("span");
        let currentText = span.innerText;

        contentDiv.innerHTML = `
    <textarea class="form-control edit-textarea" style="margin-bottom:8px;">${currentText}</textarea>
    <div class="edit-actions" style="display:flex; gap:10px;">
        <button class="btn btn-sm btn-success save-edit" data-id="${commentId}">Lưu</button>
        <button class="btn btn-sm btn-secondary cancel-edit" data-id="${commentId}">Hủy</button>
    </div>
`;
    }

    // Nhấn nút "Lưu"
    if (e.target.classList.contains("save-edit")) {
        let commentId = e.target.dataset.id;
        let contentDiv = document.querySelector("#comment-" + commentId + " .comment-content");
        let textarea = contentDiv.querySelector(".edit-textarea");
        let newContent = textarea.value.trim();

        if (newContent === "") {
            alert("Nội dung không được để trống");
            return;
        }

        fetch("edit_comment.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "comment_id=" + commentId + "&content=" + encodeURIComponent(newContent)
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                contentDiv.innerHTML = `<span>${data.content}</span>`;
            } else {
                alert(data.message);
            }
        })
        .catch(err => alert("Lỗi: " + err));
    }

    // Nhấn nút "Hủy"
    // Nhấn nút "Hủy"
    if (e.target.classList.contains("cancel-edit")) {
        let commentId = e.target.dataset.id;
        let contentDiv = document.querySelector("#comment-" + commentId + " .comment-content");
        let original = contentDiv.getAttribute("data-original"); // lấy nội dung gốc
        contentDiv.innerHTML = `<span>${original.replace(/\n/g, "<br>")}</span>`;
    }

});
</script>


</body>
</html>