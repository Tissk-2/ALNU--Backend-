<?php
/**
 * navbar.php — the ONE shared top navbar (modeled on the Flora page).
 * Include it once near the top of <body>. Configure BEFORE the include:
 *
 *   $nav_active = 'beranda' | 'flora' | 'fauna' | 'tentang' | 'bantuan' | ''
 *                 (which menu link to highlight)
 *   $nav_auth   = 'login'   -> green "Login" button (public pages)
 *               | 'profile' -> avatar + name      (logged-in pages)
 *               | 'logout'  -> "Logout" button    (the Profile page)
 *                 (if unset: 'profile' when logged in, else 'login')
 *
 * Menu links point to the public pages for 'login', and the "2" pages
 * otherwise. >>> Edit the navbar in THIS one file and every page updates. <<<
 */
if (!isset($conn)) require_once __DIR__ . '/config.php';
require_once __DIR__ . '/nav_avatar.php';   // provides $NAV_AVATAR

$__active = $nav_active ?? '';
$__auth   = $nav_auth   ?? (isset($_SESSION['user_id']) ? 'profile' : 'login');
$__pub    = ($__auth === 'login');

$__home    = $__pub ? 'index.php'   : 'Landing-Page2.php';
$__flora   = $__pub ? 'Flora.php'   : 'Flora2.php';
$__fauna   = $__pub ? 'Fauna.php'   : 'Fauna2.php';
$__tentang = $__pub ? 'Tentang.php' : 'Tentang2.php';
$__bantuan = $__pub ? 'Bantuan.php' : 'Bantuan2.php';

$__uname = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'User');
$__urole = ucfirst($_SESSION['role'] ?? 'User');

if (!function_exists('__nav_a')) {
    function __nav_a($key, $active) {
        return $key === $active ? ' style="color:#2f8f56;font-weight:700;"' : '';
    }
}
?>
<style>
/* === Canonical top navbar (modeled on the Flora page) ===
   Scoped to .topbar and emitted with the navbar, so it overrides any
   per-page navbar CSS. Edit here to restyle every navbar at once. */
.topbar{ max-width:none; width:100%; height:50px; margin:0; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-shrink:0; background-color:#FFFFFF; position:fixed; top:0; left:0; right:0; z-index:100; padding:0 10px 0 0; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
.topbar .logo{ display:flex; align-items:center; gap:10px; font-weight:700; }
.topbar .logo-img{ height:50px; width:auto; display:block; border-bottom-right-radius:30px; }
.topbar nav{ position:static; transform:none; left:auto; top:auto; }
.topbar nav ul{ display:flex; gap:28px; list-style:none; margin:0; padding:0; }
.topbar nav a{ color:#283228; text-decoration:none; font-weight:500; font-size:15px; transition:color .3s; }
.topbar nav a:hover{ color:#4CAF50; }
.topbar .nav-tentang-container{ position:relative; }
.topbar .nav-overlay-dropdown{ position:absolute; top:120%; left:50%; transform:translateX(-50%) translateY(10px); width:300px; background:#fff; border-radius:14px; padding:16px; box-shadow:0 8px 24px rgba(15,23,42,.15); border:1px solid #f0f0f0; opacity:0; visibility:hidden; transition:all .3s ease; z-index:100; }
.topbar .nav-overlay-dropdown .text{ position:static; transform:none; color:#333; font-size:15px; text-align:left; white-space:normal; }
.topbar .nav-overlay-dropdown .text strong{ color:#0f172a; font-size:16px; }
.topbar .nav-tentang-container:hover .nav-overlay-dropdown{ opacity:1; visibility:visible; transform:translateX(-50%) translateY(0); }
.topbar .nav-auth{ display:flex; align-items:center; }
.topbar .login-btn{ background:#2F8F56; padding:9px 18px; border-radius:999px; border:0; color:#F7F7F7; font-weight:600; font-size:14px; cursor:pointer; transition:.3s; text-decoration:none; display:inline-block; }
.topbar .login-btn:hover{ background:#277949; }
.topbar .user-profile{ display:flex; align-items:center; gap:12px; cursor:pointer; text-decoration:none; color:inherit; padding:4px 8px; border-radius:50px; transition:background-color .2s; }
.topbar .user-profile:hover{ background:#f3f4f6; }
.topbar .user-info{ display:flex; flex-direction:column; text-align:right; line-height:1.2; }
.topbar .username{ font-weight:600; font-size:14px; color:#283228; }
.topbar .user-role{ font-size:11px; color:#6b7280; }
.topbar .profile-pic{ width:40px; height:40px; border-radius:50%; object-fit:cover; }
@media (max-width:768px){ .topbar nav ul{ display:none; } }
</style>
<div class="topbar">
  <div class="logo">
    <img src="NU1.jpg" alt="Alam Nusantara Logo" class="logo-img">
  </div>
  <nav>
    <ul>
      <li><a href="<?= $__home ?>"<?= __nav_a('beranda', $__active) ?>>Beranda</a></li>
      <li><a href="<?= $__flora ?>"<?= __nav_a('flora', $__active) ?>>Flora</a></li>
      <li><a href="<?= $__fauna ?>"<?= __nav_a('fauna', $__active) ?>>Fauna</a></li>
      <li><a href="kuis.php"<?= __nav_a('kuis', $__active) ?>>Kuis</a></li>
      <li class="nav-tentang-container">
        <a href="<?= $__tentang ?>"<?= __nav_a('tentang', $__active) ?>>Tentang</a>
        <div class="overlay nav-overlay-dropdown">
          <div class="text">
            <strong>Tentang Website Ini</strong>
            <p style="margin-top:8px;white-space:normal;line-height:1.5;">Website ini dibuat untuk memberi informasi edukatif kepada masyarakat tentang flora dan fauna di Nusantara.</p>
          </div>
        </div>
      </li>
      <li><a href="<?= $__bantuan ?>"<?= __nav_a('bantuan', $__active) ?>>Bantuan</a></li>
    </ul>
  </nav>
  <div class="nav-auth">
    <?php if ($__auth === 'profile'): ?>
      <a href="Profile.php" class="user-profile">
        <div class="user-info">
          <span class="username"><?= htmlspecialchars($__uname, ENT_QUOTES) ?></span>
          <span class="user-role"><?= htmlspecialchars($__urole, ENT_QUOTES) ?></span>
        </div>
        <img src="<?= htmlspecialchars($NAV_AVATAR, ENT_QUOTES) ?>" alt="Profile" class="profile-pic">
      </a>
    <?php elseif ($__auth === 'logout'): ?>
      <a href="logout.php" class="login-btn">Logout</a>
    <?php else: ?>
      <form action="login.php" method="post" style="margin:0;">
        <button class="login-btn" type="submit">Login</button>
      </form>
    <?php endif; ?>
  </div>
</div>
