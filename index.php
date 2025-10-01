<?php
include 'includes/db.php';
include 'includes/header.php';

// Xử lý các tham số đầu vào
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$limit = 20;
$offset = ($page - 1) * $limit;

// Kiểm tra nếu tìm kiếm theo hashtag (bắt đầu bằng #)
$is_hashtag_search = false;
$hashtag_name = '';

if (!empty($search) && $search[0] === '#') {
    $is_hashtag_search = true;
    $hashtag_name = substr($search, 1); // Bỏ ký tự # ở đầu
}

// Lấy top 10 hashtag nổi bật
$sql_tags = "SELECT h.hashtag_id, h.name, COUNT(vh.video_id) AS total 
             FROM hashtags h
             JOIN video_hashtags vh ON h.hashtag_id = vh.hashtag_id
             GROUP BY h.hashtag_id, h.name
             ORDER BY total DESC
             LIMIT 10";
$result_tags = $conn->query($sql_tags);

// Lấy danh sách category
$categories = [];
$res_cat = $conn->query("SELECT category_id, name_catagory FROM categories ORDER BY name_catagory ASC");
while ($r = $res_cat->fetch_assoc()) {
    $categories[] = $r;
}
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Query top video nhiều lượt xem (chỉ lấy video có views > 0)
$sql_top = "SELECT v.video_id, v.title, v.thumbnail, v.views 
            FROM videos v
            WHERE v.views > 0
            ORDER BY v.views DESC 
            LIMIT 5";
$result_top = $conn->query($sql_top);

