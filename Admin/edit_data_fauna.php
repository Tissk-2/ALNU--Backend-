<?php
require_once '../config.php';
require_once '../species_schema.php';
alnu_ensure_species_columns($conn); // make sure deskripsi_status column exists
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$__an = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
$__ai = strtoupper(function_exists('mb_substr') ? mb_substr(trim($__an),0,1) : substr(trim($__an),0,1));

$success_message = '';
$error_message   = '';

// Handle UPDATE on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fauna_id'])) {
    $id                = (int)$_POST['fauna_id'];
    // Read inputs raw; all values are bound via a prepared statement below.
    $nama_lokal        = trim($_POST['nama_lokal']        ?? '');
    $nama_latin        = trim($_POST['nama_latin']        ?? '');
    $status_konservasi = trim($_POST['status_konservasi'] ?? '');
    $habitat           = trim($_POST['habitat']           ?? '');
    $deskripsi_singkat = trim($_POST['deskripsi_singkat'] ?? '');
    $deskripsi_fisik   = trim($_POST['deskripsi_fisik']   ?? '');
    $peran_ekologis    = trim($_POST['peran_ekologis']    ?? '');
    $deskripsi_status  = trim($_POST['deskripsi_status']  ?? '');
    $sumber            = trim($_POST['sumber']            ?? '');
    // Taxonomy
    $kingdom           = trim($_POST['kingdom']  ?? '');
    $filum             = trim($_POST['filum']    ?? '');
    $kelas             = trim($_POST['kelas']    ?? '');
    $ordo              = trim($_POST['ordo']     ?? '');
    $famili            = trim($_POST['famili']   ?? '');
    $genus             = trim($_POST['genus']    ?? '');
    $spesies           = trim($_POST['spesies']  ?? '');

    // Optional new main image (only replaced when a file is uploaded)
    $new_image = null;
    if (!empty($_FILES['gambar_utama']['name'])) {
        $upload_dir = '../uploads/fauna/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $ext       = pathinfo($_FILES['gambar_utama']['name'], PATHINFO_EXTENSION);
        $filename  = 'fauna_' . $id . '_main_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['gambar_utama']['tmp_name'], $upload_dir . $filename)) {
            // Web-relative path (same convention as tambah_data_fauna.php).
            $new_image = 'uploads/fauna/' . $filename;
        }
    }

    // Optional new sound (mp3/wav/ogg/m4a, max 15 MB)
    $new_sound = null;
    if (!empty($_FILES['file_suara']['name']) && $_FILES['file_suara']['error'] === UPLOAD_ERR_OK) {
        $allowed_audio = ['mp3','wav','ogg','m4a'];
        $aext = strtolower(pathinfo($_FILES['file_suara']['name'], PATHINFO_EXTENSION));
        if (in_array($aext, $allowed_audio, true) && $_FILES['file_suara']['size'] <= 15 * 1024 * 1024) {
            $audio_dir = __DIR__ . '/../uploads/audio/';
            if (!is_dir($audio_dir)) @mkdir($audio_dir, 0755, true);
            $afilename = 'fauna_' . $id . '_sound_' . time() . '.' . $aext;
            if (move_uploaded_file($_FILES['file_suara']['tmp_name'], $audio_dir . $afilename)) {
                $new_sound = 'uploads/audio/' . $afilename;
            }
        }
    }

    if ($id && $nama_lokal && $nama_latin) {
        // Build the SET clause + bound parameters dynamically; image and sound
        // are only touched when a new file was uploaded. Every value is bound
        // via the prepared statement — no manual escaping required.
        $fields = [
            'nama_lokal'        => $nama_lokal,
            'nama_latin'        => $nama_latin,
            'status_konservasi' => $status_konservasi,
            'deskripsi_status'  => $deskripsi_status,
            'habitat'           => $habitat,
            'deskripsi_singkat' => $deskripsi_singkat,
            'deskripsi_fisik'   => $deskripsi_fisik,
            'peran_ekologis'    => $peran_ekologis,
            'sumber'            => $sumber,
            'kingdom'           => $kingdom,
            'filum'             => $filum,
            'kelas'             => $kelas,
            'ordo'              => $ordo,
            'famili'            => $famili,
            'genus'             => $genus,
            'spesies'           => $spesies,
        ];
        if ($new_image !== null) $fields['gambar_utama'] = $new_image;
        if ($new_sound !== null) $fields['file_suara']   = $new_sound;

        $set    = [];
        $params = [];
        foreach ($fields as $col => $val) {
            $set[]    = "`$col` = ?";
            $params[] = $val;
        }
        $types    = str_repeat('s', count($params)) . 'i';
        $params[] = $id;

        $stmt = $conn->prepare("UPDATE fauna SET " . implode(', ', $set) . " WHERE id = ?");
        $stmt->bind_param($types, ...$params);
        try {
            $stmt->execute();
            $stmt->close();
            header('Location: data_fauna.php?success=updated');
            exit();
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                $error_message = 'Nama latin <strong>' . htmlspecialchars($nama_latin) . '</strong> sudah dipakai spesies lain. Gunakan nama latin yang unik.';
            } else {
                $error_message = 'Gagal memperbarui data: ' . htmlspecialchars($e->getMessage());
            }
        }
    } else {
        $error_message = 'Data wajib (nama lokal, nama latin) tidak boleh kosong.';
    }
}

