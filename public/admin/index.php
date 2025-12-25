<?php
require_once __DIR__ . '/../../src/db.php';

// If no session user => redirect to admin login
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['user']['role'] ?? null;
// If logged in but not admin/staff => send to public UI
if (!$role || !in_array($role, ['admin','nhan_vien'])) {
    header('Location: ../index.php');
    exit;
}

$username = $_SESSION['user']['username'] ?? '---';
$fullname= $_SESSION['user']['full_name'] ?? '---';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Quản trị - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root{--brand:#d33;--muted:#6c7a89}
    body{font-family:Inter,Roboto,Arial,sans-serif;background:#f1f5f9}
    .sidebar{width:250px;min-height:100vh;background:linear-gradient(180deg,#061425,#05223a);color:#e6f0f6}
    .sidebar a{color:rgba(230,240,246,0.9);text-decoration:none}
    .sidebar .nav-link{color:rgba(230,240,246,0.85)}
    .sidebar .nav-link.active{background:rgba(255,255,255,0.05);border-radius:8px}
    .topbar{background:white;border-bottom:1px solid #eef2f6}
    .card-stats{border-radius:12px;box-shadow:0 10px 30px rgba(2,6,23,0.06)}
    .badge-soft{background:rgba(211,47,47,0.08);color:var(--brand);padding:6px 10px;border-radius:999px}
    @media (max-width:991px){.sidebar{position:fixed;left:-260px;transition:left .25s} .sidebar.show{left:0}}
  </style>
</head>
<body>
  <div class="d-flex">
    <aside class="sidebar p-3" id="sidebar">
      <div class="d-flex align-items-center mb-4">
        <div class="bg-white text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;font-weight:700">KT-18</div>
        <div class="ms-3">
          <div class="fw-bold">Khu vực quản trị</div>
          <small class="text-muted"><?php echo htmlspecialchars($role); ?></small>
        </div>
      </div>
      <nav class="nav flex-column">
        <a class="nav-link active py-2 px-3" href="index.php">Dashboard</a>
        <a class="nav-link py-2 px-3" href="banners.php">Banners</a>
        <a class="nav-link py-2 px-3" href="projects.php">Dự án</a>
        <a class="nav-link py-2 px-3" href="services.php">Dịch vụ</a>
        <a class="nav-link py-2 px-3" href="users.php">Người dùng</a>
        <a class="nav-link py-2 px-3" href="#">Cài đặt</a>
      </nav>
    </aside>

    <div class="flex-grow-1">
      <header class="topbar d-flex align-items-center justify-content-between px-4 py-2">
        <div class="d-flex align-items-center">
          <button class="btn btn-outline-secondary me-3 d-lg-none" id="toggleSidebar">☰</button>
          <h4 class="mb-0">Dashboard</h4>
        </div>
        <div class="d-flex align-items-center">
          <div class="me-3 text-end">
            <div class="fw-bold"><?php echo htmlspecialchars($fullname); ?></div>
            <small class="text-muted"><?php echo htmlspecialchars($role); ?></small>
          </div>
          <a class="btn btn-sm btn-outline-danger" href="../logout.php">Đăng xuất</a>
        </div>
      </header>

      <main class="p-4">
        <div class="row g-3">
          <div class="col-12 col-md-6 col-xl-3">
            <div class="p-3 card-stats bg-white">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="text-muted small">Tổng Banners</div>
                  <div class="h4 fw-bold">124</div>
                </div>
                <div class="badge-soft">+8%</div>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-xl-3">
            <div class="p-3 card-stats bg-white">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="text-muted small">Dự án</div>
                  <div class="h4 fw-bold">42</div>
                </div>
                <div class="badge-soft">+3%</div>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-xl-3">
            <div class="p-3 card-stats bg-white">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="text-muted small">Khách hàng mới</div>
                  <div class="h4 fw-bold">18</div>
                </div>
                <div class="badge-soft">+12%</div>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6 col-xl-3">
            <div class="p-3 card-stats bg-white">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="text-muted small">Lượt liên hệ</div>
                  <div class="h4 fw-bold">256</div>
                </div>
                <div class="badge-soft">+4%</div>
              </div>
            </div>
          </div>
        </div>

        <div class="row mt-4 g-3">
          <div class="col-12 col-lg-8">
            <div class="card p-3">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Hoạt động gần đây</h5>
                <small class="text-muted">Cập nhật hôm nay</small>
              </div>
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead>
                    <tr><th>Thời gian</th><th>Sự kiện</th><th>Người dùng</th><th>Trạng thái</th></tr>
                  </thead>
                  <tbody>
                    <tr><td>09:12</td><td>Tạo banner "Summer"</td><td>minh</td><td><span class="badge bg-success">Hoàn tất</span></td></tr>
                    <tr><td>08:47</td><td>Cập nhật dự án A</td><td>anh</td><td><span class="badge bg-warning">Chờ</span></td></tr>
                    <tr><td>07:20</td><td>Người dùng mới đăng ký</td><td>linh</td><td><span class="badge bg-info text-dark">Mới</span></td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-4">
            <div class="card p-3">
              <h5 class="mb-3">Dự án gần đây</h5>
              <div class="list-group">
                <a href="#" class="list-group-item list-group-item-action">Project A <div class="small text-muted">10 tasks</div></a>
                <a href="#" class="list-group-item list-group-item-action">Project B <div class="small text-muted">5 tasks</div></a>
                <a href="#" class="list-group-item list-group-item-action">Project C <div class="small text-muted">12 tasks</div></a>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.getElementById('toggleSidebar')?.addEventListener('click', function(){
      document.getElementById('sidebar')?.classList.toggle('show');
    });
  </script>
</body>
</html>
