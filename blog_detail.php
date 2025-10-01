<?php
session_start();
include("includes/db.php");
include("includes/header.php");

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Bài viết không tồn tại.</div></div>";
    include("includes/footer.php");
    exit;
}
$blog_id = (int) $_GET['id'];

/* ===== Lấy thông tin blog ===== */
$sql = "SELECT b.*, u.full_name 
        FROM blogs b
        JOIN users u ON b.user_id = u.user_id
        WHERE b.blog_id = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$result = $stmt->get_result();
$blog = $result->fetch_assoc();
$stmt->close();

if (!$blog) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Bài viết không tồn tại.</div></div>";
    include("includes/footer.php");
    exit;
}

/* ===== Gợi ý bài viết khác ===== */
$recommended_sql = "
    SELECT b.blog_id, b.title, b.thumbnail, b.created_at, u.full_name
    FROM blogs b
    JOIN users u ON b.user_id = u.user_id
    WHERE b.blog_id != ?
    ORDER BY RAND()
    LIMIT 6
";
$stmt_rec = $conn->prepare($recommended_sql);
$stmt_rec->bind_param("i", $blog_id);
$stmt_rec->execute();
$result_recommended = $stmt_rec->get_result();
$stmt_rec->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($blog['title']) ?> - FunQi Blog</title>
    <style>
        .blog-content img {
            max-width: 300px;
            height: auto;
            margin: 10px 15px 10px 0;
            float: left; /* ảnh sẽ nằm bên trái nội dung */
            border-radius: 6px;
        }
        .blog-content::after {
            content: "";
            display: block;
            clear: both;
        }
    </style>
