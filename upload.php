<?php
session_start();
include("includes/header.php");
include("includes/db.php");

// Nhúng getID3
require_once __DIR__ . '/vendor/autoload.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$success_message = "";
$error_message = "";

// Lấy danh sách category
$categories = [];
$result = $conn->query("SELECT category_id, name_catagory FROM categories ORDER BY name_catagory ASC");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $hashtags_input = trim($_POST['hashtags']); 
// Các category đã chọn (có sẵn trong DB)
$category_ids = [];
if (!empty($_POST['category_ids'])) {
    $category_ids = array_filter(array_map('intval', explode(',', $_POST['category_ids'])));
}

// Các category mới người dùng nhập (ngăn cách bằng dấu phẩy)
$new_categories = [];
if (!empty($_POST['new_categories'])) {
    $new_categories = array_filter(array_map('trim', explode(',', $_POST['new_categories'])));
}

// Xử lý category mới: thêm vào DB nếu chưa tồn tại
foreach ($new_categories as $new_cat) {
    if ($new_cat === '') continue;
    $check_cat = $conn->prepare("SELECT category_id FROM categories WHERE name_catagory = ?");
    $check_cat->bind_param("s", $new_cat);
    $check_cat->execute();
    $res = $check_cat->get_result();
    if ($res->num_rows > 0) {
        $category_ids[] = $res->fetch_assoc()['category_id'];
    } else {
        $insert_cat = $conn->prepare("INSERT INTO categories (name_catagory) VALUES (?)");
        $insert_cat->bind_param("s", $new_cat);
        $insert_cat->execute();
        $category_ids[] = $insert_cat->insert_id;
    }
}

    $uploaded_by = $_SESSION['user_id'];

    // Nếu có nhập thể loại mới thì thêm vào DB và lấy id
    if (!empty($new_category)) {
        $check_cat = $conn->prepare("SELECT category_id FROM categories WHERE name_catagory = ?");
        $check_cat->bind_param("s", $new_category);
        $check_cat->execute();
        $res = $check_cat->get_result();
        if ($res->num_rows > 0) {
            $category_id = $res->fetch_assoc()['category_id'];
        } else {
            $insert_cat = $conn->prepare("INSERT INTO categories (name_catagory) VALUES (?)");
            $insert_cat->bind_param("s", $new_category);
            $insert_cat->execute();
            $category_id = $insert_cat->insert_id;
        }
    }

    if ($_FILES['video']['error'] !== UPLOAD_ERR_OK || $_FILES['thumbnail']['error'] !== UPLOAD_ERR_OK) {
        $error_message = "Lỗi khi upload file. Vui lòng thử lại.";
    } else {
        $video_dir = "uploads/videos/";
        $thumb_dir = "uploads/thumbnails/";
        
        if (!file_exists($video_dir)) mkdir($video_dir, 0777, true);
        if (!file_exists($thumb_dir)) mkdir($thumb_dir, 0777, true);

        $video_ext = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
        $thumb_ext = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        
        $video_name = uniqid() . '.' . $video_ext;
        $thumb_name = uniqid() . '.' . $thumb_ext;
        
        $video_path = $video_dir . $video_name;
        $thumb_path = $thumb_dir . $thumb_name;

        $allowed_video_types = ['mp4', 'mov', 'avi', 'mkv'];
        $allowed_image_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array(strtolower($video_ext), $allowed_video_types)) {
            $error_message = "Chỉ chấp nhận file video (MP4, MOV, AVI, MKV)";
        } elseif (!in_array(strtolower($thumb_ext), $allowed_image_types)) {
            $error_message = "Chỉ chấp nhận file ảnh (JPG, JPEG, PNG, GIF)";
        } else {
            if (move_uploaded_file($_FILES['video']['tmp_name'], $video_path) && 
                move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumb_path)) {
                
                // Dùng getID3 để phân tích thời lượng
                $getID3 = new getID3;
                $fileInfo = $getID3->analyze($video_path);

                $duration = "00:00"; 
                if (isset($fileInfo['playtime_seconds'])) {
                    $duration = gmdate("H:i:s", (int)$fileInfo['playtime_seconds']);
                }

                // Lưu video vào DB (thêm category_id)
                $stmt = $conn->prepare("INSERT INTO videos (title, description, filename, thumbnail, duration, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssi", $title, $description, $video_name, $thumb_name, $duration, $uploaded_by);

                
                if ($stmt->execute()) {
                    $video_id = $stmt->insert_id;
                    // Lưu nhiều category vào bảng trung gian
if (!empty($category_ids)) {
    foreach (array_unique($category_ids) as $cat_id) {
        $insert_rel = $conn->prepare("INSERT INTO video_categories (video_id, category_id) VALUES (?, ?)");
        $insert_rel->bind_param("ii", $video_id, $cat_id);
        $insert_rel->execute();
    }
}

                    // Xử lý hashtag (nếu có nhập)
                    if (!empty($hashtags_input)) {
                        $tags = preg_split('/[, ]+/', $hashtags_input);
                        foreach ($tags as $tag) {
                            $tag = trim($tag);
                            if ($tag === '') continue;

                            $check = $conn->prepare("SELECT hashtag_id FROM hashtags WHERE name = ?");
                            $check->bind_param("s", $tag);
                            $check->execute();
                            $res = $check->get_result();
                            
                            if ($res->num_rows > 0) {
                                $hashtag_id = $res->fetch_assoc()['hashtag_id'];
                            } else {
                                $insert_hash = $conn->prepare("INSERT INTO hashtags (name) VALUES (?)");
                                $insert_hash->bind_param("s", $tag);
                                $insert_hash->execute();
                                $hashtag_id = $insert_hash->insert_id;
                            }

                            $insert_rel = $conn->prepare("INSERT INTO video_hashtags (video_id, hashtag_id) VALUES (?, ?)");
                            $insert_rel->bind_param("ii", $video_id, $hashtag_id);
                            $insert_rel->execute();
                        }
                    }

                    $success_message = "Upload video thành công!";
                } else {
                    $error_message = "Lỗi database: " . $conn->error;
                    if (file_exists($video_path)) unlink($video_path);
                    if (file_exists($thumb_path)) unlink($thumb_path);
                }
            } else {
                $error_message = "Không thể di chuyển file vào thư mục đích";
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Upload Video - FunQi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="upload-container">
        <h1 class="upload-title"> Upload Video</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="upload-form">
            <div class="form-group">
                <label for="title" class="upload-lable-title">Tiêu đề video</label>
                <input type="text" id="title" name="title" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="description" class="upload-lable-title">Mô tả video</label>
                <textarea id="description" name="description" class="form-control"></textarea>
            </div>

            <div class="form-group">
                <label for="hashtags" class="upload-lable-title">Hashtags</label>
                <input type="text" id="hashtags" name="hashtags" class="form-control" placeholder="Ví dụ: game, vlog, hài">
            </div>

<div class="form-group">
    <label for="category_select" class="upload-lable-title">Thể loại</label>
    <select id="category_select" class="form-control">
        <option value="">-- Chọn thể loại --</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name_catagory']) ?></option>
        <?php endforeach; ?>
    </select>
    <div id="selected_categories" style="margin-top:10px;"></div>
    <!-- input hidden để gửi danh sách category_id -->
    <input type="hidden" name="category_ids" id="category_ids">

    <div class="form-group">
    <label for="new_categories" class="upload-lable-title">Thêm thể loại mới (ngăn cách bằng dấu phẩy)</label>
    <input type="text" id="new_categories" name="new_categories" class="form-control" placeholder="Ví dụ: hoạt hình, tình cảm gia đình">
</div>
</div>

            
            <div class="form-group">
                <label for="video" class="upload-lable-title">Chọn video</label>
                <input class="file-upload-btn" type="file" name="video" id="video" accept="video/*" required>
            </div>
            
            <div class="form-group">
                <label for="thumbnail" class="upload-lable-title">Chọn ảnh thumbnail</label>
                <input class="file-upload-btn" type="file" name="thumbnail" id="thumbnail" accept="image/*" required>
            </div>
            
            <button type="submit" name="upload" class="upload-btn">Upload</button>
        </form>
    </div>



    <script>
    const select = document.getElementById("category_select");
    const selectedContainer = document.getElementById("selected_categories");
    const hiddenInput = document.getElementById("category_ids");
    let selectedCategories = [];

    select.addEventListener("change", function () {
        const id = this.value;
        const text = this.options[this.selectedIndex].text;

        if (id && !selectedCategories.includes(id)) {
            selectedCategories.push(id);
            renderSelected();
        }
        this.value = "";
    });

    function renderSelected() {
        selectedContainer.innerHTML = "";
        selectedCategories.forEach((id, index) => {
            const div = document.createElement("div");
            div.style.display = "inline-block";
            div.style.margin = "5px";
            div.style.padding = "5px 10px";
            div.style.border = "1px solid #ccc";
            div.style.borderRadius = "15px";
            div.style.background = "#f0f0f0";

            const text = select.querySelector(`option[value='${id}']`).textContent;
            div.innerHTML = `${text} <span style="cursor:pointer;color:red;" onclick="removeCategory(${index})">&times;</span>`;
            selectedContainer.appendChild(div);
        });

        hiddenInput.value = selectedCategories.join(",");
    }

    function removeCategory(index) {
        selectedCategories.splice(index, 1);
        renderSelected();
    }
</script>

</body>
</html>
