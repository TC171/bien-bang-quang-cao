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

$error = '';
$success = '';

$uploadDir = __DIR__ . '/../uploads/banners';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

// save banner (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $title = trim($_POST['title'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $created_by = $_SESSION['user']['id'] ?? null;

    if ($title === '') {
        $error = 'Tiêu đề không được để trống.';
    } else {
        // handle upload
        $imageName = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['image']['tmp_name'];
            $orig = basename($_FILES['image']['name']);
            $ext = pathinfo($orig, PATHINFO_EXTENSION);
            $imageName = time() . '_' . bin2hex(random_bytes(6)) . ($ext?'.'.$ext:'');
            $dest = $uploadDir . '/' . $imageName;
            if (!move_uploaded_file($tmp, $dest)) {
                $error = 'Không thể lưu file ảnh.';
            }
        }

        if (!$error) {
            try {
                if ($id > 0) {
                    // update - keep image if not uploaded
                    if ($imageName) {
                        $stmt = db()->prepare('UPDATE banners SET title=:t, image=:img, position=:pos, is_active=:act WHERE id=:id');
                        $stmt->execute([':t'=>$title,':img'=>$imageName,':pos'=>$position,':act'=>$is_active,':id'=>$id]);
                    } else {
                        $stmt = db()->prepare('UPDATE banners SET title=:t, position=:pos, is_active=:act WHERE id=:id');
                        $stmt->execute([':t'=>$title,':pos'=>$position,':act'=>$is_active,':id'=>$id]);
                    }
                    $success = 'Cập nhật banner thành công.';
                } else {
                    $stmt = db()->prepare('INSERT INTO banners (title,image,position,is_active,created_by,created_at) VALUES (:t,:img,:pos,:act,:cb,NOW())');
                    $stmt->execute([':t'=>$title,':img'=>$imageName,':pos'=>$position,':act'=>$is_active,':cb'=>$created_by]);
                    $success = 'Tạo banner mới thành công.';
                }
            } catch (Exception $e) {
                $error = 'Lỗi cơ sở dữ liệu: ' . $e->getMessage();
            }
        }
    }
}

// delete
if (isset($_GET['delete'])) {
  $did = (int)$_GET['delete'];
  if ($did>0) {
    try {
      // remove image file if exists
      $stmt = db()->prepare('SELECT image FROM banners WHERE id=:id');
      $stmt->execute([':id'=>$did]);
      $r = $stmt->fetch();
      if ($r && !empty($r['image'])) {
        $f = $uploadDir . '/' . $r['image'];
        if (is_file($f)) @unlink($f);
      }
      $stmt = db()->prepare('DELETE FROM banners WHERE id = :id');
      $stmt->execute([':id'=>$did]);
      $success = 'Xoá banner thành công.';
    } catch (Exception $e) {
      $error = 'Không thể xoá: ' . $e->getMessage();
    }
  }
}

// toggle visibility
if (isset($_GET['toggle'])) {
  $tid = (int)$_GET['toggle'];
  if ($tid>0) {
    try {
      $stmt = db()->prepare('SELECT is_active FROM banners WHERE id=:id');
      $stmt->execute([':id'=>$tid]);
      $r = $stmt->fetch();
      if ($r) {
        $new = $r['is_active'] ? 0 : 1;
        $u = db()->prepare('UPDATE banners SET is_active=:a WHERE id=:id');
        $u->execute([':a'=>$new,':id'=>$tid]);
        $success = $new ? 'Đã hiển thị banner.' : 'Đã ẩn banner.';
      }
    } catch (Exception $e) {
      $error = 'Không thể thay đổi trạng thái: ' . $e->getMessage();
    }
  }
}