</head>
<body>
<div class="container blog-container">
    <div class="row">
        <div class="col-lg-8 mx-auto">

            <!-- Blog Info -->
            <div class="blog-info">
                <h1 class="blog-title"><?= htmlspecialchars($blog['title']) ?></h1>
                <div class="blog-meta mb-2">
                    <span class="text-muted2">Người đăng: <?= htmlspecialchars($blog['full_name']) ?></span><br>
                    <span class="text-muted2"><?= date('d/m/Y H:i', strtotime($blog['created_at'])) ?></span>
                </div>

                <!-- Like/Dislike -->
                <div class="blog-actions mb-3">
                    <button class="btn btn-like" id="likeBtn">👍 
                        <span id="likeCount">
                            <?= $conn->query("SELECT COUNT(*) FROM blog_likes WHERE blog_id=$blog_id AND type='like'")->fetch_row()[0] ?>
                        </span>
                    </button>
                    <button class="btn btn-like" id="dislikeBtn">👎 
                        <span id="dislikeCount">
                            <?= $conn->query("SELECT COUNT(*) FROM blog_likes WHERE blog_id=$blog_id AND type='dislike'")->fetch_row()[0] ?>
                        </span>
                    </button>
                </div>

                <!-- Blog Content (ảnh chèn trong nội dung) -->
                <div class="blog-content">
                    <?php if (!empty($blog['thumbnail'])): ?>
                        <img src="uploads/blog_thumbnails/<?= htmlspecialchars($blog['thumbnail']) ?>"
                        alt="<?= htmlspecialchars($blog['title']) ?>"
                        onerror="this.src='assets/placeholder-thumbnail.jpg'">
                    <?php endif; ?>
                    <?= $blog['content'] ?>
                </div>

            </div>

            <!-- Comments Section -->
            <div class="comments-section mt-4">
                <h3 class="comments-title">
                    Bình luận
                    <span class="badge bg-secondary"><?= $conn->query("SELECT COUNT(*) FROM blog_comments WHERE blog_id = $blog_id")->fetch_row()[0] ?></span>
                </h3>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <form id="commentForm" class="comment-form">
                        <div class="form-floating mb-3">
                            <textarea name="content" class="form-control" placeholder="Viết bình luận..." id="commentTextarea" style="height: 100px" required></textarea>
                            <label for="commentTextarea">Bình luận của bạn</label>
                        </div>
                        <button type="submit" class="btn btn-danger">Gửi bình luận</button>
                        <input type="hidden" name="blog_id" value="<?= $blog_id ?>">
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <a href="/FUNQI/login.php" class="alert-link">Đăng nhập</a> để bình luận.
                    </div>
                <?php endif; ?>

                <div class="comment-list" id="commentList">
                    <?php
                    $stmt = $conn->prepare("SELECT c.*, u.full_name FROM blog_comments c 
                        JOIN users u ON c.user_id=u.user_id 
                        WHERE c.blog_id=? 
                        ORDER BY c.created_at DESC");
                    $stmt->bind_param("i", $blog_id);
                    $stmt->execute();
                    $comments = $stmt->get_result();

                    if ($comments->num_rows > 0) {
                        while($c = $comments->fetch_assoc()) {
                            echo '<div class="comment-item" id="comment-'.$c['comment_id'].'">';
                            echo '<div class="comment-header">';
                            echo '<span class="comment-author">'.htmlspecialchars($c['full_name']).'</span>';
                            echo '<span class="comment-time">'.date('d/m/Y H:i', strtotime($c['created_at'])).'</span>';

                            if (isset($_SESSION['user_id']) && 
                                ((isset($_SESSION['role']) && $_SESSION['role'] === 'admin') || $_SESSION['user_id'] == $c['user_id'])) {
                                echo '<div class="btn-group btn-group-sm ms-2">';
                                echo '<button class="btn btn-danger delete-comment" data-id="'.$c['comment_id'].'">Xóa</button>';
                                if ($_SESSION['user_id'] == $c['user_id']) {
                                    echo '<button class="btn btn-warning edit-comment" data-id="'.$c['comment_id'].'">Sửa</button>';
                                }
                                echo '</div>';
                            }
                            echo '</div>';
                            echo '<div class="comment-content" data-original="'.htmlspecialchars($c['content']).'"><span>'.nl2br(htmlspecialchars($c['content'])).'</span></div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p class="text-muted2">Chưa có bình luận nào.</p>';
                    }
                    ?>
                </div>
            </div>

            <!-- Gợi ý bài viết -->
            <?php if ($result_recommended && $result_recommended->num_rows > 0): ?>
            <div class="recommended-section mt-4">
                <h3>Bài viết khác</h3>
                <div class="recommended-grid">
                    <?php while($rec = $result_recommended->fetch_assoc()): ?>
                        <div class="recommended-card">
                            <a href="blog_detail.php?id=<?= $rec['blog_id'] ?>" class="text-decoration-none text-dark">
                                <div class="recommended-thumbnail">
                                    <img src="uploads/blog_thumbnails/<?= htmlspecialchars($rec['thumbnail']) ?>" 
                                         alt="<?= htmlspecialchars($rec['title']) ?>"
                                         onerror="this.src='assets/placeholder-thumbnail.jpg'">
                                </div>
                                <div class="recommended-info">
                                    <h5><?= htmlspecialchars($rec['title']) ?></h5>
                                    <span class="recommend-user-title"><?= htmlspecialchars($rec['full_name']) ?></span>
                                    <span class="recommend-date"><?= date('d/m/Y', strtotime($rec['created_at'])) ?></span>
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
const loggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
function updateLike(blog_id, type) {
    fetch("blog_like.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ blog_id: blog_id, type: type })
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
    if (!loggedIn) { alert("Bạn cần đăng nhập để thực hiện."); return; }
    updateLike(<?= $blog_id ?>, "like");
});
document.getElementById("dislikeBtn").addEventListener("click", function() {
    if (!loggedIn) { alert("Bạn cần đăng nhập để thực hiện."); return; }
    updateLike(<?= $blog_id ?>, "dislike");
});
</script>

<?php include("includes/footer.php"); ?>
</body>
</html>
