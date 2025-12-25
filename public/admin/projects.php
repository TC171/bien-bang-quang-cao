<?php
require_once __DIR__ . '/../../src/db.php';

// auth
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$role = $_SESSION['user']['role'] ?? null; if (!$role || !in_array($role, ['admin','nhan_vien'])) { header('Location: ../index.php'); exit; }

$error = '';
$success = '';

$uploadDir = __DIR__ . '/../uploads/projects';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

// Handle save (create/update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['nhap','da_dang']) ? $_POST['status'] : 'nhap';
    $created_by = $_SESSION['user']['id'] ?? null;

    if ($title === '') { $error = 'Tiêu đề không được để trống.'; }
    else {
        // handle thumbnail upload
        $thumbName = null;
        if (!empty($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['thumbnail']['tmp_name'];
            $orig = basename($_FILES['thumbnail']['name']);
            $ext = pathinfo($orig, PATHINFO_EXTENSION);
            $thumbName = time() . '_' . bin2hex(random_bytes(6)) . ($ext?'.'.$ext:'');
            $dest = $uploadDir . '/' . $thumbName;
            if (!move_uploaded_file($tmp, $dest)) {
                $error = 'Không thể lưu file ảnh.';
                $thumbName = null;
            }
        }

        if (!$error) {
            try {
                if ($id > 0) {
                    if ($thumbName) {
                        $stmt = db()->prepare('UPDATE projects SET title=:t, description=:d, location=:l, thumbnail=:thumb, status=:s WHERE id=:id');
                        $stmt->execute([':t'=>$title,':d'=>$description,':l'=>$location,':thumb'=>$thumbName,':s'=>$status,':id'=>$id]);
                    } else {
                        $stmt = db()->prepare('UPDATE projects SET title=:t, description=:d, location=:l, status=:s WHERE id=:id');
                        $stmt->execute([':t'=>$title,':d'=>$description,':l'=>$location,':s'=>$status,':id'=>$id]);
                    }
                    $success = 'Cập nhật dự án thành công.';
                } else {
                    $stmt = db()->prepare('INSERT INTO projects (title,description,location,thumbnail,status,created_by,created_at) VALUES (:t,:d,:l,:thumb,:s,:cb,NOW())');
                    $stmt->execute([':t'=>$title,':d'=>$description,':l'=>$location,':thumb'=>$thumbName,':s'=>$status,':cb'=>$created_by]);
                    $success = 'Tạo dự án mới thành công.';
                }
            } catch (Exception $e) { $error = 'Lỗi DB: '.$e->getMessage(); }
        }
    }
}

// delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    if ($did>0) {
        try {
            $s = db()->prepare('SELECT thumbnail FROM projects WHERE id=:id'); $s->execute([':id'=>$did]); $r = $s->fetch();
            if ($r && !empty($r['thumbnail'])) { $f = $uploadDir.'/'.$r['thumbnail']; if (is_file($f)) @unlink($f); }
            $d = db()->prepare('DELETE FROM projects WHERE id=:id'); $d->execute([':id'=>$did]);
            $success = 'Dự án đã được xoá.';
        } catch (Exception $e) { $error = 'Không thể xoá: '.$e->getMessage(); }
    }
}

// toggle visibility (set status da_dang <-> nhap)
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    if ($tid>0) {
        try {
            $s = db()->prepare('SELECT status FROM projects WHERE id=:id'); $s->execute([':id'=>$tid]); $r = $s->fetch();
            if ($r) { $new = ($r['status']==='da_dang') ? 'nhap' : 'da_dang'; $u = db()->prepare('UPDATE projects SET status=:s WHERE id=:id'); $u->execute([':s'=>$new,':id'=>$tid]); $success = $new==='da_dang' ? 'Đã hiển thị dự án.' : 'Đã ẩn dự án.'; }
        } catch (Exception $e) { $error = 'Không thể đổi trạng thái: '.$e->getMessage(); }
    }
}

