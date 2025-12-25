<?php
require_once '../src/db.php';

// Lấy banners
$topBanner = $pdo->query("SELECT * FROM banners WHERE is_active=1 AND position='homepage_top' ORDER BY id ASC LIMIT 1")->fetch();
$sideBanners = $pdo->query("SELECT * FROM banners WHERE is_active=1 AND position='homepage_side' ORDER BY id ASC")->fetchAll();

// Services
$services = $pdo->query("SELECT * FROM services ORDER BY id ASC")->fetchAll();

// Projects
$projects = $pdo->query("SELECT * FROM projects WHERE status='da_dang' ORDER BY id DESC LIMIT 6")->fetchAll();
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Biển Bảng Quảng Cáo</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box}
body{
  margin:0;
  font-family:'Inter',sans-serif;
  background:#f4f6f8;
  color:#1f2937;
}
.container{max-width:1200px;margin:auto;padding:0 16px}

/* HEADER */
header{
  background:#0f172a;
  color:#fff;
}
.header-inner{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:26px 0; /* header dày hơn */
}

/* BRAND */
.brand{
  font-size:1.8rem;
  font-weight:700;
}
.brand span{color:#ef4444}

/* NAV */
nav{
  display:flex;
  align-items:center;
  gap:26px;
}
nav a{
  color:#e5e7eb;
  text-decoration:none;
  font-weight:500;
}
nav a:hover{color:#fff}

/* DROPDOWN */
.nav-item{
  position:relative;
}
.dropdown{
  position:absolute;
  top:160%;
  left:0;
  background:#1e293b;
  min-width:220px;
  border-radius:10px;
  padding:8px 0;
  display:none;
  box-shadow:0 15px 30px rgba(0,0,0,.35);
  z-index:999;
}
.dropdown a{
  display:block;
  padding:12px 18px;
  color:#e5e7eb;
  font-size:0.95rem;
}
.dropdown a:hover{
  background:#334155;
  color:#fff;
}
.nav-item:hover .dropdown{
  display:block;
}

/* CALL BUTTON */
.call-btn{
  background:#ef4444;
  color:#fff;
  padding:12px 22px;
  border-radius:10px;
  font-weight:600;
  text-decoration:none;
}
.call-btn:hover{
  background:#dc2626;
}



/* HERO */
.hero{
  display:grid;
  grid-template-columns:1.2fr 1fr;
  gap:30px;
  background:#fff;
  padding:40px;
  border-radius:12px;
  margin:30px 0;
}
.hero h1{font-size:2.4rem;margin-bottom:10px}
.hero p{font-size:1.1rem;color:#4b5563;margin-bottom:20px}
.hero a{
  display:inline-block;
  background:#2563eb;
  color:#fff;
  padding:12px 24px;
  border-radius:8px;
  text-decoration:none;
}
.hero-img img{
  width:100%;
  height:100%;
  max-height:360px;
  object-fit:cover;
  border-radius:10px;
}

/* SLIDER */
.slider-section{
  margin-bottom:40px;
}
.slider-wrapper{
  position:relative;
  max-width:900px;
  margin:auto;
  overflow:hidden;
  border-radius:12px;
  background:#000;
}
.slider-track{
  display:flex;
  transition:transform .6s ease;
}
.slide{
  min-width:100%;
}
.slide img{
  width:100%;
  height:380px;
  object-fit:cover;
}
.slider-btn{
  position:absolute;
  top:50%;
  transform:translateY(-50%);
  background:rgba(0,0,0,.6);
  border:none;
  color:#fff;
  font-size:2rem;
  padding:6px 14px;
  cursor:pointer;
  border-radius:50%;
}
.slider-btn:hover{background:#000}
#prev{left:16px}
#next{right:16px}

/* SECTION */
.section{
  background:#fff;
  padding:30px;
  border-radius:12px;
  margin-bottom:40px;
}
.section h2{
  margin-bottom:25px;
  font-size:1.6rem;
}

/* SERVICES */
.services{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
  gap:20px;
}
.service{
  background:#f9fafb;
  padding:20px;
  border-radius:10px;
  text-align:center;
}
.service .icon{font-size:2rem;margin-bottom:10px}

/* PROJECTS */
.projects{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
  gap:20px;
}
.project{
  background:#f9fafb;
  border-radius:10px;
  overflow:hidden;
}
.project img{
  width:100%;
  height:160px;
  object-fit:cover;
}
.project h4{padding:12px}

/* FOOTER */
footer{
  background:#111827;
  color:#9ca3af;
  text-align:center;
  padding:20px 0;
}
</style>
</head>

<body>

<header>
  <div class="container header-inner">

    <div class="brand">
      BIỂN BẢNG<span>QC</span>
    </div>

    <nav>
      <a href="/">Trang chủ</a>
      <a href="#about">Giới thiệu</a>

      <!-- DỊCH VỤ - DROPDOWN LẤY TỪ DB -->
      <div class="nav-item">
        <a href="#services">Dịch vụ ▾</a>
        <div class="dropdown">
          <?php foreach($services as $sv): ?>
            <a href="#services-<?php echo $sv['id']; ?>">
              <?php echo htmlspecialchars($sv['name']); ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- KHÔNG DROPDOWN -->
      <a href="#projects">Dự án tiêu biểu</a>

      <a href="#contact">Liên hệ</a>
    </nav>

    <a class="call-btn" href="tel:+84000000000">Gọi ngay</a>

  </div>
</header>


<main class="container">

<!-- HERO -->
<div class="hero">
  <div>
    <h1>Biển Bảng Quảng Cáo Chuyên Nghiệp</h1>
    <p>Thi công nhanh – Thẩm mỹ cao – Độ bền vượt trội</p>
    <a href="#contact">Nhận báo giá</a>
  </div>
  <div class="hero-img">
    <?php if($topBanner): ?>
      <img src="/project/public/uploads/banners/<?php echo htmlspecialchars($topBanner['image']); ?>">
    <?php endif; ?>
  </div>
</div>

<!-- SLIDER -->
<div class="slider-section">
  <div class="slider-wrapper">
    <button id="prev" class="slider-btn">&#10094;</button>
    <div class="slider-track" id="slider-track">
      <?php foreach($sideBanners as $b): ?>
        <div class="slide">
          <img src="/project/public/uploads/banners/<?php echo htmlspecialchars($b['image']); ?>">
        </div>
      <?php endforeach; ?>
    </div>
    <button id="next" class="slider-btn">&#10095;</button>
  </div>
</div>

<!-- SERVICES -->
<div id="services" class="section">
  <h2>Dịch vụ</h2>
  <div class="services">
    <?php foreach($services as $s): ?>
      <div class="service">
        <div class="icon">🛠️</div>
        <h3><?php echo htmlspecialchars($s['name']); ?></h3>
        <p><?php echo htmlspecialchars($s['description']); ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- PROJECTS -->
<div id="projects" class="section">
  <h2>Dự án tiêu biểu</h2>
  <div class="projects">
    <?php foreach($projects as $p): ?>
      <div class="project">
        <?php if($p['thumbnail']): ?>
          <img src="/project/public/uploads/projects/<?php echo htmlspecialchars($p['thumbnail']); ?>">
        <?php endif; ?>
        <h4><?php echo htmlspecialchars($p['title']); ?></h4>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- CONTACT -->
<div id="contact" class="section">
  <h2>Liên hệ</h2>
  <p>Gọi ngay để được tư vấn & báo giá nhanh.</p>
  <a class="call-btn" href="tel:+84000000000">Gọi ngay</a>
</div>

</main>

<footer>
  © 2025 Biển Bảng Quảng Cáo
</footer>

<script>
const track=document.getElementById('slider-track');
const slides=document.querySelectorAll('.slide');
let index=0;

function show(){track.style.transform=`translateX(-${index*100}%)`}

document.getElementById('next').onclick=()=>{
  index=(index+1)%slides.length;show();
}
document.getElementById('prev').onclick=()=>{
  index=(index-1+slides.length)%slides.length;show();
}
setInterval(()=>{index=(index+1)%slides.length;show()},4000);
</script>

</body>
</html>