// Filters, search and pagination
$q = trim($_GET['q'] ?? '');
$positionFilter = trim($_GET['position'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)($_GET['per_page'] ?? 10);
if ($perPage <= 0) $perPage = 10;
if ($perPage > 100) $perPage = 100;

$where = [];
$params = [];
if ($q !== '') {
  $where[] = '(title LIKE :q OR position LIKE :q)';
  $params[':q'] = '%' . $q . '%';
}
if ($positionFilter !== '') {
  $where[] = 'position = :pos';
  $params[':pos'] = $positionFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// total count
$total = 0;
try {
  $countStmt = db()->prepare("SELECT COUNT(*) as c FROM banners $whereSql");
  $countStmt->execute($params);
  $total = (int)$countStmt->fetchColumn();
} catch (Exception $e) {
  $error = $error ?: 'Bảng `banners` chưa tồn tại hoặc lỗi DB.';
}

$totalPages = $perPage ? max(1, (int)ceil($total / $perPage)) : 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// fetch list with active first
$banners = [];
try {
  $sql = "SELECT id,title,image,position,is_active,created_by,created_at FROM banners $whereSql ORDER BY is_active DESC, created_at DESC LIMIT :offset, :limit";
  $stmt = db()->prepare($sql);
  foreach ($params as $k=>$v) $stmt->bindValue($k, $v, PDO::PARAM_STR);
  $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
  $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
  $stmt->execute();
  $banners = $stmt->fetchAll();
} catch (Exception $e) {
  $error = $error ?: 'Bảng `banners` chưa tồn tại hoặc lỗi DB.';
}

// active banners (where is_active=1) - separate query for overview
$activeBanners = [];
try {
  $abSt = db()->query('SELECT id,title,image,position,is_active,created_at FROM banners WHERE is_active=1 ORDER BY created_at DESC LIMIT 12');
  $activeBanners = $abSt->fetchAll();
} catch (Exception $e) {
  // ignore
}

// load edit target
$editing = null;
if (isset($_GET['edit'])) {
  $eid = (int)$_GET['edit'];
  foreach ($banners as $b) if ($b['id']==$eid) { $editing=$b; break; }
  // if not found in page result, try to fetch single
  if (!$editing && $eid>0) {
    try {
      $s = db()->prepare('SELECT id,title,image,position,is_active,created_by,created_at FROM banners WHERE id=:id');
      $s->execute([':id'=>$eid]);
      $editing = $s->fetch();
    } catch (Exception $e) { }
  }
}

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Banners - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .container-lg{max-width:1100px}
    .small-muted{color:#64748b}
    .banner-thumb{width:140px;height:84px;object-fit:cover;border-radius:6px;margin-right:12px}
    .d-flex.align-items-center img{margin-right:12px}
  </style>
</head>
<body class="bg-light">
  <div class="container-lg py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Banners</h3>
      <div>
        <a href="index.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
      </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <!-- Filters -->
    <?php
      $baseQueryArr = [];
      if ($q !== '') $baseQueryArr['q'] = $q;
      if ($positionFilter !== '') $baseQueryArr['position'] = $positionFilter;
      if ($perPage) $baseQueryArr['per_page'] = $perPage;
      $baseQuery = http_build_query($baseQueryArr);
    ?>
    

    <!-- Active banners overview -->
    <div class="mb-4">
      <h5>Banner đang hiển thị</h5>
      <?php if (empty($activeBanners)): ?>
        <div class="text-muted">Hiện không có banner nào đang hiển thị.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($activeBanners as $ab): ?>
            <div class="col-12 col-md-6 col-lg-4">
              <div class="card p-2">
                  <?php if (!empty($ab['image'])): ?>
                  <img src="../uploads/banners/<?php echo htmlspecialchars($ab['image']); ?>" class="banner-thumb mb-2" alt="">
                <?php endif; ?>
                <div class="fw-bold"><?php echo htmlspecialchars($ab['title']); ?></div>
                <div class="small text-muted">Vị trí: <?php echo htmlspecialchars($ab['position'] ?: 'Không xác định'); ?></div>
                <div class="small text-muted">Ngày tạo: <?php echo htmlspecialchars($ab['created_at']); ?></div>
                <div class="mt-2">
                  <a class="btn btn-sm btn-outline-primary" href="banner_view.php?id=<?php echo (int)$ab['id']; ?>">Chi tiết</a>
                  <a class="btn btn-sm btn-outline-secondary" href="?edit=<?php echo (int)$ab['id']; ?>">Sửa</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card p-3 mb-3">
          <h5 class="mb-3"><?php echo $editing ? 'Chỉnh sửa banner' : 'Tạo banner mới'; ?></h5>
          <form method="post" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">
            <div class="mb-3">
              <label class="form-label">Tiêu đề</label>
              <input name="title" class="form-control" required value="<?php echo $editing ? htmlspecialchars($editing['title']) : ''; ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Vị trí hiển thị</label>
              <select name="position" class="form-select">
                <?php $positions = ['homepage_top'=>'Trang chủ - Top','homepage_side'=>'Trang chủ - Side','footer'=>'Footer','other'=>'Khác'];
                $curPos = $editing['position'] ?? '';
                foreach ($positions as $k=>$v) {
                  $sel = ($curPos===$k)?'selected':'';
                  echo "<option value=\"".htmlspecialchars($k)."\" $sel>".htmlspecialchars($v)."</option>";
                }
                ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Ảnh (tùy chọn)</label>
              <?php if ($editing && !empty($editing['image'])): ?>
                <div class="mb-2"><img src="../uploads/banners/<?php echo htmlspecialchars($editing['image']); ?>" class="banner-thumb" alt=""></div>
              <?php endif; ?>
              <input type="file" name="image" accept="image/*" class="form-control">
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?php echo ($editing && ($editing['is_active'] || ($editing['active'] ?? 0))) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="is_active">Hiển thị</label>
            </div>
            <div class="d-grid">
              <button class="btn btn-primary" type="submit"><?php echo $editing ? 'Cập nhật' : 'Tạo'; ?></button>
            </div>
          </form>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card p-3 mb-3">
          <h5 class="mb-3">Danh sách Banners</h5>
          <form class="row g-2 align-items-end mb-3" method="get" action="">
      <div class="col-sm-5">
        <label class="form-label small-muted">Tìm kiếm</label>
        <input type="search" name="q" value="<?php echo htmlspecialchars($q); ?>" class="form-control" placeholder="Tìm theo tiêu đề hoặc vị trí">
      </div>
      
      <div class="col-sm-2">
        <label class="form-label small-muted">/trang</label>
        <select name="per_page" class="form-select">
          <?php foreach ([5,10,20,50] as $n): $sel = ($perPage==$n)?'selected':''; ?>
            <option value="<?php echo $n; ?>" <?php echo $sel; ?>><?php echo $n; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <button class="btn btn-primary w-100">Lọc</button>
        
      </div>
    </form>
          <?php if (empty($banners)): ?><div class="text-muted">Chưa có banner nào.</div><?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead><tr><th>ID</th><th>Hình Ảnh</th><th>Tiêu đề</th><th>Vị trí</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
              <tbody>
                <?php foreach ($banners as $b): ?>
                <tr>
                  <td><?php echo (int)$b['id']; ?></td>
                  <td>
                    <div class="d-flex align-items-center">
                      <?php if (!empty($b['image'])): ?><img src="../uploads/banners/<?php echo htmlspecialchars($b['image']); ?>" class="banner-thumb me-2" alt=""><?php endif; ?>
                     
                    </div>
                  </td>
                  <td>
                    <?php echo htmlspecialchars($b['title']); ?>
                        <div class="small text-muted"><?php echo htmlspecialchars($b['created_at']); ?></div>
                  </td>
                  <td><?php echo htmlspecialchars($b['position'] ?: '-'); ?></td>
                  <td><?php echo $b['is_active'] ? '<span class="badge bg-success">Hiện</span>' : '<span class="badge bg-secondary">Ẩn</span>'; ?></td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int)$b['id']; ?>&<?php echo $baseQuery; ?>&page=<?php echo $page; ?>">Sửa</a>
                    <a class="btn btn-sm btn-outline-secondary" href="?toggle=<?php echo (int)$b['id']; ?>&<?php echo $baseQuery; ?>&page=<?php echo $page; ?>"><?php echo $b['is_active'] ? 'Ẩn' : 'Hiện'; ?></a>
                    <a class="btn btn-sm btn-outline-danger" href="?delete=<?php echo (int)$b['id']; ?>&<?php echo $baseQuery; ?>&page=<?php echo $page; ?>" onclick="return confirm('Chắc chắn xoá?')">Xoá</a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Page navigation">
          <ul class="pagination mt-3">
            <?php for ($p=1;$p<=$totalPages;$p++):
              $activeClass = $p==$page ? 'active' : '';
              $qs = http_build_query(array_merge($baseQueryArr, ['page'=>$p, 'per_page'=>$perPage]));
            ?>
            <li class="page-item <?php echo $activeClass; ?>"><a class="page-link" href="?<?php echo $qs; ?>"><?php echo $p; ?></a></li>
            <?php endfor; ?>
          </ul>
        </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
