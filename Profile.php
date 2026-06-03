<?php
require_once 'config.php';
require_once 'species_meta.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$uid = (int)$_SESSION['user_id'];

// Whose profile are we viewing? Default: our own. ?user=ID views someone else's.
$view_uid = isset($_GET['user']) ? (int)$_GET['user'] : $uid;
if ($view_uid <= 0) { $view_uid = $uid; }
$is_own = ($view_uid === $uid);

// Detect whether the optional profile columns exist (so it works before/after the migration)
$has_profile_cols = false;
$colcheck = $conn->query("SHOW COLUMNS FROM users LIKE 'bio'");
if ($colcheck && $colcheck->num_rows > 0) { $has_profile_cols = true; }

$profile_msg = '';

// Handle profile update (name, bio, photo) — only ever for the logged-in user's OWN profile
if ($is_own && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $new_name = trim($_POST['nama_lengkap'] ?? '');
    $new_bio  = trim($_POST['bio'] ?? '');

    // Handle optional photo upload
    $new_photo = null;
    if (!empty($_FILES['foto_profil']['name']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
        $ext = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
        if (isset($allowed[$ext]) && $_FILES['foto_profil']['size'] <= 5 * 1024 * 1024) {
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0755, true); }
            $filename = 'avatar_' . $uid . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_dir . $filename)) {
                $new_photo = 'uploads/' . $filename;
            }
        } else {
            $profile_msg = 'Foto harus berupa gambar (jpg, png, webp, gif) maksimal 5MB.';
        }
    }

    if ($new_name === '') {
        $profile_msg = 'Nama tidak boleh kosong.';
    } else if ($has_profile_cols) {
        if ($new_photo !== null) {
            $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, bio = ?, foto_profil = ? WHERE id = ?");
            $stmt->bind_param('sssi', $new_name, $new_bio, $new_photo, $uid);
        } else {
            $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, bio = ? WHERE id = ?");
            $stmt->bind_param('ssi', $new_name, $new_bio, $uid);
        }
        $stmt->execute();
        $stmt->close();
        $_SESSION['nama_lengkap'] = $new_name;
        header('Location: Profile.php?saved=1');
        exit();
    } else {
        // Columns missing: still update the name which always exists
        $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ? WHERE id = ?");
        $stmt->bind_param('si', $new_name, $uid);
        $stmt->execute();
        $stmt->close();
        $_SESSION['nama_lengkap'] = $new_name;
        $profile_msg = 'Nama disimpan. Untuk menyimpan bio & foto, impor dulu profile_columns.sql.';
    }
}

if (isset($_GET['saved'])) { $profile_msg = 'Profil berhasil diperbarui!'; }

// Current user details (include bio/photo only if the columns exist)
$select_cols = "nama_lengkap, username, email, role, created_at";
if ($has_profile_cols) { $select_cols .= ", bio, foto_profil"; }
$stmt = $conn->prepare("SELECT $select_cols FROM users WHERE id = ?");
$stmt->bind_param('i', $view_uid);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$me) {
    // Viewing our own missing account → log out; viewing a missing other user → bounce home
    if ($is_own) { session_destroy(); header('Location: login.php'); exit(); }
    header('Location: Profile.php');
    exit();
}

$user_bio   = $has_profile_cols ? ($me['bio'] ?? '') : '';
$user_photo = $has_profile_cols ? ($me['foto_profil'] ?? '') : '';
$default_avatar = 'images/default_avatar.svg';
$avatar_src = $user_photo ? $user_photo : $default_avatar;

$join_year = $me['created_at'] ? date('Y', strtotime($me['created_at'])) : '-';

