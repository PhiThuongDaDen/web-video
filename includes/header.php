<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FunQi</title>
    <!-- Bootstrap 5 CSS -->
<!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Montserrat Fonts (phải load trước) -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;700;900&display=swap" rel="stylesheet">

<!-- Custom CSS -->
    <link rel="stylesheet" href="/FUNQI/assets/css/style.css?v=4">

</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand logo" href="/FUNQI/index.php">
                FunQi
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="/FUNQI/index.php">
                            <i class="fas fa-home"></i> Trang chủ
                        </a>
                    </li>
                    <li class="nav-item">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a class="nav-link" href="/FUNQI/upload.php">
                                <i class="fas fa-upload"></i> Upload
                            </a>
                        <?php else: ?>
                            <a class="nav-link" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#loginConfirmModal">
                                <i class="fas fa-upload"></i> Upload
                            </a>
                        <?php endif; ?>
                    </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/FUNQI/blog.php">
                                <i class="fas fa-blog"></i> Blog
                            </a>
                        </li>
                </ul>
                
                <div class="d-flex align-items-center">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Link sang profile -->
                        <a href="/FUNQI/profile.php" class="user-greeting text-decoration-none me-3">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['username']); ?>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <span class="admin-badge">ADMIN</span>
                            <?php endif; ?>
                        </a>
                        
                        <div class="btn-group">
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <a href="/FUNQI/admin/dashboard.php" class="dashboard-btn">
                                    <i class="fas fa-crown"></i> Dashboard
                                </a>
                            <?php endif; ?>
                            <a href="/FUNQI/logout.php" class="logout-btn">
                                <i class="fas fa-sign-out-alt"></i> Đăng xuất
                            </a>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="auth-btn me-2">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </a>
                        <a href="register.php" class="auth-btn">
                            <i class="fas fa-user-plus"></i> Đăng ký
                        </a>
                    <?php endif; ?>
                </div>
            </div>
    </nav>

    <!-- Modal Xác nhận -->
    <div class="modal fade" id="loginConfirmModal" tabindex="-1" aria-labelledby="loginConfirmLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="loginConfirmLabel">Thông báo</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
          </div>
          <div class="modal-body">
            Bạn không thể upload khi chưa đăng nhập. Bạn có muốn đăng nhập ngay bây giờ không?
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Không</button>
            <a href="/FUNQI/login.php" class="btn btn-primary">Có</a>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
