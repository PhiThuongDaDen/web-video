<?php
session_start();
require_once("../includes/db.php");
require_once("../includes/header.php");
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Xử lý xóa video
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    $stmt = $conn->prepare("DELETE FROM videos WHERE video_id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Đã xóa video thành công!";
    } else {
        $_SESSION['error'] = "Lỗi khi xóa video!";
    }
    header("Location: manage_videos.php");
    exit;
}

// Phân trang
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Tìm kiếm
$search = isset($_GET['search']) ? trim($conn->real_escape_string($_GET['search'])) : '';
$where = $search ? "WHERE v.title LIKE '%$search%' OR u.username LIKE '%$search%'" : '';

// Lấy dữ liệu video
$sql = "SELECT v.video_id, v.title, v.thumbnail, v.uploaded_at, u.username 
        FROM videos v 
        LEFT JOIN users u ON v.uploaded_by = u.user_id 
        $where 
        ORDER BY v.uploaded_at DESC 
        LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $offset, $per_page);
$stmt->execute();
$result = $stmt->get_result();

// Đếm tổng số video
$total_sql = "SELECT COUNT(*) 
              FROM videos v 
              LEFT JOIN users u ON v.uploaded_by = u.user_id 
              $where";
$total = $conn->query($total_sql)->fetch_row()[0];
$total_pages = ceil($total / $per_page);
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-video me-2"></i>Quản lý Video</h2>
        <a href="../admin/dashboard.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-1"></i> Quay lại
        </a>
    </div>
    
    <!-- Thông báo -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Form tìm kiếm -->
    <form method="GET" class="mb-4">
        <div class="input-group">
            <input type="text" name="search" class="form-control" placeholder="Tìm theo tiêu đề hoặc người đăng" 
                   value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary" type="submit">
                <i class="fas fa-search me-1"></i> Tìm kiếm
            </button>
            <?php if ($search): ?>
                <a href="manage_videos.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Bảng video -->
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th width="5%">ID</th>
                    <th width="25%">Tiêu đề</th>
                    <th width="20%">Thumbnail</th>
                    <th width="15%">Người đăng</th>
                    <th width="15%">Ngày đăng</th>
                    <th width="20%">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($video = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $video['video_id'] ?></td>
                        <td><?= htmlspecialchars($video['title']) ?></td>
                        <td>
                            <img src="../uploads/thumbnails/<?= htmlspecialchars($video['thumbnail']) ?>" 
                                 alt="Thumbnail" class="img-thumbnail" style="max-width: 120px;">
                        </td>
                        <td><?= htmlspecialchars($video['username']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($video['uploaded_at'])) ?></td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="../watch.php?id=<?= $video['video_id'] ?>" 
                                   class="btn btn-sm btn-info"
                                   target="_blank"
                                   title="Xem video">
                                    <i class="fas fa-play"></i>
                                </a>
                                <a href="manage_videos.php?delete=<?= $video['video_id'] ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Xóa"
                                   onclick="return confirm('Bạn chắc chắn muốn xóa video <?= htmlspecialchars($video['title']) ?>?')">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-video-slash fa-2x mb-3"></i><br>
                            Không tìm thấy video nào
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($total_pages > 1): ?>
    <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="manage_videos.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
            
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="manage_videos.php?page=1&search=<?= urlencode($search) ?>">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                    <li class="page-item disabled">
                        <span class="page-link">...</span>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="manage_videos.php?page=<?= $i ?>&search=<?= urlencode($search) ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <li class="page-item disabled">
                        <span class="page-link">...</span>
                    </li>
                <?php endif; ?>
                <li class="page-item">
                    <a class="page-link" href="manage_videos.php?page=<?= $total_pages ?>&search=<?= urlencode($search) ?>">
                        <?= $total_pages ?>
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                <a class="page-link" href="manage_videos.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<?php 
include("../includes/footer.php");
?>