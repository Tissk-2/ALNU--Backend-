<?php
require_once 'config.php';
require_once 'nav_avatar.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

/* ============================================================
   Load admin-picked species for the landing page.
   - site_settings holds slot -> selection ("flora:7" / "fauna:3" / "5")
   - We then fetch the actual rows for the picked species and keep
     them indexed by slot key. Empty / invalid / deleted picks fall
     back to the first N rows of the relevant table.
   ============================================================ */
$landingSlots = [
    'featured_id'     => 'any',
    'popular_id_1'    => 'any',
    'popular_id_2'    => 'any',
    'popular_id_3'    => 'any',
    'popular_id_4'    => 'any',
    'list_flora_id_1' => 'flora',
    'list_flora_id_2' => 'flora',
    'list_flora_id_3' => 'flora',
    'list_fauna_id_1' => 'fauna',
    'list_fauna_id_2' => 'fauna',
    'list_fauna_id_3' => 'fauna',
];
$picks = array_fill_keys(array_keys($landingSlots), null); // slot => ['type'=>'flora|fauna','id'=>int]

try {
    if ($res = @$conn->query("SELECT setting_key, setting_value FROM site_settings")) {
        while ($row = $res->fetch_assoc()) {
            $k = $row['setting_key'];
            $v = trim((string)$row['setting_value']);
            if ($v === '' || !isset($landingSlots[$k])) continue;
            if ($landingSlots[$k] === 'any') {
                if (preg_match('/^(flora|fauna):(\d+)$/', $v, $m)) {
                    $picks[$k] = ['type' => $m[1], 'id' => (int)$m[2]];
                }
            } elseif (ctype_digit($v)) {
                $picks[$k] = ['type' => $landingSlots[$k], 'id' => (int)$v];
            }
        }
    }
} catch (Throwable $e) {
    // site_settings table doesn't exist yet — fall back to defaults below.
}

