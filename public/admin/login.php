<?php
require_once __DIR__ . '/../../src/db.php';

// Only admin/nhan_vien may log in here
if (!empty($_SESSION['user']['role'])) {
    $role = $_SESSION['user']['role'];
    if (in_array($role, ['admin','nhan_vien'])) {
        header('Location: index.php');
        exit;
    }
    // if other role, redirect to frontend
    header('Location: ../frontend/index.html');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập username và mật khẩu.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password, role, status FROM users WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if ((int)$user['status'] !== 1) {
                $error = 'Tài khoản bị khoá.';
            } elseif (!in_array($user['role'], ['admin','nhan_vien'])) {
                $error = 'Chỉ admin hoặc nhân viên được phép đăng nhập ở đây.';
            } else {
                // login success for admin/staff
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                ];
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
  <style>
    :root{--accent:#d32f2f;--card-bg:rgba(255,255,255,0.66)}
    html,body{height:100%}
    body{
      min-height:100vh;
      font-family:Inter, Roboto, system-ui, -apple-system, "Segoe UI", "Helvetica Neue", Arial;
      background: linear-gradient(180deg,#0f1724 0%, #08101a 60%);
      color:#0b1220;
      overflow:hidden;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:2rem;
    }

    /* decorative blurred blobs */
    .bg-decor{position:fixed;inset:0;pointer-events:none;z-index:0}
    .bg-decor .blob{position:absolute;border-radius:50%;filter:blur(60px);opacity:0.85;transform:translate3d(0,0,0)}
    .bg-decor .b1{width:520px;height:520px;left:-120px;top:-120px;background:radial-gradient(circle at 30% 30%, rgba(255,103,97,0.9), rgba(209,47,47,0.65), transparent)}
    .bg-decor .b2{width:420px;height:420px;right:-80px;bottom:-80px;background:radial-gradient(circle at 70% 70%, rgba(79,172,255,0.85), rgba(50,130,255,0.45), transparent)}
    .bg-decor .b3{width:360px;height:360px;left:40%;top:10%;background:radial-gradient(circle at 50% 50%, rgba(255,214,102,0.7), rgba(255,183,77,0.25), transparent)}

    /* floating animation */
    @keyframes floaty{0%{transform:translateY(0) scale(1)}50%{transform:translateY(-18px) scale(1.02)}100%{transform:translateY(0) scale(1)}}
    .bg-decor .blob{animation:floaty 8s ease-in-out infinite}
    .bg-decor .b2{animation-duration:10s}
    .bg-decor .b3{animation-duration:12s}

    .login-card{max-width:480px;border-radius:14px;background:var(--card-bg);backdrop-filter:blur(10px) saturate(130%);-webkit-backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.12);box-shadow:0 20px 60px rgba(2,6,23,0.55);position:relative;z-index:2}
    .brand{font-weight:800;letter-spacing:0.4px;color:#0b1b2a}
    .btn-danger{background:linear-gradient(180deg,var(--accent),#b71c1c);border:0}
    .form-control:focus{box-shadow:0 8px 30px rgba(211,47,47,0.08);border-color:rgba(211,47,47,0.6)}
    .muted{color:#64839a}

    @media (max-width:576px){body{padding:1rem}.login-card{padding:1.25rem}}
  </style>
</head>
<body>
  <div class="bg-decor" aria-hidden="true">
    <span class="blob b1"></span>
    <span class="blob b2"></span>
    <span class="blob b3"></span>
  </div>
</head>
<body>
  <div class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card p-4 login-card w-100">
      <div class="d-flex align-items-center mb-3">
        <div class="me-3">
          <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-weight:700">BB</div>
        </div>
        <div>
          <div class="brand h5 mb-0">Biển Bảng QC</div>
          <small class="text-muted">Khu vực quản trị</small>
        </div>
      </div>

      <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

      <form method="post" action="" novalidate>
        <div class="mb-3">
          <label class="form-label">Tên đăng nhập</label>
          <input name="username" type="text" class="form-control" autocomplete="username" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Mật khẩu</label>
          <input name="password" type="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="d-grid">
          <button type="submit" class="btn btn-danger btn-lg">Đăng nhập</button>
        </div>
      </form>

      <div class="text-center mt-3 text-muted small">Chỉ admin hoặc nhân viên được phép truy cập.</div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
