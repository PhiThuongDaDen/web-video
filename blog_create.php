<?php
session_start();
include("includes/db.php");
include("includes/header.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Nếu chưa đăng nhập → chuyển hướng login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title']);
    $content = $_POST['content'];
    $category_id = (int)($_POST['category_id'] ?? 0);
    $new_categories = trim($_POST['new_categories'] ?? "");
    $hashtags_input = trim($_POST['hashtags'] ?? "");
    $user_id = $_SESSION['user_id'];

    // Thumbnail upload (bắt buộc)
    $thumbnail = null;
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

    if (!$thumbnail) {
        $message = "<div class='alert alert-danger mt-3'>Vui lòng chọn ảnh thumbnail cho bài viết.</div>";
    } else {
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

        // Insert blog
        if ($category_id === 0) {
            $stmt = $conn->prepare("INSERT INTO blogs (user_id, category_id, title, content, thumbnail) 
                                    VALUES (?, NULL, ?, ?, ?)");
            $stmt->bind_param("isss", $user_id, $title, $content, $thumbnail);
        } else {
            $stmt = $conn->prepare("INSERT INTO blogs (user_id, category_id, title, content, thumbnail) 
                                    VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $user_id, $category_id, $title, $content, $thumbnail);
        }

        if ($stmt->execute()) {
            $blog_id = $stmt->insert_id;

            // Gán ảnh upload vào blog này
            $conn->query("UPDATE blog_images SET blog_id = $blog_id 
                          WHERE blog_id IS NULL AND user_id = $user_id");

            // Hashtags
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

            $message = "<div class='alert alert-success mt-3'>
                            Bài viết đã được đăng thành công! 
                            <a href='blog_detail.php?id=$blog_id'>Xem bài viết</a>
                        </div>";
        } else {
            $message = "<div class='alert alert-danger mt-3'>Có lỗi xảy ra khi đăng bài: " . $stmt->error . "</div>";
        }
    }
}

// Lấy danh sách categories
$categories = $conn->query("SELECT * FROM blog_categories ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="container mt-4">
    <h2>Viết blog mới</h2>
    <?= $message ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">Tiêu đề</label>
            <input type="text" name="title" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Nội dung</label>
            <textarea name="content" id="editor" class="form-control" rows="10" required></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Thumbnail (ảnh đại diện)</label>
            <input type="file" name="thumbnail" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Chọn thể loại</label>
            <select name="category_id" class="form-select">
                <option value="0">-- Chọn thể loại --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Hoặc thêm thể loại mới (cách nhau bằng dấu phẩy)</label>
            <input type="text" name="new_categories" class="form-control" placeholder="Ví dụ: Công nghệ, Đời sống">
        </div>

        <div class="mb-3">
            <label class="form-label">Hashtag (cách nhau bằng dấu phẩy)</label>
            <input type="text" name="hashtags" class="form-control" placeholder="Ví dụ: PHP, MySQL, Blog">
        </div>

        <button type="submit" class="btn btn-primary">Đăng bài</button>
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
    images_upload_credentials: true,
    setup: function (editor) {
        editor.on('change', function () {
            tinymce.triggerSave(); // đảm bảo nội dung textarea luôn sync
        });
    }
});
</script>

<?php include("includes/footer.php"); ?>
