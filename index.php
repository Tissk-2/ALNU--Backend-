<?php
require_once __DIR__ . '/config.php';

/* ---------------- Landing page data: admin-managed via site_settings ----------------
   Admin chooses which species appear in each slot from Admin/edit_landing_page.php.
   Slots without a selection (or invalid ids) fall back to the next available row
   from the flora/fauna tables so the layout never breaks.                            */

$settings = [];
try {
    if ($res = $conn->query("SELECT setting_key, setting_value FROM site_settings")) {
        while ($row = $res->fetch_assoc()) {
            $settings[$row['setting_key']] = (string)$row['setting_value'];
        }
    }
} catch (Throwable $e) { /* table missing — settings stays empty */ }

function alnu_fetch_pool($conn, $type) {
    $rows = [];
    try {
        $res = $conn->query("SELECT id, nama_lokal, deskripsi_singkat, gambar_utama, detail_link FROM `$type` ORDER BY id ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) { $r['_type'] = $type; $rows[] = $r; }
        }
    } catch (Throwable $e) {}
    return $rows;
}
$flora_pool = alnu_fetch_pool($conn, 'flora');
$fauna_pool = alnu_fetch_pool($conn, 'fauna');
$mixed_pool = array_merge($flora_pool, $fauna_pool);

/* Rank the "Populer" pool by real popularity = number of likes (from the likes table),
   so the Flora & Fauna Populer section shows the most-liked species first.
   (Admin picks in site_settings still take priority when set.) */
function alnu_species_slug($type, $id, $detail_link) {
    $slug = '';
    if (!empty($detail_link) && preg_match('/^(.+?)2?\.php$/i', $detail_link, $m)) $slug = $m[1];
    if ($slug === '' || stripos($slug, 'detail') === 0) $slug = $type . '-' . $id;
    return $slug;
}
$alnu_like_counts = [];
try {
    if ($res = $conn->query("SELECT species_slug, COUNT(*) c FROM likes GROUP BY species_slug")) {
        while ($r = $res->fetch_assoc()) { $alnu_like_counts[$r['species_slug']] = (int)$r['c']; }
    }
} catch (Throwable $e) {}
foreach ($mixed_pool as &$__row) {
    $__row['_likes'] = $alnu_like_counts[alnu_species_slug($__row['_type'], (int)$__row['id'], $__row['detail_link'])] ?? 0;
}
unset($__row);
usort($mixed_pool, function ($a, $b) {
    if ($b['_likes'] !== $a['_likes']) return $b['_likes'] - $a['_likes'];
    return (int)$a['id'] - (int)$b['id'];   // stable tie-break
});

function alnu_find($pool, $type, $id) {
    foreach ($pool as $r) {
        if ($r['_type'] === $type && (int)$r['id'] === (int)$id) return $r;
    }
    return null;
}
function alnu_next($pool, &$used) {
    foreach ($pool as $r) {
        $k = $r['_type'] . ':' . $r['id'];
        if (!isset($used[$k])) { $used[$k] = true; return $r; }
    }
    return null;
}
function alnu_resolve_any($settings, $key, $mixed_pool, &$used) {
    $v = $settings[$key] ?? '';
    if ($v !== '' && preg_match('/^(flora|fauna):(\d+)$/', $v, $m)) {
        $row = alnu_find($mixed_pool, $m[1], $m[2]);
        if ($row) { $used[$row['_type'].':'.$row['id']] = true; return $row; }
    }
    return alnu_next($mixed_pool, $used);
}
function alnu_resolve_typed($settings, $key, $type, $pool, &$used) {
    $v = $settings[$key] ?? '';
    if ($v !== '' && ctype_digit($v)) {
        $row = alnu_find($pool, $type, $v);
        if ($row) { $used[$row['_type'].':'.$row['id']] = true; return $row; }
    }
    return alnu_next($pool, $used);
}

// "Flora Dan Fauna Populer" — share a used-set so the same species isn't repeated
$used_pop = [];
$featured = alnu_resolve_any($settings, 'featured_id',  $mixed_pool, $used_pop);
$popular1 = alnu_resolve_any($settings, 'popular_id_1', $mixed_pool, $used_pop);
$popular2 = alnu_resolve_any($settings, 'popular_id_2', $mixed_pool, $used_pop);
$popular3 = alnu_resolve_any($settings, 'popular_id_3', $mixed_pool, $used_pop);

