<?php
session_start();
include("includes/db.php");
include("includes/header.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Kiểm tra blog_id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Bài viết không tồn tại.</div></div>";
    include("includes/footer.php");
    exit;
}
$blog_id = (int)$_GET['id'];

// Lấy dữ liệu bài viết
$stmt = $conn->prepare("SELECT * FROM blogs WHERE blog_id = ?");
$stmt->bind_param("i", $blog_id);
$stmt->execute();
$blog = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$blog) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Bài viết không tồn tại.</div></div>";
    include("includes/footer.php");
    exit;
}

// Kiểm tra quyền
if ($_SESSION['user_id'] != $blog['user_id'] && ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Bạn không có quyền sửa bài viết này.</div></div>";
    include("includes/footer.php");
    exit;
}

$message = "";

// Cập nhật bài viết
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title']);
    $content = $_POST['content'];
    $category_id = (int)($_POST['category_id'] ?? 0);
    $new_categories = trim($_POST['new_categories'] ?? "");
    $hashtags_input = trim($_POST['hashtags'] ?? "");

    // Thumbnail upload
    $thumbnail = $blog['thumbnail'];
    if (!empty($_FILES['thumbnail']['name'])) {
        $uploadDir = __DIR__ . "/uploads/blog_thumbnails/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $filename = uniqid("thumb_", true) . "." . strtolower($ext);
        $targetFile = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $targetFile)) {
            $thumbnail = $filename;
        }
    }

    // Nếu nhập thể loại mới
    if (!empty($new_categories)) {
        $cats = array_map('trim', explode(',', $new_categories));
        foreach ($cats as $cat_name) {
            if ($cat_name !== "") {
                $stmt = $conn->prepare("INSERT IGNORE INTO blog_categories (name) VALUES (?)");
                $stmt->bind_param("s", $cat_name);
                $stmt->execute();

                if ($stmt->insert_id) {
                    if ($category_id === 0) {
                        $category_id = $stmt->insert_id;
                    }
                } else {
                    $res = $conn->prepare("SELECT category_id FROM blog_categories WHERE name = ?");
                    $res->bind_param("s", $cat_name);
                    $res->execute();
                    $res->bind_result($existing_id);
                    if ($res->fetch() && $category_id === 0) {
                        $category_id = $existing_id;
                    }
                    $res->close();
                }
            }
        }
    }

    // Cập nhật blogs
    $stmt = $conn->prepare("UPDATE blogs SET title=?, content=?, category_id=?, thumbnail=? WHERE blog_id=?");
    $stmt->bind_param("ssisi", $title, $content, $category_id, $thumbnail, $blog_id);

    if ($stmt->execute()) {
        // Reset hashtags cũ
        $conn->query("DELETE FROM blog_blog_hashtags WHERE blog_id = $blog_id");

        // Xử lý hashtags mới
        if (!empty($hashtags_input)) {
            $tags = array_map('trim', explode(',', $hashtags_input));
            foreach ($tags as $tag) {
                if ($tag !== "") {
                    $stmt2 = $conn->prepare("INSERT IGNORE INTO blog_hashtags (name) VALUES (?)");
                    $stmt2->bind_param("s", $tag);
                    $stmt2->execute();

                    if ($stmt2->insert_id) {
                        $hashtag_id = $stmt2->insert_id;
                    } else {
                        $res2 = $conn->prepare("SELECT hashtag_id FROM blog_hashtags WHERE name = ?");
                        $res2->bind_param("s", $tag);
                        $res2->execute();
                        $res2->bind_result($hashtag_id);
                        $res2->fetch();
                        $res2->close();
                    }

                    $stmt3 = $conn->prepare("INSERT IGNORE INTO blog_blog_hashtags (blog_id, hashtag_id) VALUES (?, ?)");
                    $stmt3->bind_param("ii", $blog_id, $hashtag_id);
                    $stmt3->execute();
                }
            }
        }

        $message = "<div class='alert alert-success mt-3'>Cập nhật thành công! <a href='blog_detail.php?id=$blog_id'>Xem bài viết</a></div>";
    } else {
        $message = "<div class='alert alert-danger mt-3'>Có lỗi xảy ra khi cập nhật bài viết.</div>";
    }
}

// Lấy danh sách categories
$categories = $conn->query("SELECT * FROM blog_categories ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);

// Lấy hashtags hiện tại
$hashtags = [];
$res_tags = $conn->query("SELECT h.name FROM blog_hashtags h JOIN blog_blog_hashtags bh ON h.hashtag_id = bh.hashtag_id WHERE bh.blog_id = $blog_id");
while ($row = $res_tags->fetch_assoc()) {
    $hashtags[] = $row['name'];
}
$current_hashtags = implode(", ", $hashtags);
?>

<div class="container mt-4">
    <h2>Sửa blog</h2>
    <?= $message ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Tiêu đề</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($blog['title']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Nội dung</label>
            <textarea name="content" id="editor" class="form-control" rows="10" required><?= htmlspecialchars($blog['content']) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Thumbnail hiện tại</label><br>
            <?php if (!empty($blog['thumbnail'])): ?>
                <img src="uploads/blog_thumbnails/<?= htmlspecialchars($blog['thumbnail']) ?>" alt="Thumbnail" style="max-width:150px; margin-bottom:10px;">
            <?php else: ?>
                <span class="text-muted">Chưa có thumbnail</span>
            <?php endif; ?>
            <input type="file" name="thumbnail" class="form-control mt-2">
        </div>

        <div class="mb-3">
            <label class="form-label">Chọn thể loại</label>
            <select name="category_id" class="form-select">
                <option value="0">-- Chọn thể loại --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['category_id'] ?>" <?= ($cat['category_id'] == $blog['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Hoặc thêm thể loại mới (cách nhau bằng dấu phẩy)</label>
            <input type="text" name="new_categories" class="form-control" placeholder="Ví dụ: Công nghệ, Đời sống">
        </div>

        <div class="mb-3">
            <label class="form-label">Hashtag (cách nhau bằng dấu phẩy)</label>
            <input type="text" name="hashtags" class="form-control" value="<?= htmlspecialchars($current_hashtags) ?>" placeholder="Ví dụ: PHP, MySQL, Blog">
        </div>

        <button type="submit" class="btn btn-success">Cập nhật</button>
    </form>
</div>

<!-- TinyMCE -->
<script src="https://cdn.tiny.cloud/1/okb5o7maqa0sjr1egm7gzqwajet19zh9nqzaczl9ng7178pl/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
<script>
tinymce.init({
    selector: '#editor',
    plugins: 'image link media code lists',
    toolbar: 'undo redo | bold italic | alignleft aligncenter alignright | bullist numlist | image media link | code',
    menubar: false,
    height: 400,
    automatic_uploads: true,
    images_upload_url: 'upload_image.php',
    images_upload_credentials: true
});
</script>

<?php include("includes/footer.php"); ?>
