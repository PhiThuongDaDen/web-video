<?php
include("includes/header.php");
include("includes/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Lấy thông tin hiện tại
$stmt = $conn->prepare("SELECT username, email, full_name, phone, birth_date, gender, role 
                        FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Nếu là admin thì không được sửa
if ($user['role'] === 'admin') {
    header("Location: profile.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name  = trim($_POST['full_name']);
    $phone      = trim($_POST['phone']);
    $birth_date = $_POST['birth_date'];
    $gender     = $_POST['gender'];
    $email      = trim($_POST['email'] ?? $user['email']);

    $today = new DateTime();
    $dob   = new DateTime($birth_date);
    $age   = $today->diff($dob)->y;

    $error_message = "";

    // 1. Kiểm tra tuổi
    if ($age < 13) {
        $error_message = "Bạn phải nhập ngày sinh để có độ tuổi lớn hơn 13.";
    }

    // 2. Kiểm tra số điện thoại trùng
    if (empty($error_message)) {
        $checkPhone = $conn->prepare("SELECT user_id FROM users WHERE phone = ? AND user_id != ?");
        $checkPhone->bind_param("si", $phone, $user_id);
        $checkPhone->execute();
        $checkPhone->store_result();
        if ($checkPhone->num_rows > 0) {
            $error_message = "Số điện thoại đã có người sử dụng!";
        }
    }

    // 3. Kiểm tra email trùng
    if (empty($error_message)) {
        $checkEmail = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $checkEmail->bind_param("si", $email, $user_id);
        $checkEmail->execute();
        $checkEmail->store_result();
        if ($checkEmail->num_rows > 0) {
            $error_message = "Email đã có người sử dụng!";
        }
    }

    // 4. Update nếu không có lỗi
    if (empty($error_message)) {
        try {
            $update = $conn->prepare("UPDATE users 
                                      SET full_name=?, phone=?, birth_date=?, gender=?, email=? 
                                      WHERE user_id=?");
            $update->bind_param("sssssi", $full_name, $phone, $birth_date, $gender, $email, $user_id);
            $update->execute();

            $success_message = "Cập nhật thông tin thành công!";
            header("Location: profile.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            // Bắt lỗi duplicate key từ MySQL
            if (strpos($e->getMessage(), "Duplicate entry") !== false) {
                $error_message = "Email hoặc số điện thoại đã tồn tại!";
            } else {
                $error_message = "Có lỗi xảy ra: " . $e->getMessage();
            }
        }
    }
}

?>