// "Daftar Flora dan Fauna" — independent tracking per type
$used_flora = $used_fauna = [];
$flora_list = [
    alnu_resolve_typed($settings, 'list_flora_id_1', 'flora', $flora_pool, $used_flora),
    alnu_resolve_typed($settings, 'list_flora_id_2', 'flora', $flora_pool, $used_flora),
    alnu_resolve_typed($settings, 'list_flora_id_3', 'flora', $flora_pool, $used_flora),
];
$fauna_list = [
    alnu_resolve_typed($settings, 'list_fauna_id_1', 'fauna', $fauna_pool, $used_fauna),
    alnu_resolve_typed($settings, 'list_fauna_id_2', 'fauna', $fauna_pool, $used_fauna),
    alnu_resolve_typed($settings, 'list_fauna_id_3', 'fauna', $fauna_pool, $used_fauna),
];

function alnu_link($row) {
    if (!$row) return '#';
    return !empty($row['detail_link'])
        ? $row['detail_link']
        : 'detail.php?type=' . $row['_type'] . '&id=' . (int)$row['id'];
}
function alnu_img($row) {
    return !empty($row['gambar_utama']) ? $row['gambar_utama'] : 'images/placeholder.png';
}
function alnu_type_label($row) {
    return ($row['_type'] ?? '') === 'fauna' ? 'Fauna' : 'Flora';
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
      max-width: 1400px;
      width: 100%;
      height: 50px; 
      margin:0 auto; display:flex; align-items:center; justify-content:space-between; gap:16px;
      flex-shrink: 0; 
      background-color: #FFFFFF;
      position: fixed;
      z-index: 20;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
      padding: 0 10px;
      box-sizing: border-box;
      padding-left: 0; padding-right:10px;}
    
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
      display: inline-block;
      text-align: center;
      text-decoration: none;
      line-height: normal;
    }

    .login-btn:hover {
      background-color: #1d5124; /* Menggunakan warna aksen untuk hover */
      box-shadow: 0 4px 10px rgba(76, 175, 80, 0.3);
      transform: translateY(-1px);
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

    /* ── Live search results (guests) — same experience as the logged-in page ── */
    #search-results-section{ max-width:var(--container); margin:0 auto; padding:48px 16px 70px; }
    .sr-head{ font-size:28px; font-weight:700; color:#283228; margin:0 0 24px; }
    .sr-head span{ color:#2f8f56; }
    #search-results-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:24px; }
    @media (max-width:880px){ #search-results-grid{ grid-template-columns:repeat(2,1fr); } }
    @media (max-width:560px){ #search-results-grid{ grid-template-columns:1fr; } }
    .sr-card{ background:#fff; border:1px solid #eef0ec; border-radius:16px; overflow:hidden; box-shadow:0 8px 24px rgba(15,23,42,.08); text-decoration:none; color:inherit; display:block; transition:transform .25s ease, box-shadow .25s ease; }
    .sr-card:hover{ transform:translateY(-6px); box-shadow:0 16px 34px rgba(15,23,42,.16); }
    .sr-imgwrap{ position:relative; }
    .sr-card img{ width:100%; height:200px; object-fit:cover; display:block; }
    .sr-tag{ position:absolute; bottom:12px; right:12px; background:rgba(255,255,255,.92); padding:5px 12px; border-radius:999px; font-size:13px; font-weight:600; color:#2f8f56; }
    .sr-body{ padding:16px 18px; }
    .sr-title{ font-weight:700; font-size:18px; color:#283228; margin:0; }
    .sr-latin{ color:#888; font-style:italic; font-size:13px; margin:4px 0 0; }
    .sr-empty{ text-align:center; padding:60px 0; color:#888; }
    .sr-empty strong{ display:block; color:#283228; font-size:18px; margin-bottom:6px; }
    #search-results-grid mark{ background:#d8f3dc; color:#1b4332; border-radius:3px; padding:0 2px; }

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
    }
    
    @media (max-width:560px){
      nav ul{display:none}
      .grid-3{grid-template-columns:1fr}
      h1{font-size:36px}
      .section-title h2 { font-size: 28px; }
      .cta-section h2 { font-size: 28px; }
      
      /* CSS Responsif untuk footer baru */
      .footer-container { flex-direction: column; text-align: center; }
      .footer-column h3::after { left: 50%; transform: translateX(-50%); }
    }
  </style>
</head>
<body>
   <header class="site-header">
    <?php $nav_active='beranda'; $nav_auth='login'; include __DIR__ . '/navbar.php'; ?>
    
    <div class="hero">
      <div class="hero-left">
        <div class ="eyebrow">Beranda • Apa Yang Kita Lakukan</div>
        <h1>Flora Dan Fauna Nusantara</h1>
        <p style="color:rgba(255,255,255,0.9); margin-top:6px; max-width:550px; font-size: 17px; line-height: 1.6;">Website Alam Nusantara mengumpulkan katalog flora dan fauna untuk memberi informasi edukatif kepada masyarakat.</p>
        <div style="height:16px"></div>
        
        <form class="search" role="search" action="search.php" method="get">
          <svg class="search-ico" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="search" id="search-input" name="q" placeholder="Cari flora atau fauna..." aria-label="Cari flora atau fauna" autocomplete="off" />
          <button type="submit">Cari</button>
        </form>
      </div>
      </div>
  </header>
  
  <main>
    <section class="popular" aria-labelledby="popular-title">
      <div>
        <div class="section-title">
          <h2 id="popular-title">Flora Dan Fauna Populer</h2>
          <div class="muted"><aside>Website Alnu telah menggunakan kumpulan data flora dan fauna untuk memberi kesadaran kepada masyarakat umum</aside></div>
        </div>
        
        <?php if ($featured): ?>
        <a href="<?= htmlspecialchars(alnu_link($featured)) ?>" class="big-card">
          <img src="<?= htmlspecialchars(alnu_img($featured)) ?>" alt="<?= htmlspecialchars($featured['nama_lokal']) ?>"/>
          <h3><?= htmlspecialchars($featured['nama_lokal']) ?></h3>
          <?php if (!empty($featured['deskripsi_singkat'])): ?>
            <p><?= htmlspecialchars($featured['deskripsi_singkat']) ?></p>
          <?php endif; ?>
          <div><span class="tag"><?= alnu_type_label($featured) ?></span></div>
        </a>
        <?php else: ?>
          <div class="big-card" style="text-align:center;color:var(--muted);padding:48px 16px;">
            Belum ada data spesies. Tambahkan dari dashboard admin.
          </div>
        <?php endif; ?>
      </div>

      <aside class="right-stack">
        <?php foreach ([$popular1, $popular2, $popular3] as $sp): ?>
          <?php if (!$sp) continue; ?>
          <a href="<?= htmlspecialchars(alnu_link($sp)) ?>" class="mini-card">
            <img src="<?= htmlspecialchars(alnu_img($sp)) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>"/>
            <div class="meta">
              <strong><?= htmlspecialchars($sp['nama_lokal']) ?></strong>
              <?php if (!empty($sp['deskripsi_singkat'])): ?>
                <div class="muted" style="margin-top:6px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
                  <?= htmlspecialchars($sp['deskripsi_singkat']) ?>
                </div>
              <?php endif; ?>
              <div class="tag" style="margin-top: 12px;"><?= alnu_type_label($sp) ?></div>
            </div>
          </a>
        <?php endforeach; ?>
      </aside>
    </section>

    <section class="list-section" id="flora">
      <h2>Daftar Flora dan Fauna</h2>
      
      <div class="category-header">
        <span class="category-label">Flora</span>
        <a href="Flora.php" class="see-more-link">Lihat Selengkapnya &rarr;</a>
      </div>

      <div class="grid-3">
        <?php foreach ($flora_list as $sp): ?>
          <?php if (!$sp) continue; ?>
          <a href="<?= htmlspecialchars(alnu_link($sp)) ?>" class="card">
            <div class="card-img-wrapper">
              <img src="<?= htmlspecialchars(alnu_img($sp)) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>"/>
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
        <a href="Fauna.php" class="see-more-link">Lihat Selengkapnya &rarr;</a>
      </div>

      <div class="grid-3" id="fauna">
        <?php foreach ($fauna_list as $sp): ?>
          <?php if (!$sp) continue; ?>
          <a href="<?= htmlspecialchars(alnu_link($sp)) ?>" class="card">
            <div class="card-img-wrapper">
              <img src="<?= htmlspecialchars(alnu_img($sp)) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>"/>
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
  
  <!-- LIVE SEARCH RESULTS (guests) — shown when searching, hidden otherwise -->
  <section id="search-results-section" style="display:none;">
    <h2 class="sr-head">Hasil Pencarian: <span id="search-query-label"></span></h2>
    <div id="search-results-grid"></div>
    <div id="search-no-results" class="sr-empty" style="display:none;">
      <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 16px; display:block;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <strong>Tidak ada hasil untuk &ldquo;<span id="no-results-label"></span>&rdquo;</strong>
      <p style="margin:0; font-size:14px;">Coba kata kunci lain seperti nama lokal atau nama latin.</p>
    </div>
  </section>

  <?php include __DIR__ . '/footer.php'; ?>

  <script>
  // ── Live in-page search for guests (results pulled from the live DB) ──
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

  const searchInput    = document.getElementById('search-input');
  const resultsSection = document.getElementById('search-results-section');
  const resultsGrid    = document.getElementById('search-results-grid');
  const noResults      = document.getElementById('search-no-results');
  const queryLabel     = document.getElementById('search-query-label');
  const noResultsLabel = document.getElementById('no-results-label');
  const mainEl         = document.querySelector('main');

  function escapeHtml(s){ return String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }
  function highlight(text, q){
    const safe = escapeHtml(text);
    if (!q) return safe;
    const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return safe.replace(re, '<mark>$1</mark>');
  }

  function runSearch(doScroll){
    if (!searchInput) return;
    const q = searchInput.value.trim().toLowerCase();
    if (!q) { clearSearch(); return; }
    const matches = SPECIES_DB.filter(s =>
      s.name.toLowerCase().includes(q) ||
      s.latin.toLowerCase().includes(q) ||
      s.tag.toLowerCase().includes(q)
    );
    resultsSection.style.display = 'block';
    queryLabel.textContent     = searchInput.value.trim();
    noResultsLabel.textContent = searchInput.value.trim();
    if (matches.length === 0) {
      resultsGrid.style.display = 'none';
      noResults.style.display   = 'block';
    } else {
      noResults.style.display   = 'none';
      resultsGrid.style.display = 'grid';
      resultsGrid.innerHTML = matches.map(s => `
        <a href="${encodeURI(s.href)}" class="sr-card">
          <div class="sr-imgwrap">
            <img src="${escapeHtml(s.img)}" alt="${escapeHtml(s.name)}" loading="lazy" onerror="this.onerror=null;this.src='images/placeholder.svg';" />
            <span class="sr-tag">${escapeHtml(s.tag)}</span>
          </div>
          <div class="sr-body">
            <p class="sr-title">${highlight(s.name, q)}</p>
            <p class="sr-latin">${highlight(s.latin, q)}</p>
          </div>
        </a>`).join('');
    }
    // Only jump to the results when the user explicitly searches (Cari / Enter),
    // not on every keystroke.
    if (doScroll) {
      // Smooth-scroll so the "Hasil Pencarian" heading lands just below the
      // fixed navbar (~50px) instead of being hidden behind it.
      requestAnimationFrame(function () {
        var y = resultsSection.getBoundingClientRect().top + window.pageYOffset - 60;
        window.scrollTo({ top: y, behavior: 'smooth' });
      });
    }
  }

  function clearSearch(){
    if (searchInput) searchInput.value = '';
    resultsSection.style.display = 'none';
  }

  // Inline live-search disabled — the "Cari" button now opens the dedicated
  // results page (search.php?q=...) via a normal form submit.
  </script>
  </body>
</html>