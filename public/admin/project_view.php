<?php
require_once __DIR__ . '/../../src/db.php';

// auth
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$role = $_SESSION['user']['role'] ?? null; if (!$role || !in_array($role, ['admin','nhan_vien'])) { header('Location: ../index.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id<=0) { http_response_code(404); echo 'Dự án không tồn tại.'; exit; }

$proj = null;
try {
    $s = db()->prepare('SELECT p.*, u.username AS created_username, u.full_name AS created_fullname FROM projects p LEFT JOIN users u ON p.created_by = u.id WHERE p.id=:id LIMIT 1');
    $s->execute([':id'=>$id]); $proj = $s->fetch();
} catch (Exception $e) {}
if (!$proj) { http_response_code(404); echo 'Dự án không tìm thấy.'; exit; }

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Chi tiết Dự án</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>.container-lg{max-width:900px}.proj-thumb{width:100%;max-height:520px;object-fit:cover;border-radius:8px}.meta{color:#6b7280}</style>
</head>
<body class="bg-light">
  <div class="container-lg py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Chi tiết Dự án</h3>
      <div>
        <a href="projects.php" class="btn btn-outline-secondary">Quay lại danh sách</a>
        <a href="?edit=<?php echo (int)$proj['id']; ?>" class="btn btn-primary ms-2">Sửa</a>
      </div>
    </div>

    <div class="card p-3 mb-3">
      <?php if (!empty($proj['thumbnail'])): ?><img src="../uploads/projects/<?php echo htmlspecialchars($proj['thumbnail']); ?>" class="proj-thumb mb-3" alt=""><?php endif; ?>
      <h4><?php echo htmlspecialchars($proj['title']); ?></h4>
      <div class="meta mb-3">
        <div>Vị trí: <?php echo htmlspecialchars($proj['location'] ?: '-'); ?></div>
        <div>Trạng thái: <?php echo $proj['status']==='da_dang' ? '<span class="badge bg-success">Đã đăng</span>' : '<span class="badge bg-secondary">Nháp</span>'; ?></div>
        <div>Đăng bởi: <?php echo htmlspecialchars($proj['created_fullname'] ?: $proj['created_username'] ?? '-'); ?></div>
        <div>Ngày tạo: <?php echo htmlspecialchars($proj['created_at'] ?? '-'); ?></div>
      </div>
      <div>
        <h6>Mô tả</h6>
        <div><?php echo nl2br(htmlspecialchars($proj['description'])); ?></div>
      </div>
    </div>

  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
