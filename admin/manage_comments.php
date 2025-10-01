<?php
session_start();
require_once("../includes/db.php");
require_once("../includes/header.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Xử lý xóa bình luận
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    $stmt = $conn->prepare("DELETE FROM comments WHERE comment_id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Đã xóa bình luận thành công!";
    } else {
        $_SESSION['error'] = "Lỗi khi xóa bình luận!";
    }
    header("Location: manage_comments.php");
    exit;
}

// Phân trang
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Tìm kiếm
$search = isset($_GET['search']) ? trim($conn->real_escape_string($_GET['search'])) : '';
$where = $search ? "WHERE c.content LIKE '%$search%' OR u.username LIKE '%$search%' OR v.title LIKE '%$search%'" : '';

// Lấy dữ liệu bình luận
$sql = "SELECT c.comment_id, c.content, c.created_at, u.username, v.title, v.video_id 
        FROM comments c 
        LEFT JOIN users u ON c.user_id = u.user_id 
        LEFT JOIN videos v ON c.video_id = v.video_id 
        $where 
        ORDER BY c.created_at DESC 
        LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $offset, $per_page);
$stmt->execute();
$result = $stmt->get_result();

// Đếm tổng số comment
$count_sql = "
    SELECT COUNT(DISTINCT c.comment_id)
    FROM comments c
    LEFT JOIN users u ON c.user_id = u.user_id
    LEFT JOIN videos v ON c.video_id = v.video_id
    $where
";
$total = $conn->query($count_sql)->fetch_row()[0];
$total_pages = ceil($total / $per_page);
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-comments me-2"></i>Quản lý Bình luận</h2>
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
            <input type="text" name="search" class="form-control" placeholder="Tìm theo nội dung, tên user hoặc video" 
                   value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary" type="submit">
                <i class="fas fa-search me-1"></i> Tìm kiếm
            </button>
            <?php if ($search): ?>
                <a href="manage_comments.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Bảng bình luận -->
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th width="5%">ID</th>
                    <th width="20%">Video</th>
                    <th width="15%">User</th>
                    <th width="40%">Nội dung</th>
                    <th width="10%">Ngày</th>
                    <th width="10%">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($comment = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $comment['comment_id'] ?></td>
                        <td>
                            <a href="../watch.php?id=<?= $comment['video_id'] ?>" target="_blank" class="text-decoration-none">
                                <i class="fas fa-video me-1"></i>
                                <?= htmlspecialchars(mb_substr($comment['title'], 0, 20)) ?>...
                            </a>
                        </td>
                        <td><?= htmlspecialchars($comment['username']) ?></td>
                        <td><?= htmlspecialchars(mb_substr($comment['content'], 0, 50)) ?>...</td>
                        <td><?= date('d/m/Y', strtotime($comment['created_at'])) ?></td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="manage_comments.php?delete=<?= $comment['comment_id'] ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Xóa"
                                   onclick="return confirm('Bạn chắc chắn muốn xóa bình luận này?')">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-comment-slash fa-2x mb-3"></i><br>
                            Không tìm thấy bình luận nào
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
                <a class="page-link" href="manage_comments.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
            
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="manage_comments.php?page=1&search=<?= urlencode($search) ?>">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                    <li class="page-item disabled">
                        <span class="page-link">...</span>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="manage_comments.php?page=<?= $i ?>&search=<?= urlencode($search) ?>">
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
                    <a class="page-link" href="manage_comments.php?page=<?= $total_pages ?>&search=<?= urlencode($search) ?>">
                        <?= $total_pages ?>
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                <a class="page-link" href="manage_comments.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">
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