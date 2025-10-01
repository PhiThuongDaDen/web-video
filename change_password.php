<?php
include 'includes/db.php';
include 'includes/header.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = $error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Lấy mật khẩu hiện tại từ DB
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($hashed_password);
    $stmt->fetch();
    $stmt->close();

    // Kiểm tra mật khẩu cũ
    if (!password_verify($current_password, $hashed_password)) {
        $error_msg = "Mật khẩu hiện tại không đúng!";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "Mật khẩu mới và xác nhận không khớp!";
    } elseif (strlen($new_password) < 6) {
        $error_msg = "Mật khẩu mới phải có ít nhất 6 ký tự!";
    } else {
        // Cập nhật mật khẩu mới
        $new_hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
        $stmt->bind_param("si", $new_hashed, $user_id);
        if ($stmt->execute()) {
            $success_msg = "Đổi mật khẩu thành công!";
        } else {
            $error_msg = "Có lỗi xảy ra khi đổi mật khẩu.";
        }
        $stmt->close();
    }
}
?>

<div class="container" style="padding-top:30px; max-width:500px;">
  <h2 class="section-title">Đổi mật khẩu</h2>

  <?php if (!empty($success_msg)): ?>
    <div class="alert-success"><?= $success_msg ?></div>
  <?php elseif (!empty($error_msg)): ?>
    <div class="alert-danger"><?= $error_msg ?></div>
  <?php endif; ?>

  <form method="POST" class="auth-form">
    <div class="form-group password-group">
      <label>Mật khẩu hiện tại:</label>
      <input type="password" name="current_password" class="form-control" required>
      <button type="button" class="toggle-password">👁</button>
    </div>

    <div class="form-group password-group">
      <label>Mật khẩu mới:</label>
      <input type="password" name="new_password" class="form-control" required>
      <button type="button" class="toggle-password">👁</button>
    </div>

    <div class="form-group password-group">
      <label>Nhập lại mật khẩu mới:</label>
      <input type="password" name="confirm_password" class="form-control" required>
      <button type="button" class="toggle-password">👁</button>
    </div>

    <button type="submit" class="btn-auth"> Lưu mật khẩu mới</button>
    <div style="padding: 10px;"></div>
    <a href="profile.php" class="btn-auth" style="text-decoration: none;">Quay lại</a>
  </form>
</div>

<script>
// Toggle hiển thị/ẩn mật khẩu
document.querySelectorAll(".toggle-password").forEach(btn => {
  btn.addEventListener("click", function() {
    const input = this.previousElementSibling;
    if (input.type === "password") {
      input.type = "text";
      this.textContent = "👁";
    } else {
      input.type = "password";
      this.textContent = "👁";
    }
  });
});
</script>

<?php include 'includes/footer.php'; ?>
