<?php
require_once __DIR__ . '/../../src/db.php';
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$currentUser = $_SESSION['user'];
$role = $currentUser['role'] ?? null;
if (!$role || !in_array($role, ['admin','nhan_vien'])) { header('Location: ../index.php'); exit; }

// Only admin can create/delete users; nhan_vien can view
$canManage = ($role === 'admin');

$error = '';
$success = '';

// handle create/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
  if (!$canManage) { $error = 'Bạn không có quyền tạo/sửa người dùng.'; }
  else {
    $id = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $roleSel = in_array($_POST['role'] ?? '', ['admin','nhan_vien','khach_hang']) ? $_POST['role'] : 'khach_hang';
    $status = isset($_POST['status']) ? 1 : 0;
    $password = $_POST['password'] ?? '';

    if ($username === '') { $error = 'Username không được để trống.'; }
    else {
      try {
        if ($id > 0) {
          // update
          if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare('UPDATE users SET username=:u, password=:p, full_name=:fn, role=:r, status=:s WHERE id=:id');
            $stmt->execute([':u'=>$username,':p'=>$hash,':fn'=>$full_name,':r'=>$roleSel,':s'=>$status,':id'=>$id]);
          } else {
            $stmt = db()->prepare('UPDATE users SET username=:u, full_name=:fn, role=:r, status=:s WHERE id=:id');
            $stmt->execute([':u'=>$username,':fn'=>$full_name,':r'=>$roleSel,':s'=>$status,':id'=>$id]);
          }
          $success = 'Cập nhật người dùng thành công.';
        } else {
          if ($password === '') { $error = 'Mật khẩu bắt buộc khi tạo người dùng.'; }
          else {
            // check unique username
            $c = db()->prepare('SELECT COUNT(*) FROM users WHERE username = :u'); $c->execute([':u'=>$username]); if ($c->fetchColumn() > 0) { $error = 'Username đã tồn tại.'; }
            else {
              $hash = password_hash($password, PASSWORD_DEFAULT);
              $i = db()->prepare('INSERT INTO users (username,password,full_name,role,status,created_at) VALUES (:u,:p,:fn,:r,:s,NOW())');
              $i->execute([':u'=>$username,':p'=>$hash,':fn'=>$full_name,':r'=>$roleSel,':s'=>$status]);
              $success = 'Người dùng mới đã được tạo.';
            }
          }
        }
      } catch (Exception $e) { $error = 'Lỗi DB: ' . $e->getMessage(); }
    }
  }
}

// delete user
if (isset($_GET['delete'])) {
  if (!$canManage) { $error = 'Bạn không có quyền xoá người dùng.'; }
  else {
    $did = (int)$_GET['delete'];
    if ($did>0) {
      if ($did === (int)$currentUser['id']) { $error = 'Không thể xoá chính bạn.'; }
      else {
        try { $d = db()->prepare('DELETE FROM users WHERE id=:id'); $d->execute([':id'=>$did]); $success = 'Người dùng đã bị xoá.'; } catch (Exception $e) { $error = 'Không thể xoá: '.$e->getMessage(); }
      }
    }
  }
}

// toggle status
if (isset($_GET['toggle'])) {
  if (!$canManage) { $error = 'Bạn không có quyền thay đổi trạng thái.'; }
  else {
    $tid = (int)$_GET['toggle'];
    if ($tid>0) {
      try { $s = db()->prepare('SELECT status FROM users WHERE id=:id'); $s->execute([':id'=>$tid]); $r=$s->fetch(); if ($r) { $new = $r['status']?0:1; db()->prepare('UPDATE users SET status=:st WHERE id=:id')->execute([':st'=>$new,':id'=>$tid]); $success = $new? 'Kích hoạt người dùng.':'Khoá người dùng.'; } } catch (Exception $e) { $error = 'Không thể đổi trạng thái: '.$e->getMessage(); }
    }
  }
}

// load list
$users = [];
try { $stmt = db()->query('SELECT id,username,role,status,created_at FROM users ORDER BY id DESC'); $users = $stmt->fetchAll(); } catch (Exception $e) { /* ignore */ }

// load edit target
$editing = null;
if (isset($_GET['edit'])) {
  $eid = (int)$_GET['edit'];
  if ($eid>0) {
    try { $s = db()->prepare('SELECT id,username,full_name,role,status FROM users WHERE id=:id'); $s->execute([':id'=>$eid]); $editing = $s->fetch(); } catch (Exception $e) { }
  }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Users - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3>Người dùng</h3>
      <div>
        <a href="index.php" class="btn btn-outline-secondary">Quay lại Dashboard</a>
      </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="row g-3">
      <div class="col-lg-5">
        <div class="card p-3 mb-3">
          <h5 class="mb-3"><?php echo $editing ? 'Chỉnh sửa người dùng' : 'Tạo người dùng mới'; ?></h5>
          <form method="post" action="" autocomplete="off">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">
            <div class="mb-3"><label class="form-label">Username</label><input name="username" class="form-control" required value="<?php echo $editing?htmlspecialchars($editing['username']):''; ?>"></div>
            <div class="mb-3"><label class="form-label">Họ và tên</label><input name="full_name" class="form-control" value="<?php echo $editing?htmlspecialchars($editing['full_name']):''; ?>"></div>
            <div class="mb-3"><label class="form-label">Mật khẩu <?php echo $editing ? '(để trống nếu không đổi)' : ''; ?></label><input name="password" type="password" class="form-control" <?php echo $editing?'':'required'; ?>></div>
            <div class="mb-3"><label class="form-label">Vai trò</label>
              <select name="role" class="form-select">
                <?php $roles=['admin'=>'Admin','nhan_vien'=>'Nhân viên','khach_hang'=>'Khách hàng']; $cur = $editing['role'] ?? 'khach_hang'; foreach($roles as $k=>$v){ $sel = ($cur===$k)?'selected':''; echo "<option value=\"".htmlspecialchars($k)."\" $sel>".htmlspecialchars($v)."</option>"; } ?>
              </select>
            </div>
            <div class="form-check mb-3"><input class="form-check-input" id="status" type="checkbox" name="status" <?php echo ($editing && $editing['status']) ? 'checked' : ($editing? '': 'checked'); ?>><label class="form-check-label" for="status">Kích hoạt</label></div>
            <div class="d-grid"><button class="btn btn-primary"><?php echo $editing ? 'Cập nhật' : 'Tạo người dùng'; ?></button></div>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="card p-3 mb-3">
          <h5 class="mb-3">Danh sách người dùng</h5>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Trạng thái</th><th>Hành động</th></tr></thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                  <td><?php echo (int)$u['id']; ?></td>
                  <td><?php echo htmlspecialchars($u['username']); ?></td>
                  <td><?php echo htmlspecialchars($u['role']); ?></td>
                  <td><?php echo (int)$u['status'] ? '<span class="badge bg-success">Hoạt động</span>' : '<span class="badge bg-secondary">Khoá</span>'; ?></td>
                  <td>
                    <?php if ($canManage): ?>
                      <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int)$u['id']; ?>">Sửa</a>
                      <a class="btn btn-sm btn-outline-secondary" href="?toggle=<?php echo (int)$u['id']; ?>"><?php echo (int)$u['status'] ? 'Khoá' : 'Kích hoạt'; ?></a>
                      <a class="btn btn-sm btn-outline-danger" href="?delete=<?php echo (int)$u['id']; ?>" onclick="return confirm('Chắc chắn xoá người dùng này?')">Xoá</a>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
