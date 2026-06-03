<?php require_once 'nav_avatar.php'; ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tentang Kami | Flora Dan Fauna Nusantara</title>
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
            background:#e3e7de;
            -webkit-font-smoothing:antialiased;
            -moz-osx-font-smoothing:grayscale;
        }
        
        /* ======================================================= */
        /* BAGIAN NAVIGASI DAN GLOBAL */
        /* ======================================================= */
        
        /* Ini "trigger" tersembunyi untuk menu mobile */
        .nav-toggle-checkbox {
            display: none;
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
            padding-left: 0;
            padding-right: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
        
        .logo{display:flex; align-items:center; gap:10px; font-weight:700}
        .logo-img {
            height: 50px ;
            border-bottom-right-radius:30px ;
        }
        
        /* ikon hamburger (tiga garis) */
        .nav-toggle-label {
            display: none; /* Sembunyi di desktop */
            width: 30px;
            height: 24px;
            cursor: pointer;
            flex-direction: column;
            justify-content: space-between;
            z-index: 100; /* Memastikan ada di atas */
        }
        .nav-toggle-label span {
            display: block;
            height: 4px;
            width: 100%;
            background: var(--accent);
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        /* PERUBAHAN UTAMA: PUSATKAN NAV DI DESKTOP */
        nav {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            z-index: 50;
        }
        
        nav ul{display:flex; gap: 28px; list-style:none; margin:0; padding:0}
        nav a{color: #283228; text-decoration:none; font-weight:500; font-size: 15px; transition: color 0.3s;}
        nav a:hover {
            color: #4CAF50;
        }
        nav a.active-link {
            color: var(--accent);
            font-weight: 600;
        }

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

        /* Footer dari kode sebelumnya */
        .main-footer {
            background-color: #283228; 
            color: #d4d4d4; 
            padding: 50px 40px 20px; 
            border-top: 5px solid #4CAF50; 
            font-family: 'Poppins', sans-serif;
        }
        .footer-container {
            display: flex;
            justify-content: space-between;
            max-width: 1200px; 
            margin: 0 auto;
            gap: 40px;
        }
        .footer-column {
            flex: 1; 
            min-width: 200px;
        }
        .footer-column h3 {
            color: #fff; 
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 20px;
            position: relative;
        }
        .footer-column h3::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -5px;
            width: 40px;
            height: 3px;
            background-color: #8BC34A; 
            border-radius: 2px;
        }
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
        .quick-links ul {
            list-style: none;
            padding: 0;
        }
        .quick-links a {
            text-decoration: none;
            color: #d4d4d4;
            font-size: 0.95rem;
            line-height: 2.2; 
            transition: color 0.3s ease;
        }
        .quick-links a:hover {
            color: #4CAF50; 
        }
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
            width: 28px; 
            height: 28px;
            stroke-width: 1.5; 
        }
        .social-links a:hover {
            color: #8BC34A; 
            transform: scale(1.1); 
        }
        
        /* ======================================================= */
        /* CSS KHUSUS HALAMAN TENTANG KAMI */
        /* ======================================================= */

        .site-header-about {
            background: linear-gradient(180deg, rgba(0,0,0,0.5), rgba(0,0,0,0.3)), 
                url('https://www.geovolcan.com/wp-content/uploads/2021/12/Bunga-Raflesia-Arnoldii-.jpg') center/cover no-repeat;
            min-height: 95vh;
            color: #fff;
            display: flex;
            align-items: center;
            padding-top: 50px; 
        }
        .about-hero-content {
            max-width: var(--container);
            width: 100%;
            margin: 0 auto;
            padding: 60px 16px;
        }
        .about-hero-content h1 {
            font-size: 48px;
            margin: 0 0 16px;
            font-weight: 700;
        }
        .about-hero-content p {
            font-size: 18px;
            max-width: 700px;
            line-height: 1.5;
        }

        .story-section {
            padding: 80px 16px;
            max-width: var(--container);
            margin: 0 auto;
            text-align: center;
        }
        .story-section h2 {
            font-size: 36px;
            font-weight: 600;
            margin-bottom: 50px;
        }
        .story-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            text-align: left;
        }
        .story-card h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--accent);
            margin-bottom: 10px;
        }
        .story-card p {
            color: var(--muted);
            font-size: 15px;
            line-height: 1.6;
        }

        .team-section {
            background: #f0f0f0;
            padding: 80px 16px;
        }
        .team-section h2 {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 40px;
            max-width: var(--container);
            margin-left: auto;
            margin-right: auto;
        }
        .team-grid {
            max-width: var(--container);
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }
        .team-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(15,23,42,0.08);
            border: 1px solid #f0f0f0;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .team-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(15,23,42,0.15);
        }
        .team-card img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            margin-bottom: 15px;
            border: 4px solid var(--accent-light);
        }
        .team-card h4 {
            color: #4CAF50;
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        .team-card .title {
            color: var(--muted);
            font-size: 14px;
            margin-top: 4px;
            margin-bottom: 12px;
        }
        .team-card a {
            color: var(--accent);
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            margin-top: 8px;
            font-size: 14px;
            transition: color 0.3s;
        }
        .team-card a:hover {
            color: #277949;
        }

        /* ======================================================= */
        /* BAGIAN RESPONSIVE (TABLET DAN HP) */
        /* ======================================================= */

        /* Tablet dan Mobile (di bawah 980px) */
        @media (max-width: 980px) {

            /* Tampilkan Ikon Hamburger */
            .nav-toggle-label {
                display: flex; /* Ubah dari none menjadi flex */
            }

            /* Kembalikan 'nav' dari 'position: absolute' */
            nav {
                position: static;
                transform: none;
            }

            /* Gunakan '.menu-wrapper' dari CSS asli Anda */
            .menu-wrapper {
                position: fixed;
                top: 50px; /* Di bawah topbar */
                left: 0;
                width: 100%;
                height: calc(100vh - 50px); /* Sisa tinggi layar */
                background-color: var(--card-bg);
                
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                gap: 30px;
                
                /* Sembunyikan ke kanan */
                transform: translateX(100%);
                transition: transform 0.3s ease-in-out;
                z-index: 20; /* Tepat di bawah topbar */
            }

            /* Tampilkan menu saat checkbox di-klik */
            .nav-toggle-checkbox:checked ~ .menu-wrapper {
                transform: translateX(0);
            }

            /* Ubah list nav jadi vertikal di overlay */
            .topbar nav ul {
                flex-direction: column;
                align-items: center;
                gap: 20px;
            }
            /* Perbesar font di overlay */
            .topbar nav a {
                font-size: 20px;
            }
            
            /* Atur ulang 'login-btn' untuk overlay */
            .login-btn {
                font-size: 20px;
                padding: 12px 30px;
            }

            /* Aturan responsif yang sudah ada */
            .team-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .story-container {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            .story-container .story-card {
                text-align: center;
            }
            .site-header-about {
                min-height: 40vh;
                background-position: center center;
            }
        }
        
        /* Mobile Kecil (di bawah 560px) */
        @media (max-width: 560px) {
            .logo-img {
                height: 60px;
            }

            .team-grid {
                grid-template-columns: 1fr;
            }
            .about-hero-content h1 {
                font-size: 36px;
            }
            .about-hero-content {
                text-align: center;
                padding: 40px 16px;
            }
            .footer-container { flex-direction: column; text-align: center; }
            .footer-column h3::after { left: 50%; transform: translateX(-50%); }
        }
    </style>
</head>
<body>

    <?php $nav_active='tentang'; $nav_auth='profile'; include __DIR__ . '/navbar.php'; ?>
    
    <header class="site-header-about">
        <div class="about-hero-content">
            <h1>Tentang Kami</h1>
            <p>Misi kami adalah umendokumentasikan dan meningkatkan kesadaran publik terhadap keanekaragaman flora dan fauna yang ada di seluruh Nusantara.</p>
        </div>
    </header>

    <main>
        
        <section class="story-section">
            <h2>Kisah Kami</h2>
            <div class="story-container">
                
                <div class="story-card">
                    <h3>Sejarah</h3>
                    <p>ALNU didirikan oleh kami berdua yang memiliki kekhawatiran terhadap tingkat kepunahan dan juga minimnya edukasi masyarakat terhadap satwa dan tumbuhan endemik Indonesia.</p>
                </div>
                
                <div class="story-card">
                    <h3>Misi</h3>
                    <p>Misi kami adalah menyediakan database yang lengkap, akurat, dan mudah diakses oleh pelajar, peneliti, dan masyarakat umum, sehingga menumbuhkan rasa kepemilikan dan keinginan untuk melestarikan alam Nusantara.</p>
                </div>
                
                <div class="story-card">
                    <h3>Nilai Kami</h3>
                    <p>Kami menjunjung tinggi Akurasi Data, Keterbukaan Informasi, dan Komitmen terhadap Pelestarian Lingkungan. Setiap konten dibuat berdasarkan sumber terpercaya dan dengan semangat edukasi.</p>
                </div>
            </div>
        </section>
        
        <section class="team-section">
            <h2>Kenalan Dengan Tim Kami</h2>
            <div class="team-grid">
                
                <article class="team-card">
                    <img src="images/default_avatar.svg" alt="Foto Tissk"/>
                    <h4>Tissk</h4>
                    <p class="title">Founder</p>
                    <p style="font-size:14px; color:var(--muted); margin-bottom: 8px;">Memimpin inisiatif pelestarian flora dan fauna endemik.</p>
                </article>
                
                <article class="team-card">
                    <img src="images/default_avatar.svg" alt="Foto Ester"/>
                    <h4>Ester</h4>
                    <p class="title">Editor</p>
                    <p style="font-size:14px; color:var(--muted); margin-bottom: 8px;">Bertanggung jawab atas kualitas dan validitas semua data.</p>
                </article>
                
            
            </div>
        </section>

    </main>
    
  <?php $footer_auth = true; include __DIR__ . '/footer.php'; ?>
</body>
</html>