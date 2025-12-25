<?php
require_once __DIR__ . '/../src/db.php';

// If already logged in, redirect according to role
if (!empty($_SESSION['user']['role'])) {
    $role = $_SESSION['user']['role'];
    if (in_array($role, ['admin','nhan_vien'])) {
        header('Location: admin/index.php');
        exit;
    }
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
            } else {
                // login success
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                    'full_name' => $user['full_name'],
                ];
                // redirect based on role
                if (in_array($user['role'], ['admin','nhan_vien'])) {
                    header('Location: admin/index.php');
                    exit;
                }
                header('Location: ../frontend/index.html');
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
  <title>Đăng nhập</title>
  <style>
    body{font-family:Inter,Roboto,Arial,sans-serif;background:#f6f7f8;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
    .card{background:white;padding:24px;border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,0.08);width:360px}
    input{width:100%;padding:10px;margin-top:8px;border:1px solid #ddd;border-radius:6px}
    button{margin-top:12px;padding:10px 14px;background:#c62828;color:white;border:none;border-radius:6px;font-weight:700;cursor:pointer}
    .error{color:#b00020;margin-top:8px}
    .muted{color:#666;font-size:0.9rem;margin-top:8px}
  </style>
</head>
<body>
  <div class="card">
    <h2>Đăng nhập</h2>
    <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <form method="post" action="">
      <label>Username
        <input name="username" type="text" autocomplete="username" required>
      </label>
      <label>Password
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <button type="submit">Đăng nhập</button>
    </form>
    <div class="muted">Trang mặc định là giao diện khách hàng. Nếu là admin/nhân viên sẽ vào trang quản trị.</div>
  </div>
</body>
</html>