// filters & pagination
$q = trim($_GET['q'] ?? '');
$loc = trim($_GET['location'] ?? '');
$page = max(1,(int)($_GET['page']??1));
$perPage = (int)($_GET['per_page']??10); if ($perPage<=0) $perPage=10; if ($perPage>100) $perPage=100;

$where = [];$params = [];
if ($q!=='') { $where[]='(title LIKE :q OR description LIKE :q)'; $params[':q']='%'.$q.'%'; }
if ($loc!=='') { $where[]='location = :loc'; $params[':loc']=$loc; }
$whereSql = $where ? ('WHERE '.implode(' AND ',$where)) : '';

$total = 0; try{ $c = db()->prepare("SELECT COUNT(*) FROM projects $whereSql"); $c->execute($params); $total = (int)$c->fetchColumn(); } catch(Exception $e){ $error = $error ?: 'Bảng `projects` chưa tồn tại hoặc lỗi DB.'; }
$totalPages = max(1,(int)ceil($total/$perPage)); if ($page>$totalPages) $page=$totalPages; $offset = ($page-1)*$perPage;

$projects = [];
try {
    $sql = "SELECT id,title,description,location,thumbnail,status,created_by,created_at FROM projects $whereSql ORDER BY status='da_dang' DESC, created_at DESC LIMIT :offset,:limit";
    $stmt = db()->prepare($sql);
    foreach ($params as $k=>$v) $stmt->bindValue($k,$v,PDO::PARAM_STR);
    $stmt->bindValue(':offset',$offset,PDO::PARAM_INT); $stmt->bindValue(':limit',$perPage,PDO::PARAM_INT);
    $stmt->execute(); $projects = $stmt->fetchAll();
} catch (Exception $e) { $error = $error ?: 'Bảng `projects` chưa tồn tại hoặc lỗi DB.'; }

// load edit target if requested
$editing = null; if (isset($_GET['edit'])) { $eid=(int)$_GET['edit']; if ($eid>0) { try{ $s=db()->prepare('SELECT * FROM projects WHERE id=:id'); $s->execute([':id'=>$eid]); $editing=$s->fetch(); }catch(Exception$e){} } }

