<?php
session_start();
include("../includes/db.php");
include("../includes/header.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$users_count = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$videos_count = $conn->query("SELECT COUNT(*) FROM videos")->fetch_row()[0];
$comments_count = $conn->query("SELECT COUNT(*) FROM comments")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FunQi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=7">
    <style>
        :root {
            --primary-color: #ffcc00;
            --secondary-color: #333;
            --text-muted: #6c757d;
        }
        
        body.admin-dashboard {
            background-color: #f5f5f5;
        }
        
        .dashboard-container {
            margin-top: 80px;
            padding: 30px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .dashboard-header {
            text-align: center;
            margin-bottom: 50px;
            padding: 30px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .dashboard-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }
        
        .dashboard-title i {
            margin-right: 15px;
            color: var(--primary-color);
        }
        
        .dashboard-subtitle {
            font-size: 1.1rem;
            color: var(--text-muted);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .stat-card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            margin-bottom: 25px;
            overflow: hidden;
            border: 1px solid rgba(0,0,0,0.03);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }
        
        .stat-card .card-body {
            padding: 30px 20px;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 2.2rem;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .stat-card p {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .menu-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            margin-top: 30px;
        }
        
        .menu-card {
            border-radius: 10px;
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            border-color: rgba(0,0,0,0.1);
        }
        
        .menu-link {
            display: flex;
            align-items: center;
            padding: 20px;
            text-decoration: none !important;
            color: inherit;
        }
        
        .menu-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
        }
        
        .menu-content h5 {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--secondary-color);
        }
        
        .menu-content small {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .dashboard-title {
                font-size: 2rem;
            }
            
            .stat-card .card-body {
                padding: 20px 15px;
            }
            
            .menu-link {
                padding: 15px;
            }
        }
    </style>
</head>
<body class="admin-dashboard">
    <div class="dashboard-container">
        <!-- Phần header -->
        
        
        <!-- Thống kê -->
        <div class="row">
            <div class="col-md-4">
                <div class="card stat-card bg-primary bg-gradient">
                    <div class="card-body">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3><?= number_format($users_count) ?></h3>
                        <p>Người dùng</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card stat-card bg-success bg-gradient">
                    <div class="card-body">
                        <div class="stat-icon">
                            <i class="fas fa-video"></i>
                        </div>
                        <h3><?= number_format($videos_count) ?></h3>
                        <p>Video</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card stat-card bg-info bg-gradient">
                    <div class="card-body">
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3><?= number_format($comments_count) ?></h3>
                        <p>Bình luận</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Menu quản lý -->
        <div class="menu-section">
            <h4 class="mb-4"><i class="fas fa-cog me-2"></i>Quản lý hệ thống</h4>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="menu-card">
                        <a href="manage_users.php" class="menu-link">
                            <div class="menu-icon bg-primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="menu-content">
                                <h5>Quản lý người dùng</h5>
                                <small>Xem, thêm, sửa, xóa người dùng</small>
                            </div>
                        </a>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="menu-card">
                        <a href="manage_videos.php" class="menu-link">
                            <div class="menu-icon bg-success">
                                <i class="fas fa-video"></i>
                            </div>
                            <div class="menu-content">
                                <h5>Quản lý video</h5>
                                <small>Kiểm duyệt và quản lý video</small>
                            </div>
                        </a>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="menu-card">
                        <a href="manage_comments.php" class="menu-link">
                            <div class="menu-icon bg-info">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div class="menu-content">
                                <h5>Quản lý bình luận</h5>
                                <small>Kiểm duyệt bình luận</small>
                            </div>
                        </a>
                    </div>
                </div>
                
                
            </div>
        </div>
    </div>

    <?php include("../includes/footer.php"); ?>
</body>
</html>