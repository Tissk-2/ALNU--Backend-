<?php
require_once 'config.php';
require_once 'nav_avatar.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$species_table         = 'flora';
$species_link          = 'Rafflesia.php';
$species_fallback_name = 'Padma Raksasa';
$species_defaults = [
    'name'     => 'Padma Raksasa',
    'latin'    => 'Rafflesia Arnoldii',
    'status'   => 'Kritis (Critically Endangered)',
    'habitat'  => 'Hutan hujan tropis',
    'image'    => 'images/padma_raksasa.jpg',
    'taxonomy' => ['Kingdom'=>'Plantae','Divisi'=>'Magnoliophyta','Kelas'=>'Magnoliopsida','Ordo'=>'Rafflesiales','Famili'=>'Rafflesiaceae','Genus'=>'Rafflesia'],
];
require __DIR__ . '/species_loader.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $sp_name ?> | Flora Nusantara</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS Variabel */
        :root {
            --color-primary: #1e3a29; 
            --color-text-dark: #333333;
            --color-text-light: #ffffff;
            --color-card-bg: #ffffff;
            --color-clean-bg: #f7f7f7; 
            --color-accent: #388e3c; 
            --color-like-default: #6c757d; 
            --color-danger: #991B1B; 
        }

        /* RESET dan FONT Dasar */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        /* WARNA IKON */
        .pin-icon { color: #808080; }
        .seedling-icon { color: var(--color-accent); }
        .danger-icon { color: var(--color-danger); }
        .cloud-icon { color: #ffc107; }

        /* HEADER (NAVBAR) */
        .topbar{
            max-width: 1400px; /* lebar maksimal navbar */
            width: 100%;
            height: 50px;
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            gap: 16px;
            flex-shrink: 0; 
            background-color: #FFFFFF;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 20;
            padding-left: 0;
            padding-right: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .logo{display:flex; align-items:center; gap:10px; font-weight:700; color: var(--color-primary-dark);}
        .logo-img {height: 50px ; width: auto}
        
        nav ul{
            display:flex; 
            gap: 28px; 
            list-style:none; 
            margin:0; 
            padding:0;
            display: none; 
        }

        /* Tampilkan navigasi di layar medium ke atas */
        @media (min-width: 768px) {
            nav ul {
                display: flex;
            }
        }

        nav a{color: #283228; text-decoration:none; font-weight:500; font-size: 15px;}
        nav a:hover, nav a.active {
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
            background: white;
            border-radius: 8px;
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

        /* 2. Banner dan Konten Hero */
        .hero-banner {
            position: relative;
            height: 420px;
            background: url('https://www.geovolcan.com/wp-content/uploads/2021/12/Bunga-Raflesia-Arnoldii-.jpg') center/cover no-repeat; 
            display: flex;
            align-items: flex-end;
            padding: 60px;
            color: var(--color-text-light);
        }

        .hero-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.2));
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.6);
            padding-bottom: 40px; 
        }

        /* 3. Kartu Informasi (Ramping & Rapi) */
        .info-cards-container {
            max-width: 1200px;
            margin: -80px auto 50px auto; 
            position: relative;
            z-index: 3;
            display: flex;
            gap: 30px;
            padding: 0 40px;
        }

        .info-card {
            background-color: var(--color-card-bg);
            padding: 20px 30px; 
            border-radius: 15px; 
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            flex-basis: 50%;
            min-width: 300px;
        }

        .info-card-item {
            display: flex;
            align-items: center;
            padding: 10px 0; 
            border-bottom: 1px solid #eeeeee;
        }

        .info-card-item:last-child {
            border-bottom: none;
        }

        .info-card-item .icon-box {
            font-size: 1.4em; 
            margin-right: 20px; 
            width: 30px;
            text-align: center;
        }
        
        .info-card h3 {
            margin: 0;
            font-size: 1em; 
            font-weight: 600;
        }

        .info-card p {
            margin: 3px 0 0 0;
            font-size: 0.85em; 
            color: #6c757d;
        }
        
        /* 4. Konten Utama & Gambar (Rapi) */
        .main-content {
            max-width: 1200px;
            margin: 0 auto 60px auto;
            padding: 0 40px;
        }

        .content-card {
            background-color: var(--color-card-bg);
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        h2 {
            font-size: 1.8em;
            color: var(--color-primary);
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-top: 35px;
            margin-bottom: 15px; 
        }
        
        .content-card p {
            margin-bottom: 1.5em; 
            text-align: justify;
        }
        
        .description-flex {
            display: flex;
            gap: 40px;
            margin-bottom: 30px;
            align-items: flex-start;
        }

        .description-flex img {
            width: 30%; 
            min-width: 200px; 
            max-width: 300px; 
            height: auto;
            border-radius: 15px; /* Gambar melengkung */
            object-fit: cover;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15); 
        }
        
        /* 5. Tombol Like (Natural & Interaktif) */
        .like-section {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .like-button {
            cursor: pointer;
            background: none;
            color: var(--color-like-default); 
            border: 1px solid #dcdcdc;
            border-radius: 5px;
            padding: 8px 15px;
            font-size: 1em;
            font-weight: 500;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            margin-right: 15px;
        }

        .like-button.liked {
            color: var(--color-danger); 
            border-color: var(--color-danger);
            background-color: #ffeaea; 
        }
        
        .like-button i {
            margin-right: 8px;
        }

        .like-count {
            font-size: 1em;
            font-weight: 500;
            color: #6c757d;
        }

        /* Tabel Klasifikasi */
        .classification-table {
            margin: 20px 0;
            overflow-x: auto;
        }

        .classification-table2 {
            margin: 20px o;
            overflow-x: auto;
        }
        
        .classification-table table {
            width: 70%; 
            border-collapse: collapse;
            font-size: 0.95em;
            margin-top: 15px;
            min-width: 400px;
        }

        .classification-table2 table{
            width: 100%;
            border-collapse: collapse;
            min-width: 400px;

        }

        .classification-table th, .classification-table td {
            border: 1px solid #ddd;
            padding: 12px 15px;
            text-align: center;
        }

        .classification-table2 th, .classification-table2 td {
            border: 1px solid #ddd;
            padding: 12px 15px;
            text-align: left;
        }

        /* 7. Kolom Komentar */
        .comments-section {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid #ddd;
        }
        
        .comment-form {
            background-color: #fcfcfc;
            padding: 20px 20px 50px 20px;
            border-radius: 8px;
            border: 1px solid #eee;
            margin-bottom: 40px;
        }
        
        .comment-form textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 10px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            box-sizing: border-box; 
            resize: vertical;
        }
        
        .comment-form button {
            background-color: var(--color-primary);
            color: var(--color-text-light);
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.2s;
            float: left;
        }

        .comment-item {
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            background-color: var(--color-card-bg);
            border-left: 4px solid var(--color-accent);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .comment-header strong {
            font-weight: 700;
            color: var(--color-primary);
        }
        
        .comment-header .date {
            font-size: 0.8em;
            color: #999;
        }

        

/* ========================================= */
/* FOOTER (BAGIAN BAWAH) */
/* ========================================= */

.main-footer {
    background-color: #283228; 
    color: #d4d4d4; 
    padding: 50px 40px 20px;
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
    <div class="topbar">

      <div class="logo">
        <img src="NU1.jpg" alt="Alam Nusantara Logo" class="logo-img">
      </div>
      
      <nav>
        <ul>
          <li><a href="Landing-Page2.php">Beranda</a></li>
          <li><a href="Flora2.php">Flora</a></li>
          <li><a href="Fauna2.php">Fauna</a></li>
          
          <li class="nav-tentang-container">
            <a href="Tentang2.php">Tentang</a>
            <div class="overlay nav-overlay-dropdown">
              <div class="text">
                <strong>Tentang Website Ini</strong>
                <p style="margin-top: 8px; white-space: normal; line-height: 1.5;">
                  Website ini dibuat untuk memberi informasi edukatif kepada masyarakat tentang flora dan fauna di Nusantara.
                </p>
              </div>
            </div>
          </li>
          <li><a href="Bantuan2.php">Bantuan</a></li>
        </ul>
      </nav>
      
      <a href="Profile.php" class="user-profile">
        <div class="user-info">
            <span class="username">Arfany</span>
            <span class="user-role">User</span>
        </div>
        <img src="<?= htmlspecialchars($NAV_AVATAR, ENT_QUOTES) ?>" alt="Profile" class="profile-pic">
      </a>
      </div>
    
  </header>


    <div class="hero-banner">
        <div class="hero-content">
            <h1><?= $sp_name ?></h1>
            <p><?= $sp_latin ?></p>
        </div>
    </div>

    <div class="info-cards-container">
        <div class="info-card">
            <div class="info-card-item">
                <div class="icon-box pin-icon"><i class="fas fa-map-pin"></i></div>
                <div><h3>Nama Lokal</h3><p><?= $sp_name ?></p></div>
            </div>
            <div class="info-card-item">
                <div class="icon-box seedling-icon"><i class="fas fa-seedling"></i></div>
                <div><h3>Nama Latin</h3><p><?= $sp_latin ?></p></div>
            </div>
        </div>

        <div class="info-card">
            <div class="info-card-item">
                <div class="icon-box danger-icon"><i class="fas fa-fire-flame-curved"></i></div>
                <div><h3>Status Konservasi</h3><p><?= $sp_status ?></p></div>
            </div>
            <div class="info-card-item">
                <div class="icon-box cloud-icon"><i class="fas fa-cloud-sun"></i></div>
                <div><h3>Habitat Utama</h3><p><?= $sp_habitat ?></p></div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="content-card">
            
            <div class="like-section">
                <button class="like-button" id="likeButton">
                    <i class="far fa-heart"></i>
                    Suka
                </button>
                <span class="like-count" id="likeCountDisplay">1.792 Suka</span>
            </div>
            
            <div class="description-flex">
                <img src="<?= $sp_image ?>" alt="<?= $sp_name ?>">
                <div class="description-text">
                    <?php if (!empty($sp_desc_short)): ?>
                    <p style="line-height: 1.5;"><strong><?= $sp_name ?></strong> <?= nl2br(htmlspecialchars($sp_desc_short, ENT_QUOTES)) ?></p>
                    <?php else: ?>
                    <p style="line-height: 1.5;"><strong><?= $sp_name ?></strong> dengan nama Latin <i><?= $sp_latin ?></i> adalah tumbuhan parasit yang sangat terkenal karena memiliki bunga terbesar di dunia. Tumbuhan ini bersifat unik karena tidak memiliki akar, daun, atau batang yang terlihat, melainkan hanya menghasilkan bunga berukuran raksasa yang bisa mencapai diameter hingga satu meter dengan berat belasan kilogram saat mekar sempurna. Sebagai parasit, <?= $sp_name ?> mendapatkan seluruh nutrisi dari jaringan tumbuhan inangnya. Bunga ini juga dikenal karena mengeluarkan aroma busuk seperti daging membusuk, yang berfungsi untuk menarik serangga penyerbuk seperti lalat. <?= $sp_name ?> merupakan salah satu puspa langka yang endemik di hutan hujan di daerah Sumatera dan Kalimantan, dan telah ditetapkan sebagai salah satu bunga nasional Indonesia. </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <h2>Deskripsi Fisik</h2>
            <div class="classification-table2">
                <table>
                    <thead>
                    </thead>
                    <tbody>
                        <tr><td><b>Bunga </b></td><td> Bunga padma raksasa memiliki ukuran yang luar biasa besar, menjadikannya bunga tunggal terbesar di dunia, dengan diameter saat mekar penuh bisa mencapai 70 hingga 110 sentimeter dan berbobot hingga sekitar 11 kilogram. Bunga ini berbentuk menyerupai mangkuk raksasa dengan lima kelopak tebal berwarna merah bata atau jingga yang dihiasi bintik-bintik putih tidak beraturan. Di bagian tengahnya terdapat lubang atau diafragma, serta struktur seperti piringan.</td></tr>
                        <tr><td><b>Daun, Batang, dan Akar </b></td><td> Bunga ini merupakan tumbuhan parasit sejati, yang berarti tidak memiliki daun, batang, maupun akar sejati yang dapat dilihat di luar. Seluruh tubuh vegetatifnya berupa jaringan halus mirip benang yang hidup di dalam jaringan tumbuhan inangnya, yaitu tumbuhan merambat dari genus Tetrastigma.</td></tr>
                     
                    </tbody>
                </table>
                </div>
            
            <h2>Peran Ekologis dan Budaya</h2>
            <p style="line-height: 1.5;">
                Secara ekologis, peran utama Padma Raksasa adalah sebagai penarik serangga penyerbuk, terutama lalat bangkai melalui aroma busuk yang dihasilkannya, meskipun peran ekosistemnya secara keseluruhan masih terbatas mengingat statusnya sebagai tumbuhan parasit langka dan siklus hidupnya yang singkat. Kehadirannya juga menjadi indikator kesehatan hutan primer yang belum terganggu, sebab ia hanya dapat tumbuh dan bertahan hidup pada inang di lingkungan hutan tropis yang sangat lestari. Dalam budaya dan konservasi, Rafflesia arnoldii memegang peran signifikan sebagai salah satu dari tiga Bunga Nasional Indonesia, diklasifikasikan sebagai Puspa Langka. Penetapan ini menjadikannya simbol kekayaan flora Indonesia dan alat penting dalam kampanye konservasi untuk melindungi ekosistem hutan hujan tempat ia tumbuh, terutama di Sumatera dan Kalimantan, sehingga memicu kesadaran masyarakat lokal dan internasional terhadap perlindungan keanekaragaman hayati.
            </p>

            <h2>Klasifikasi Ilmiah</h2>
            <div class="classification-table">
                <table>
                    <thead>
                        <tr><th>Klasifikasi</th><th>Keterangan</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sp_taxonomy as $label => $value): ?>
                        <tr><td><?= $label ?></td><td><?= $value ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <h2>Status Konservasi</h2>
            <p style="line-height: 1.5;">Berdasarkan penilaian dari berbagai lembaga konservasi, status konservasi <?= $sp_name ?> dikategorikan sebagai <strong style="color: var(--color-danger);"><?= $sp_status ?></strong>. Status ini mencerminkan tingginya risiko kepunahan di alam liar. Secara nasional, bunga ini ditetapkan sebagai Puspa Langka dan merupakan jenis tumbuhan yang dilindungi oleh Undang-Undang di Indonesia (berdasarkan Peraturan Pemerintah No. 7 Tahun 1999). Meskipun demikian, Rafflesia arnoldii belum secara resmi terdaftar dalam Apendiks CITES (Convention on International Trade in Endangered Species of Wild Fauna and Flora), namun keberadaannya dilindungi secara ketat di tingkat domestik.</p>
            
            <div class="comments-section">
<?php
$_species_slug = 'Rafflesia';
include __DIR__ . '/comments.php';
?>
            </div>
            </div>
            </div>
        </div>
    </div>

    <!--FOOTER-->
<footer class="main-footer">
    <div class="footer-container">

        <div class="footer-column about-us">
            <h3>Alam Nusantara</h3>
            <p>
                ALNU (Alam Nusantara) berdedikasi untuk mendokumentasikan 
                keanekaragaman flora dan fauna hayati yang 
                berada di wilayah Nusantara.
            </p>
            <p class="copyright">&copy; 2025 ALNU Alam Nusantara. Hak Cipta Dilindungi.</p>
        </div>

        <div class="footer-column quick-links">
            <h3>Navigasi Cepat</h3>
            <ul>
                <li><a href="Landing-Page2.php">Beranda</a></li>
                <li><a href="Flora2.php">Flora</a></li>
                <li><a href="Fauna2.php">Fauna</a></li>
                <li><a href="Tentang2.php">Tentang</a></li>
                <li><a href="Bantuan2.php">Bantuan</a></li>
          
            </ul>
        </div>

        <div class="footer-column contact-social">
            <h3>Hubungi Kami</h3>
            <div class="contact-info">
                <p>Email: info@alamnusantara.com</p>
            </div>

        <div class="social-links">
    
    <p class="text-sm font-semibold mb-2">Ikuti Kami:</p>
        <div class="flex space-x-4 items-center">
        <!-- Ikon Instagram -->
            <a href="https://www.instagram.com" target="_blank" aria-label="Instagram" class="text-gray-300 hover:text-primary-teal transition duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-instagram-icon lucide-instagram"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
            </a>
        
        <!-- Ikon Facebook -->
            <a href="https://www.facebook.com" target="_blank" aria-label="Facebook" class="text-gray-300 hover:text-primary-teal transition duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-facebook"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
            </a>
        </div>
        </div>
        </div>
    </div>
</footer>

    <script>
        // JavaScript untuk Tombol Like yang Interaktif
        const likeButton = document.getElementById('likeButton');
        const likeCountDisplay = document.getElementById('likeCountDisplay');
        let isLiked = false;
        let likeCount = 1792; 
        
        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        likeButton.addEventListener('click', () => {
            if (isLiked) {
                likeCount--;
                likeButton.classList.remove('liked');
                likeButton.innerHTML = '<i class="far fa-heart"></i> Suka';
                isLiked = false;
            } else {
                likeCount++;
                likeButton.classList.add('liked');
                likeButton.innerHTML = '<i class="fas fa-heart"></i> Disukai';
                isLiked = true;
            }
            likeCountDisplay.innerText = formatNumber(likeCount) + ' Suka';
        });

        likeCountDisplay.innerText = formatNumber(likeCount) + ' Suka';
    </script>

<!-- Like button (injected) -->
<div id="like-fab" data-slug="Rafflesia" title="Sukai spesies ini"
     style="position:fixed; right:24px; bottom:24px; z-index:9999; display:flex; align-items:center; gap:8px;
            background:#fff; border:1px solid #e0e0e0; border-radius:50px; padding:12px 20px;
            box-shadow:0 4px 16px rgba(0,0,0,0.15); cursor:pointer; font-family:inherit;
            user-select:none; transition:transform .15s ease, box-shadow .15s ease;">
  <svg id="like-fab-heart" viewBox="0 0 24 24" width="24" height="24"
       style="fill:none; stroke:#e74c3c; stroke-width:2; transition:fill .2s ease;">
    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
  </svg>
  <span id="like-fab-label" style="font-weight:600; color:#333; font-size:15px;">Suka</span>
  <span id="like-fab-count" style="font-weight:700; color:#e74c3c; font-size:15px; min-width:14px; text-align:center;">0</span>
</div>

<script>
(function () {
  const fab   = document.getElementById('like-fab');
  const heart = document.getElementById('like-fab-heart');
  const label = document.getElementById('like-fab-label');
  const count = document.getElementById('like-fab-count');
  const slug  = fab.getAttribute('data-slug');
  let busy = false;

  function paint(liked, n) {
    heart.style.fill = liked ? '#e74c3c' : 'none';
    label.textContent = liked ? 'Disukai' : 'Suka';
    count.textContent = (typeof n === 'number') ? n : (count.textContent || 0);
  }

  // Load initial state
  fetch('like_handler.php?action=status&slug=' + encodeURIComponent(slug))
    .then(r => r.json())
    .then(d => { if (d.ok) paint(d.liked, d.count); })
    .catch(() => {});

  fab.addEventListener('click', function () {
    if (busy) return;
    busy = true;
    fab.style.transform = 'scale(0.94)';
    setTimeout(() => { fab.style.transform = 'scale(1)'; }, 150);

    const body = new URLSearchParams();
    body.append('action', 'toggle');
    body.append('slug', slug);

    fetch('like_handler.php', { method: 'POST', body })
      .then(r => r.json())
      .then(d => {
        busy = false;
        if (d.ok) { paint(d.liked, d.count); }
        else if (d.error === 'not_logged_in') {
          if (confirm('Anda harus masuk untuk menyukai spesies. Buka halaman masuk?')) {
            window.location.href = 'login.php';
          }
        }
      })
      .catch(() => { busy = false; });
  });

  fab.addEventListener('mouseenter', () => { fab.style.boxShadow = '0 6px 22px rgba(0,0,0,0.22)'; });
  fab.addEventListener('mouseleave', () => { fab.style.boxShadow = '0 4px 16px rgba(0,0,0,0.15)'; });
})();
</script>
</body>
</html>