// Load existing data for form pre-fill
$fauna = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = $conn->query("SELECT * FROM fauna WHERE id = $id");
    if ($res && $res->num_rows > 0) {
        $fauna = $res->fetch_assoc();
    } else {
        header('Location: data_fauna.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Fauna - Dashboard Admin ALNU</title>
    
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            /* palette aligned with the public site (index.php / Landing-Page2) */
            --accent:#2f8f56; --accent-dark:#1d5124; --accent-bright:#4caf50;
            --accent-light:#e6f7eb; --lime:#8bc34a;

            /* sidebar (deep brand green) */
            --canopy-deep:#143a22; --canopy:#1d5124; --moss:#246233;
            /* greens used throughout the UI (mapped onto old names) */
            --fern:#2f8f56; --leaf:#4caf50; --leaf-soft:#8bc34a; --lichen:#c7e6cf;

            /* surfaces + lines (light theme like the landing page) */
            --parchment:#e9ede4; --paper:#ffffff; --line:#e3e7df; --line-soft:#eef1ea;

            /* text */
            --ink:#0f172a; --ink-soft:#475569; --ink-faint:#6b7280;

            /* secondary action accents */
            --clay:#d9663b; --amber:#e0a93c;

            --r-shell:18px; --r-card:14px; --r-pill:999px; --sidebar-width:272px;
            --shadow-shell:0 18px 48px -24px rgba(15,23,42,.5), 0 8px 24px -14px rgba(15,23,42,.18);
            --shadow-card:0 8px 24px rgba(15,23,42,.08);
            /* legacy aliases */
            --color-primary:#1d5124; --color-card-bg:#ffffff; --color-text-dark:#0f172a;
        }
        *{ box-sizing:border-box; }

        body{
            margin:0; min-height:100vh;
            font-family:'Poppins',sans-serif; font-optical-sizing:auto;
            color:var(--ink);
            background: linear-gradient(135deg, #72ae65 100%, #72ae65 100%);
            display:flex; align-items:center; justify-content:center;
            padding:26px; -webkit-font-smoothing:antialiased;
        }
        body::before{
            content:""; position:fixed; inset:0; z-index:0; pointer-events:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            opacity:.05; mix-blend-mode:overlay;
        }

        .main-wrapper{
            position:relative; z-index:1; display:flex;
            width:min(1320px,96vw); height:min(884px, calc(100vh - 52px));
            background:var(--parchment); border-radius:var(--r-shell);
            box-shadow:var(--shadow-shell); overflow:hidden;
        }

        /* SIDEBAR styling now lives in the shared Admin/_sidebar.php */
        /* ===== CANVAS ===== */
        .main-content-area{
            flex-grow:1; overflow-y:auto; padding:38px 42px 46px;
            background:
                radial-gradient(720px 380px at 100% -5%, rgba(47,143,86,.07), transparent 60%),
                var(--parchment);
        }
        .main-content-area::-webkit-scrollbar{ width:10px; }
        .main-content-area::-webkit-scrollbar-thumb{ background:#cbd2c4; border-radius:10px; border:3px solid var(--parchment); }
        .main-content-area::-webkit-scrollbar-thumb:hover{ background:#b6bfad; }

        .header-content{ margin-bottom:24px; }
        .header-content h1{ font-family:'Poppins',sans-serif; font-size:1.9rem; font-weight:700; color:var(--ink); margin:0 0 6px; line-height:1.1; }
        .header-content p{ font-size:1rem; color:var(--ink-soft); font-weight:500; margin:0; }

        /* ===== FORM ===== */
        .form-input-container{
            background:var(--paper); padding:30px; border-radius:var(--r-card);
            box-shadow:var(--shadow-card); border:1px solid var(--line);
            max-width:1000px; margin:0 auto;
        }
        .form-content-wrapper{ display:grid; grid-template-columns:1fr; gap:20px; }
        .image-upload-area{ display:flex; gap:20px; margin-bottom:20px; }
        .main-image-placeholder{
            flex-basis:300px; height:200px; border:2px dashed var(--line);
            border-radius:12px; display:flex; justify-content:center; align-items:center; flex-direction:column;
            color:var(--ink-faint); position:relative; cursor:pointer; overflow:hidden; background:#f6f8f4;
            transition:border-color .2s ease, background .2s ease;
        }
        .main-image-placeholder:hover{ border-color:var(--accent); background:var(--accent-light); }
        .main-image-placeholder label{ display:flex; flex-direction:column; align-items:center; gap:8px; cursor:pointer; color:var(--ink-faint); font-size:13px; }
        .main-image-placeholder label svg{ width:36px; height:36px; stroke:var(--accent); }
        .main-image-placeholder input[type="file"]{ display:none; }
        .image-inputs{ flex-grow:1; display:grid; gap:10px; grid-template-columns:1fr; grid-template-rows:80px 40px 40px 40px; }
        .secondary-image-wrapper{ grid-row:1/2; display:flex; gap:10px; }
        .secondary-image-placeholder{
            width:80px; height:100%; border:2px dashed var(--line); border-radius:12px;
            display:flex; justify-content:center; align-items:center; cursor:pointer;
            color:var(--ink-faint); font-size:24px; background:#f6f8f4; transition:border-color .2s ease;
            position:relative; overflow:hidden;
        }
        .secondary-image-placeholder:hover{ border-color:var(--accent); }
        .secondary-image-placeholder input[type="file"]{ display:none; }
        .secondary-image-placeholder label{ cursor:pointer; font-size:24px; color:var(--ink-faint); }
        .input-row{ display:flex; flex-direction:column; gap:6px; }
        .input-row label, .form-label{ font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; font-weight:600; color:var(--ink-faint); }
        .input-row input, .input-row select, .form-input-container input[type="text"], .form-input-container select{
            padding:11px 13px; border:1px solid var(--line); border-radius:10px; width:100%; font-size:14px;
            font-family:inherit; color:var(--ink); background:#fffefb;
            transition:border-color .18s ease, box-shadow .18s ease;
        }
        .input-row input:focus, .input-row select:focus, textarea:focus,
        .form-input-container input:focus, .form-input-container select:focus{
            outline:none; border-color:var(--accent); box-shadow:0 0 0 3px rgba(47,143,86,.14);
        }
        textarea{
            width:100%; padding:12px; border:1px solid var(--line); border-radius:10px;
            resize:vertical; font-size:14px; font-family:'Poppins',sans-serif; color:var(--ink); background:#fffefb;
            transition:border-color .18s ease, box-shadow .18s ease;
        }
        .textarea-small{ height:80px; }
        .textarea-medium{ height:120px; }
        .two-column-layout{ display:flex; gap:20px; }
        .two-column-layout > div{ flex:1; }
        .upload-button-area{ text-align:center; margin-top:30px; }
        .upload-button, .btn-add{
            display:inline-flex; align-items:center; justify-content:center; gap:8px;
            background:linear-gradient(135deg,var(--accent),#287a49); color:#fff;
            padding:12px 40px; border:none; border-radius:var(--r-pill);
            font-size:15px; font-weight:600; cursor:pointer;
            box-shadow:0 10px 22px -12px rgba(47,143,86,.8); transition:transform .2s ease, box-shadow .2s ease;
        }
        .upload-button:hover, .btn-add:hover{ transform:translateY(-2px); box-shadow:0 14px 26px -12px rgba(47,143,86,.9); }
        .alert{ padding:14px 20px; border-radius:12px; margin-bottom:20px; font-weight:500; }
        .alert-success{ background:var(--accent-light); color:#1d5124; border:1px solid #bfe3cb; }
        .alert-error{ background:#fdecea; color:#9e2b22; border:1px solid #f5c6c2; }
        .img-preview{ width:100%; height:100%; object-fit:cover; position:absolute; top:0; left:0; border-radius:10px; }

        @media (max-width:768px){
            body{ padding:0; }
            .main-wrapper{ flex-direction:column; width:100vw; height:auto; min-height:100vh; border-radius:0; }
            .sidebar{ width:100%; flex-direction:row; align-items:center; justify-content:space-between; padding:14px 18px; }
            .sidebar::after{ display:none; }
            .logo-section{ padding:0; margin:0; border:none; }
            .logo-text p{ display:none; }
            .nav-menu, .admin-chip{ display:none; }
            .btn-logout-section{ margin:0; padding:0; border:none; }
            .main-content-area{ padding:26px 20px 34px; }
            .header-content h1{ font-size:1.5rem; }
            .form-input-container{ padding:18px; }
            .two-column-layout{ flex-direction:column; }
            .image-upload-area{ flex-direction:column; }
            .main-image-placeholder{ flex-basis:auto; height:150px; }
        }
        /* ===== Improved create/edit form layout (sections + labeled fields) ===== */
        .fsec{ background:var(--paper); border:1px solid var(--line); border-radius:14px; padding:22px 24px; margin-bottom:18px; }
        .fsec-head{ display:flex; align-items:center; gap:10px; margin-bottom:4px; }
        .fsec-head .num{ width:26px; height:26px; border-radius:8px; background:var(--accent-light); color:var(--accent-dark); display:grid; place-items:center; font-size:.8rem; font-weight:700; flex-shrink:0; }
        .fsec-head h2{ font-size:1.02rem; font-weight:700; color:var(--ink); margin:0; }
        .fsec-sub{ font-size:.8rem; color:var(--ink-faint); margin:2px 0 16px 36px; }
        .fgrid{ display:grid; grid-template-columns:1fr 1fr; gap:16px 18px; }
        .fgrid-tax{ grid-template-columns:repeat(4,1fr); }
        .col-2{ grid-column:1 / -1; }
        .field{ display:flex; flex-direction:column; gap:6px; min-width:0; }
        .field > label{ font-size:.72rem; text-transform:uppercase; letter-spacing:.07em; font-weight:600; color:var(--ink-faint); }
        .field .req{ color:var(--clay); }
        .field .hint{ font-size:.73rem; color:var(--ink-faint); line-height:1.45; }
        .field textarea{ min-height:96px; }
        @media (max-width:760px){ .fgrid-tax{ grid-template-columns:1fr 1fr; } }
        @media (max-width:520px){ .fgrid, .fgrid-tax{ grid-template-columns:1fr; } }
    </style>
    <script>
        function initializeLucideIcons() {
            if (typeof lucide !== 'undefined' && lucide.createIcons) {
                lucide.createIcons();
            }
        }
        
        // Data dari database via PHP
        const dummyFaunaData = {
            id: <?= (int)($fauna['id'] ?? 0) ?>,
            lokal: <?= json_encode($fauna['nama_lokal'] ?? '') ?>,
            latin: <?= json_encode($fauna['nama_latin'] ?? '') ?>,
            habitat: <?= json_encode($fauna['habitat'] ?? '') ?>,
            status: <?= json_encode($fauna['status_konservasi'] ?? '') ?>,
            deskripsiSingkat: <?= json_encode($fauna['deskripsi_singkat'] ?? '') ?>,
            deskripsiFisik: <?= json_encode($fauna['deskripsi_fisik'] ?? '') ?>,
            peranEkologis: <?= json_encode($fauna['peran_ekologis'] ?? '') ?>,
            detailKonservasi: <?= json_encode($fauna['deskripsi_status'] ?? '') ?>,
            sumber: <?= json_encode($fauna['sumber'] ?? '') ?>,
            gambarUtama: <?= json_encode($fauna['gambar_utama'] ?? '') ?>,
            kingdom: <?= json_encode($fauna['kingdom'] ?? '') ?>,
            filum:   <?= json_encode($fauna['filum']   ?? '') ?>,
            kelas:   <?= json_encode($fauna['kelas']   ?? '') ?>,
            ordo:    <?= json_encode($fauna['ordo']    ?? '') ?>,
            famili:  <?= json_encode($fauna['famili']  ?? '') ?>,
            genus:   <?= json_encode($fauna['genus']   ?? '') ?>,
            spesies: <?= json_encode($fauna['spesies'] ?? '') ?>,
            fileSuara: <?= json_encode($fauna['file_suara'] ?? '') ?>,
            filePendukung: ''
        };

        function populateForm(data) {
            // Mengisi input teks
            document.getElementById('nama-lokal').value = data.lokal;
            document.getElementById('nama-latin').value = data.latin;
            document.getElementById('habitat-utama').value = data.habitat;

            // Mengisi dropdown (select)
            document.getElementById('status-konservasi').value = data.status;

            // Mengisi textareas
            document.getElementById('deskripsi-singkat').value = data.deskripsiSingkat;
            document.getElementById('deskripsi-fisik').value = data.deskripsiFisik;
            document.getElementById('peran-ekologis').value = data.peranEkologis;

            // Mengisi taksonomi
            const setIfExists = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
            setIfExists('tx-kingdom', data.kingdom);
            setIfExists('tx-filum',   data.filum);
            setIfExists('tx-kelas',   data.kelas);
            setIfExists('tx-ordo',    data.ordo);
            setIfExists('tx-famili',  data.famili);
            setIfExists('tx-genus',   data.genus);
            setIfExists('tx-spesies', data.spesies);
            // Status-konservasi description (deskripsi_status)
            const dk = document.getElementById('detail-konservasi'); if (dk) dk.value = data.detailKonservasi || '';
            const sm = document.getElementById('sumber'); if (sm) sm.value = data.sumber || '';
            
            // Mengubah tampilan untuk file suara yang sudah ada (simulasi)
            const soundDisplay = document.getElementById('sound-file-display');
            if (data.fileSuara) {
                soundDisplay.innerHTML = `**${data.fileSuara}**<br><span style="font-size: 0.75rem; font-weight: 400;">(File suara terunggah)</span>`;
            }

            // Mengubah tampilan untuk file pendukung yang sudah ada (simulasi)
            const docDisplay = document.getElementById('doc-file-display');
            if (data.filePendukung) {
                docDisplay.innerHTML = `**${data.filePendukung}**<br><span style="font-size: 0.75rem; font-weight: 400;">(File pendukung terunggah)</span>`;
            }

            // Menyimulasikan gambar sudah terunggah
            document.getElementById('main-image-placeholder').classList.add('uploaded');
            // Jika ada gambar sekunder yang harus disimulasikan, tambahkan kelas 'uploaded'
            // document.getElementById('secondary-image-placeholder-1').classList.add('uploaded'); 
        }

        function setupFileInputDisplay(inputId, displayId, defaultText, existingFileName) {
            const fileInput = document.getElementById(inputId);
            const fileNameDisplay = document.getElementById(displayId);
            if (fileInput && fileNameDisplay) {
                fileInput.addEventListener('change', () => {
                    if (fileInput.files.length > 0) {
                        fileNameDisplay.innerHTML = `**${fileInput.files[0].name}**<br><span style="font-size: 0.75rem; font-weight: 400; color: orange;">(BARU: Akan mengganti file lama)</span>`;
                    } else {
                        // Jika tidak ada file baru dipilih, kembali ke status terunggah
                        if (existingFileName) {
                            fileNameDisplay.innerHTML = `**${existingFileName}**<br><span style="font-size: 0.75rem; font-weight: 400;">(File sudah terunggah)</span>`;
                        } else {
                            fileNameDisplay.textContent = defaultText;
                        }
                    }
                });
            }
        }


        document.addEventListener('DOMContentLoaded', function() {
            initializeLucideIcons();
            populateForm(dummyFaunaData); // Panggil fungsi untuk mengisi data
            
            // Setup display untuk file suara
            setupFileInputDisplay('sound-file', 'sound-file-display', 'Masukkan File Suara (MP3/WAV)', dummyFaunaData.fileSuara);
            
            // Setup display untuk file pendukung
            setupFileInputDisplay('additional-file', 'doc-file-display', 'Masukkan File Pendukung (PDF/DOC)', dummyFaunaData.filePendukung);
            
            // Logika untuk toggle submenu
            function toggleSubmenu(event) {
                event.preventDefault();
                const parentLi = event.currentTarget.closest('.nav-item');
                const submenuList = parentLi.querySelector('.submenu-list');
                
                if (submenuList) {
                    parentLi.classList.toggle('expanded');
                    submenuList.classList.toggle('visible');
                }
            }
            const submenuToggle = document.querySelector('.submenu-toggle');
            if (submenuToggle) {
                submenuToggle.addEventListener('click', toggleSubmenu);
            }
        });
    </script>
</head>
<body>
    
    <div class="main-wrapper">
        <?php $activeAdmin = 'data_fauna'; require __DIR__ . '/_sidebar.php'; ?>

    <div class="main-content-area">
            <div class="header-content">
                <h1>Edit Data Fauna</h1>
                <p>Perbarui informasi rinci spesies fauna yang terdaftar (ID: <span id="fauna-id-display">101</span>).</p>
            </div>

            <form class="form-input-container" method="POST" action="edit_data_fauna.php?id=<?= (int)($fauna['id'] ?? 0) ?>" enctype="multipart/form-data">
                <input type="hidden" name="fauna_id" value="<?= (int)($fauna['id'] ?? 0) ?>">

                <!-- 1. INFORMASI DASAR -->
                <div class="fsec">
                    <div class="fsec-head"><span class="num">1</span><h2>Informasi Dasar</h2></div>
                    <p class="fsec-sub">Nama dan status spesies. Kolom bertanda <span style="color:var(--clay)">*</span> wajib diisi.</p>
                    <div class="fgrid">
                        <div class="field">
                            <label for="nama-lokal">Nama Lokal <span class="req">*</span></label>
                            <input type="text" id="nama-lokal" name="nama_lokal" placeholder="mis. Elang Jawa" required>
                        </div>
                        <div class="field">
                            <label for="nama-latin">Nama Latin <span class="req">*</span></label>
                            <input type="text" id="nama-latin" name="nama_latin" placeholder="mis. Nisaetus bartelsi" required>
                        </div>
                        <div class="field">
                            <label for="status-konservasi">Status Konservasi <span class="req">*</span></label>
                            <select id="status-konservasi" name="status_konservasi" required>
                                <option value="" disabled>Pilih status…</option>
                                <option value="Aman">Aman (LC) — Risiko Rendah</option>
                                <option value="Rentan">Rentan (VU)</option>
                                <option value="Terancam">Terancam (EN)</option>
                                <option value="Kritis">Kritis (CR)</option>
                            </select>
                            <span class="hint">LC = aman · VU = rentan · EN = terancam · CR = kritis.</span>
                        </div>
                        <div class="field">
                            <label for="habitat-utama">Habitat Utama <span class="req">*</span></label>
                            <input type="text" id="habitat-utama" name="habitat" list="dl_habitat" placeholder="mis. Hutan hujan tropis" required>
                        </div>
                    </div>
                </div>

                <!-- 2. GAMBAR -->
                <div class="fsec">
                    <div class="fsec-head"><span class="num">2</span><h2>Gambar Spesies</h2></div>
                    <p class="fsec-sub">Klik kotak untuk mengganti gambar utama. Biarkan kosong jika tidak ingin mengubahnya.</p>
                    <div class="image-upload-area">
                        <div class="main-image-placeholder uploaded" id="main-image-placeholder">
                            <input type="file" id="main-image" name="gambar_utama" accept="image/*" style="display: none;">
                            <label for="main-image"><span class="plus-icon">+</span><svg data-lucide="image" class="mountain-icon" style="width: 30px; height: 30px;"></svg></label>
                        </div>
                        <div class="image-inputs">
                            <div class="secondary-image-wrapper">
                                <div class="secondary-image-placeholder uploaded" id="secondary-image-placeholder-1"><input type="file" id="secondary-image-1" accept="image/*" style="display:none;"><label for="secondary-image-1">+</label></div>
                                <div class="secondary-image-placeholder" id="secondary-image-placeholder-2"><input type="file" id="secondary-image-2" accept="image/*" style="display:none;"><label for="secondary-image-2">+</label></div>
                                <div class="secondary-image-placeholder" id="secondary-image-placeholder-3"><input type="file" id="secondary-image-3" accept="image/*" style="display:none;"><label for="secondary-image-3">+</label></div>
                            </div>
                            <div class="field" style="justify-content:flex-end;"><span class="hint">Format JPG, PNG, atau WebP.</span></div>
                        </div>
                    </div>
                </div>

                <!-- 3. DESKRIPSI -->
                <div class="fsec">
                    <div class="fsec-head"><span class="num">3</span><h2>Deskripsi</h2></div>
                    <div class="fgrid">
                        <div class="field col-2"><label for="deskripsi-singkat">Deskripsi Singkat</label><textarea id="deskripsi-singkat" name="deskripsi_singkat" placeholder="Ringkasan singkat: ciri umum, asal, keunikan…"></textarea></div>
                        <div class="field">
                            <label for="deskripsi-fisik">Deskripsi Fisik</label>
                            <textarea id="deskripsi-fisik" name="deskripsi_fisik" placeholder="Bulu : cokelat tua…&#10;Paruh : kehitaman…"></textarea>
                            <span class="hint">Satu ciri per baris dengan format <b>Label : isi</b>. Tiap baris menjadi satu poin di halaman detail.</span>
                        </div>
                        <div class="field"><label for="peran-ekologis">Peran Ekologis &amp; Budaya</label><textarea id="peran-ekologis" name="peran_ekologis" placeholder="Peran di ekosistem atau nilai budaya…"></textarea></div>
                        <div class="field col-2"><label for="detail-konservasi">Penjelasan Status Konservasi</label><textarea id="detail-konservasi" name="deskripsi_status" placeholder="Mengapa statusnya demikian: ancaman utama, penyebab penurunan populasi…"></textarea></div>
                        <div class="field col-2">
                            <label for="sumber">Sumber / Referensi</label>
                            <textarea id="sumber" name="sumber" placeholder="mis. https://id.wikipedia.org/wiki/Elang_jawa&#10;IUCN Red List 2023"></textarea>
                            <span class="hint">Asal informasi/deskripsi. Boleh tautan (URL) atau nama sumber — satu per baris. Tautan otomatis dapat diklik di halaman detail.</span>
                        </div>
                    </div>
                </div>

                <!-- 4. KLASIFIKASI ILMIAH -->
                <div class="fsec">
                    <div class="fsec-head"><span class="num">4</span><h2>Klasifikasi Ilmiah</h2></div>
                    <p class="fsec-sub">Mulai mengetik untuk melihat saran umum, atau isi manual.</p>
                    <div class="fgrid fgrid-tax">
                        <div class="field"><label for="tx-kingdom">Kingdom</label><input type="text" id="tx-kingdom" name="kingdom" list="dl_kingdom" placeholder="Animalia"></div>
                        <div class="field"><label for="tx-filum">Filum</label><input type="text" id="tx-filum" name="filum" list="dl_filum" placeholder="Chordata"></div>
                        <div class="field"><label for="tx-kelas">Kelas</label><input type="text" id="tx-kelas" name="kelas" list="dl_kelas" placeholder="Mammalia"></div>
                        <div class="field"><label for="tx-ordo">Ordo</label><input type="text" id="tx-ordo" name="ordo" list="dl_ordo" placeholder="Carnivora"></div>
                        <div class="field"><label for="tx-famili">Famili</label><input type="text" id="tx-famili" name="famili" list="dl_famili" placeholder="Felidae"></div>
                        <div class="field"><label for="tx-genus">Genus</label><input type="text" id="tx-genus" name="genus" placeholder="Panthera"></div>
                        <div class="field col-2"><label for="tx-spesies">Spesies</label><input type="text" id="tx-spesies" name="spesies" placeholder="mis. P. tigris"></div>
                    </div>
                </div>

                <!-- 5. SUARA -->
                <div class="fsec">
                    <div class="fsec-head"><span class="num">5</span><h2>Suara Fauna</h2></div>
                    <p class="fsec-sub">Pilih berkas audio baru (MP3/WAV/OGG, maks 15 MB) hanya jika ingin mengganti yang lama. Opsional.</p>
                    <div class="field">
                        <label for="sound-file">File Suara</label>
                        <input type="file" id="sound-file" name="file_suara" accept="audio/*">
                        <span class="hint" id="sound-file-display">Belum ada berkas baru dipilih.</span>
                    </div>
                </div>

                <div class="upload-button-area">
                    <button type="submit" class="upload-button">Simpan Perubahan</button>
                </div>

            <datalist id="dl_habitat"><option value="Hutan hujan tropis"></option><option value="Hutan dataran rendah"></option><option value="Hutan pegunungan"></option><option value="Hutan bakau (mangrove)"></option><option value="Savana dan padang rumput"></option><option value="Sungai, rawa, dan danau"></option><option value="Pesisir dan laut"></option></datalist>
            <datalist id="dl_kingdom"><option value="Animalia"></option></datalist>
            <datalist id="dl_filum"><option value="Chordata"></option><option value="Arthropoda"></option><option value="Mollusca"></option><option value="Echinodermata"></option></datalist>
            <datalist id="dl_kelas"><option value="Mammalia"></option><option value="Aves"></option><option value="Reptilia"></option><option value="Amphibia"></option><option value="Actinopterygii"></option><option value="Insecta"></option></datalist>
            <datalist id="dl_ordo"><option value="Primates"></option><option value="Carnivora"></option><option value="Artiodactyla"></option><option value="Rodentia"></option><option value="Chiroptera"></option><option value="Squamata"></option><option value="Testudines"></option><option value="Accipitriformes"></option><option value="Falconiformes"></option><option value="Psittaciformes"></option><option value="Galliformes"></option><option value="Passeriformes"></option></datalist>
            <datalist id="dl_famili"><option value="Felidae"></option><option value="Cercopithecidae"></option><option value="Hominidae"></option><option value="Cervidae"></option><option value="Bovidae"></option><option value="Lorisidae"></option><option value="Varanidae"></option><option value="Accipitridae"></option><option value="Cacatuidae"></option><option value="Phasianidae"></option></datalist>
            </form>
        </div>
    </div>
    
</body>
</html>