/* Helper: fetch one species row by type+id (or null). */
function landing_fetch_species($conn, $type, $id) {
    if ($type !== 'flora' && $type !== 'fauna') return null;
    $table = $type; // safe: hard-coded literal above
    $stmt = $conn->prepare("SELECT id, nama_lokal, nama_latin, deskripsi_singkat, gambar_utama, detail_link FROM `$table` WHERE id = ? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) $row['type'] = $type;
    return $row ?: null;
}

/* Helper: fallback — first N rows of a given table. */
function landing_fetch_first($conn, $type, $limit) {
    if ($type !== 'flora' && $type !== 'fauna') return [];
    $table = $type;
    $limit = (int)$limit;
    $rows = [];
    if ($res = @$conn->query("SELECT id, nama_lokal, nama_latin, deskripsi_singkat, gambar_utama, detail_link FROM `$table` ORDER BY id ASC LIMIT $limit")) {
        while ($r = $res->fetch_assoc()) { $r['type'] = $type; $rows[] = $r; }
    }
    return $rows;
}

/* Slug used by the likes system (matches detail.php). */
function landing_species_slug($type, $id, $detail_link) {
    $slug = '';
    if (!empty($detail_link) && preg_match('/^(.+?)2?\.php$/i', $detail_link, $m)) $slug = $m[1];
    if ($slug === '' || stripos($slug, 'detail') === 0) $slug = $type . '-' . $id;
    return $slug;
}

/* Helper: flora+fauna combined, ranked by real popularity (number of likes). */
function landing_fetch_popular_mixed($conn, $limit) {
    $counts = [];
    if ($res = @$conn->query("SELECT species_slug, COUNT(*) c FROM likes GROUP BY species_slug")) {
        while ($r = $res->fetch_assoc()) { $counts[$r['species_slug']] = (int)$r['c']; }
    }
    $rows = [];
    foreach (['flora', 'fauna'] as $type) {
        if ($res = @$conn->query("SELECT id, nama_lokal, nama_latin, deskripsi_singkat, gambar_utama, detail_link FROM `$type`")) {
            while ($r = $res->fetch_assoc()) {
                $r['type'] = $type;
                $r['like_count'] = $counts[landing_species_slug($type, (int)$r['id'], $r['detail_link'])] ?? 0;
                $rows[] = $r;
            }
        }
    }
    usort($rows, function ($a, $b) {
        if ($b['like_count'] !== $a['like_count']) return $b['like_count'] - $a['like_count'];
        return (int)$a['id'] - (int)$b['id'];
    });
    return array_slice($rows, 0, (int)$limit);
}

/* Resolve a single slot: prefer admin pick, else fall back to a default. */
function landing_resolve_one($conn, $pick, $defaultType) {
    if ($pick) {
        $row = landing_fetch_species($conn, $pick['type'], $pick['id']);
        if ($row) return $row;
    }
    return null;
}

/* ---- Build display data ---- */
$popPool = landing_fetch_popular_mixed($conn, 50); // most-liked species first

// Featured big card
$featured = landing_resolve_one($conn, $picks['featured_id'], 'flora');
if (!$featured) {
    $featured = $popPool[0] ?? null; // most-liked species overall
}

// 4 popular mini cards
$popular = [];
$usedIds = $featured ? [$featured['type'].':'.$featured['id']] : [];
foreach (['popular_id_1','popular_id_2','popular_id_3','popular_id_4'] as $k) {
    $row = landing_resolve_one($conn, $picks[$k], 'fauna');
    if ($row) {
        $popular[] = $row;
        $usedIds[] = $row['type'].':'.$row['id'];
    } else {
        $popular[] = null; // fill later
    }
}
// Fill empty popular slots from the database, skipping already-used species.
if (in_array(null, $popular, true)) {
    $pool = $popPool; // candidates already ranked by popularity (likes)
    foreach ($popular as $i => $val) {
        if ($val !== null) continue;
        while (!empty($pool)) {
            $cand = array_shift($pool);
            $key = $cand['type'].':'.$cand['id'];
            if (!in_array($key, $usedIds, true)) {
                $popular[$i] = $cand;
                $usedIds[]   = $key;
                break;
            }
        }
    }
    // Remove any still-null entries (database has too few species).
    $popular = array_values(array_filter($popular));
}

// 3 list flora cards
$listFlora = [];
$usedFlora = [];
foreach (['list_flora_id_1','list_flora_id_2','list_flora_id_3'] as $k) {
    $row = landing_resolve_one($conn, $picks[$k], 'flora');
    if ($row) { $listFlora[] = $row; $usedFlora[] = (int)$row['id']; }
    else      { $listFlora[] = null; }
}
if (in_array(null, $listFlora, true)) {
    $pool = landing_fetch_first($conn, 'flora', 6);
    foreach ($listFlora as $i => $val) {
        if ($val !== null) continue;
        while (!empty($pool)) {
            $cand = array_shift($pool);
            if (!in_array((int)$cand['id'], $usedFlora, true)) {
                $listFlora[$i] = $cand;
                $usedFlora[]   = (int)$cand['id'];
                break;
            }
        }
    }
    $listFlora = array_values(array_filter($listFlora));
}

// 3 list fauna cards
$listFauna = [];
$usedFauna = [];
foreach (['list_fauna_id_1','list_fauna_id_2','list_fauna_id_3'] as $k) {
    $row = landing_resolve_one($conn, $picks[$k], 'fauna');
    if ($row) { $listFauna[] = $row; $usedFauna[] = (int)$row['id']; }
    else      { $listFauna[] = null; }
}
if (in_array(null, $listFauna, true)) {
    $pool = landing_fetch_first($conn, 'fauna', 6);
    foreach ($listFauna as $i => $val) {
        if ($val !== null) continue;
        while (!empty($pool)) {
            $cand = array_shift($pool);
            if (!in_array((int)$cand['id'], $usedFauna, true)) {
                $listFauna[$i] = $cand;
                $usedFauna[]   = (int)$cand['id'];
                break;
            }
        }
    }
    $listFauna = array_values(array_filter($listFauna));
}

/* Helper for tag label */
function landing_tag_label($type) {
    return strtolower($type) === 'fauna' ? 'Fauna' : 'Flora';
}
function landing_link($row) {
    return !empty($row['detail_link']) ? $row['detail_link'] : '#';
}
function landing_img($row) {
    return !empty($row['gambar_utama']) ? $row['gambar_utama'] : 'images/raplesia.png';
}
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Flora Dan Fauna Nusantara</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root{
      --accent: #2f8f56;
      --accent-light: #e6f7eb;
      --muted: #6b7280;
      --card-bg: #ffffff;
      --radius: 14px;
      --container: 1100px;
      --container2: 100% ;
    }
    *{box-sizing:border-box}
    html,body{width: 100%; height:100%}
    body{
      margin:0;
      font-family: "Poppins", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
      color:#0f172a;
      background:#e9ede4;
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
    }
    
    /* HEADER (HERO SECTION) */
    .site-header{
      background:linear-gradient(180deg, rgba(0,0,0,0.45), rgba(0,0,0,0.35)),url('https://plus.unsplash.com/premium_photo-1664297926110-7cf2385f8280?ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&q=80&w=1198') center top/cover no-repeat ;
      min-height: 95vh;
      color:#fff;
      padding: 0 16px 24px 0;
      position:relative;
      flex-direction: column;
    }

    .topbar{
      max-width:var(--container2);
      width: 100%;
      height: 50px; 
      margin:0 auto; display:flex; align-items:center; justify-content:space-between; gap:16px;
      flex-shrink: 0; 
      background-color: #FFFFFF;
      position: fixed;
      z-index: 20;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding-right:10px;}
    
    .logo{display:flex; align-items:center; gap:10px; font-weight:700}
    .logo-img {
      height: 50px ;
      border-bottom-right-radius:30px ;
    }
    nav ul{display:flex; gap: 28px; list-style:none; margin:0; padding:0}
    nav a{color: #283228; text-decoration:none; font-weight:500; font-size: 15px;}
    nav a:hover {
      color: #4CAF50;
      transition: 0.3s;
    }

    /* ======================================================= */
    /* == BLOK CSS UNTUK DROPDOWN NAVIGASI 'TENTANG' == */
    /* ======================================================= */
    .nav-tentang-container {
      position: relative;
    }
    .nav-overlay-dropdown {
      position: absolute;
      top: 120%; 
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
    .nav-overlay-dropdown .text {
      position: static;
      transform: none;
      color: #333; 
      font-size: 15px;
      white-space: normal; 
      overflow: visible;
      text-align: left;
    }
    .nav-overlay-dropdown .text strong {
        color: #0f172a;
        font-size: 16px;
    }
    .nav-tentang-container:hover .nav-overlay-dropdown {
      opacity: 1;
      visibility: visible;
      transform: translateX(-50%) translateY(0);
    }
    /* ================================== */
    /* == AKHIR BLOK CSS DROPDOWN == */
    /* ================================== */
    
    /* === CSS PROFILE SECTION (BARU) === */
    .user-profile {
      display: flex;
      align-items: center;
      gap: 12px;
      cursor: pointer;
      text-decoration: none;
      color: inherit;
      padding: 4px 8px;
      border-radius: 50px;
      transition: background-color 0.2s;
    }
    
    .user-profile:hover {
        background-color: #f3f4f6;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        text-align: right;
    }

    .username {
        font-weight: 600;
        font-size: 14px;
        color: #283228;
        line-height: 1.2;
    }

    .user-role {
        font-size: 11px;
        color: var(--muted);
    }

    .profile-pic {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }
    /* === AKHIR CSS PROFILE === */

    .hero{
      max-width:var(--container);
      width: 100%;
      margin: 0 auto;
      flex-grow: 1;
      display: flex;
      align-items: stretch;
      padding: 28px 0; /* Padding vertikal */
    }
    .hero-left{flex:1}
    
    .eyebrow{
      color:rgba(255,255,255,0.9); 
      font-weight:500; 
      margin-bottom:12px;
      margin-top: 150px;
      font-size: 15px;
    }
    h1{
      font-size: 56px; 
      margin:0 0 24px; 
      line-height:1.15;
      font-weight: 700;
    }

    .image {
      border-bottom-right-radius: 20px ;
      width: 100px;
    }

    .image-horizontal {
      transform: scaleX(-1);
    }
    
    .search{
      display:flex;
      gap:10px;
      align-items:center;
      background:#fff;
      border-radius:999px;
      padding:7px 7px 7px 18px;
      max-width:480px;
      width:100%;
      box-shadow:0 12px 32px rgba(0,0,0,0.18);
      transition:box-shadow .25s ease, transform .25s ease;
    }
    .search:focus-within{
      box-shadow:0 16px 40px rgba(0,0,0,0.22), 0 0 0 4px rgba(76,175,80,0.30);
      transform:translateY(-2px);
    }
    .search .search-ico{
      width:20px;
      height:20px;
      flex-shrink:0;
      color:#2f8f56;
      stroke-width:2.2;
    }
    .search input{
      flex:1;
      min-width:0;
      padding:11px 0;
      border:0;
      outline:0;
      background:transparent;
      font-size:15px;
      font-family:"Poppins", sans-serif;
      color:#283228;
    }
    .search input::placeholder{
      color:#9aa39a;
    }
    .search button{
      display:inline-flex;
      align-items:center;
      gap:7px;
      background:var(--accent);
      color:#fff;
      border:0;
      padding:11px 24px;
      border-radius:999px;
      cursor:pointer;
      font-weight:600;
      font-size:15px;
      transition:background .25s ease, transform .2s ease, box-shadow .2s ease;
      box-shadow:0 8px 18px -6px rgba(47,143,86,0.85);
    }
    .search button:hover{
      background:#277949;
      transform:translateY(-1px);
      box-shadow:0 12px 22px -6px rgba(47,143,86,0.95);
    }

    /* Main content */
    main{max-width:var(--container); margin:0 auto; padding:80px 16px}
    
    .section-title{
      display:flex; 
      align-items:flex-start;
      justify-content:space-between; 
      gap:24px;
      margin-bottom: 24px;
    }
    .section-title h2{
      margin:0; 
      font-size: 32px;
      font-weight: 600;
      line-height: 1.3;
      flex-basis: 50%;
    }
    .section-title .muted{
      font-size: 15px;
      flex-basis: 45%;
      text-align: right;
      color: var(--muted);
    }

    /* Popular area */
    .popular{
      display:grid; 
      grid-template-columns:1fr 400px;
      gap:28px;
    }
    
    .tag{
      display:inline-block; 
      padding: 6px 12px; 
      border-radius:999px; 
      font-size: 13px; 
      font-weight: 500;
      background: var(--accent-light);
      color: var(--accent);
      border: 0;
    }

    .big-card{
      background:var(--card-bg); 
      border-radius:var(--radius); 
      padding: 16px; 
      box-shadow: 0 8px 24px rgba(15,23,42,0.08);
      border: 1px solid #f0f0f0;
      transition: 0.3s;
      text-decoration: none;
      color: inherit;
      display: block;
    }
    .big-card img{width:100%; height:340px; object-fit:cover; border-radius:10px}
    .big-card h3{margin:16px 0 8px; font-size: 20px;}
    .big-card p{
      margin:0 0 16px; color:var(--muted); font-size:15px; line-height: 1.6;
      display:-webkit-box; -webkit-line-clamp:4; -webkit-box-orient:vertical; overflow:hidden;
    }

    .big-card:hover {
      box-shadow: 0 12px 30px rgba(15,23,42,0.15);
      transform: translateY(-7px) 
    }

    .right-stack{display:flex; flex-direction:column; gap:20px}
    .mini-card{
      text-decoration: none ;
      color: #0F172A ;
      display:flex; 
      gap:16px; 
      align-items:flex-start; 
      background:var(--card-bg); 
      padding:16px; 
      border-radius:12px; 
      box-shadow: 0 6px 14px rgba(15,23,42,0.06);
      border: 1px solid #f0f0f0;
      transition: 0.3s;
      cursor: pointer;
    }

    .mini-card:hover {
      box-shadow: 0 8px 18px rgba(15,23,42,0.1);
      transform: translateX(7px);
    }
    .mini-card, .card {
      cursor: pointer;
      text-decoration: none;
      color: #0F172A;
    }

    .mini-card img{
      width: 100px;
      height: 100px; 
      object-fit:cover; 
      border-radius:10px;
      flex-shrink: 0;
    }
    .mini-card .meta{flex:1}
    .mini-card .meta strong {
      font-size: 17px;
      font-weight: 600;
    }
    .mini-card .meta .muted {
      margin-top: 6px;
      font-size: 14px;
      line-height: 1.5;
      display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden;
    }
    .mini-card .tag {
      margin-top: 12px;
    }

    /* Gallery lists */
    .list-section{margin-top: 80px;}
    .list-section h2 { font-size: 32px; font-weight: 600; }

    /* === CSS BARU UNTUK HEADER KATEGORI === */
    .category-header {
      display: flex;
      justify-content: space-between; /* Membuat teks di kiri dan link di kanan */
      align-items: center;
      margin-top: 6px;
      margin-bottom: 18px;
    }

    .category-label {
      color: var(--muted);
      font-size: 16px;
    }

    .see-more-link {
      font-size: 13px;
      color: var(--accent); /* Menggunakan warna hijau tema */
      font-weight: 600;
      text-decoration: none;
      border: 1px solid var(--accent-light);
      padding: 4px 12px;
      border-radius: 20px;
      transition: 0.3s;
    }

    .see-more-link:hover {
      background-color: var(--accent);
      color: #fff;
    }
    
    .grid-3{display:grid; grid-template-columns:repeat(3,1fr); gap: 24px;}
    
    .card{
      background:var(--card-bg); 
      border-radius:14px; 
      overflow:hidden; 
      box-shadow: 0 8px 24px rgba(15,23,42,0.08);
      border: 1px solid #f0f0f0;
      transition: 0.3s;
    }

    .card:hover {
      box-shadow: 0 12px 30px rgba(15,23,42,0.15);
      transform: translateY(-5px);
    }

    .card-img-wrapper {
      position: relative;
    }
    .card img{width:100%; height:220px; object-fit:cover; display:block}
    
    .card .tag {
      position: absolute;
      bottom: 12px;
      right: 12px;
      background: rgba(255,255,255,0.9);
      backdrop-filter: blur(4px);
    }

    .card .card-body{   
      padding: 16px;
    }
    .card .title{
      font-weight: 600; 
      font-size: 18px;
      margin: 0;
    }
    
    .cta-section {
      margin: 100px 0 80px;
      text-align: center;
    }
    .cta-section h2 {
      font-size: 36px;
      font-weight: 600;
      line-height: 1.4;
      max-width: 650px;
      margin: 0 auto;
    }

    .cta-button {
      background: var(--accent);
      color: #fff;
      padding: 14px 30px;
      border-radius: 999px;
      border: 0;
      cursor: pointer;
      font-weight: 600;
      font-size: 17px;
      text-decoration: none;
      display: inline-block;
      margin-top: 24px;
      box-shadow: 0 8px 16px rgba(47, 143, 86, 0.3);
      transition: 0.3s;
    }

    .cta-button:hover {
      background: #277949;
      box-shadow: 0 10px 20px rgba(47, 143, 86, 0.4);
      transform: translateY(-1px);
    }
    
    
    /* ========================================= */
    /* FOOTER (BAGIAN BAWAH) - CSS BARU DARI ANDA */
    /* ========================================= */

    .main-footer {
        /* Warna Background Hijau Gelap Solid (sesuai navbar) */
        background-color: #283228; 
        color: #d4d4d4; /* Warna teks abu-abu terang */
        padding: 50px 40px 20px; /* Padding atas, samping, dan bawah */
        border-top: 5px solid #4CAF50; /* Garis pemisah hijau cerah (aksen) */
        font-family: 'Poppins', sans-serif;
    }

    .footer-container {
        display: flex;
        justify-content: space-between;
        max-width: 1200px; /* Batasi lebar container agar tidak terlalu lebar di layar besar */
        margin: 0 auto;
        gap: 40px;
    }

    /* KONTROL KOLOM */
    .footer-column {
        flex: 1; /* Memberikan porsi yang sama pada setiap kolom */
        min-width: 200px;
    }

    .footer-column h3 {
        color: #fff; /* Judul kolom lebih cerah */
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 20px;
        position: relative;
    }

    /* Garis dekoratif minimalis di bawah judul kolom */
    .footer-column h3::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: -5px;
        width: 40px;
        height: 3px;
        background-color: #8BC34A; /* Hijau cerah */
        border-radius: 2px;
    }

    /* TENTANG KAMI */
    .about-us p {
        font-size: 0.9rem;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .copyright {
        font-size: 0.8rem;
        color: #6a746a;
        margin-top: 30px;
    }

    /* NAVIGASI CEPAT */
    .quick-links ul {
        list-style: none;
        padding: 0;
    }

    .quick-links a {
        text-decoration: none;
        color: #d4d4d4;
        font-size: 0.95rem;
        line-height: 2.2; /* Jarak antar tautan */
        transition: color 0.3s ease;
    }

    .quick-links a:hover {
        color: #4CAF50; /* Warna hijau cerah saat hover */
    }

    /* KONTAK & SOSIAL MEDIA */
    .contact-info p {
        font-size: 0.9rem;
        margin-bottom: 20px;
    }

    .social-links p {
        font-size: 0.9rem;
        margin-bottom: 10px;
        color: #fff;
    }

    .social-links a {
        color: #d4d4d4;
        margin-right: 15px;
        transition: color 0.3s ease, transform 0.3s ease;
    }

    .social-links svg {
        width: 28px; /* Ukuran ikon sedikit lebih besar */
        height: 28px;
        stroke-width: 1.5; /* Membuat garis ikon terlihat lebih tipis/elegan */
    }

    .social-links a:hover {
        color: #8BC34A; /* Hijau terang saat hover */
        transform: scale(1.1); /* Sedikit efek zoom */
    }

    .btn-login-link {
        text-decoration: none; /* Hilangkan garis bawah pada tautan */
        /* Mungkin tambahkan margin-left jika diperlukan untuk jarak */
        margin-left: 15px;
    }

    .btn-login-nav {
        /* Tetap gunakan style tombol yang sudah ada */
        background-color: #4CAF50; 
        color: #fff;
        padding: 8px 15px;
        border: 1px solid #4CAF50;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s;
    }
    
   
    
    
    /* Responsive */
    @media (max-width:980px){
      .popular{grid-template-columns:1fr}
      .hero{flex-direction:column; text-align: center; align-items: center;}
      .hero-left { text-align: center; }
      .search { margin: 0 auto; }
      .section-title { flex-direction: column; text-align: left; align-items: flex-start;}
      .section-title .muted { text-align: left; }
      .big-card img{height:260px}
      .grid-3{grid-template-columns:repeat(2,1fr)}
      #search-results-grid{grid-template-columns:repeat(2,1fr) !important}
    }
    
    @media (max-width:560px){
      nav ul{display:none}
      .grid-3{grid-template-columns:1fr}
      h1{font-size:36px}
      .section-title h2 { font-size: 28px; }
      .cta-section h2 { font-size: 28px; }
      #search-results-grid{grid-template-columns:1fr !important}
      
      /* CSS Responsif untuk footer baru */
      .footer-container { flex-direction: column; text-align: center; }
      .footer-column h3::after { left: 50%; transform: translateX(-50%); }
    }
  </style>
</head>
<body>
   <header class="site-header">
    <?php $nav_active='beranda'; $nav_auth='profile'; include __DIR__ . '/navbar.php'; ?>
    
    <div class="hero">
      <div class="hero-left">
        <div class ="eyebrow">Beranda • Apa Yang Kita Lakukan</div>
        <h1>Flora Dan Fauna Nusantara</h1>
        <p style="color:rgba(255,255,255,0.9); margin-top:6px; max-width:550px; font-size: 17px; line-height: 1.6;">Website Alam Nusantara mengumpulkan katalog flora dan fauna untuk memberi informasi edukatif kepada masyarakat.</p>
        <div style="height:16px"></div>

        <form class="search" role="search" action="search.php" method="get">
          <svg class="search-ico" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="search" id="search-input" name="q" placeholder="Cari flora atau fauna..." aria-label="Cari flora atau fauna" autocomplete="off" />
          <button id="search-btn" type="submit">Cari</button>
        </form>
      </div>
      </div>
  </header>
  
  <main>
    <section class="popular" aria-labelledby="popular-title" id="section-popular">
      <div>
        <div class="section-title">
          <h2 id="popular-title">Flora Dan Fauna Populer</h2>
          <div class="muted"><aside>Website Alnu telah menggunakan kumpulan data flora dan fauna untuk memberi kesadaran kepada masyarakat umum</aside></div>
        </div>
        
        <?php if ($featured): ?>
        <a href="<?= htmlspecialchars(landing_link($featured)) ?>" class="big-card">
          <img src="<?= htmlspecialchars(landing_img($featured)) ?>" alt="<?= htmlspecialchars($featured['nama_lokal']) ?>"/>
          <h3><?= htmlspecialchars($featured['nama_lokal']) ?></h3>
          <p><?= htmlspecialchars($featured['deskripsi_singkat'] ?? '') ?></p>
          <div><span class="tag"><?= landing_tag_label($featured['type']) ?></span></div>
        </a>
        <?php endif; ?>
      </div>

      <aside class="right-stack">
        <?php foreach ($popular as $sp): ?>
        <a href="<?= htmlspecialchars(landing_link($sp)) ?>" class="mini-card">
          <img src="<?= htmlspecialchars(landing_img($sp)) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>"/>
          <div class="meta">
            <strong><?= htmlspecialchars($sp['nama_lokal']) ?></strong>
            <div class="muted" style="margin-top:6px"><?= htmlspecialchars($sp['deskripsi_singkat'] ?? '') ?></div>
            <div class="tag" style="margin-top: 12px;"><?= landing_tag_label($sp['type']) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </aside>
    </section>

    <section class="list-section" id="section-list">
      <h2>Daftar Flora dan Fauna</h2>
      
      <div class="category-header">
        <span class="category-label">Flora</span>
        <a href="Flora2.php" class="see-more-link">Lihat Selengkapnya &rarr;</a>
      </div>

      <div class="grid-3">
        <?php foreach ($listFlora as $sp): ?>
        <a href="<?= htmlspecialchars(landing_link($sp)) ?>" class="card">
          <div class="card-img-wrapper">
            <img src="<?= htmlspecialchars(landing_img($sp)) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>"/>
            <span class="tag">Flora</span>
          </div>
          <div class="card-body">
            <div class="title"><?= htmlspecialchars($sp['nama_lokal']) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <div style="height:28px"></div>

      <div class="category-header">
        <span class="category-label">Fauna</span>
        <a href="Fauna2.php" class="see-more-link">Lihat Selengkapnya &rarr;</a>
      </div>

      <div class="grid-3" id="fauna">
        <?php foreach ($listFauna as $sp): ?>
        <a href="<?= htmlspecialchars(landing_link($sp)) ?>" class="card">
          <div class="card-img-wrapper">
            <img src="<?= htmlspecialchars(landing_img($sp)) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>"/>
            <span class="tag">Fauna</span>
          </div>
          <div class="card-body">
            <div class="title"><?= htmlspecialchars($sp['nama_lokal']) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </section>
    
  </main>
  
  <!-- SEARCH RESULTS SECTION (hidden by default; shown here, above the footer, when searching) -->
  <section id="search-results-section" style="display:none; margin-top:60px; padding:0 24px 60px;">
    <div style="max-width:1100px; margin:0 auto;">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:24px;">
        <h2 style="font-size:28px; font-weight:600;">Hasil Pencarian: <span id="search-query-label" style="color:var(--primary,#2d6a4f);"></span></h2>
      </div>
      <div id="search-results-grid" style="display:grid; grid-template-columns:repeat(3,1fr); gap:24px;"></div>
      <div id="search-no-results" style="display:none; text-align:center; padding:60px 0; color:#888;">
        <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 16px; display:block;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <p style="font-size:18px; font-weight:600; margin:0 0 8px;">Tidak ada hasil untuk "<span id="no-results-label"></span>"</p>
        <p style="font-size:14px; margin:0;">Coba kata kunci lain seperti nama lokal atau nama latin.</p>
      </div>
    </div>
  </section>

  <?php $footer_auth = true; include __DIR__ . '/footer.php'; ?>

  <script>
  // ── Search database: all species on this page ──────────────────────────
  // Built from the database so images (gambar_utama) and detail links are
  // always correct and every species (incl. newly added ones) is searchable.
  const SPECIES_DB = <?php
    $__search_db = [];
    foreach (['flora' => 'Flora', 'fauna' => 'Fauna'] as $__t => $__label) {
        if ($__r = @$conn->query("SELECT id, nama_lokal, nama_latin, gambar_utama FROM `$__t` ORDER BY nama_lokal ASC")) {
            while ($__row = $__r->fetch_assoc()) {
                $__search_db[] = [
                    'name'  => (string)$__row['nama_lokal'],
                    'latin' => (string)$__row['nama_latin'],
                    'tag'   => $__label,
                    'href'  => 'detail.php?type=' . $__t . '&id=' . (int)$__row['id'],
                    'img'   => !empty($__row['gambar_utama']) ? $__row['gambar_utama'] : 'images/placeholder.svg',
                ];
            }
            $__r->free();
        }
    }
    echo json_encode($__search_db, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  ?>;

  const searchInput   = document.getElementById('search-input');
  const resultsSection = document.getElementById('search-results-section');
  const resultsGrid    = document.getElementById('search-results-grid');
  const noResults      = document.getElementById('search-no-results');
  const queryLabel     = document.getElementById('search-query-label');
  const noResultsLabel = document.getElementById('no-results-label');
  const popularSection = document.getElementById('section-popular');
  const listSection    = document.getElementById('section-list');
  const mainEl         = document.querySelector('main');

  function runSearch(doScroll) {
    const q = searchInput.value.trim().toLowerCase();
    if (!q) { clearSearch(); return; }

    const matches = SPECIES_DB.filter(s =>
      s.name.toLowerCase().includes(q) ||
      s.latin.toLowerCase().includes(q) ||
      s.tag.toLowerCase().includes(q)
    );

    resultsSection.style.display = 'block';
    queryLabel.textContent       = searchInput.value.trim();
    noResultsLabel.textContent   = searchInput.value.trim();

    if (matches.length === 0) {
      resultsGrid.style.display  = 'none';
      noResults.style.display    = 'block';
    } else {
      noResults.style.display    = 'none';
      resultsGrid.style.display  = 'grid';
      resultsGrid.innerHTML      = matches.map(s => `
        <a href="${s.href}" class="card" style="text-decoration:none;">
          <div class="card-img-wrapper">
            <img src="${s.img}" alt="${s.name}" loading="lazy" onerror="this.onerror=null;this.src='images/placeholder.svg';" />
            <span class="tag">${s.tag}</span>
          </div>
          <div class="card-body">
            <div class="title">${highlight(s.name, q)}</div>
            <div style="font-size:13px; color:#888; font-style:italic; margin-top:4px;">${highlight(s.latin, q)}</div>
          </div>
        </a>`).join('');
    }
    // Jump to the results only on an explicit search (Cari / Enter).
    if (doScroll) {
      // Smooth-scroll so the "Hasil Pencarian" heading lands just below the
      // fixed navbar (~50px) instead of being hidden behind it.
      requestAnimationFrame(function () {
        var y = resultsSection.getBoundingClientRect().top + window.pageYOffset - 60;
        window.scrollTo({ top: y, behavior: 'smooth' });
      });
    }
  }

  function highlight(text, q) {
    const re = new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return text.replace(re, '<mark style="background:#d8f3dc; color:#1b4332; border-radius:3px; padding:0 2px;">$1</mark>');
  }

  function clearSearch() {
    searchInput.value            = '';
    resultsSection.style.display = 'none';
    searchInput.focus();
  }

  // Inline live-search disabled — the "Cari" button now opens the dedicated
  // results page (search.php?q=...) via a normal form submit.
  </script>

  </body>
</html>