// Xác định loại truy vấn (tìm kiếm hay danh sách thông thường)
if (!empty($search)) {
    if ($is_hashtag_search) {
        // Tìm kiếm theo hashtag cụ thể
        $sql = "SELECT SQL_CALC_FOUND_ROWS v.video_id, v.title, v.filename, 
                       v.thumbnail, v.duration, v.views, v.uploaded_at, u.username , u.full_name
                FROM videos v
                LEFT JOIN users u ON v.uploaded_by = u.user_id
                JOIN video_hashtags vh ON v.video_id = vh.video_id
                JOIN hashtags h ON vh.hashtag_id = h.hashtag_id
                WHERE h.name = ?
                ORDER BY v.uploaded_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $hashtag_name, $limit, $offset);
        $stmt->execute();
        $result_latest = $stmt->get_result();
        
        // Lấy tổng số kết quả
        $total_result = $conn->query("SELECT FOUND_ROWS() as total");
        $total_row = $total_result->fetch_assoc();
        $total_videos = $total_row['total'];
    } else {
        $sql = "SELECT SQL_CALC_FOUND_ROWS DISTINCT v.video_id, v.title, v.filename, 
                       v.thumbnail, v.duration, v.views, v.uploaded_at, u.username, u.full_name
                FROM videos v
                LEFT JOIN users u ON v.uploaded_by = u.user_id
                LEFT JOIN video_hashtags vh ON v.video_id = vh.video_id
                LEFT JOIN hashtags h ON vh.hashtag_id = h.hashtag_id
                WHERE v.title LIKE ? 
                   OR u.full_name LIKE ? 
                   OR h.name LIKE ?
                ORDER BY v.uploaded_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $conn->prepare($sql);
        $search_param = "%$search%";
        $stmt->bind_param("sssii", $search_param, $search_param, $search_param, $limit, $offset);
        $stmt->execute();
        $result_latest = $stmt->get_result();
        
        // Lấy tổng số kết quả
        $total_result = $conn->query("SELECT FOUND_ROWS() as total");
        $total_row = $total_result->fetch_assoc();
        $total_videos = $total_row['total'];
    }
    
    // Lấy video đề xuất (các video không nằm trong kết quả tìm kiếm)
    if ($is_hashtag_search) {
        $recommended_sql = "SELECT v.video_id, v.title, v.filename, v.thumbnail, 
                                   v.duration, v.views, v.uploaded_at, u.username , u.full_name
                            FROM videos v
                            LEFT JOIN users u ON v.uploaded_by = u.user_id
                            WHERE v.video_id NOT IN (
                                SELECT v2.video_id
                                FROM videos v2
                                JOIN video_hashtags vh2 ON v2.video_id = vh2.video_id
                                JOIN hashtags h2 ON vh2.hashtag_id = h2.hashtag_id
                                WHERE h2.name = ?
                            )
                            ORDER BY v.views DESC
                            LIMIT 12";
        
        $stmt_rec = $conn->prepare($recommended_sql);
        $stmt_rec->bind_param("s", $hashtag_name);
        $stmt_rec->execute();
        $result_recommended = $stmt_rec->get_result();
    } else {
        $recommended_sql = "SELECT v.video_id, v.title, v.filename, v.thumbnail, 
                                   v.duration, v.views, v.uploaded_at, u.username, u.full_name
                            FROM videos v
                            LEFT JOIN users u ON v.uploaded_by = u.user_id
                            WHERE v.video_id NOT IN (
                                SELECT DISTINCT v2.video_id
                                FROM videos v2
                                LEFT JOIN users u2 ON v2.uploaded_by = u2.user_id
                                LEFT JOIN video_hashtags vh2 ON v2.video_id = vh2.video_id
                                LEFT JOIN hashtags h2 ON vh2.hashtag_id = h2.hashtag_id
                                WHERE v2.title LIKE ? 
                                   OR u2.username LIKE ? 
                                   OR h2.name LIKE ?
                            )
                            ORDER BY v.views DESC
                            LIMIT 12";
        
        $stmt_rec = $conn->prepare($recommended_sql);
        $search_param = "%$search%";
        $stmt_rec->bind_param("sss", $search_param, $search_param, $search_param);
        $stmt_rec->execute();
        $result_recommended = $stmt_rec->get_result();
    }
} else {
    // Truy vấn danh sách video thông thường với sắp xếp
    $order_by = "v.uploaded_at DESC";
    switch ($sort) {
        case 'views':
            $order_by = "v.views DESC, v.uploaded_at DESC";
            break;
        case 'oldest':
            $order_by = "v.uploaded_at ASC";
            break;
        case 'popular':
            $order_by = "(v.views / (DATEDIFF(NOW(), v.uploaded_at) + 1)) DESC";
            break;
        default:
            $order_by = "v.uploaded_at DESC";
    }
    
$sql_latest = "SELECT DISTINCT v.video_id, v.title, v.filename, v.thumbnail, 
                      v.duration, v.views, v.uploaded_at, u.username , u.full_name
               FROM videos v
               LEFT JOIN users u ON v.uploaded_by = u.user_id
               LEFT JOIN video_categories vc ON v.video_id = vc.video_id
               LEFT JOIN categories c ON vc.category_id = c.category_id
               " . ($category_id > 0 ? "WHERE vc.category_id = ?" : "") . "
               ORDER BY $order_by
               LIMIT ? OFFSET ?";


$stmt = $conn->prepare($sql_latest);
if ($category_id > 0) {
    $stmt->bind_param("iii", $category_id, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}

    $stmt->execute();
    $result_latest = $stmt->get_result();
    
    // Đếm tổng số video
    $total_sql = "SELECT COUNT(DISTINCT v.video_id) as total
              FROM videos v
              LEFT JOIN video_categories vc ON v.video_id = vc.video_id
              " . ($category_id > 0 ? "WHERE vc.category_id = $category_id" : "");
    $total_result = $conn->query($total_sql);
    $total_row = $total_result->fetch_assoc();
    $total_videos = $total_row['total'];
}

$total_pages = ceil($total_videos / $limit);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FunQi - Trang chủ</title>
    <style>
        /* nut back to otp */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background-color: #FFA500;
            color: #000;
            border-radius: 50%;
            border-width: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transform: translateY(20px);
        }
        
        .back-to-top.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .back-to-top:hover {
            background-color: #000;
            color: #FFA500;
            transform: translateY(-5px);
        }
    </style>
</head>
<body>

