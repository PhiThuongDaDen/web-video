<?php
include 'includes/db.php';
include 'includes/header.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* ====== Xử lý cập nhật thông tin ====== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $email      = trim($_POST['email']);
    $full_name  = trim($_POST['full_name']);
    $phone      = trim($_POST['phone']);
    $birth_date = $_POST['birth_date'];
    $gender     = $_POST['gender'];

    // Kiểm tra tuổi
    $today = new DateTime();
    $dob   = new DateTime($birth_date);
    $age   = $today->diff($dob)->y;

    if ($age < 13) {
        $error_msg = "Bạn phải trên 13 tuổi mới được cập nhật thông tin!";
    } else {
        // Kiểm tra email trùng
        $checkEmail = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $checkEmail->bind_param("si", $email, $user_id);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            $error_msg = "Email đã tồn tại, vui lòng chọn email khác!";
        } else {
            // Kiểm tra số điện thoại trùng
            $checkPhone = $conn->prepare("SELECT user_id FROM users WHERE phone = ? AND user_id != ?");
            $checkPhone->bind_param("si", $phone, $user_id);
            $checkPhone->execute();
            $checkPhone->store_result();

            if ($checkPhone->num_rows > 0) {
                $error_msg = "Số điện thoại đã tồn tại, vui lòng nhập số khác!";
            } else {
                // Cập nhật thông tin
                try {
                    $stmt = $conn->prepare("UPDATE users 
                                            SET email=?, full_name=?, phone=?, birth_date=?, gender=? 
                                            WHERE user_id=?");
                    $stmt->bind_param("sssssi", $email, $full_name, $phone, $birth_date, $gender, $user_id);
                    $stmt->execute();
                    $success_msg = "Cập nhật thông tin thành công!";
                } catch (mysqli_sql_exception $e) {
                    $error_msg = "Có lỗi xảy ra: " . $e->getMessage();
                }
            }
        }
    }
}

/* ====== Lấy lại thông tin user ====== */
$sql = "SELECT * FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* ====== Lấy danh sách video do user đăng ====== */
$sql_videos = "SELECT * FROM videos WHERE uploaded_by = ? ORDER BY uploaded_at DESC";
$stmt_videos = $conn->prepare($sql_videos);
$stmt_videos->bind_param("i", $user_id);
$stmt_videos->execute();
$result_videos = $stmt_videos->get_result();

/* ====== Nếu có request xóa video ====== */
if (isset($_GET['delete_video'])) {
    $video_id = (int)$_GET['delete_video'];

    $check = $conn->prepare("SELECT video_id FROM videos WHERE video_id = ? AND uploaded_by = ?");
    $check->bind_param("ii", $video_id, $user_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $conn->query("DELETE FROM videos WHERE video_id = $video_id");
        header("Location: profile.php?msg=deleted");
        exit;
    }
}

/* ====== Nếu có request xóa comment ====== */
if (isset($_GET['delete_comment'])) {
    $comment_id = (int)$_GET['delete_comment'];

    $check = $conn->prepare("SELECT comment_id FROM comments WHERE comment_id = ? AND user_id = ?");
    $check->bind_param("ii", $comment_id, $user_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $conn->query("DELETE FROM comments WHERE comment_id = $comment_id");
        header("Location: profile.php?msg=comment_deleted");
        exit;
    }
}

/* ====== Thống kê ====== */
$sql_stats_videos = "SELECT COUNT(*) AS total_videos, IFNULL(SUM(views),0) AS total_views 
                     FROM videos WHERE uploaded_by = ?";
$stmt = $conn->prepare($sql_stats_videos);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$video_stats = $stmt->get_result()->fetch_assoc();

$sql_stats_comments = "SELECT COUNT(*) AS total_comments FROM comments WHERE user_id = ?";
$stmt = $conn->prepare($sql_stats_comments);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$comment_stats = $stmt->get_result()->fetch_assoc();

// Thống kê like & dislike cho tất cả video của user
$sql_likes = "
    SELECT 
        SUM(CASE WHEN vl.type='like' THEN 1 ELSE 0 END) AS total_likes,
        SUM(CASE WHEN vl.type='dislike' THEN 1 ELSE 0 END) AS total_dislikes
    FROM video_likes vl
    JOIN videos v ON vl.video_id = v.video_id
    WHERE v.uploaded_by = ?";
