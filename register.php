<?php
include("includes/header.php");
include("includes/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Lấy dữ liệu từ form, tránh lỗi Undefined array key
    $username        = isset($_POST['username']) ? trim($_POST['username']) : "";
    $email           = isset($_POST['email']) ? trim($_POST['email']) : "";
    $password        = isset($_POST['password']) ? $_POST['password'] : "";
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : "";
    $full_name       = isset($_POST['full_name']) ? trim($_POST['full_name']) : "";
    $phone           = isset($_POST['phone']) ? trim($_POST['phone']) : "";
    $birth_date      = isset($_POST['birth_date']) ? $_POST['birth_date'] : "";
    $gender          = isset($_POST['gender']) ? $_POST['gender'] : "";

    // Ràng buộc: không được để trống
    if (
        empty($username) || empty($email) || empty($password) ||
        empty($confirmPassword) || empty($full_name) || empty($phone) || empty($birth_date) || empty($gender)
    ) {
        $error_message = "Nhập hết đi bạn ơi, đừng để trống, không tôi sẽ căng!";
    } 
    // Kiểm tra độ dài mật khẩu (ít nhất 6 ký tự)
    elseif (strlen($password) < 6) {
        $error_message = "Mật khẩu phải có ít nhất 6 ký tự!";
    }
    elseif ($password !== $confirmPassword) {
        $error_message = "Mật khẩu xác nhận không khớp!";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Kiểm tra username/email/số điện thoại đã tồn tại chưa
        $check = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1");
        $check->bind_param("sss", $username, $email, $phone);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $existing = $result->fetch_assoc();
            if ($existing['username'] === $username) {
                $error_message = "Tên đăng nhập <b>$username</b> đã có người sử dụng!";
            } elseif ($existing['email'] === $email) {
                $error_message = "Email <b>$email</b> đã có người sử dụng!";
            } elseif ($existing['phone'] === $phone) {
                $error_message = "Số điện thoại <b>$phone</b> đã có người sử dụng!";
            }
        } else {
            // Kiểm tra định dạng số điện thoại (10 số, bắt đầu bằng 0)
            if (!preg_match('/^0[0-9]{9}$/', $phone)) {
                $error_message = "Số điện thoại phải có 10 số và bắt đầu bằng 0!";
            }
            // Kiểm tra định dạng email
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_message = "Email không hợp lệ!";
            }
            // Kiểm tra tuổi (ít nhất 13 tuổi)
            elseif (strtotime($birth_date) > strtotime('-13 years')) {
                $error_message = "Bạn phải ít nhất 13 tuổi để đăng ký!";
            }
            else {
                // Nếu chưa tồn tại và hợp lệ, tiến hành insert
                $sql = "INSERT INTO users (username, email, password, full_name, phone, birth_date, gender) 
                        VALUES (?,?,?,?,?,?,?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssss", $username, $email, $hashedPassword, $full_name, $phone, $birth_date, $gender);

                if ($stmt->execute()) {
                    $success_message = "Đăng ký thành công! <a href='login.php'>Đăng nhập</a>";
                    // Reset form sau khi đăng ký thành công
                    $username = $email = $full_name = $phone = $birth_date = $gender = "";
                } else {
                    $error_message = "Có lỗi xảy ra, vui lòng thử lại!";
                }
            }
        }
    }
}
?>

<!-- HTML -->
<div class="auth-container">
    <h1 class="auth-title">Đăng ký</h1>

    <?php if (isset($error_message)): ?>
        <div class="alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
        </div>
    <?php endif; ?>

    <?php if (isset($success_message)): ?>
        <div class="alert-success">
            <i class="fas fa-check-circle"></i> <?= $success_message ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="auth-form" id="registerForm">

        <div class="form-group">
            <input type="text" name="full_name" class="form-control" placeholder="Họ và tên" 
                   value="<?= htmlspecialchars($full_name ?? '') ?>" required>
        </div>

        <div class="form-group">
            <select name="gender" class="form-control" required>
                <option value="">-- Chọn giới tính --</option>
                <option value="Nam" <?= (isset($gender) && $gender=="Nam") ? 'selected' : '' ?>>Nam</option>
                <option value="Nữ" <?= (isset($gender) && $gender=="Nữ") ? 'selected' : '' ?>>Nữ</option>
                <option value="Khác" <?= (isset($gender) && $gender=="Khác") ? 'selected' : '' ?>>Khác</option>
            </select>
        </div>

        <div class="form-group">
            <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập" 
                   value="<?= htmlspecialchars($username ?? '') ?>" required minlength="3">
            <small class="form-text text-muted2">Tên đăng nhập phải có ít nhất 3 ký tự</small>
        </div>

        <div class="form-group password-group">
            <input type="password" class="form-control" id="password" name="password" 
                   placeholder="Mật khẩu" required minlength="6">
            <small class="form-text text-muted2">Mật khẩu phải có ít nhất 6 ký tự</small>
        </div>

        <div class="form-group password-group">
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                   placeholder="Xác nhận mật khẩu" required minlength="6">
        </div>

        <div class="form-group">
            <input type="email" name="email" class="form-control" placeholder="Email" 
                   value="<?= htmlspecialchars($email ?? '') ?>" required>
        </div>

        <div class="form-group">
            <input type="text" name="phone" class="form-control" placeholder="Số điện thoại" 
                   value="<?= htmlspecialchars($phone ?? '') ?>" required pattern="0[0-9]{9}" 
                   title="Số điện thoại phải có 10 số và bắt đầu bằng 0">
            <small class="form-text text-muted2">Ví dụ: 0123456789</small>
        </div>

        <div class="form-group">
            <label>Ngày sinh:</label>
            <input type="date" name="birth_date" class="form-control" 
                   value="<?= htmlspecialchars($birth_date ?? '') ?>" required 
                   max="<?= date('Y-m-d', strtotime('-13 years')) ?>">
            <small class="form-text text-muted2">Bạn phải ít nhất 13 tuổi</small>
        </div>

        <button type="submit" class="btn-auth">
            <i class="fas fa-user-plus"></i> Đăng ký
        </button>
    </form>

    <div class="auth-footer">
        Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
    </div>
</div>

<script>
// JavaScript validation bổ sung
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Kiểm tra mật khẩu
    if (password.length < 6) {
        e.preventDefault();
        alert('Mật khẩu phải có ít nhất 6 ký tự!');
        return false;
    }
    
    // Kiểm tra mật khẩu khớp
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Mật khẩu xác nhận không khớp!');
        return false;
    }
    
    // Kiểm tra số điện thoại
    const phone = document.querySelector('input[name="phone"]').value;
    const phonePattern = /^0[0-9]{9}$/;
    if (!phonePattern.test(phone)) {
        e.preventDefault();
        alert('Số điện thoại phải có 10 số và bắt đầu bằng 0!');
        return false;
    }
    
    return true;
});
</script>