function short($text,$len=140){ $t = strip_tags($text); if (mb_strlen($t)>$len) return mb_substr($t,0,$len).'...'; return $t; }

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Projects - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .container-lg{max-width:1100px}
    .thumb{width:120px;height:80px;object-fit:cover;border-radius:6px;margin-right:12px}
    .d-flex.align-items-center img{margin-right:12px}
    .small-muted{color:#64748b}
  </style>
</head>
<body class="bg-light">
  <div class="container-lg py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Dự án</h3>
      <div>
        <a href="index.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
      </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <?php
      $baseArr = [];
      if ($q!=='') $baseArr['q']=$q;
      if ($loc!=='') $baseArr['location']=$loc;
      if ($perPage) $baseArr['per_page']=$perPage;
      $baseQ = http_build_query($baseArr);
    ?>

    <form class="row g-2 align-items-end mb-3" method="get" action="">
      <div class="col-sm-6">
        <label class="form-label small-muted">Tìm kiếm</label>
        <input type="search" name="q" value="<?php echo htmlspecialchars($q); ?>" class="form-control" placeholder="Tìm theo tiêu đề hoặc mô tả">
      </div>
      <div class="col-sm-3">
        <label class="form-label small-muted">Vị trí</label>
        <input name="location" class="form-control" value="<?php echo htmlspecialchars($loc); ?>" placeholder="Ví dụ: Hà Nội">
      </div>
      <div class="col-sm-2">
        <label class="form-label small-muted">/trang</label>
        <select name="per_page" class="form-select">
          <?php foreach ([5,10,20,50] as $n): $sel = ($perPage==$n)?'selected':''; ?><option value="<?php echo $n; ?>" <?php echo $sel; ?>><?php echo $n; ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-1">
        <button class="btn btn-primary w-100">Lọc</button>
      </div>
    </form>

    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card p-3 mb-3">
          <h5 class="mb-3"><?php echo $editing ? 'Chỉnh sửa dự án' : 'Tạo dự án mới'; ?></h5>
          <form method="post" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">
            <div class="mb-3"><label class="form-label">Tiêu đề</label><input name="title" class="form-control" required value="<?php echo $editing?htmlspecialchars($editing['title']):''; ?>"></div>
            <div class="mb-3"><label class="form-label">Mô tả</label><textarea name="description" class="form-control" rows="5"><?php echo $editing?htmlspecialchars($editing['description']):''; ?></textarea></div>
            <div class="mb-3"><label class="form-label">Vị trí</label><input name="location" class="form-control" value="<?php echo $editing?htmlspecialchars($editing['location']):''; ?>"></div>
            <div class="mb-3">
              <label class="form-label">Ảnh thumbnail (tùy chọn)</label>
              <?php if ($editing && !empty($editing['thumbnail'])): ?><div class="mb-2"><img src="../uploads/projects/<?php echo htmlspecialchars($editing['thumbnail']); ?>" class="thumb" alt=""></div><?php endif; ?>
              <input type="file" name="thumbnail" accept="image/*" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label">Trạng thái</label>
              <select name="status" class="form-select">
                <option value="nhap" <?php echo ($editing && $editing['status']==='nhap')?'selected':''; ?>>Nháp</option>
                <option value="da_dang" <?php echo ($editing && $editing['status']==='da_dang')?'selected':''; ?>>Đã đăng</option>
              </select>
            </div>
            <div class="d-grid"><button class="btn btn-primary"><?php echo $editing ? 'Cập nhật' : 'Thêm dự án'; ?></button></div>
          </form>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card p-3 mb-3">
          <h5 class="mb-3">Danh sách dự án</h5>
          <?php if (empty($projects)): ?><div class="text-muted">Chưa có dự án nào.</div><?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead><tr><th>ID</th><th>Hình Ảnh</th><th>Tiêu đề</th><th>Mô tả</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
              <tbody>
              <?php foreach ($projects as $p): ?>
                <tr>
                  <td><?php echo (int)$p['id']; ?></td>
                  <td class="align-middle">
                    <div class="d-flex align-items-center">
                      <?php if (!empty($p['thumbnail'])): ?><img src="../uploads/projects/<?php echo htmlspecialchars($p['thumbnail']); ?>" class="thumb me-2" alt=""><?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <div>
                        <div class="fw-bold"><?php echo htmlspecialchars($p['title']); ?></div>
                        <div class="small text-muted"><?php echo htmlspecialchars($p['location'] ?: '-'); ?></div>
                      </div>
                  </td>
                  <td><?php echo htmlspecialchars(short($p['description'],120)); ?></td>
                  <td><?php echo $p['status']==='da_dang' ? '<span class="badge bg-success">Đã đăng</span>' : '<span class="badge bg-secondary">Nháp</span>'; ?></td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="project_view.php?id=<?php echo (int)$p['id']; ?>">Xem</a>
                    <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int)$p['id']; ?>&<?php echo $baseQ; ?>&page=<?php echo $page; ?>">Sửa</a>
                    <a class="btn btn-sm btn-outline-secondary" href="?toggle=<?php echo (int)$p['id']; ?>&<?php echo $baseQ; ?>&page=<?php echo $page; ?>"><?php echo $p['status']==='da_dang' ? 'Ẩn' : 'Hiện'; ?></a>
                    <a class="btn btn-sm btn-outline-danger" href="?delete=<?php echo (int)$p['id']; ?>&<?php echo $baseQ; ?>&page=<?php echo $page; ?>" onclick="return confirm('Chắc chắn xoá dự án này?')">Xoá</a>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>

          <?php if ($totalPages>1): ?>
          <nav aria-label="Page navigation"><ul class="pagination mt-3">
            <?php for($p=1;$p<=$totalPages;$p++): $act = $p==$page?'active':''; $qs = http_build_query(array_merge($baseArr,['page'=>$p,'per_page'=>$perPage])); ?>
              <li class="page-item <?php echo $act; ?>"><a class="page-link" href="?<?php echo $qs; ?>"><?php echo $p; ?></a></li>
            <?php endfor; ?>
          </ul></nav>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
