<?php
require_once __DIR__ . '/../../src/db.php';
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$role = $_SESSION['user']['role'] ?? null; if (!$role || !in_array($role, ['admin','nhan_vien'])) { header('Location: ../index.php'); exit; }

$error = '';
$success = '';

$uploadDir = __DIR__ . '/../uploads/services';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

// save (create/update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $created_by = $_SESSION['user']['id'] ?? null;

    if ($name === '') { $error = 'Tên dịch vụ không được để trống.'; }
    else {
        $imgName = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['image']['tmp_name'];
            $orig = basename($_FILES['image']['name']);
            $ext = pathinfo($orig, PATHINFO_EXTENSION);
            $imgName = time() . '_' . bin2hex(random_bytes(6)) . ($ext?'.'.$ext:'');
            $dest = $uploadDir . '/' . $imgName;
            if (!move_uploaded_file($tmp, $dest)) { $error = 'Không thể lưu file ảnh.'; $imgName = null; }
        }

        if (!$error) {
            try {
                if ($id>0) {
                    if ($imgName) {
                        $u = db()->prepare('UPDATE services SET name=:n, description=:d, image=:img WHERE id=:id');
                        $u->execute([':n'=>$name,':d'=>$description,':img'=>$imgName,':id'=>$id]);
                    } else {
                        $u = db()->prepare('UPDATE services SET name=:n, description=:d WHERE id=:id');
                        $u->execute([':n'=>$name,':d'=>$description,':id'=>$id]);
                    }
                    $success = 'Cập nhật dịch vụ thành công.';
                } else {
                    $i = db()->prepare('INSERT INTO services (name,description,image,created_by,created_at) VALUES (:n,:d,:img,:cb,NOW())');
                    $i->execute([':n'=>$name,':d'=>$description,':img'=>$imgName,':cb'=>$created_by]);
                    $success = 'Tạo dịch vụ mới thành công.';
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
            $s = db()->prepare('SELECT image FROM services WHERE id=:id'); $s->execute([':id'=>$did]); $r = $s->fetch();
            if ($r && !empty($r['image'])) { $f=$uploadDir.'/'.$r['image']; if (is_file($f)) @unlink($f); }
            $d = db()->prepare('DELETE FROM services WHERE id=:id'); $d->execute([':id'=>$did]);
            $success = 'Xoá dịch vụ thành công.';
        } catch (Exception $e) { $error = 'Không thể xoá: '.$e->getMessage(); }
    }
}

