<?php
/**
 * detail.php — single species detail page for any flora or fauna.
 *
 * Lookup priority (first hit wins):
 *   ?type=flora|fauna&id=N
 *   ?type=flora|fauna&link=Foo.php       (legacy detail_link)
 *   ?type=flora|fauna&name=Padma+Raksasa (nama_lokal)
 *
 * Replaces the per-species *.php and *2.php files. Navbar switches
 * between the public (Daftar button) and authenticated (avatar) chrome
 * based on $_SESSION['user_id'], so we no longer need two variants.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/nav_avatar.php';
require_once __DIR__ . '/species_schema.php';

alnu_ensure_species_columns($conn);

/* ---------- 1. Resolve type + species row ---------- */

$type = strtolower(trim($_GET['type'] ?? 'flora'));
if ($type !== 'flora' && $type !== 'fauna') $type = 'flora';

$id   = isset($_GET['id'])   ? (int)$_GET['id'] : 0;
$link = trim($_GET['link']   ?? '');
$name = trim($_GET['name']   ?? '');

function alnu_load_species($conn, $table, $id, $link, $name) {
    // Try the full post-migration column list first, fall back to the basic one.
    $cols_full  = "id, nama_lokal, nama_latin, status_konservasi, deskripsi_status, habitat,
                   deskripsi_singkat, deskripsi_fisik, peran_ekologis, sumber,
                   gambar_utama, detail_link,
                   kingdom, filum, kelas, ordo, famili, genus, spesies"
                . ($table === 'fauna' ? ", file_suara" : "");
    $cols_basic = "id, nama_lokal, nama_latin, status_konservasi, habitat,
                   deskripsi_singkat, deskripsi_fisik, peran_ekologis,
                   gambar_utama, detail_link";

    foreach ([$cols_full, $cols_basic] as $cols) {
        try {
            if ($id > 0) {
                $stmt = $conn->prepare("SELECT $cols FROM `$table` WHERE id = ? LIMIT 1");
                $stmt->bind_param('i', $id);
            } elseif ($link !== '') {
                $stmt = $conn->prepare("SELECT $cols FROM `$table` WHERE detail_link = ? LIMIT 1");
                $stmt->bind_param('s', $link);
            } elseif ($name !== '') {
                $stmt = $conn->prepare("SELECT $cols FROM `$table` WHERE nama_lokal = ? LIMIT 1");
                $stmt->bind_param('s', $name);
            } else {
                return null;
            }
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return $row ?: null;
        } catch (Throwable $e) {
            continue; // try the basic column list
        }
    }
    return null;
}

$species = alnu_load_species($conn, $type, $id, $link, $name);

