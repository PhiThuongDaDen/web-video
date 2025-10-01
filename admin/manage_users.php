<?php
session_start();
require_once("../includes/db.php");

// ⚡ Xử lý AJAX: trả về JSON thông tin user - PHẢI ĐẶT TRƯỚC MỌI OUTPUT
if (isset($_GET['get_user_details']) && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);

    $sql = "SELECT 
                u.user_id, u.username, u.email, u.full_name, u.phone, 
                u.birth_date, u.gender, u.role, u.created_at,
                COUNT(DISTINCT v.video_id) as video_count,
                COUNT(DISTINCT c.comment_id) as comment_count
            FROM users u
            LEFT JOIN videos v ON u.user_id = v.uploaded_by
            LEFT JOIN comments c ON u.user_id = c.user_id
            WHERE u.user_id = ?
            GROUP BY u.user_id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($user);
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'User not found']);
    }
    exit;
}

// ✅ Kiểm tra quyền admin (sau khi xử lý AJAX)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once("../includes/header.php");

// Xử lý các hành động
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Xóa người dùng
    if (isset($_GET['delete'])) {
        $id = intval($_GET['delete']);
        
        if ($id === $_SESSION['user_id']) {
            $_SESSION['error'] = "Bạn không thể xóa chính mình!";
        } else {
            // Bắt đầu transaction
            $conn->begin_transaction();
            
            try {
                // 1. Xóa tất cả bình luận của người dùng
                $stmt1 = $conn->prepare("DELETE FROM comments WHERE user_id = ?");
                $stmt1->bind_param("i", $id);
                $stmt1->execute();
                
                // 2. Lấy danh sách video của người dùng để xóa file
               $stmt2 = $conn->prepare("SELECT filename, thumbnail FROM videos WHERE uploaded_by = ?");
                $stmt2->bind_param("i", $id);
                $stmt2->execute();
                $video_result = $stmt2->get_result();
                
                // 3. Xóa tất cả video của người dùng (bao gồm cả file vật lý)
                $stmt3 = $conn->prepare("DELETE FROM videos WHERE uploaded_by = ?");
                $stmt3->bind_param("i", $id);
                $stmt3->execute();
                
                // 4. Xóa người dùng
                $stmt4 = $conn->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt4->bind_param("i", $id);
                $stmt4->execute();
                
                // 5. Xóa file video và thumbnail vật lý
                while ($video = $video_result->fetch_assoc()) {
                    $video_path = "../uploads/videos/" . $video['filename'];
                    $thumb_path = "../uploads/thumbnails/" . $video['thumbnail'];
                    
                    if (file_exists($video_path)) {
                        unlink($video_path);
                    }
                    if (file_exists($thumb_path)) {
                        unlink($thumb_path);
                    }
                }
                
                // Commit transaction
                $conn->commit();
                
                $_SESSION['message'] = "Đã xóa người dùng và tất cả dữ liệu liên quan thành công!";
                
            } catch (Exception $e) {
                // Rollback nếu có lỗi
                $conn->rollback();
                $_SESSION['error'] = "Lỗi khi xóa người dùng: " . $e->getMessage();
            }
        }
        header("Location: manage_users.php");
        exit;
    }

    // Thăng cấp admin
    if (isset($_GET['promote'])) {
        $id = intval($_GET['promote']);
        
        $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Đã thăng cấp người dùng thành admin!";
        } else {
            $_SESSION['error'] = "Lỗi khi thăng cấp người dùng!";
        }
        header("Location: manage_users.php");
        exit;
    }
}

// Phân trang
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Tìm kiếm
$search = isset($_GET['search']) ? trim($conn->real_escape_string($_GET['search'])) : '';
$where = $search ? "WHERE u.username LIKE '%$search%' OR u.email LIKE '%$search%'" : '';

// Lấy dữ liệu người dùng với số lượng video và bình luận
$sql = "SELECT 
            u.user_id, 
            u.username, 
            u.email, 
            u.role, 
            u.created_at,
            COUNT(DISTINCT v.video_id) as video_count,
            COUNT(DISTINCT c.comment_id) as comment_count
        FROM users u
        LEFT JOIN videos v ON u.user_id = v.uploaded_by
        LEFT JOIN comments c ON u.user_id = c.user_id
        $where 
        GROUP BY u.user_id
        ORDER BY u.created_at DESC 
        LIMIT ?, ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $offset, $per_page);
$stmt->execute();
$result = $stmt->get_result();

