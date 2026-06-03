<?php
require_once 'config.php';
require_once 'nav_avatar.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

/* Fetch fauna from the database so this page reflects admin edits. */
$fauna_rows = [];
try {
    $res = $conn->query("SELECT id, nama_lokal, nama_latin, status_konservasi, habitat, deskripsi_singkat, gambar_utama, detail_link FROM fauna ORDER BY nama_lokal ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) { $fauna_rows[] = $row; }
    }
} catch (Throwable $e) {
    $fauna_rows = [];
}

/* Map an Indonesian conservation status to its badge colour + (CR/EN/...) label. */
if (!function_exists('alnu_status_badge')) {
    function alnu_status_badge($status) {
        $k = strtolower(trim((string)$status));
        if (strpos($k, 'kritis')   !== false) return ['bg-red-100 text-red-800',       'Kritis (CR)'];
        if (strpos($k, 'genting')  !== false) return ['bg-red-100 text-red-800',       'Genting (EN)'];
        if (strpos($k, 'terancam') !== false && strpos($k, 'hampir') === false)
                                              return ['bg-orange-100 text-orange-800', 'Terancam (EN)'];
        if (strpos($k, 'hampir')   !== false) return ['bg-yellow-100 text-yellow-800', 'Hampir Terancam (NT)'];
        if (strpos($k, 'rentan')   !== false) return ['bg-yellow-100 text-yellow-800', 'Rentan (VU)'];
        if (strpos($k, 'aman') !== false || strpos($k, 'rendah') !== false)
                                              return ['bg-green-100 text-green-800',   'Risiko Rendah (LC)'];
        return ['bg-gray-100 text-gray-700', $status !== '' ? $status : 'Belum dinilai'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fauna | Alam Nusantara</title>
    <!-- Memuat Tailwind CSS dan Font Poppins -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Variabel Warna */
        :root {
            --color-primary-dark: #283228; /* Hijau Tua/Navbar/Footer */
            --color-primary-accent: #4CAF50; /* Hijau Aksen/Tombol */
            --color-primary-accent2: #CE5600;
            --color-link-hover: #8BC34A; /* Hijau Terang untuk hover/active */
            --muted: #6b7280;
            --card-bg: #ffffff;
            --radius: 14px;
            --container: 1100px;
            --container2: 100% ;
        }
        
        /* RESET dan FONT Dasar */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

    
        /* HEADER (NAVBAR) */
        .topbar{
            max-width:var(--container2);
            width: 100%;
            height: 50px;
            margin:0 auto; display:flex; align-items:center; justify-content:space-between; gap:16px;
            flex-shrink: 0; 
            background-color: #FFFFFF;
            position: fixed;
            z-index: 20;
            padding-right: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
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

        /* -------------------------------------- */
        /* GAYA KONTEN UTAMA (KARTU FLORA) */
        /* -------------------------------------- */
        .bg-primary-dark { background-color: var(--color-primary-dark); }
        .text-primary-dark { color: var(--color-primary-dark); }
        .border-primary-accent { border-color: var(--color-primary-accent); }
        .text-primary-accent { color: var(--color-primary-accent2); }
        .bg-primary-accent { background-color: var(--color-primary-accent); }

        
        .fauna-card {
            border: 1px solid #e0e0e0;
            border-radius: 16px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .fauna-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .fauna-image-container {
            height: 250px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .fauna-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
            display: block;
        }

        .fauna-card:hover .fauna-image {
            transform: scale(1.05);
        }

        .fauna-card .card-body {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
        }

        .fauna-card .card-desc {
            flex: 1 1 auto;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .fauna-card .btn-detail {
            margin-top: auto;
            align-self: flex-start;
        }
        
        .btn-detail {
            background-color: var(--color-primary-accent);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            transition: background-color 0.3s ease;
        }

        .btn-detail:hover {
            background-color: #5cb85c;
        }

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
    </style>
        
    
</head>
<body>
    
    <!-- Kontainer utama -->
    <div class="min-h-screen flex flex-col">
        
  <header class="site-header">
    <?php $nav_active='fauna'; $nav_auth='profile'; include __DIR__ . '/navbar.php'; ?>
    
  </header>

        <!-- 2. KONTEN UTAMA HALAMAN FLORA -->
        <main class="flex-grow py-16 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- Header Halaman -->
                <header class="text-center mb-16">
                    <h1 class="text-4xl sm:text-5xl font-extrabold text-primary-dark mb-4 leading-tight" style="padding-top: 30px;">
                        Eksplorasi <span class="text-primary-accent">Fauna</span> Nusantara
                    </h1>
                    <p class="text-lg text-gray-600 max-w-4xl mx-auto">
                        Jelajahi keindahan dan keragaman fauna yang ada di Nusantara.
                    </p>
                </header>

                <!-- Filter dan Sort -->
                <div class="flex flex-wrap justify-between items-center mb-10 p-4 bg-white rounded-xl shadow-md">
                    <div class="mb-4 md:mb-0">
                        <label for="sort" class="text-gray-700 font-medium mr-2">Urutkan Berdasarkan:</label>
                        <select id="sort" class="border border-gray-300 rounded-lg p-2 focus:ring-primary-accent focus:border-primary-accent">
                            <option value="name-asc">Nama (A-Z)</option>
                            <option value="name-desc">Nama (Z-A)</option>
                            <option value="status">Status Konservasi (Paling Terancam)</option>
                        </select>
                    </div>
                    <div>
                        <input type="text" id="species-search" placeholder="🔍︎  Cari Spesies..." class="border border-gray-300 rounded-lg p-2 w-full md:w-64 focus:ring-primary-accent focus:border-primary-accent" autocomplete="off">
                    </div>
                </div>

                <!-- Grid Data Flora -->
              <section id="species-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                    <?php if (empty($fauna_rows)): ?>
                    <div id="no-species-msg" style="grid-column:1/-1;text-align:center;padding:60px 0;color:#888;font-size:18px;">
                        Belum ada data spesies. Silakan tambahkan melalui dashboard admin.
                    </div>
                    <?php else: foreach ($fauna_rows as $sp):
                        [$badgeClass, $badgeText] = alnu_status_badge($sp['status_konservasi']);
                        $img  = !empty($sp['gambar_utama']) ? $sp['gambar_utama'] : 'images/placeholder.png';
                        $link = !empty($sp['detail_link'])
                                ? $sp['detail_link']
                                : 'detail.php?type=fauna&id=' . (int)$sp['id'];
                    ?>
                    <div class="fauna-card bg-white shadow-xl">
                        <div class="fauna-image-container">
                            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($sp['nama_lokal']) ?>" class="fauna-image">
                        </div>
                        <div class="card-body p-6">
                            <span class="inline-block <?= $badgeClass ?> text-xs px-3 py-1 rounded-full font-semibold mb-3"><?= htmlspecialchars($badgeText) ?></span>
                            <h3 class="text-2xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($sp['nama_lokal']) ?></h3>
                            <p class="text-sm text-gray-500 mb-4 italic"><?= htmlspecialchars($sp['nama_latin']) ?></p>
                            <p class="card-desc text-gray-600 mb-4 text-sm">
                                <?= htmlspecialchars($sp['deskripsi_singkat'] ?? '') ?>
                            </p>
                            <a href="<?= htmlspecialchars($link) ?>" class="btn-detail">
                                Detail
                                <svg data-lucide="arrow-right" class="w-4 h-4 ml-2"></svg>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; endif; ?>
</section>

                <!-- Pagination Placeholder -->
                <div class="flex justify-center mt-12">
                    <div id="pagination-controls" class="flex space-x-1 p-2 bg-white rounded-xl shadow-lg"></div>
                </div>

            </div>
        </main>
        
    </div>

    <!--FOOTER-->
  <?php $footer_auth = true; include __DIR__ . '/footer.php'; ?>
<script>
  // ── Search + Sort + Pagination engine ──────────────────────────
  (function () {
    const CARDS_PER_PAGE = 4;
    const grid     = document.getElementById('species-grid');
    const pagebar  = document.getElementById('pagination-controls');
    const searchEl = document.getElementById('species-search');
    const sortEl   = document.getElementById('sort');
    if (!grid || !pagebar) return;

    const allCards = Array.from(grid.querySelectorAll('.flora-card, .fauna-card'));

    // Status severity ranking (higher = more endangered)
    const STATUS_RANK = {
      'kritis': 5, 'cr': 5,
      'terancam': 4, 'en': 4,
      'hampir terancam': 3, 'nt': 3,
      'rentan': 2, 'vu': 2,
      'risiko rendah': 1, 'lc': 1, 'aman': 1
    };

    // Build a metadata index for each card
    const meta = allCards.map(card => {
      const nameEl   = card.querySelector('h3');
      const latinEl  = card.querySelector('p.italic');
      const statusEl = card.querySelector('span');
      const name   = nameEl   ? nameEl.textContent.trim()   : '';
      const latin  = latinEl  ? latinEl.textContent.trim()  : '';
      const status = statusEl ? statusEl.textContent.trim().toLowerCase() : '';
      let rank = 0;
      for (const key in STATUS_RANK) {
        if (status.includes(key)) { rank = Math.max(rank, STATUS_RANK[key]); }
      }
      return { card, name, latin, status, rank };
    });

    let currentPage = 1;
    let visible = meta.slice(); // currently filtered + sorted list

    function applyFilterSort() {
      const q = (searchEl ? searchEl.value.trim().toLowerCase() : '');
      // Filter
      visible = meta.filter(m =>
        q === '' ||
        m.name.toLowerCase().includes(q) ||
        m.latin.toLowerCase().includes(q)
      );
      // Sort
      const mode = sortEl ? sortEl.value : 'name-asc';
      if (mode === 'name-asc') {
        visible.sort((a, b) => a.name.localeCompare(b.name, 'id'));
      } else if (mode === 'name-desc') {
        visible.sort((a, b) => b.name.localeCompare(a.name, 'id'));
      } else if (mode === 'status') {
        visible.sort((a, b) => b.rank - a.rank || a.name.localeCompare(b.name, 'id'));
      }
      // Re-append in new order so the DOM matches the sort
      visible.forEach(m => grid.appendChild(m.card));
      currentPage = 1;
      render();
    }

    function render() {
      // Hide every card first
      meta.forEach(m => { m.card.style.display = 'none'; });

      const totalPages = Math.max(1, Math.ceil(visible.length / CARDS_PER_PAGE));
      if (currentPage > totalPages) currentPage = totalPages;

      const start = (currentPage - 1) * CARDS_PER_PAGE;
      const end   = start + CARDS_PER_PAGE;
      visible.slice(start, end).forEach(m => { m.card.style.display = ''; });

      // Empty-state message
      let emptyMsg = document.getElementById('no-species-msg');
      if (visible.length === 0) {
        if (!emptyMsg) {
          emptyMsg = document.createElement('div');
          emptyMsg.id = 'no-species-msg';
          emptyMsg.style.cssText = 'grid-column:1/-1;text-align:center;padding:60px 0;color:#888;font-size:18px;';
          emptyMsg.textContent = 'Tidak ada spesies yang cocok dengan pencarian Anda.';
          grid.appendChild(emptyMsg);
        }
        emptyMsg.style.display = '';
      } else if (emptyMsg) {
        emptyMsg.style.display = 'none';
      }

      renderControls(totalPages);
    }

    function makeBtn(label, page, opts = {}) {
      const a = document.createElement('a');
      a.href = '#';
      a.textContent = label;
      a.className = 'px-4 py-2 rounded-lg transition ' +
        (opts.active ? 'bg-primary-accent text-white' : 'text-gray-700 hover:bg-gray-100');
      if (opts.disabled) {
        a.className = 'px-4 py-2 rounded-lg text-gray-300 cursor-not-allowed';
        a.style.pointerEvents = 'none';
      }
      a.addEventListener('click', e => {
        e.preventDefault();
        if (!opts.disabled) { currentPage = page; render(); grid.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
      });
      return a;
    }

    function renderControls(totalPages) {
      pagebar.innerHTML = '';
      if (totalPages <= 1) { pagebar.style.display = 'none'; return; }
      pagebar.style.display = 'flex';
      pagebar.appendChild(makeBtn('\u00AB Sebelumnya', currentPage - 1, { disabled: currentPage === 1 }));
      for (let p = 1; p <= totalPages; p++) {
        pagebar.appendChild(makeBtn(String(p), p, { active: p === currentPage }));
      }
      pagebar.appendChild(makeBtn('Berikutnya \u00BB', currentPage + 1, { disabled: currentPage === totalPages }));
    }

    // Wire up controls
    if (searchEl) {
      let t;
      searchEl.addEventListener('input', () => { clearTimeout(t); t = setTimeout(applyFilterSort, 250); });
    }
    if (sortEl) sortEl.addEventListener('change', applyFilterSort);

    applyFilterSort();
  })();
</script>
</body>
</html>