if (!$species) {
    http_response_code(404);
    $missing_label = $id > 0 ? "id $id"
                  : ($link !== '' ? "link " . htmlspecialchars($link)
                  : ($name !== '' ? "nama " . htmlspecialchars($name)
                  : "tanpa parameter"));
    ?>
    <!doctype html><html lang="id"><head><meta charset="utf-8">
    <title>Spesies tidak ditemukan</title>
    <style>body{font-family:Poppins,system-ui,sans-serif;max-width:560px;margin:80px auto;padding:0 20px;color:#0f172a}
      a{color:#2f8f56;font-weight:600}</style></head><body>
      <h1>Spesies tidak ditemukan</h1>
      <p>Tidak ada entri di tabel <code><?= htmlspecialchars($type) ?></code> dengan <?= $missing_label ?>.</p>
      <p><a href="<?= $type === 'fauna' ? 'Fauna.php' : 'Flora.php' ?>">&larr; Kembali ke daftar <?= ucfirst($type) ?></a></p>
    </body></html>
    <?php
    exit;
}

/* ---------- 2. Normalise display variables ---------- */

$sp_id           = (int)($species['id'] ?? 0);
$sp_name         = htmlspecialchars($species['nama_lokal']        ?? '', ENT_QUOTES);
$sp_latin        = htmlspecialchars($species['nama_latin']        ?? '', ENT_QUOTES);
$sp_status       = htmlspecialchars($species['status_konservasi'] ?? '', ENT_QUOTES);
$sp_status_desc  = $species['deskripsi_status']  ?? '';
$sp_habitat      = htmlspecialchars($species['habitat']           ?? '', ENT_QUOTES);
$sp_desc_short   = $species['deskripsi_singkat'] ?? '';
$sp_desc_fisik   = $species['deskripsi_fisik']   ?? '';
$sp_peran        = $species['peran_ekologis']    ?? '';
$sp_sumber       = $species['sumber']            ?? '';
$sp_image        = htmlspecialchars(
    !empty($species['gambar_utama']) ? $species['gambar_utama'] : 'images/placeholder.png',
    ENT_QUOTES
);
$sp_sound        = ($type === 'fauna') ? ($species['file_suara'] ?? '') : '';

// "Filum" on fauna, "Divisi" on flora
$_filum_label = ($type === 'flora') ? 'Divisi' : 'Filum';
$_taxonomy_map = [
    'Kingdom'      => 'kingdom',
    $_filum_label  => 'filum',
    'Kelas'        => 'kelas',
    'Ordo'         => 'ordo',
    'Famili'       => 'famili',
    'Genus'        => 'genus',
    'Spesies'      => 'spesies',
];
$sp_taxonomy = [];
foreach ($_taxonomy_map as $label => $col) {
    if (!empty($species[$col])) {
        $sp_taxonomy[$label] = htmlspecialchars($species[$col], ENT_QUOTES);
    }
}

/* Parse the free-text Deskripsi Fisik field into bullets.
   Each non-empty line becomes a <li>. If a line contains a colon
   (e.g. "Hidung : ...") the prefix before the colon is bolded. */
function alnu_parse_bullets($text) {
    $items = [];
    foreach (preg_split("/(\r\n|\r|\n)/", (string)$text) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        // Strip leading list markers if the admin typed them.
        $line = preg_replace('/^[\-\*\x{2022}]\s+/u', '', $line);
        if (preg_match('/^([^:]{1,60})\s*:\s*(.+)$/u', $line, $m)) {
            $items[] = ['label' => trim($m[1]), 'body' => trim($m[2])];
        } else {
            $items[] = ['label' => '', 'body' => $line];
        }
    }
    return $items;
}
$sp_fisik_items = alnu_parse_bullets($sp_desc_fisik);

/* Render the free-text "Sumber" field safely: escape everything first, then
   turn any http(s) URL into a clickable link and keep the line breaks. */
function alnu_linkify_sources($text) {
    $esc = htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    $esc = preg_replace(
        '~(https?://[^\s<]+)~i',
        '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
        $esc
    );
    return nl2br($esc);
}

/* ---------- 3. Slug for comments/likes ----------
   Prefer a slug derived from the legacy detail_link (e.g. "Rafflesia.php"
   -> "Rafflesia") so existing comments/likes still attach to the same key.
   Otherwise fall back to "{type}-{id}" for admin-added species. */
$slug = '';
if (!empty($species['detail_link']) && preg_match('/^(.+?)2?\.php$/i', $species['detail_link'], $m)) {
    $slug = $m[1];
}
if ($slug === '' || stripos($slug, 'detail') === 0) {
    $slug = $type . '-' . $sp_id;
}

/* Handle a comment add/edit/delete BEFORE any HTML is sent, so comments.php's
   post -> redirect -> get works without "headers already sent". (comments.php
   is also included further down to render the comment list on a normal GET.) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['add', 'edit', 'delete'], true)) {
    $_species_slug = $slug;
    require __DIR__ . '/comments.php'; // processes the POST, redirects, and exits
}

$is_logged_in = isset($_SESSION['user_id']);
$user_display = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'User');
$user_role    = ucfirst($_SESSION['role'] ?? 'User');
$type_label   = $type === 'fauna' ? 'Fauna' : 'Flora';
$page_title   = $sp_name . ' | ' . $type_label . ' Nusantara';

// Navbar destinations differ for logged-in users (the *2 pages set).
$nav_home    = $is_logged_in ? 'Landing-Page2.php' : 'index.php';
$nav_flora   = $is_logged_in ? 'Flora2.php'        : 'Flora.php';
$nav_fauna   = $is_logged_in ? 'Fauna2.php'        : 'Fauna.php';
$nav_tentang = $is_logged_in ? 'Tentang2.php'      : 'Tentang.php';
$nav_bantuan = $is_logged_in ? 'Bantuan2.php'      : 'Bantuan.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#1e3a29;--accent:#2f8f56;--accent-bright:#4caf50;
            --danger:#c62828;--like:#c62828;
            --ink:#0f172a;--ink-soft:#475569;--muted:#6b7280;
            --bg:#f3f5f1;--card:#fff;--line:#e5e7eb;
            --pin:#d33b3b;--dna:#6b7280;--shield:#4caf50;--tree:#7a8978;
        }
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif}
        body{background:var(--bg);color:var(--ink);min-height:100vh}

        /* ---------- Topbar (matched to the landing page) ---------- */
        .topbar{
            width:100%;height:50px;display:flex;align-items:center;justify-content:space-between;
            gap:16px;flex-shrink:0;background:#fff;position:fixed;top:0;left:0;z-index:20;
            box-shadow:0 2px 10px rgba(0,0,0,0.05); padding-right:10px;}
        .logo{display:flex;align-items:center;gap:10px;font-weight:700}
        .logo-img{height:50px;width:auto;display:block;border-bottom-right-radius:30px}
        nav ul{display:none;gap:28px;list-style:none;margin:0;padding:0}
        @media (min-width:768px){nav ul{display:flex}}
        nav a{color:#283228;text-decoration:none;font-weight:500;font-size:15px}
        nav a:hover{color:#4CAF50;transition:.3s}
        nav a.active{color:var(--accent);font-weight:700}

        /* Tentang hover dropdown (from the landing page) */
        .nav-tentang-container{position:relative}
        .nav-overlay-dropdown{
            position:absolute;top:120%;left:50%;transform:translateX(-50%) translateY(10px);
            width:300px;background:#fff;border-radius:14px;padding:16px;
            box-shadow:0 8px 24px rgba(15,23,42,.15);border:1px solid #f0f0f0;
            opacity:0;visibility:hidden;transition:all .3s ease;z-index:100
        }
        .nav-overlay-dropdown .text{position:static;transform:none;color:#333;font-size:15px;white-space:normal;overflow:visible;text-align:left}
        .nav-overlay-dropdown .text strong{color:#0f172a;font-size:16px}
        .nav-tentang-container:hover .nav-overlay-dropdown{opacity:1;visibility:visible;transform:translateX(-50%) translateY(0)}

        .login-btn{
            background:#2F8F56;padding:9px 18px;border-radius:999px;border:0;
            color:#F7F7F7;font-weight:600;font-size:14px;cursor:pointer;transition:.3s;
            text-decoration:none;display:inline-block
        }
        .login-btn:hover{background:#277949}

        .user-profile{display:flex;align-items:center;gap:12px;cursor:pointer;text-decoration:none;color:inherit;
            padding:4px 8px;border-radius:50px;transition:background-color .2s}
        .user-profile:hover{background:#f3f4f6}
        .user-info{display:flex;flex-direction:column;text-align:right}
        .username{font-weight:600;font-size:14px;color:#283228;line-height:1.2}
        .user-role{font-size:11px;color:var(--muted)}
        .profile-pic{width:40px;height:40px;border-radius:50%;object-fit:cover}

        /* ---------- Hero banner ---------- */
        .hero-banner{
            position:relative;height:380px;background-color:#1e3a29;background-position:center;
            background-size:cover;background-repeat:no-repeat;color:#fff;margin-top:50px;
            display:flex;align-items:flex-end;padding:0 40px 100px
        }
        .hero-banner::before{
            content:'';position:absolute;inset:0;
            background:linear-gradient(to top,rgba(0,0,0,.65),rgba(0,0,0,0) 50%);z-index:1
        }
        .hero-content{position:relative;z-index:2;max-width:1200px;margin:0 auto;width:100%}
        .hero-content h1{font-size:2.4em;margin-bottom:4px;font-weight:700;letter-spacing:-.5px}
        .hero-content p{font-style:italic;font-size:1.05em;opacity:.95}

        /* ---------- Info cards (floating) ---------- */
        .info-cards-container{
            max-width:1200px;margin:-60px auto 40px;position:relative;z-index:3;
            display:flex;gap:24px;padding:0 40px;flex-wrap:wrap
        }
        .info-card{
            background:#fff;padding:18px 24px;border-radius:18px;
            box-shadow:0 14px 30px -16px rgba(15,23,42,.18),0 4px 12px rgba(15,23,42,.06);
            flex:1 1 360px
        }
        .info-card-row{display:flex;align-items:center;gap:18px;padding:14px 0;border-bottom:1px solid #eef0ed}
        .info-card-row:last-child{border-bottom:none}
        .info-card-row .icon{
            width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;
            font-size:20px;background:#f3f5f1;flex-shrink:0
        }
        .icon-pin{color:var(--pin)}
        .icon-dna{color:var(--dna)}
        .icon-shield{color:var(--shield)}
        .icon-tree{color:var(--tree)}
        .info-card-row .meta h3{font-size:.95em;font-weight:600;color:var(--ink);margin:0 0 2px}
        .info-card-row .meta p{font-size:.88em;color:var(--muted);margin:0;line-height:1.4}

        /* ---------- Main content card ---------- */
        .main-content{max-width:1200px;margin:0 auto 60px;padding:0 40px}
        .content-card{background:#fff;padding:34px 38px;border-radius:14px;box-shadow:0 4px 16px rgba(15,23,42,.06)}

        .category-bar{
            display:flex;align-items:center;justify-content:space-between;gap:16px;
            padding-bottom:18px;border-bottom:1px solid var(--line);margin-bottom:0
        }
        .category-label{font-size:1.4em;font-weight:700;color:var(--ink);margin:0}
        .like-row{display:flex;align-items:center;gap:12px;padding:14px 0 22px}
        .like-row{justify-content:flex-end}
        .like-button{
            cursor:pointer;background:#fff;color:var(--ink-soft);
            border:1px solid #dcdcdc;border-radius:8px;padding:8px 16px;
            font-size:.92em;font-weight:500;display:inline-flex;align-items:center;gap:8px;
            transition:.2s
        }
        .like-button i{font-size:14px}
        .like-button:hover{border-color:#bbb;background:#fafafa}
        .like-button.liked{color:var(--like);border-color:var(--like);background:#fff5f5}
        .like-count{font-size:.92em;font-weight:500;color:var(--muted)}

        .description-flex{display:flex;gap:24px;align-items:flex-start;margin-bottom:30px;flex-wrap:wrap}
        .description-flex img{width:170px;height:170px;border-radius:12px;object-fit:cover;flex-shrink:0;box-shadow:0 4px 12px rgba(15,23,42,.12)}
        .description-text{flex:1;min-width:280px;color:var(--ink);line-height:1.7;font-size:.97em}

        .section{margin-top:36px}
        .section h2{
            font-size:1.35em;color:var(--ink);font-weight:700;
            border-bottom:1px solid var(--line);padding-bottom:10px;margin-bottom:18px;
            display:flex;align-items:center;gap:10px
        }
        .section h2 i{color:var(--accent);font-size:.85em}

        .physical-list{list-style:none;padding-left:6px}
        .physical-list li{position:relative;padding:6px 0 6px 22px;line-height:1.6;color:var(--ink);font-size:.97em}
        .physical-list li::before{
            content:'';position:absolute;left:4px;top:14px;width:8px;height:8px;
            background:var(--ink);border-radius:50%
        }
        .physical-list strong{color:var(--ink);font-weight:700}

        .tax-table{margin:8px 0 4px;overflow-x:auto}
        .tax-table table{border-collapse:collapse;width:70%;min-width:380px;font-size:.95em}
        .tax-table th{background:#f3f5f1;font-weight:600;color:var(--ink)}
        .tax-table th,.tax-table td{border:1px solid #e5e7eb;padding:10px 16px;text-align:center}

        .status-paragraph{line-height:1.7;color:var(--ink);font-size:.97em}
        .status-pill{color:var(--danger);font-weight:600}

        .source-list{line-height:1.85;color:var(--ink-soft);font-size:.95em;word-break:break-word}
        .source-list a{color:var(--accent);text-decoration:none;font-weight:500}
        .source-list a:hover{text-decoration:underline}

        .audio-player{margin:6px 0 4px;padding:18px;background:#eef2ec;border-radius:10px}
        .audio-player audio{width:100%}

        .comments-section{margin-top:6px}

        /* ---------- Footer ---------- */
        .main-footer{background:#283228;color:#d4d4d4;padding:50px 40px 20px;border-top:5px solid var(--accent-bright);margin-top:40px}
        .footer-container{display:flex;justify-content:space-between;max-width:1200px;margin:0 auto;gap:40px;flex-wrap:wrap}
        .footer-column{flex:1;min-width:200px}
        .footer-column h3{color:#fff;font-size:1.2rem;font-weight:600;margin-bottom:20px;position:relative}
        .footer-column h3::after{content:'';position:absolute;left:0;bottom:-5px;width:40px;height:3px;background:#8BC34A;border-radius:2px}
        .about-us p{font-size:.9rem;line-height:1.6;margin-bottom:20px}
        .copyright{font-size:.8rem;color:#6a746a;margin-top:30px}
        .quick-links ul{list-style:none;padding:0}
        .quick-links a{text-decoration:none;color:#d4d4d4;font-size:.95rem;line-height:2.2}
        .quick-links a:hover{color:var(--accent-bright)}
        .contact-info p{font-size:.9rem;margin-bottom:20px}
        .social-links p{font-size:.9rem;margin-bottom:10px;color:#fff}
        .social-links a{color:#d4d4d4;margin-right:15px;display:inline-block;transition:color .3s ease,transform .3s ease}
        .social-links svg{width:24px;height:24px;stroke-width:1.5}
        .social-links a:hover{color:#8BC34A;transform:scale(1.1)}
        @media (max-width:560px){.footer-container{flex-direction:column;text-align:center}.footer-column h3::after{left:50%;transform:translateX(-50%)}}

        @media (max-width:768px){
            .hero-banner{padding:0 20px 80px;height:320px}
            .info-cards-container{padding:0 20px;margin-top:-40px}
            .main-content{padding:0 20px}
            .content-card{padding:24px}
            .description-flex img{width:140px;height:140px}
            .tax-table table{width:100%}
        }
    </style>
</head>
<body>

  <?php $nav_active = $type; $nav_auth = $is_logged_in ? 'profile' : 'login'; include __DIR__ . '/navbar.php'; ?>

  <div class="hero-banner" style="background-image:url('<?= $sp_image ?>');">
    <div class="hero-content">
      <h1><?= $sp_name ?></h1>
      <p><?= $sp_latin ?></p>
    </div>
  </div>

  <div class="info-cards-container">
    <div class="info-card">
      <div class="info-card-row">
        <div class="icon"><i class="fas fa-thumbtack icon-pin"></i></div>
        <div class="meta"><h3>Nama Lokal</h3><p><?= $sp_name ?: '—' ?></p></div>
      </div>
      <div class="info-card-row">
        <div class="icon"><i class="fas fa-dna icon-dna"></i></div>
        <div class="meta"><h3>Nama Latin</h3><p><?= $sp_latin ?: '—' ?></p></div>
      </div>
    </div>
    <div class="info-card">
      <div class="info-card-row">
        <div class="icon"><i class="fas fa-shield-halved icon-shield"></i></div>
        <div class="meta"><h3>Status Konservasi</h3><p><?= $sp_status ?: '—' ?></p></div>
      </div>
      <div class="info-card-row">
        <div class="icon"><i class="fas fa-tree icon-tree"></i></div>
        <div class="meta"><h3>Habitat Utama</h3><p><?= $sp_habitat ?: '—' ?></p></div>
      </div>
    </div>
  </div>

  <div class="main-content">
    <div class="content-card">

      <div class="category-bar">
        <h2 class="category-label"><?= $type_label ?></h2>
      </div>
      <div class="like-row">
        <button class="like-button" id="like-btn" data-slug="<?= htmlspecialchars($slug, ENT_QUOTES) ?>">
          <i class="far fa-heart"></i><span class="like-label">Suka</span>
        </button>
        <span class="like-count" id="like-count">0 Suka</span>
      </div>

      <div class="description-flex">
        <img src="<?= $sp_image ?>" alt="<?= $sp_name ?>">
        <div class="description-text">
          <?php if (!empty($sp_desc_short)): ?>
            <p><strong><?= $sp_name ?></strong>, <?= nl2br(htmlspecialchars($sp_desc_short, ENT_QUOTES)) ?></p>
          <?php else: ?>
            <p style="color:var(--muted)">Belum ada deskripsi singkat untuk <strong><?= $sp_name ?></strong>.</p>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!empty($sp_fisik_items)): ?>
        <div class="section">
          <h2>Deskripsi Fisik</h2>
          <ul class="physical-list">
            <?php foreach ($sp_fisik_items as $item): ?>
              <li>
                <?php if ($item['label'] !== ''): ?>
                  <strong><?= htmlspecialchars($item['label']) ?></strong> : <?= htmlspecialchars($item['body']) ?>
                <?php else: ?>
                  <?= htmlspecialchars($item['body']) ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if (!empty($sp_taxonomy)): ?>
        <div class="section">
          <h2>Klasifikasi Ilmiah</h2>
          <div class="tax-table">
            <table>
              <thead><tr><th>Klasifikasi</th><th>Keterangan</th></tr></thead>
              <tbody>
                <?php foreach ($sp_taxonomy as $label => $value): ?>
                  <tr><td><?= $label ?></td><td><?= $value ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($sp_peran)): ?>
        <div class="section">
          <h2>Peran Ekologis dan Budaya</h2>
          <p class="status-paragraph"><?= nl2br(htmlspecialchars($sp_peran, ENT_QUOTES)) ?></p>
        </div>
      <?php endif; ?>

      <?php if ($sp_status !== ''): ?>
        <div class="section">
          <h2>Status Konservasi</h2>
          <p class="status-paragraph">
            Berdasarkan data dari IUCN Red List, status konservasi <?= $sp_name ?> adalah
            <span class="status-pill"><?= $sp_status ?></span>.
            <?php if (!empty($sp_status_desc)): ?>
              <?= nl2br(htmlspecialchars($sp_status_desc, ENT_QUOTES)) ?>
            <?php endif; ?>
          </p>
        </div>
      <?php endif; ?>

      <?php if ($type === 'fauna' && !empty($sp_sound)): ?>
        <div class="section">
          <h2>Suara Fauna</h2>
          <div class="audio-player">
            <audio controls src="<?= htmlspecialchars($sp_sound, ENT_QUOTES) ?>"></audio>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($sp_sumber)): ?>
        <div class="section">
          <h2><i class="fas fa-book"></i> Sumber &amp; Referensi</h2>
          <div class="source-list"><?= alnu_linkify_sources($sp_sumber) ?></div>
        </div>
      <?php endif; ?>

      <div class="section comments-section">
        <h2><i class="fas fa-comments"></i> Diskusi &amp; Komentar</h2>
        <?php
        $_species_slug = $slug;
        include __DIR__ . '/comments.php';
        ?>
      </div>
    </div>
  </div>

  <?php $footer_auth = $is_logged_in; include __DIR__ . '/footer.php'; ?>

  <script>
  (function () {
    const btn   = document.getElementById('like-btn');
    const icon  = btn.querySelector('i');
    const label = btn.querySelector('.like-label');
    const count = document.getElementById('like-count');
    const slug  = btn.getAttribute('data-slug');
    let busy = false;

    function paint(liked, n) {
      btn.classList.toggle('liked', !!liked);
      icon.className = liked ? 'fas fa-heart' : 'far fa-heart';
      label.textContent = liked ? 'Disukai' : 'Suka';
      if (typeof n === 'number') count.textContent = n.toLocaleString('id-ID') + ' Suka';
    }

    fetch('like_handler.php?action=status&slug=' + encodeURIComponent(slug))
      .then(r => r.json())
      .then(d => { if (d.ok) paint(d.liked, d.count); })
      .catch(() => {});

    btn.addEventListener('click', function () {
      if (busy) return;
      busy = true;
      const body = new URLSearchParams();
      body.append('action', 'toggle');
      body.append('slug', slug);
      fetch('like_handler.php', { method: 'POST', body })
        .then(r => r.json())
        .then(d => {
          busy = false;
          if (d.ok) paint(d.liked, d.count);
          else if (d.error === 'not_logged_in') {
            if (confirm('Anda harus masuk untuk menyukai spesies. Buka halaman masuk?')) {
              window.location.href = 'login.php';
            }
          }
        })
        .catch(() => { busy = false; });
    });
  })();
  </script>
</body>
</html>