// Viewed user's likes (most recent first)
$likes = [];
$stmt = $conn->prepare("SELECT species_slug, species_name, species_type, species_img, created_at
                        FROM likes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param('i', $view_uid);
$stmt->execute();
$lres = $stmt->get_result();
while ($r = $lres->fetch_assoc()) { $likes[] = $r; }
$stmt->close();

// Viewed user's comments (most recent first)
$comments = [];
$stmt = $conn->prepare("SELECT species_slug, comment_text, created_at
                        FROM comments WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param('i', $view_uid);
$stmt->execute();
$cres = $stmt->get_result();
while ($r = $cres->fetch_assoc()) { $comments[] = $r; }
$stmt->close();

/* Build a "slug -> real image" map straight from the DB so the like/comment
   thumbnails always use each species' actual main image (the old code relied
   on species_meta.php paths like images/elang_jawa.jpg that don't exist). The
   slug is computed the same way detail.php derives it. */
$species_img_map = [];
foreach (['flora', 'fauna'] as $__t) {
    if ($__res = $conn->query("SELECT id, nama_lokal, gambar_utama, detail_link FROM `$__t`")) {
        while ($__row = $__res->fetch_assoc()) {
            if (empty($__row['gambar_utama'])) continue;
            $__img = $__row['gambar_utama'];
            $__sl  = '';
            if (!empty($__row['detail_link']) && preg_match('/^(.+?)2?\.php$/i', $__row['detail_link'], $__m)) {
                $__sl = $__m[1];
            }
            if ($__sl === '' || stripos($__sl, 'detail') === 0) {
                $__sl = $__t . '-' . (int)$__row['id'];
            }
            $species_img_map[$__sl] = $__img;                          // by computed slug
            $species_img_map[$__t . '-' . (int)$__row['id']] = $__img; // by type-id
            if (!empty($__row['nama_lokal'])) $species_img_map[$__row['nama_lokal']] = $__img; // by name
        }
        $__res->free();
    }
}

$count_likes    = count($likes);
$count_comments = count($comments);

// Pick the best thumbnail for a liked/commented species: prefer the real DB
// image (by slug, then by name), otherwise use the given fallback.
function alnu_species_img($map, $slug, $name = '', $fallback = '') {
    if ($slug !== '' && !empty($map[$slug])) return $map[$slug];
    if ($name !== '' && !empty($map[$name])) return $map[$name];
    return $fallback !== '' ? $fallback : 'images/default_avatar.svg';
}

// Format a datetime into "x waktu yang lalu"
function waktu_lalu($datetime) {
    if (!$datetime) return '';
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'Baru saja';
    if ($diff < 3600)    return floor($diff / 60) . ' menit yang lalu';
    if ($diff < 86400)   return floor($diff / 3600) . ' jam yang lalu';
    if ($diff < 2592000) return floor($diff / 86400) . ' hari yang lalu';
    return date('d M Y', strtotime($datetime));
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= $is_own ? "Profil Saya" : "Profil " . htmlspecialchars($me['nama_lengkap'], ENT_QUOTES) ?> - Flora Dan Fauna Nusantara</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    /* ========================================= */
    /* CONFIGURATION & VARIABLES */
    /* ========================================= */
    :root{
      --accent: #2f8f56;         /* Hijau Utama */
      --accent-hover: #277949;   /* Hijau Gelap untuk Hover */
      --accent-light: #e6f7eb;   /* Hijau Muda Pudar */
      --muted: #6b7280;          /* Abu-abu teks */
      --card-bg: #ffffff;        /* Background Kartu */
      --bg-body: #f8faf8;        /* Background Halaman */
      --radius: 14px;
      --container: 1100px;
      --container2: 100%;
    }

    * { box-sizing: border-box; }
    
    body {
      margin: 0;
      font-family: "Poppins", sans-serif;
      color: #0f172a;
      background: var(--bg-body);
      -webkit-font-smoothing: antialiased;
    }

    /* ========================================= */
    /* NAVBAR BARU (Style dari Referensi) */
    /* ========================================= */
    .topbar {
      max-width: var(--container2);
      width: 100%;
      height: 50px; /* Sedikit diperbesar agar lega */
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-shrink: 0; 
      background-color: #FFFFFF;
      position: fixed; /* Membuat navbar menempel di atas */
      top: 0;
      left: 0;
      z-index: 100;
      padding: 0 20px 0 0;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding-right:10px;}

    .logo { display: flex; align-items: center; gap: 10px; font-weight: 700; }
    .logo-img { height: 50px; border-bottom-right-radius: 20px; }
    
    nav ul { display: flex; gap: 28px; list-style: none; margin: 0; padding: 0; }
    nav a { color: #283228; text-decoration: none; font-weight: 500; font-size: 15px; transition: 0.3s; }
    nav a:hover { color: var(--accent); }

    /* DROPDOWN MENU */
    .nav-tentang-container { position: relative; }
    .nav-overlay-dropdown {
      position: absolute;
      top: 150%; 
      left: 50%;
      transform: translateX(-50%) translateY(10px); 
      width: 300px; 
      background: var(--card-bg);
      border-radius: var(--radius);
      padding: 16px;
      box-shadow: 0 8px 24px rgba(15,23,42,0.15);
      border: 1px solid #f0f0f0;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
      z-index: 100;
    }
    .nav-overlay-dropdown .text { text-align: left; font-size: 14px; color: #333; }
    .nav-overlay-dropdown .text strong { color: #0f172a; font-size: 16px; display: block; margin-bottom: 5px; }
    
    .nav-tentang-container:hover .nav-overlay-dropdown {
      opacity: 1;
      visibility: visible;
      transform: translateX(-50%) translateY(0);
    }

    /* TOMBOL LOGIN/LOGOUT */

    .login-btn{
            background: #2F8F56 ;
            padding: 9px 18px; 
            border-radius: 999px; 
            border:0;
            color: #F7F7F7 ;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-btn:hover {
            background-color: #78d47a; /* Menggunakan warna aksen untuk hover */
            box-shadow: 0 4px 10px rgba(76, 175, 80, 0.3);
            transform: translateY(-1px);
        }

    /* ========================================= */
    /* MAIN CONTENT (Profil) */
    /* ========================================= */
    /* Tambahan padding-top karena navbar sekarang fixed */
    main { 
      max-width: var(--container); 
      margin: 0 auto; 
      padding: 110px 16px 80px; /* 110px agar tidak tertutup navbar */
    }

    .profile-section {
      background: var(--card-bg);
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.05);
      display: flex;
      align-items: center;
      gap: 40px;
      margin-bottom: 60px;
      border: 1px solid #f1f1f1;
    }

    .profile-avatar {
      width: 150px; height: 150px; border-radius: 50%; object-fit: cover;
      border: 4px solid white;
      box-shadow: 0 8px 24px rgba(47, 143, 86, 0.2);
    }

    .profile-info h1 { padding-left: 0; font-size: 32px; font-weight: 700; color: #1a1a1a; }
    .profile-role { 
      color: var(--accent); font-weight: 600; font-size: 14px; margin-bottom: 12px; display: block; 
    }
    .profile-bio { color: var(--muted); line-height: 1.6; max-width: 600px; margin-bottom: 24px; }
    
    .stats-row { display: flex; gap: 40px; border-top: 1px solid #eee; padding-top: 20px; }
    .stat h3 { margin: 0; font-size: 24px; color: #1a1a1a; }
    .stat span { font-size: 13px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.5px; }

    /* SECTION HEADERS */
    .section-header { margin-bottom: 30px; border-left: 5px solid var(--accent); padding-left: 15px; }
    .section-header h2 { font-size: 24px; font-weight: 700; margin: 0; }
    .section-header p { margin: 5px 0 0; color: var(--muted); font-size: 14px; }

    /* CARDS & GRID */
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 60px; }
    
    .card {
      background: var(--card-bg); border-radius: var(--radius); overflow: hidden;
      box-shadow: 0 8px 20px rgba(0,0,0,0.06); transition: 0.3s;
      text-decoration: none; color: inherit; display: block; border: 1px solid #f0f0f0;
    }
    .card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
    
    .card-img-wrapper { position: relative; height: 200px; }
    .card img { width: 100%; height: 100%; object-fit: cover; }
    .card .tag {
      position: absolute; bottom: 10px; right: 10px;
      background: rgba(255,255,255,0.9); padding: 4px 12px; border-radius: 99px;
      font-size: 12px; font-weight: 600; color: var(--accent);
    }
    
    .card-body { padding: 16px; }
    .card-title { font-weight: 600; font-size: 18px; margin-bottom: 6px; }
    .liked-date { font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 6px; }
    .heart-icon { fill: #ef4444; width: 14px; height: 14px; }

    /* KOMENTAR */
    .comment-list { display: flex; flex-direction: column; gap: 16px; }
    .comment-item {
      background: white; padding: 20px; border-radius: 12px;
      border: 1px solid #eee; display: flex; gap: 16px; align-items: flex-start;
      transition: 0.2s;
    }
    .comment-item:hover { border-color: var(--accent); }
    .comment-img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
    .comment-content { flex: 1; }
    .comment-meta { display: flex; justify-content: space-between; margin-bottom: 8px; }
    .comment-article { font-weight: 600; color: var(--accent); text-decoration: none; }
    .comment-date { font-size: 12px; color: var(--muted); }
    .comment-text { font-size: 14px; color: #4b5563; line-height: 1.5; margin: 0; background: #f9f9f9; padding: 10px; border-radius: 8px; }

    /* ========================================= */
    /* FOOTER BARU (Style dari Referensi) */
    /* ========================================= */
    .main-footer {
        background-color: #283228; 
        color: #d4d4d4;
        padding: 50px 40px 20px;
        border-top: 5px solid #4CAF50;
    }

    .footer-container {
        display: flex;
        justify-content: space-between;
        max-width: 1200px;
        margin: 0 auto;
        gap: 40px;
    }

    .footer-column { flex: 1; min-width: 200px; }

    .footer-column h3 {
        color: #fff;
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 20px;
        position: relative;
    }

    .footer-column h3::after {
        content: '';
        position: absolute; left: 0; bottom: -5px;
        width: 40px; height: 3px;
        background-color: #8BC34A; border-radius: 2px;
    }

    .about-us p { font-size: 0.9rem; line-height: 1.6; margin-bottom: 20px; }
    .copyright { font-size: 0.8rem; color: #6a746a; margin-top: 30px; }

    .quick-links ul { list-style: none; padding: 0; }
    .quick-links a {
        text-decoration: none; color: #d4d4d4;
        font-size: 0.95rem; line-height: 2.2;
        transition: color 0.3s ease;
    }
    .quick-links a:hover { color: #4CAF50; }

    .contact-info p { font-size: 0.9rem; margin-bottom: 20px; }
    
    /* Social Links - Fixing classes */
    .social-links p { font-size: 0.9rem; margin-bottom: 10px; color: #fff; }
    .social-icons-wrapper { display: flex; gap: 1rem; align-items: center; }
    
    .social-links a {
        color: #d4d4d4;
        transition: color 0.3s ease, transform 0.3s ease;
    }
    .social-links svg {
        width: 24px; height: 24px;
        stroke-width: 2;
    }
    .social-links a:hover {
        color: #8BC34A;
        transform: scale(1.1);
    }

    /* Responsive */
    @media (max-width: 768px) {
      .topbar { padding: 0 16px; }
      nav { display: none; } /* Sembunyikan menu desktop di HP */
      
      .profile-section { flex-direction: column; text-align: center; padding: 30px; }
      .stats-row { justify-content: center; }
      .grid-3 { grid-template-columns: 1fr; }
      
      .footer-container { flex-direction: column; text-align: center; }
      .footer-column h3::after { left: 50%; transform: translateX(-50%); }
      .social-icons-wrapper { justify-content: center; }
    }

    /* ========================================= */
    /* TAMBAHAN: FITUR EDIT PROFIL */
    /* ========================================= */
    
    /* Efek untuk teks yang bisa diedit */
    [contenteditable="true"] {
      outline: none;
      transition: 0.2s;
      border-radius: 4px;
      padding: 2px 5px;
      border: 1px dashed transparent; /* Border transparan */
    }

    /* Saat mouse diarahkan ke teks, muncul garis */
    [contenteditable="true"]:hover {
      border-color: var(--accent);
      cursor: text;
      background-color: #f0fdf4;
    }

    /* Saat teks sedang diketik */
    [contenteditable="true"]:focus {
      background-color: white;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(47, 143, 86, 0.2);
    }

    /* Wrapper Foto agar bisa dikasih tombol ubah */
    .profile-img-wrapper {
      position: relative;
      width: 150px;
      height: 150px;
      border-radius: 50%;
      cursor: pointer;
      overflow: hidden; /* Agar overlay tidak keluar lingkaran */
      border: 4px solid white;
      box-shadow: 0 8px 24px rgba(47, 143, 86, 0.2);
    }

    .profile-avatar {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block; /* Hilangkan gap bawah */
      border: none; /* Border dipindah ke wrapper */
      box-shadow: none;
    }

    /* Overlay Hitam Transparan saat Hover Foto */
    .change-photo-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: white;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .profile-img-wrapper:hover .change-photo-overlay {
      opacity: 1;
    }

    .icon-camera {
      width: 24px;
      height: 24px;
      margin-bottom: 5px;
      fill: white;
    }

    .text-photo {
      font-size: 12px;
      font-weight: 500;
    }

  </style>
</head>
<body>

  <header>
    <?php $nav_active=''; $nav_auth='logout'; include __DIR__ . '/navbar.php'; ?>

  </header>

  <main>
    <?php if ($profile_msg): ?>
      <div style="max-width:1100px; margin:0 auto 16px; padding:12px 18px; background:#e6f7eb; border:1px solid #2f8f56; color:#1b4332; border-radius:10px; font-weight:600;">
        <?= htmlspecialchars($profile_msg, ENT_QUOTES) ?>
      </div>
    <?php endif; ?>

    <?php if ($is_own): ?>
    <!-- OWN profile: editable form -->
    <form class="profile-section" method="POST" action="Profile.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="update_profile">

      <div class="profile-img-wrapper" onclick="document.getElementById('upload-photo').click()">
        <img id="profile-pic" src="<?= htmlspecialchars($avatar_src, ENT_QUOTES) ?>" alt="Profile" class="profile-avatar">
        
        <div class="change-photo-overlay">
          <svg class="icon-camera" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
          <span class="text-photo">Ubah Foto</span>
        </div>
      </div>
      
      <input type="file" id="upload-photo" name="foto_profil" accept="image/*" style="display: none;" onchange="previewImage(event)">
      
      <div class="profile-info">
        <input type="text" name="nama_lengkap" id="edit-name" value="<?= htmlspecialchars($me['nama_lengkap'], ENT_QUOTES) ?>"
               style="font-size:28px; font-weight:700; border:1px solid transparent; border-radius:8px; padding:4px 8px; width:100%; max-width:420px; background:transparent; transition:border-color .2s, background .2s;"
               onfocus="this.style.borderColor='#2f8f56'; this.style.background='#fff';"
               onblur="this.style.borderColor='transparent'; this.style.background='transparent';"
               title="Klik untuk mengedit nama" required>
        
        <span class="profile-role" style="margin-top:6px;"><?= $me['role'] === 'admin' ? 'Admin' : 'User' ?>
          &middot; @<?= htmlspecialchars($me['username'], ENT_QUOTES) ?>
        </span>
        
        <textarea name="bio" id="edit-bio" rows="2" placeholder="Tulis bio singkat tentang Anda..."
                  class="profile-bio"
                  style="width:100%; max-width:560px; border:1px solid transparent; border-radius:8px; padding:8px; resize:vertical; font-family:inherit; background:transparent; transition:border-color .2s, background .2s;"
                  onfocus="this.style.borderColor='#2f8f56'; this.style.background='#fff';"
                  onblur="this.style.borderColor='transparent'; this.style.background='transparent';"
                  title="Klik untuk mengedit bio"><?= htmlspecialchars($user_bio, ENT_QUOTES) ?></textarea>
        
        <div class="stats-row">
          <div class="stat">
            <h3><?= $count_likes ?></h3>
            <span>Disukai</span>
          </div>
          <div class="stat">
            <h3><?= $count_comments ?></h3>
            <span>Komentar</span>
          </div>
          <div class="stat">
            <h3><?= $join_year ?></h3>
            <span>Bergabung</span>
          </div>
        </div>

        <button type="submit" id="save-profile-btn"
                style="margin-top:16px; background:#2f8f56; color:#fff; border:none; border-radius:10px; padding:10px 24px; font-size:15px; font-weight:600; cursor:pointer; transition:background .2s;"
                onmouseover="this.style.background='#256e43';" onmouseout="this.style.background='#2f8f56';">
          Simpan Perubahan
        </button>
      </div>
    </form>

    <?php else: ?>
    <!-- OTHER user's profile: read-only -->
    <section class="profile-section">
      <div class="profile-img-wrapper" style="cursor:default;">
        <img src="<?= htmlspecialchars($avatar_src, ENT_QUOTES) ?>" alt="Profile" class="profile-avatar">
      </div>

      <div class="profile-info">
        <h1><?= htmlspecialchars($me['nama_lengkap'], ENT_QUOTES) ?></h1>

        <span class="profile-role" style="margin-top:6px;"><?= $me['role'] === 'admin' ? 'Admin' : 'User' ?>
          &middot; @<?= htmlspecialchars($me['username'], ENT_QUOTES) ?>
        </span>

        <p class="profile-bio">
          <?= $user_bio !== '' ? nl2br(htmlspecialchars($user_bio, ENT_QUOTES)) : '<em style="color:#aaa;">Pengguna ini belum menulis bio.</em>' ?>
        </p>

        <div class="stats-row">
          <div class="stat">
            <h3><?= $count_likes ?></h3>
            <span>Disukai</span>
          </div>
          <div class="stat">
            <h3><?= $count_comments ?></h3>
            <span>Komentar</span>
          </div>
          <div class="stat">
            <h3><?= $join_year ?></h3>
            <span>Bergabung</span>
          </div>
        </div>

        <a href="Profile.php" style="display:inline-block; margin-top:16px; background:#eef2f0; color:#2f8f56; text-decoration:none; border-radius:10px; padding:10px 24px; font-size:15px; font-weight:600;">
          &larr; Kembali ke profil saya
        </a>
      </div>
    </section>
    <?php endif; ?>
    
    <section id="liked-history">
      <div class="section-header">
        <h2>Histori Like</h2>
        <p>Koleksi flora dan fauna yang <?= $is_own ? "Anda" : "pengguna ini" ?> sukai baru-baru ini.</p>
      </div>

      <div class="grid-3">
        <?php if ($count_likes === 0): ?>
          <p style="grid-column:1/-1; color:#888; padding:30px 0; text-align:center;">
            <?= $is_own ? "Anda belum menyukai spesies apa pun. Buka halaman flora atau fauna dan tekan tombol &hearts; untuk menyukainya." : "Pengguna ini belum menyukai spesies apa pun." ?>
          </p>
        <?php else: ?>
          <?php foreach ($likes as $lk):
            $meta = get_species_meta($lk['species_slug']);
            $link = $meta['link'];
            $img  = alnu_species_img($species_img_map, $lk['species_slug'], $lk['species_name'] ?? '', ($lk['species_img'] ?: $meta['img']));
            $type = $lk['species_type'] ?: $meta['type'];
          ?>
          <a href="<?= htmlspecialchars($link, ENT_QUOTES) ?>" class="card">
            <div class="card-img-wrapper">
              <img src="<?= htmlspecialchars($img, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($lk['species_name'], ENT_QUOTES) ?>">
              <span class="tag"><?= htmlspecialchars($type, ENT_QUOTES) ?></span>
            </div>
            <div class="card-body">
              <div class="card-title"><?= htmlspecialchars($lk['species_name'], ENT_QUOTES) ?></div>
              <div class="liked-date">
                <svg class="heart-icon" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                Disukai pada <?= date('d M Y', strtotime($lk['created_at'])) ?>
              </div>
            </div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <section id="comments-history">
      <div class="section-header">
        <h2>Riwayat Komentar</h2>
        <p>Pendapat dan diskusi yang pernah <?= $is_own ? "Anda" : "pengguna ini" ?> bagikan.</p>
      </div>

      <div class="comment-list">
        <?php if ($count_comments === 0): ?>
          <p style="color:#888; padding:30px 0; text-align:center;">
            <?= $is_own ? "Anda belum menulis komentar apa pun. Kunjungi halaman spesies dan bagikan pendapat Anda di kolom komentar." : "Pengguna ini belum menulis komentar apa pun." ?>
          </p>
        <?php else: ?>
          <?php foreach ($comments as $cm):
            $meta = get_species_meta($cm['species_slug']);
            $cimg = alnu_species_img($species_img_map, $cm['species_slug'], '', $meta['img']);
          ?>
          <div class="comment-item">
            <img src="<?= htmlspecialchars($cimg, ENT_QUOTES) ?>" alt="Artikel" class="comment-img">
            <div class="comment-content">
              <div class="comment-meta">
                <a href="<?= htmlspecialchars($meta['link'], ENT_QUOTES) ?>" class="comment-article">Artikel: <?= htmlspecialchars($meta['name'], ENT_QUOTES) ?></a>
                <span class="comment-date"><?= waktu_lalu($cm['created_at']) ?></span>
              </div>
              <p class="comment-text">"<?= nl2br(htmlspecialchars($cm['comment_text'], ENT_QUOTES)) ?>"</p>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

  </main>

  <?php $footer_auth = true; include __DIR__ . '/footer.php'; ?>
  <script>
    // Preview the chosen profile photo (client-side only)
    function previewImage(event) {
      const file = event.target.files && event.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function (e) {
        const img = document.getElementById('profile-pic');
        if (img) img.src = e.target.result;
      };
      reader.readAsDataURL(file);
    }
  </script>
</body>
</html>