// Đếm tổng số người dùng (cần query riêng vì có GROUP BY)
$count_sql = "SELECT COUNT(DISTINCT u.user_id) FROM users u $where";
$total = $conn->query($count_sql)->fetch_row()[0];
$total_pages = ceil($total / $per_page);
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users me-2"></i>Quản lý người dùng</h2>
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
            <input type="text" name="search" class="form-control" placeholder="Tìm theo username hoặc email" 
                   value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary" type="submit">
                <i class="fas fa-search me-1"></i> Tìm kiếm
            </button>
            <?php if ($search): ?>
                <a href="manage_users.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Bảng người dùng -->
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th width="5%">ID</th>
                    <th width="15%">Username</th>
                    <th width="20%">Email</th>
                    <th width="10%">Role</th>
                    <th width="10%">Video</th>
                    <th width="10%">Bình luận</th>
                    <th width="15%">Ngày tạo</th>
                    <th width="15%">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($user = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $user['user_id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <span class="badge bg-<?= $user['role'] === 'admin' ? 'warning text-dark' : 'secondary' ?>">
                                <?= $user['role'] ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-info">
                                <i class="fas fa-video me-1"></i><?= $user['video_count'] ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-success">
                                <i class="fas fa-comment me-1"></i><?= $user['comment_count'] ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                        <td>
                            <div class="btn-group" role="group">
                                <!-- Nút xem chi tiết -->
                                <button type="button" class="btn btn-sm btn-info view-details" 
                                        data-user-id="<?= $user['user_id'] ?>" 
                                        title="Xem chi tiết">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <?php if ($user['role'] !== 'admin'): ?>
                                    <a href="manage_users.php?promote=<?= $user['user_id'] ?>" 
                                       class="btn btn-sm btn-success" 
                                       title="Thăng làm admin"
                                       onclick="return confirm('Thăng cấp <?= htmlspecialchars($user['username']) ?> thành admin?')">
                                        <i class="fas fa-user-shield"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                    <a href="manage_users.php?delete=<?= $user['user_id'] ?>" 
                                       class="btn btn-sm btn-danger" 
                                       title="Xóa"
                                       onclick="return confirm('Bạn chắc chắn muốn xóa tài khoản <?= htmlspecialchars($user['username']) ?>? Tất cả video và bình luận của người dùng này cũng sẽ bị xóa vĩnh viễn!')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-secondary" disabled>
                                        <i class="fas fa-user"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="fas fa-user-slash fa-2x mb-3"></i><br>
                            Không tìm thấy người dùng nào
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
                <a class="page-link" href="manage_users.php?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
            
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="manage_users.php?page=1&search=<?= urlencode($search) ?>">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                    <li class="page-item disabled">
                        <span class="page-link">...</span>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="manage_users.php?page=<?= $i ?>&search=<?= urlencode($search) ?>">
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
                    <a class="page-link" href="manage_users.php?page=<?= $total_pages ?>&search=<?= urlencode($search) ?>">
                        <?= $total_pages ?>
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                <a class="page-link" href="manage_users.php?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>


<!-- Modal xem chi tiết người dùng -->
<div class="modal fade" id="userDetailModal" tabindex="-1" aria-labelledby="userDetailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background-color: #FFA500; ">
        <h5 class="modal-title" id="userDetailModalLabel">Chi tiết người dùng</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-6">
            <p><b>ID:</b> <span id="detail-user-id">-</span></p>
            <p><b>Username:</b> <span id="detail-username">-</span></p>
            <p><b>Email:</b> <span id="detail-email">-</span></p>
            <p><b>Họ tên:</b> <span id="detail-fullname">-</span></p>
          </div>
          <div class="col-md-6">
            <p><b>Điện thoại:</b> <span id="detail-phone">-</span></p>
            <p><b>Ngày sinh:</b> <span id="detail-birthdate">-</span></p>
            <p><b>Giới tính:</b> <span id="detail-gender">-</span></p>
            <p><b>Vai trò:</b> <span id="detail-role">-</span></p>
          </div>
        </div>
        <hr>
        <p><b>Số video:</b> <span class="badge bg-info" id="detail-video-count">0</span></p>
        <p><b>Số bình luận:</b> <span class="badge bg-success" id="detail-comment-count">0</span></p>
        <p><b>Ngày tạo:</b> <span id="detail-created-at">-</span></p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
      </div>
    </div>
  </div>
</div>


<script>
document.querySelectorAll('.view-details').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.userId;
        loadUserDetails(userId);
    });
});

function loadUserDetails(userId) {
    fetch(`manage_users.php?get_user_details=1&id=${userId}`)
        .then(res => {
            if (!res.ok) {
                throw new Error('Network response was not ok');
            }
            return res.json();
        })
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }

            console.log('User data:', data); // Debug: kiểm tra dữ liệu nhận được
            
            // Gán dữ liệu vào modal
            document.getElementById('detail-user-id').textContent = data.user_id;
            document.getElementById('detail-username').textContent = data.username;
            document.getElementById('detail-email').textContent = data.email;
            document.getElementById('detail-fullname').textContent = data.full_name || 'Chưa cập nhật';
            document.getElementById('detail-phone').textContent = data.phone || 'Chưa cập nhật';
            document.getElementById('detail-birthdate').textContent = data.birth_date || 'Chưa cập nhật';
            document.getElementById('detail-gender').textContent = data.gender || 'Chưa cập nhật';
            document.getElementById('detail-role').textContent = data.role;
            document.getElementById('detail-video-count').textContent = data.video_count || 0;
            document.getElementById('detail-comment-count').textContent = data.comment_count || 0;
            document.getElementById('detail-created-at').textContent = data.created_at || 'Chưa cập nhật';

            // Mở modal
            const modal = new bootstrap.Modal(document.getElementById('userDetailModal'));
            modal.show();
        })
        .catch(err => {
            console.error("Fetch error:", err);
            alert("Không thể tải thông tin chi tiết user: " + err.message);
        });
}
</script>

<?php 
include("../includes/footer.php");
?>