<div style="padding-top:25px;" class="container">

  <!-- FORM TÌM KIẾM -->
  <form method="GET" class="search-filter-form">
    <div class="search-container">
      <input type="text" name="search" placeholder="Tìm kiếm video hoặc tên người đăng..."
             value="<?= htmlspecialchars($search) ?>" class="search-input">
      <button type="submit" class="btn-search">
        <i class="fas fa-search"></i>
      </button>
      <?php if (!empty($search)): ?>
        <a href="index.php" class="btn-reset">
          <i></i> Huỷ tìm kiếm
        </a>
      <?php endif; ?>
    </div>
  </form>

  <!-- BỘ LỌC VÀ SẮP XẾP -->
  <?php if (empty($search)): ?>
  <div class="filter-container" style="margin: 15px 0; display: flex; align-items: center; gap: 10px;">
    <form method="get" class="filter-form">
    <label style="font-weight: 500" for="category_id">Lọc theo thể loại:</label>
    <select class="sap-xep-dropdown" name="category_id" id="category_id" onchange="this.form.submit()">
        <option value="0">Tất cả</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>" <?= $cat['category_id'] == $category_id ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name_catagory']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

    <label style="margin: 0; font-weight: 500;">Sắp xếp theo:</label>
    <select class="sap-xep-dropdown" name="sort" onchange="window.location.href='index.php?<?= http_build_query(array_merge($_GET, ['sort' => '__VALUE__', 'page' => 1])) ?>'.replace('__VALUE__', this.value)">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
      <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
      <option value="views" <?= $sort === 'views' ? 'selected' : '' ?>>Lượt xem nhiều</option>
      <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Phổ biến</option>
    </select>
  </div>
  <?php endif; ?>

  <!-- HASHTAG NỔI BẬT -->
  <?php if ($result_tags && $result_tags->num_rows > 0): ?>
    <h2 class="section-title">Hashtag nổi bật</h2>
    <div class="hashtag-list">
      <?php while($tag = $result_tags->fetch_assoc()): ?>
        <a href="index.php?search=<?= urlencode('#' . $tag['name']) ?>" class="hashtag-item">
          #<?= htmlspecialchars($tag['name']) ?> 
          <span class="tag-count">(<?= $tag['total'] ?>)</span>
        </a>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

  <!-- THÔNG BÁO KẾT QUẢ TÌM KIẾM -->
  <?php if (!empty($search)): ?>
    <div class="search-results-header">
      <h2 class="section-title">
        Kết quả tìm kiếm cho "<?= htmlspecialchars($search) ?>"
        <span class="result-count">(<?= $total_videos ?> kết quả)</span>
      </h2>
    </div>
  <?php endif; ?>

  <!-- KẾT QUẢ TÌM KIẾM (nếu có) -->
  <?php if (!empty($search) && isset($result_latest)): ?>
    <div class="video-grid">
      <?php if ($result_latest->num_rows > 0): ?>
        <?php while($row = $result_latest->fetch_assoc()): ?>
          <div class="video-card">
            <a href="watch.php?id=<?= $row['video_id'] ?>" class="video-link">
              <div class="thumbnail-container">
                <img src="uploads/thumbnails/<?= htmlspecialchars($row['thumbnail']) ?>" 
                     alt="<?= htmlspecialchars($row['title']) ?>" 
                     class="thumbnail-img"
                     onerror="this.src='assets/placeholder-thumbnail.jpg'">
                <span class="duration-badge"><?= htmlspecialchars($row['duration']) ?></span>
                <span class="views-badge">
                  <i class="fas fa-eye"></i> <?= number_format($row['views']) ?>
                </span>
              </div>
              <div class="video-info">
                <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
                <div class="d-flex justify-content-between">
                  <span class="user-info text-muted">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($row['full_name'] ?? 'Ẩn danh') ?>
                  </span>
                  <span class="date-info text-muted">
                    <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($row['uploaded_at'])) ?>
                  </span>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="no-results">
          <i class="fa-3x"></i>
          <h3>Không tìm thấy video nào</h3>
          <p>Hãy thử tìm kiếm với từ khóa khác hoặc xem các video phổ biến của chúng tôi.</p>
        </div>
      <?php endif; ?>
    </div>
    
    <!-- VIDEO ĐỀ XUẤT (chỉ hiển thị khi có tìm kiếm) -->
    <?php if ($result_latest->num_rows > 0 && $result_recommended && $result_recommended->num_rows > 0): ?>
      <h2 class="section-title" style="margin-top: 40px;">Có thể bạn quan tâm</h2>
      <div class="video-grid">
        <?php while($row = $result_recommended->fetch_assoc()): ?>
          <div class="video-card">
            <a href="watch.php?id=<?= $row['video_id'] ?>" class="video-link">
              <div class="thumbnail-container">
                <img src="uploads/thumbnails/<?= htmlspecialchars($row['thumbnail']) ?>" 
                     alt="<?= htmlspecialchars($row['title']) ?>" 
                     class="thumbnail-img"
                     onerror="this.src='assets/placeholder-thumbnail.jpg'">
                <span class="duration-badge"><?= htmlspecialchars($row['duration']) ?></span>
                <span class="views-badge">
                  <i class="fas fa-eye"></i> <?= number_format($row['views']) ?>
                </span>
              </div>
              <div class="video-info">
                <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
                <div class="d-flex justify-content-between">
                  <span class="user-info text-muted">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($row['full_name'] ?? 'Ẩn danh') ?>
                  </span>
                  <span class="date-info text-muted">
                    <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($row['uploaded_at'])) ?>
                  </span>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- TOP 5 VIDEO (chỉ hiển thị khi không có tìm kiếm) -->
  <?php if (empty($search) && $result_top && $result_top->num_rows > 0): ?>
    <h2 class="section-title">Video được xem nhiều nhất</h2>
    <div class="top-video-grid">
      <?php while($row = $result_top->fetch_assoc()): ?>
        <div class="video-card">
          <a href="watch.php?id=<?= $row['video_id'] ?>" class="video-link">
            <div class="thumbnail-container">
              <img src="uploads/thumbnails/<?= htmlspecialchars($row['thumbnail']) ?>" 
                   alt="<?= htmlspecialchars($row['title']) ?>" 
                   class="thumbnail-img"
                   onerror="this.src='assets/placeholder-thumbnail.jpg'">
              <span class="views-badge">
                <i class="fas fa-eye"></i> <?= number_format($row['views']) ?>
              </span>
            </div>
            <div class="video-info text-center">
              <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
            </div>
          </a>
        </div>
      <?php endwhile; ?>
    </div>
  <?php elseif (empty($search)): ?>
    <h2 class="section-title">Video được xem nhiều nhất</h2>
    <p class="text-muted">Chưa có video nào được xem nhiều.</p>
  <?php endif; ?>

  <!-- DANH SÁCH VIDEO MỚI NHẤT (chỉ hiển thị khi không có tìm kiếm) -->
  <?php if (empty($search)): ?>
    <h2 class="section-title">
      <?php 
      switch($sort) {
        case 'views': echo 'Video có lượt xem nhiều nhất'; break;
        case 'oldest': echo 'Video cũ nhất'; break;
        case 'popular': echo 'Video phổ biến'; break;
        default: echo 'Video mới nhất';
      }
      ?>
    </h2>
    <div class="video-grid">
      <?php if ($result_latest && $result_latest->num_rows > 0): ?>
        <?php while($row = $result_latest->fetch_assoc()): ?>
          <div class="video-card">
            <a href="watch.php?id=<?= $row['video_id'] ?>" class="video-link">
              <div class="thumbnail-container">
                <img src="uploads/thumbnails/<?= htmlspecialchars($row['thumbnail']) ?>" 
                     alt="<?= htmlspecialchars($row['title']) ?>" 
                     class="thumbnail-img"
                     onerror="this.src='assets/placeholder-thumbnail.jpg'">
                <span class="duration-badge"><?= htmlspecialchars($row['duration']) ?></span>
                <span class="views-badge">
                  <i class="fas fa-eye"></i> <?= number_format($row['views']) ?>
                </span>
              </div>
              <div class="video-info">
                <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
                <div class="d-flex justify-content-between">
                  <span class="user-info text-muted2">
                    <i class="fas "></i> <?= htmlspecialchars($row['full_name'] ?? 'Ẩn danh') ?>
                  </span>
                  <span class="date-info text-muted2">
                    <i class="fas "></i> <?= date('d/m/Y', strtotime($row['uploaded_at'])) ?>
                  </span>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <p class="text-muted">Chưa có video nào.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- PHÂN TRANG -->
  <?php if ($total_pages > 1): ?>
    <div class="pagination" style="margin:20px 0; text-align:center;">
      <?php if ($page > 1): ?>
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="btn-prev">⬅</a>
      <?php endif; ?>

      <?php 

      $start_page = max(1, $page - 2);
      $end_page = min($total_pages, $page + 2);
      
      if ($start_page > 1): ?>
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="btn-page">1</a>
        <?php if ($start_page > 2): ?>
          <span class="pagination-ellipsis">...</span>
        <?php endif; ?>
      <?php endif; ?>

      <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
           class="btn-page <?= ($i == $page) ? 'active' : '' ?>">
           <?= $i ?>
        </a>
      <?php endfor; ?>

      <?php if ($end_page < $total_pages): ?>
        <?php if ($end_page < $total_pages - 1): ?>
          <span class="pagination-ellipsis">...</span>
        <?php endif; ?>
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="btn-page"><?= $total_pages ?></a>
      <?php endif; ?>

      <?php if ($page < $total_pages): ?>
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="btn-next">➡</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<!-- Nút Back to Top -->
<button class="back-to-top" id="backToTop" title="Lên đầu trang">
    <i class="fas fa-arrow-up"></i>
</button>

<script>
// Xử lý nút Back to Top
const backToTopButton = document.getElementById('backToTop');

// Hiển thị/nẩy nút khi cuộn trang
window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        backToTopButton.classList.add('show');
    } else {
        backToTopButton.classList.remove('show');
    }
});

// Cuộn lên đầu trang khi click
backToTopButton.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>