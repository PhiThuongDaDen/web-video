<?php
include 'includes/db.php';
include 'includes/header.php';

// Lấy tham số GET
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$sort   = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

$limit  = 9; // 9 bài mỗi trang (3 x 3 grid)
$offset = ($page - 1) * $limit;

// Lấy danh sách category từ blog_categories
$categories = [];
$res_cat = $conn->query("SELECT category_id, name FROM blog_categories ORDER BY name ASC");
while ($r = $res_cat->fetch_assoc()) {
    $categories[] = $r;
}

// Sắp xếp
$order_by = "b.created_at DESC";
switch ($sort) {
    case 'oldest': $order_by = "b.created_at ASC"; break;
    case 'popular': $order_by = "(CHAR_LENGTH(b.content)) DESC"; break; // ví dụ: nội dung dài hơn = phổ biến
    default: $order_by = "b.created_at DESC";
}

// Query bài viết (có thumbnail)
$sql = "SELECT SQL_CALC_FOUND_ROWS b.blog_id, b.title, b.content, b.thumbnail, b.created_at, 
               u.username, u.full_name, c.name AS category_name
        FROM blogs b
        JOIN users u ON b.user_id = u.user_id
        LEFT JOIN blog_categories c ON b.category_id = c.category_id
        WHERE (b.title LIKE ? OR u.full_name LIKE ?)
        " . ($category_id > 0 ? "AND b.category_id = ? " : "") . "
        ORDER BY $order_by
        LIMIT ? OFFSET ?";

$search_param = "%$search%";
if ($category_id > 0) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiii", $search_param, $search_param, $category_id, $limit, $offset);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssii", $search_param, $search_param, $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Tổng số bài viết
$total_result = $conn->query("SELECT FOUND_ROWS() as total");
$total_row = $total_result->fetch_assoc();
$total_blogs = $total_row['total'];
$total_pages = ceil($total_blogs / $limit);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>FunQi - Blog</title>
</head>
<body>

<div style="padding-top:25px;" class="container">

  <!-- FORM TÌM KIẾM -->
  <form method="GET" class="search-filter-form">
    <div class="search-container">
      <input type="text" name="search" placeholder="Tìm kiếm bài viết hoặc tác giả..."
             value="<?= htmlspecialchars($search) ?>" class="search-input">
      <button type="submit" class="btn-search"><i class="fas fa-search"></i></button>
      <?php if (!empty($search)): ?>
        <a href="blog.php" class="btn-reset">Huỷ tìm kiếm</a>
      <?php endif; ?>
    </div>
  </form>

   <!-- NÚT VIẾT BLOG MỚI (luôn hiển thị) -->
  <div style="margin: 15px 0;">
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="blog_create.php" class="btn btn-primary">
        <i class="fas fa-pen"></i> Viết blog mới
      </a>
    <?php else: ?>
      <a href="javascript:void(0);" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#loginBlogModal">
        <i class="fas fa-pen"></i> Viết blog mới
      </a>
    <?php endif; ?>
  </div>

  <!-- BỘ LỌC VÀ SẮP XẾP -->
  <div class="filter-container" style="margin: 15px 0; display: flex; align-items: center; gap: 10px;">
    <form method="get" class="filter-form">
      <label style="font-weight: 500" for="category_id">Lọc theo thể loại:</label>
      <select class="sap-xep-dropdown" name="category_id" id="category_id" onchange="this.form.submit()">
          <option value="0">Tất cả</option>
          <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['category_id'] ?>" <?= $cat['category_id'] == $category_id ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['name']) ?>
              </option>
          <?php endforeach; ?>
      </select>
      <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
    </form>

    <label style="margin: 0; font-weight: 500;">Sắp xếp theo:</label>
    <select class="sap-xep-dropdown" name="sort" onchange="window.location.href='blog.php?<?= http_build_query(array_merge($_GET, ['sort' => '__VALUE__', 'page' => 1])) ?>'.replace('__VALUE__', this.value)">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
      <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
      <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Phổ biến</option>
    </select>
  </div>

  <!-- DANH SÁCH BÀI VIẾT -->
  <h2 class="section-title">Danh sách bài viết</h2>
  <div class="video-grid">
    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="video-card">
          <a href="blog_detail.php?id=<?= $row['blog_id'] ?>" class="video-link">
            <div class="thumbnail-container">
              <?php if (!empty($row['thumbnail'])): ?>
                <img src="uploads/blog_thumbnails/<?= htmlspecialchars($row['thumbnail']) ?>" 
                     alt="<?= htmlspecialchars($row['title']) ?>" 
                     class="thumbnail-img"
                     onerror="this.src='assets/placeholder-thumbnail.jpg'">
              <?php else: ?>
                <img src="assets/placeholder-thumbnail.jpg" 
                     alt="<?= htmlspecialchars($row['title']) ?>" 
                     class="thumbnail-img">
              <?php endif; ?>
            </div>
            <div class="video-info">
              <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
              <div class="d-flex justify-content-between">
                <span class="user-info text-muted">
                  <i class="fas fa-user"></i> <?= htmlspecialchars($row['full_name'] ?? $row['username']) ?>
                </span>
                <span class="date-info text-muted">
                  <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($row['created_at'])) ?>
                </span>
              </div>
              <?php if (!empty($row['category_name'])): ?>
                <span class="badge bg-secondary"><?= htmlspecialchars($row['category_name']) ?></span>
              <?php endif; ?>
            </div>
          </a>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="text-muted">Chưa có bài viết nào.</p>
    <?php endif; ?>
  </div>

  <!-- PHÂN TRANG -->
  <?php if ($total_pages > 1): ?>
    <div class="pagination" style="margin:20px 0; text-align:center;">
      <?php if ($page > 1): ?>
        <a href="blog.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="btn-prev">⬅</a>
      <?php endif; ?>

      <?php 
      $start_page = max(1, $page - 2);
      $end_page   = min($total_pages, $page + 2);
      if ($start_page > 1): ?>
        <a href="blog.php?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="btn-page">1</a>
        <?php if ($start_page > 2): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
      <?php endif; ?>

      <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
        <a href="blog.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
           class="btn-page <?= ($i == $page) ? 'active' : '' ?>">
           <?= $i ?>
        </a>
      <?php endfor; ?>

      <?php if ($end_page < $total_pages): ?>
        <?php if ($end_page < $total_pages - 1): ?><span class="pagination-ellipsis">...</span><?php endif; ?>
        <a href="blog.php?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="btn-page"><?= $total_pages ?></a>
      <?php endif; ?>

      <?php if ($page < $total_pages): ?>
        <a href="blog.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="btn-next">➡</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<!-- Modal thông báo khi chưa đăng nhập -->
<div class="modal fade" id="loginBlogModal" tabindex="-1" aria-labelledby="loginBlogLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="loginBlogLabel">Thông báo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body">
        Bạn cần đăng nhập để viết bài viết mới. Bạn có muốn đăng nhập ngay bây giờ không?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Không</button>
        <a href="login.php" class="btn btn-primary">Có</a>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