// fetch list, search, pagination
$q = trim($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page']??1));
$perPage = (int)($_GET['per_page']??10); if ($perPage<=0) $perPage=10; if ($perPage>100) $perPage=100;

$where = []; $params = [];
if ($q!=='') { $where[]='(name LIKE :q OR description LIKE :q)'; $params[':q']='%'.$q.'%'; }
$whereSql = $where ? 'WHERE '.implode(' AND ',$where) : '';

$total = 0; try { $c=db()->prepare("SELECT COUNT(*) FROM services $whereSql"); $c->execute($params); $total=(int)$c->fetchColumn(); } catch(Exception $e) { $error = $error ?: 'Bảng `services` chưa tồn tại hoặc lỗi DB.'; }
$totalPages = max(1,(int)ceil($total/$perPage)); if ($page>$totalPages) $page=$totalPages; $offset=($page-1)*$perPage;

$services = [];
try {
    $sql = "SELECT id,name,description,image,created_by,created_at FROM services $whereSql ORDER BY created_at DESC LIMIT :offset,:limit";
    $stmt = db()->prepare($sql);
    foreach ($params as $k=>$v) $stmt->bindValue($k,$v,PDO::PARAM_STR);
    $stmt->bindValue(':offset',$offset,PDO::PARAM_INT); $stmt->bindValue(':limit',$perPage,PDO::PARAM_INT);
    $stmt->execute(); $services = $stmt->fetchAll();
} catch (Exception $e) { $error = $error ?: 'Bảng `services` chưa tồn tại hoặc lỗi DB.'; }

$editing = null; if (isset($_GET['edit'])) { $eid=(int)$_GET['edit']; if ($eid>0) { try{ $s=db()->prepare('SELECT * FROM services WHERE id=:id'); $s->execute([':id'=>$eid]); $editing=$s->fetch(); } catch(Exception $e){} } }

function short($t,$len=120){ $s=strip_tags($t); return mb_strlen($s)>$len?mb_substr($s,0,$len).'...':$s; }

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Services - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>.container-lg{max-width:1100px}.thumb{width:120px;height:80px;object-fit:cover;border-radius:6px;margin-right:12px}.small-muted{color:#64748b}</style>
</head>
<body class="bg-light">
  <div class="container-lg py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Dịch vụ</h3>
      <div>
        <a href="index.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
      </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <?php $baseArr=[]; if($q!=='') $baseArr['q']=$q; if($perPage) $baseArr['per_page']=$perPage; $baseQ = http_build_query($baseArr); ?>

    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card p-3 mb-3">
          <h5 class="mb-3"><?php echo $editing ? 'Chỉnh sửa dịch vụ' : 'Tạo dịch vụ mới'; ?></h5>
          <form method="post" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">
            <div class="mb-3"><label class="form-label">Tên dịch vụ</label><input name="name" class="form-control" required value="<?php echo $editing?htmlspecialchars($editing['name']):''; ?>"></div>
            <div class="mb-3"><label class="form-label">Mô tả</label><textarea name="description" class="form-control" rows="5"><?php echo $editing?htmlspecialchars($editing['description']):''; ?></textarea></div>
            <div class="mb-3">
              <label class="form-label">Ảnh (tùy chọn)</label>
              <?php if ($editing && !empty($editing['image'])): ?><div class="mb-2"><img src="../uploads/services/<?php echo htmlspecialchars($editing['image']); ?>" class="thumb" alt=""></div><?php endif; ?>
              <input type="file" name="image" accept="image/*" class="form-control">
            </div>
            <div class="d-grid"><button class="btn btn-primary"><?php echo $editing ? 'Cập nhật' : 'Tạo dịch vụ'; ?></button></div>
          </form>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card p-3 mb-3">
          <h5 class="mb-3">Danh sách dịch vụ</h5>
          <form class="row g-2 align-items-end mb-3" method="get" action="">
            <div class="col-sm-6">
              <label class="form-label small-muted">Tìm kiếm</label>
              <input type="search" name="q" value="<?php echo htmlspecialchars($q); ?>" class="form-control" placeholder="Tìm theo tên hoặc mô tả">
            </div>
            <div class="col-sm-2">
              <label class="form-label small-muted">/trang</label>
              <select name="per_page" class="form-select">
                <?php foreach ([5,10,20,50] as $n): $sel = ($perPage==$n)?'selected':''; ?><option value="<?php echo $n; ?>" <?php echo $sel; ?>><?php echo $n; ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-2">
              <button class="btn btn-primary w-100">Lọc</button>
            </div>
          </form>

          <?php if (empty($services)): ?><div class="text-muted">Chưa có dịch vụ nào.</div><?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead><tr><th>ID</th><th>Tên</th><th>Mô tả</th><th>Ngày tạo</th><th>Hành động</th></tr></thead>
              <tbody>
                <?php foreach ($services as $s): ?>
                <tr>
                  <td><?php echo (int)$s['id']; ?></td>
                  <td>
                    <div class="d-flex align-items-center">
                      <?php if (!empty($s['image'])): ?><img src="../uploads/services/<?php echo htmlspecialchars($s['image']); ?>" class="thumb me-2" alt=""><?php endif; ?>
                      <div>
                        <div class="fw-bold"><?php echo htmlspecialchars($s['name']); ?></div>
                      </div>
                    </div>
                  </td>
                  <td><?php echo htmlspecialchars(short($s['description'],120)); ?></td>
                  <td class="small text-muted"><?php echo htmlspecialchars($s['created_at']); ?></td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="service_view.php?id=<?php echo (int)$s['id']; ?>">Xem</a>
                    <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int)$s['id']; ?>&<?php echo $baseQ; ?>&page=<?php echo $page; ?>">Sửa</a>
                    <a class="btn btn-sm btn-outline-danger" href="?delete=<?php echo (int)$s['id']; ?>&<?php echo $baseQ; ?>&page=<?php echo $page; ?>" onclick="return confirm('Chắc chắn xoá dịch vụ này?')">Xoá</a>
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
