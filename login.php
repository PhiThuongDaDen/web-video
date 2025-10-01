<?php
session_start();
include("includes/db.php");
include("includes/header.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: index.php");
            exit;
        } else {
            $error_message = "Sai mật khẩu!";
        }
    } else {
        $error_message = "Tài khoản không tồn tại!";
    }
}
?>

<div class="auth-container">
    <div class="auth-logo">
        <div class="auth-logo-text">FunQi</div> 
    </div>

    <h1 class="auth-title"><i class="fas fa-sign-in-alt"></i> Đăng nhập</h1>

    <?php if (isset($error_message)): ?>
        <div class="alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="auth-form">
        <div class="form-group">
            <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập" required
                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
        </div>

        <div class="form-group">
            <input type="password" name="password" class="form-control" placeholder="Mật khẩu" required>
        </div>

        <button type="submit" class="btn-auth">
            <i class="fas fa-sign-in-alt"></i> Đăng nhập
        </button>
    </form>

    <div class="auth-footer">
        Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
    </div>
</div>


<?php include("includes/footer.php"); ?>