$stmt_likes = $conn->prepare($sql_likes);
$stmt_likes->bind_param("i", $user_id);
$stmt_likes->execute();
$like_stats = $stmt_likes->get_result()->fetch_assoc();


/* ====== Lấy danh sách comment của user ====== */
$sql_user_comments = "
    SELECT c.comment_id, c.content, c.created_at, v.title, v.video_id
    FROM comments c
    JOIN videos v ON c.video_id = v.video_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC";
$stmt = $conn->prepare($sql_user_comments);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_comments = $stmt->get_result();
?>

<div class="container" style="background-color: var(--second-color); padding-top:30px; max-width:1000px;">

  <h2 class="section-title">👤 Thông tin cá nhân</h2>
  <?php if (!empty($success_msg)): ?>
    <div class="alert-success"><?= $success_msg ?></div>
  <?php elseif (!empty($error_msg)): ?>
    <div class="alert-danger"><?= $error_msg ?></div>
  <?php endif; ?>

  <table style="width:100%; border-collapse:collapse; margin-bottom:20px; color: var(--text-web)">
    <tr><td><b>Tên đăng nhập:</b></td><td><?= htmlspecialchars($user['username']) ?></td></tr>
    <tr><td><b>Họ tên:</b></td><td><?= htmlspecialchars($user['full_name']) ?></td></tr>
    <tr><td><b>Email:</b></td><td><?= htmlspecialchars($user['email']) ?></td></tr>
    <tr><td><b>Số điện thoại:</b></td><td><?= htmlspecialchars($user['phone']) ?></td></tr>
    <tr><td><b>Ngày sinh:</b></td><td><?= htmlspecialchars($user['birth_date']) ?></td></tr>
    <tr><td><b>Giới tính:</b></td><td><?= htmlspecialchars($user['gender']) ?></td></tr>
    <tr><td><b>Vai trò:</b></td><td><?= htmlspecialchars($user['role']) ?></td></tr>
  </table>

  <!-- Thống kê -->
<h2 class="section-title">📊 Thống kê cá nhân</h2>
<div style="display:flex; gap:20px; margin-bottom:30px; flex-wrap:wrap;">

  <div style="flex:1; min-width:160px; background: #363636ff; color: var(--text-web); border-radius:12px; padding:20px; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h3 style="margin:0; font-size:26px; color:#007bff;"><?= $video_stats['total_videos'] ?></h3>
    <p style="margin:8px 0 0">Video đã đăng</p>
  </div>

  <div style="flex:1; min-width:160px; background: #363636ff; color: var(--text-web); border-radius:12px; padding:20px; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h3 style="margin:0; font-size:26px; color:#28a745;"><?= number_format($video_stats['total_views']) ?></h3>
    <p style="margin:8px 0 0">Tổng lượt xem</p>
  </div>

  <div style="flex:1; min-width:160px; background: #363636ff; color: var(--text-web); border-radius:12px; padding:20px; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h3 style="margin:0; font-size:26px; color:#17a2b8;"><?= $comment_stats['total_comments'] ?></h3>
    <p style="margin:8px 0 0">Comment đã gửi</p>
  </div>

  <div style="flex:1; min-width:160px; background: #363636ff; color: var(--text-web); border-radius:12px; padding:20px; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h3 style="margin:0; font-size:26px; color:#ffc107;"><?= $like_stats['total_likes'] ?? 0 ?></h3>
    <p style="margin:8px 0 0">Lượt Like</p>
  </div>

  <div style="flex:1; min-width:160px; background: #363636ff; color: var(--text-web); border-radius:12px; padding:20px; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h3 style="margin:0; font-size:26px; color:#dc3545;"><?= $like_stats['total_dislikes'] ?? 0 ?></h3>
    <p style="margin:8px 0 0">Lượt Dislike</p>
  </div>

