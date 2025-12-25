<?php
require_once __DIR__ . '/../../src/db.php';
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$role = $_SESSION['user']['role'] ?? null; if (!$role || !in_array($role, ['admin','nhan_vien'])) { header('Location: ../index.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id<=0) { http_response_code(404); echo 'Dịch vụ không tồn tại.'; exit; }

$service = null;
try {
    $s = db()->prepare('SELECT srv.*, u.username AS created_username, u.full_name AS created_fullname FROM services srv LEFT JOIN users u ON srv.created_by = u.id WHERE srv.id = :id LIMIT 1');
    $s->execute([':id'=>$id]); $service = $s->fetch();
} catch (Exception $e) {}
if (!$service) { http_response_code(404); echo 'Dịch vụ không tìm thấy.'; exit; }

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Chi tiết Dịch vụ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>.container-lg{max-width:900px}.thumb-large{width:100%;max-height:520px;object-fit:cover;border-radius:8px}.meta{color:#6b7280}</style>
</head>
<body class="bg-light">
  <div class="container-lg py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Chi tiết Dịch vụ</h3>
      <div>
        <a href="services.php" class="btn btn-outline-secondary">Quay lại danh sách</a>
        <a href="?edit=<?php echo (int)$service['id']; ?>" class="btn btn-primary ms-2">Sửa</a>
      </div>
    </div>

    <div class="card p-3 mb-3">
      <?php if (!empty($service['image'])): ?><img src="../uploads/services/<?php echo htmlspecialchars($service['image']); ?>" class="thumb-large mb-3" alt=""><?php endif; ?>
      <h4><?php echo htmlspecialchars($service['name']); ?></h4>
      <div class="meta mb-3">
        <div>Đăng bởi: <?php echo htmlspecialchars($service['created_fullname'] ?: $service['created_username'] ?? '-'); ?></div>
        <div>Ngày tạo: <?php echo htmlspecialchars($service['created_at'] ?? '-'); ?></div>
      </div>
      <div>
        <h6>Mô tả</h6>
        <div><?php echo nl2br(htmlspecialchars($service['description'])); ?></div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
