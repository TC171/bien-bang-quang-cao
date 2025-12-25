<?php
require_once __DIR__ . '/../../src/db.php';

// auth
if (empty($_SESSION['user'])) {
    header('Location: login.php'); exit;
}
$role = $_SESSION['user']['role'] ?? null;
if (!$role || !in_array($role, ['admin','nhan_vien'])) {
    header('Location: ../index.php'); exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    echo 'Banner không tồn tại.'; exit;
}

$banner = null;
try {
    $stmt = db()->prepare('SELECT b.*, u.username AS created_username, u.full_name AS created_fullname FROM banners b LEFT JOIN users u ON b.created_by = u.id WHERE b.id = :id LIMIT 1');
    $stmt->execute([':id'=>$id]);
    $banner = $stmt->fetch();
} catch (Exception $e) {
    // ignore
}

if (!$banner) {
    http_response_code(404);
    echo 'Banner không tìm thấy.'; exit;
}

$positions = ['homepage_top'=>'Trang chủ - Top','homepage_side'=>'Trang chủ - Side','footer'=>'Footer','other'=>'Khác'];

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Chi tiết Banner</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>.container-lg{max-width:900px}.banner-large{width:100%;height:auto;max-height:520px;object-fit:cover;border-radius:8px}.meta{color:#6b7280}</style>
</head>
<body class="bg-light">
  <div class="container-lg py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Chi tiết Banner</h3>
      <div>
        <a href="banners.php" class="btn btn-outline-secondary">Quay lại danh sách</a>
        <a href="?edit=<?php echo (int)$banner['id']; ?>" class="btn btn-primary ms-2">Sửa banner</a>
      </div>
    </div>

    <div class="card p-3 mb-3">
      <?php if (!empty($banner['image'])): ?>
        <img src="/uploads/banners/<?php echo htmlspecialchars($banner['image']); ?>" class="banner-large mb-3" alt="">
      <?php else: ?>
        <div class="mb-3 text-muted">(Không có ảnh)</div>
      <?php endif; ?>

      <h4 class="mb-1"><?php echo htmlspecialchars($banner['title']); ?></h4>
      <div class="meta mb-3">
        <div>Vị trí: <?php echo htmlspecialchars($positions[$banner['position']] ?? ($banner['position'] ?: '-')); ?></div>
        <div>Trạng thái: <?php echo $banner['is_active'] ? '<span class="badge bg-success">Hiển thị</span>' : '<span class="badge bg-secondary">Ẩn</span>'; ?></div>
        <div>Đăng bởi: <?php echo htmlspecialchars($banner['created_fullname'] ?: $banner['created_username'] ?? '---'); ?></div>
        <div>Ngày tạo: <?php echo htmlspecialchars($banner['created_at'] ?? '-'); ?></div>
      </div>

      <div class="mb-3">
        <h6>Thông tin chi tiết</h6>
        <dl class="row">
          <dt class="col-sm-3">ID</dt><dd class="col-sm-9"><?php echo (int)$banner['id']; ?></dd>
          <dt class="col-sm-3">Tiêu đề</dt><dd class="col-sm-9"><?php echo htmlspecialchars($banner['title']); ?></dd>
          <dt class="col-sm-3">Ảnh</dt><dd class="col-sm-9"><?php echo htmlspecialchars($banner['image'] ?: '-'); ?></dd>
          <dt class="col-sm-3">Vị trí</dt><dd class="col-sm-9"><?php echo htmlspecialchars($banner['position'] ?: '-'); ?></dd>
          <dt class="col-sm-3">Trạng thái</dt><dd class="col-sm-9"><?php echo $banner['is_active'] ? 'Hiển thị' : 'Ẩn'; ?></dd>
          <dt class="col-sm-3">Người tạo</dt><dd class="col-sm-9"><?php echo htmlspecialchars($banner['created_fullname'] ?: $banner['created_username'] ?? '-'); ?></dd>
          <dt class="col-sm-3">Ngày tạo</dt><dd class="col-sm-9"><?php echo htmlspecialchars($banner['created_at'] ?? '-'); ?></dd>
        </dl>
      </div>

    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