</div>



  <?php if ($user['role'] !== 'admin'): ?>
    <button onclick="document.getElementById('editForm').style.display='block'" class="dashboard-btn">✏️ Chỉnh sửa thông tin</button>
    <a href="change_password.php" class="dashboard-btn" style="margin-left:10px;">🔑 Đổi mật khẩu</a>

    <!-- Form chỉnh sửa -->
    <div id="editForm" style="display:none; margin-top:20px;">
      <form method="POST" class="auth-form">
        <input type="hidden" name="update_profile" value="1">

        <div class="form-group">
          <label>Email:</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div class="form-group">
          <label>Họ tên:</label>
          <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label>Số điện thoại:</label>
          <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>" required>
        </div>
        <div class="form-group">
          <label>Ngày sinh:</label>
          <input type="date" name="birth_date" class="form-control" value="<?= htmlspecialchars($user['birth_date']) ?>" required>
        </div>
        <div class="form-group">
          <label>Giới tính:</label>
          <select name="gender" class="form-control">
            <option value="Nam" <?= $user['gender']=='Nam'?'selected':'' ?>>Nam</option>
            <option value="Nữ" <?= $user['gender']=='Nữ'?'selected':'' ?>>Nữ</option>
          </select>
        </div>
        <button type="submit" class="btn-auth">💾 Lưu thay đổi</button>
      </form>
    </div>
  <?php endif; ?>

  <!-- 🎬 Video -->
  <h2 class="section-title">🎬 Video của bạn</h2>
  <div class="video-grid">
    <?php if ($result_videos->num_rows > 0): ?>
      <?php while($video = $result_videos->fetch_assoc()): ?>
        <div class="video-card">
          <a href="watch.php?id=<?= $video['video_id'] ?>" class="video-link">
            <div class="thumbnail-container">
              <img src="uploads/thumbnails/<?= htmlspecialchars($video['thumbnail']) ?>" class="thumbnail-img">
              <span class="duration-badge"><?= htmlspecialchars($video['duration']) ?></span>
              <span class="views-badge"><i class="fas fa-eye"></i> <?= number_format($video['views']) ?></span>
            </div>
            <div class="video-info">
              <h5 class="card-title"><?= htmlspecialchars($video['title']) ?></h5>
              <a href="#" 
                class="dashboard-btn delete-btn delete-video" 
                data-id="<?= $video['video_id'] ?>">🗑 Xóa</a>
            </div>
          </a>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>Bạn chưa đăng video nào.</p>
    <?php endif; ?>
  </div>

  <!-- 💬 Comment -->
  <h2 class="section-title">💬 Comment của bạn</h2>
  <div class="comment-list">
    <?php if ($result_comments->num_rows > 0): ?>
      <table class="table-comment-profile" style="width:100%; border-collapse:collapse;">
        <thead>
          <tr>
            <th>Video</th>
            <th>Nội dung</th>
            <th>Thời gian</th>
            <th>Hành động</th>
          </tr>
        </thead>
        <tbody>
        <?php while($cmt = $result_comments->fetch_assoc()): ?>
          <tr>
            <td >
              <a href="watch.php?id=<?= $cmt['video_id'] ?>" target="_blank">
                <?= htmlspecialchars($cmt['title']) ?>
              </a>
            </td>
            <td ><?= htmlspecialchars($cmt['content']) ?></td>
            <td ><?= $cmt['created_at'] ?></td>
            <td>
              <a href="#" 
                class="dashboard-btn delete-btn delete-comment" 
                data-id="<?= $cmt['comment_id'] ?>">🗑 Xóa</a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p>Bạn chưa gửi comment nào.</p>
    <?php endif; ?>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
<script>
document.addEventListener("DOMContentLoaded", () => {
  // Xóa video
  document.querySelectorAll(".delete-video").forEach(btn => {
    btn.addEventListener("click", e => {
      e.preventDefault();
      if (!confirm("Bạn có chắc muốn xóa video này?")) return;

      let id = btn.dataset.id;
      fetch("delete.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "type=video&id=" + id
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === "success") {
          btn.closest(".video-card").remove();
        } else {
          alert(data.message || "Lỗi xóa video!");
        }
      });
    });
  });

  // Xóa comment
  document.querySelectorAll(".delete-comment").forEach(btn => {
    btn.addEventListener("click", e => {
      e.preventDefault();
      if (!confirm("Bạn có chắc muốn xóa comment này?")) return;

      let id = btn.dataset.id;
      fetch("delete.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "type=comment&id=" + id
      })
      .then(res => res.json())
      .then(data => {
        if (data.status === "success") {
          btn.closest("tr").remove();
        } else {
          alert(data.message || "Lỗi xóa comment!");
        }
      });
    });
  });
});
</script>
