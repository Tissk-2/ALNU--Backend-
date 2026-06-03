<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/species_meta.php';

$query = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$results = [];

// The "*2.php" species pages require login. Whenever a non-login
// public summary page exists (e.g. Rafflesia.php for Rafflesia2.php),
// prefer that so search results don't bounce visitors to login.
function alnu_public_link($link) {
    if (!$link) return $link;
    if (preg_match('/^(.*)2\.php$/i', $link, $m)) {
        $candidate = $m[1] . '.php';
        if (is_file(__DIR__ . '/' . $candidate)) {
            return $candidate;
        }
    }
    return $link;
}

// True when the target page redirects guests to login.php.
// Used to suppress the single-match auto-redirect for pages like
// komodo2.php that have no public summary version.
function alnu_requires_login($link) {
    if (!$link) return false;
    $path = __DIR__ . '/' . $link;
    if (!is_file($path)) return false;
    $head = @file_get_contents($path, false, null, 0, 1500);
    return $head !== false && strpos($head, "Location: login.php") !== false;
}

if ($query !== '') {
    $needle = mb_strtolower($query);

    // 1) Search the DB-backed flora and fauna tables (if they exist).
    foreach (['flora' => 'Flora', 'fauna' => 'Fauna'] as $table => $type) {
        try {
            $stmt = $conn->prepare(
                "SELECT id, nama_lokal, nama_latin, deskripsi_singkat, gambar_utama, detail_link
                 FROM `$table`
                 WHERE nama_lokal LIKE ? OR nama_latin LIKE ? OR deskripsi_singkat LIKE ?"
            );
            if ($stmt) {
                $like = '%' . $query . '%';
                $stmt->bind_param('sss', $like, $like, $like);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($row = $res->fetch_assoc()) {
                    $row_id = (int)($row['id'] ?? 0);
                    // Prefer the unified detail page — works for both legacy
                    // and admin-added species without bouncing to login.
                    $link = $row_id > 0
                        ? 'detail.php?type=' . strtolower($type) . '&id=' . $row_id
                        : (!empty($row['detail_link']) ? alnu_public_link($row['detail_link']) : '#');
                    $key = strtolower(($row['nama_lokal'] ?? '') . '|' . $link);
                    $results[$key] = [
                        'name'  => $row['nama_lokal'] ?? '',
                        'latin' => $row['nama_latin'] ?? '',
                        'desc'  => $row['deskripsi_singkat'] ?? '',
                        'img'   => !empty($row['gambar_utama']) ? $row['gambar_utama'] : 'images/placeholder.svg',
                        'link'  => $link,
                        'type'  => $type,
                    ];
                }
                $stmt->close();
            }
        } catch (Throwable $e) {
            // Table missing or other issue — fall through to static fallback.
        }
    }

    // 2) Static catalog so every flora/fauna featured on the site is
    //    searchable by common name, Latin name, or popular aliases —
    //    even when the DB tables haven't been seeded.
    $static_catalog = [
        ['name'=>'Padma Raksasa','latin'=>'Rafflesia arnoldii','type'=>'Flora','link'=>'Rafflesia.php','img'=>'images/rapleisaIndex.png',
         'aliases'=>['rafflesia','bunga rafflesia','bunga bangkai','padma'],
         'desc'=>'Bunga raksasa parasit endemik hutan tropis Sumatera dan Kalimantan.'],
        ['name'=>'Kantong Semar','latin'=>'Nepenthes','type'=>'Flora','link'=>'KantongSemar.php','img'=>'images/kantongsemar.png',
         'aliases'=>['nepenthes','kantong semar','tumbuhan karnivora'],
         'desc'=>'Tumbuhan karnivora yang memerangkap serangga di dalam kantong.'],
        ['name'=>'Anggrek Hitam','latin'=>'Coelogyne pandurata','type'=>'Flora','link'=>'AnggrekHitam.php','img'=>'images/anggrekhitam.png',
         'aliases'=>['anggrek','black orchid','coelogyne'],
         'desc'=>'Anggrek langka endemik Kalimantan dengan bibir bunga hitam khas.'],
        ['name'=>'Pohon Eboni','latin'=>'Diospyros celebica','type'=>'Flora','link'=>'PohonEboni.php','img'=>'images/pohoneboni.png',
         'aliases'=>['eboni','kayu hitam','diospyros'],
         'desc'=>'Pohon kayu hitam bernilai tinggi yang tumbuh di Sulawesi.'],
        ['name'=>'Harimau Sumatera','latin'=>'Panthera tigris sumatrae','type'=>'Fauna','link'=>'HarimauSumatra.php','img'=>'images/harimausumatra.png',
         'aliases'=>['harimau','tiger','panthera','sumatran tiger'],
         'desc'=>'Subspesies harimau terkecil yang hanya hidup di Pulau Sumatera.'],
        ['name'=>'Bekantan','latin'=>'Nasalis larvatus','type'=>'Fauna','link'=>'Bekantan.php','img'=>'images/bekantan.png',
         'aliases'=>['bekantan','monyet belanda','proboscis monkey','nasalis'],
         'desc'=>'Monyet berhidung panjang dari hutan bakau Kalimantan.'],
        ['name'=>'Elang Jawa','latin'=>'Nisaetus bartelsi','type'=>'Fauna','link'=>'ElangJawa.php','img'=>'images/elangjawa.png',
         'aliases'=>['elang','garuda','javan hawk-eagle','nisaetus'],
         'desc'=>'Burung pemangsa endemik Pulau Jawa, inspirasi lambang Garuda.'],
        ['name'=>'Kukang Jawa','latin'=>'Nycticebus javanicus','type'=>'Fauna','link'=>'KukangJawa.php','img'=>'images/kukangjawa.png',
         'aliases'=>['kukang','slow loris','nycticebus','malu malu'],
         'desc'=>'Primata kecil nokturnal endemik Jawa, terancam perdagangan ilegal.'],
        ['name'=>'Merak Hijau','latin'=>'Pavo muticus','type'=>'Fauna','link'=>'Burung-Merak.php','img'=>'images/burungmerak.png',
         'aliases'=>['merak','burung merak','peacock','pavo'],
         'desc'=>'Burung dengan bulu ekor panjang yang dapat dikembangkan seperti kipas.'],
        ['name'=>'Rusa Timor','latin'=>'Rusa timorensis','type'=>'Fauna','link'=>'RusaTimor.php','img'=>'images/rusa_timor.jpg',
         'aliases'=>['rusa','deer','timor deer'],
         'desc'=>'Rusa tropis asli kepulauan Nusa Tenggara.'],
        ['name'=>'Kakatua Raja','latin'=>'Probosciger aterrimus','type'=>'Fauna','link'=>'Kakatua.php','img'=>'images/kakatua_raja.jpg',
         'aliases'=>['kakatua','cockatoo','palm cockatoo','probosciger'],
         'desc'=>'Burung kakatua hitam berukuran besar dari Papua.'],
        ['name'=>'Komodo','latin'=>'Varanus komodoensis','type'=>'Fauna','link'=>'komodo2.php','img'=>'images/komodo.jpg',
         'aliases'=>['komodo','varanus','komodo dragon','biawak komodo'],
         'desc'=>'Kadal terbesar di dunia yang hidup di Pulau Komodo dan sekitarnya.'],
    ];

    // Only fall back to this static catalog when the DB returned nothing
    // (e.g. tables not seeded yet) — otherwise the DB rows above are the
    // source of truth, and these would add duplicates with stale images.
    if (empty($results)) foreach ($static_catalog as $sp) {
        $haystack = mb_strtolower($sp['name'] . ' ' . $sp['latin'] . ' ' . implode(' ', $sp['aliases']));
        if (mb_strpos($haystack, $needle) === false) continue;

        $link = alnu_public_link($sp['link']);
        $key  = strtolower($sp['name'] . '|' . $link);
        if (isset($results[$key])) continue;

        $results[$key] = [
            'name'  => $sp['name'],
            'latin' => $sp['latin'],
            'desc'  => $sp['desc'],
            'img'   => $sp['img'],
            'link'  => $link,
            'type'  => $sp['type'],
        ];
    }

    $results = array_values($results);

    // 3) Always show the results page — even for a single match — so the user
    //    lands on the search results list instead of being sent straight to
    //    the species' detail page. (They click a card to open the species.)
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Hasil Pencarian | Alam Nusantara</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root{
      --accent:#2f8f56;--accent-light:#e6f7eb;--muted:#6b7280;--card-bg:#fff;--radius:14px;
    }
    *{box-sizing:border-box}
    body{margin:0;font-family:"Poppins",system-ui,-apple-system,"Segoe UI",Roboto,Arial;color:#0f172a;background:#e9ede4}
    .topbar{max-width:1400px;width:100%;height:50px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:16px;background:#fff;position:fixed;top:0;left:0;right:0;z-index:20;box-shadow:0 2px 10px rgba(0,0,0,.05);padding:0 10px; padding-right:10px;}
    .logo-img{height:50px;border-bottom-right-radius:30px}
    nav ul{display:flex;gap:28px;list-style:none;margin:0;padding:0}
    nav a{color:#283228;text-decoration:none;font-weight:500;font-size:15px}
    nav a:hover{color:#4CAF50;transition:.3s}
    .nav-tentang-container{position:relative}
    .nav-overlay-dropdown{position:absolute;top:120%;left:50%;transform:translateX(-50%) translateY(10px);width:300px;background:#fff;border-radius:14px;padding:16px;box-shadow:0 8px 24px rgba(15,23,42,.15);border:1px solid #f0f0f0;opacity:0;visibility:hidden;transition:all .3s ease;z-index:100}
    .nav-overlay-dropdown .text{color:#333;font-size:15px;text-align:left}
    .nav-overlay-dropdown .text strong{color:#0f172a;font-size:16px}
    .nav-tentang-container:hover .nav-overlay-dropdown{opacity:1;visibility:visible;transform:translateX(-50%) translateY(0)}
    .login-btn{background:#2F8F56;padding:9px 18px;border-radius:999px;border:0;color:#F7F7F7;font-weight:600;font-size:14px;text-decoration:none}
    main{max-width:1100px;margin:90px auto 60px;padding:0 16px}
    h1{font-size:32px;font-weight:600;margin:0 0 8px}
    .muted{color:var(--muted);font-size:15px;margin-bottom:24px}
    .search{display:flex;gap:8px;align-items:center;background:#fff;border-radius:999px;padding:8px;padding-left:20px;max-width:520px;box-shadow:0 8px 22px rgba(0,0,0,.08);margin-bottom:36px}
    .search input{flex:1;padding:10px 0;border:0;outline:0;font-size:15px;font-family:inherit;color:#333}
    .search button{background:var(--accent);color:#fff;border:0;padding:10px 22px;border-radius:999px;cursor:pointer;font-weight:500;font-size:15px}
    .search button:hover{background:#277949;transition:.3s}
    .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
    @media (max-width:880px){.grid{grid-template-columns:repeat(2,1fr)}}
    @media (max-width:560px){.grid{grid-template-columns:1fr}}
    .card{background:var(--card-bg);border-radius:14px;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,.08);border:1px solid #f0f0f0;transition:.3s;text-decoration:none;color:inherit;display:block}
    .card:hover{box-shadow:0 12px 30px rgba(15,23,42,.15);transform:translateY(-5px)}
    .card-img-wrapper{position:relative}
    .card img{width:100%;height:200px;object-fit:cover;display:block}
    .tag{position:absolute;bottom:12px;right:12px;background:rgba(255,255,255,.92);backdrop-filter:blur(4px);padding:6px 12px;border-radius:999px;font-size:13px;font-weight:500;color:var(--accent)}
    .card-body{padding:16px}
    .title{font-weight:600;font-size:18px;margin:0 0 4px}
    .latin{color:var(--muted);font-style:italic;font-size:13px;margin:0 0 8px}
    .desc{color:var(--muted);font-size:14px;line-height:1.5;margin:0;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
    .empty{background:#fff;border:1px solid #f0f0f0;border-radius:14px;padding:48px 24px;text-align:center;color:var(--muted)}
    .empty strong{color:#0f172a;display:block;margin-bottom:6px;font-size:18px}
    .back{display:inline-block;margin-top:16px;color:var(--accent);text-decoration:none;font-weight:600}
    .back:hover{text-decoration:underline}
  </style>
</head>
<body>
  <?php $nav_active=''; $nav_auth = isset($_SESSION['user_id']) ? 'profile' : 'login'; include __DIR__ . '/navbar.php'; ?>

  <main>
    <h1>Hasil Pencarian</h1>
    <?php if ($query === ''): ?>
      <p class="muted">Masukkan kata kunci untuk mencari flora atau fauna.</p>
    <?php else: ?>
      <p class="muted">
        <?= count($results) ?> hasil ditemukan untuk
        &ldquo;<strong><?= htmlspecialchars($query) ?></strong>&rdquo;.
      </p>
    <?php endif; ?>

    <form class="search" role="search" action="search.php" method="get">
      <input type="search" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Cari flora atau fauna..." aria-label="Cari flora atau fauna" required>
      <button type="submit">Cari</button>
    </form>

    <?php if ($query !== '' && empty($results)): ?>
      <div class="empty">
        <strong>Tidak ada hasil yang cocok.</strong>
        Coba kata kunci lain, misalnya &ldquo;Rafflesia&rdquo;, &ldquo;Bekantan&rdquo;, atau &ldquo;Anggrek&rdquo;.
        <div><a class="back" href="index.php">&larr; Kembali ke Beranda</a></div>
      </div>
    <?php elseif (!empty($results)): ?>
      <div class="grid">
        <?php foreach ($results as $r): ?>
          <a class="card" href="<?= htmlspecialchars($r['link']) ?>">
            <div class="card-img-wrapper">
              <img src="<?= htmlspecialchars($r['img']) ?>" alt="<?= htmlspecialchars($r['name']) ?>"
                   onerror="this.src='images/placeholder.svg'">
              <?php if (!empty($r['type'])): ?><span class="tag"><?= htmlspecialchars($r['type']) ?></span><?php endif; ?>
            </div>
            <div class="card-body">
              <p class="title"><?= htmlspecialchars($r['name']) ?></p>
              <?php if (!empty($r['latin'])): ?><p class="latin"><?= htmlspecialchars($r['latin']) ?></p><?php endif; ?>
              <?php if (!empty($r['desc'])): ?><p class="desc"><?= htmlspecialchars($r['desc']) ?></p><?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
