<?php
require_once __DIR__ . '/../config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

/* ============================================================
   Dashboard data — pulled live from the database.
   Every lookup is wrapped so the page still renders even if a
   table has not been imported yet (it degrades to a safe default
   instead of throwing, since mysqli throws exceptions on PHP 8.1+).
   ============================================================ */

// Run a raw query, returning the result or null on any failure.
function db_try($conn, $sql) {
    try {
        $res = $conn->query($sql);
        return $res === false ? null : $res;
    } catch (Throwable $e) {
        return null;
    }
}

// --- Card 1: registered users ------------------------------------------
$totalPengguna = 0;
$penggunaBaru  = 0;
if ($res = db_try($conn, "SELECT COUNT(*) AS c FROM users")) {
    $totalPengguna = (int)($res->fetch_assoc()['c'] ?? 0);
}
if ($res = db_try($conn, "SELECT COUNT(*) AS c FROM users WHERE created_at >= (NOW() - INTERVAL 7 DAY)")) {
    $penggunaBaru = (int)($res->fetch_assoc()['c'] ?? 0);
}

// --- Cards 2 & 3: most-liked Flora / Fauna -----------------------------
// Top species of a given type by like count, joined to its own table for
// the real conservation status. species_type is stored as 'Flora'/'Fauna'.
function top_liked($conn, $type, $table) {
    $out = ['name' => null, 'count' => 0, 'status' => null];
    try {
        $stmt = $conn->prepare(
            "SELECT species_name, COUNT(*) AS jml
               FROM likes
              WHERE species_type = ?
           GROUP BY species_slug, species_name
           ORDER BY jml DESC, species_name ASC
              LIMIT 1"
        );
        $stmt->bind_param('s', $type);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $out['name']  = $row['species_name'];
            $out['count'] = (int)$row['jml'];
            // $table is a hard-coded literal ('flora'/'fauna'), so safe to interpolate.
            $s = $conn->prepare("SELECT status_konservasi FROM `$table` WHERE nama_lokal = ? LIMIT 1");
            $s->bind_param('s', $out['name']);
            $s->execute();
            $sr = $s->get_result()->fetch_assoc();
            $s->close();
            if ($sr) { $out['status'] = $sr['status_konservasi']; }
        }
    } catch (Throwable $e) {
        // likes / species table missing — keep the safe defaults.
    }
    return $out;
}
$topFlora = top_liked($conn, 'Flora', 'flora');
$topFauna = top_liked($conn, 'Fauna', 'fauna');

// --- Chart: likes per day for the last 15 days -------------------------
$chartData   = array_fill(0, 15, 0);
$chartLabels = array_fill(0, 15, '');
$dateIndex   = [];
for ($i = 14; $i >= 0; $i--) {
    $d   = date('Y-m-d', strtotime("-$i day"));
    $pos = 14 - $i;
    $dateIndex[$d]     = $pos;
    $chartLabels[$pos] = date('d/m', strtotime($d));
}
if ($res = db_try($conn, "SELECT DATE(created_at) AS d, COUNT(*) AS c
                            FROM likes
                           WHERE created_at >= (CURDATE() - INTERVAL 14 DAY)
                        GROUP BY DATE(created_at)")) {
    while ($row = $res->fetch_assoc()) {
        if (isset($dateIndex[$row['d']])) {
            $chartData[$dateIndex[$row['d']]] = (int)$row['c'];
        }
    }
}

// --- Card 4: total catalogued species (flora + fauna) ------------------
$totalFlora = 0; $totalFauna = 0;
if ($res = db_try($conn, "SELECT COUNT(*) AS c FROM flora")) {
    $totalFlora = (int)($res->fetch_assoc()['c'] ?? 0);
}
if ($res = db_try($conn, "SELECT COUNT(*) AS c FROM fauna")) {
    $totalFauna = (int)($res->fetch_assoc()['c'] ?? 0);
}
$totalSpesies = $totalFlora + $totalFauna;

// --- Conservation-status breakdown across flora + fauna ----------------
$statusBreakdown = []; // status label => count
foreach (['flora', 'fauna'] as $tbl) {
    if ($res = db_try($conn, "SELECT status_konservasi AS s, COUNT(*) AS c FROM `$tbl` GROUP BY status_konservasi")) {
        while ($row = $res->fetch_assoc()) {
            $s = trim((string)($row['s'] ?? ''));
            if ($s === '') { $s = 'Tidak diketahui'; }
            $statusBreakdown[$s] = ($statusBreakdown[$s] ?? 0) + (int)$row['c'];
        }
    }
}
arsort($statusBreakdown);
$statusTotal = array_sum($statusBreakdown);

// Map an Indonesian conservation-status label to a semantic colour.
function status_color($status) {
    $k = strtolower(trim((string)$status));
    if (strpos($k, 'kritis')   !== false) return '#c0392b'; // Critically Endangered
    if (strpos($k, 'genting')  !== false) return '#d4622e'; // Endangered
    if (strpos($k, 'terancam') !== false) return '#dd8030'; // Threatened
    if (strpos($k, 'rentan')   !== false) return '#e0a93c'; // Vulnerable
    if (strpos($k, 'hampir')   !== false) return '#9cb04a'; // Near Threatened
    if (strpos($k, 'aman') !== false || strpos($k, 'rendah') !== false) return '#5a9e57'; // Least Concern
    return '#8a9281'; // unknown / neutral
}

// --- Personalised greeting --------------------------------------------
$adminNama = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
$adminTrim = trim($adminNama);
$adminInisial = strtoupper(function_exists('mb_substr') ? mb_substr($adminTrim, 0, 1) : substr($adminTrim, 0, 1));
$jam = (int)date('H');
$sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));
$namaHari  = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$tanggalID = ($namaHari[date('l')] ?? date('l')) . ', ' . (int)date('j') . ' ' . ($namaBulan[(int)date('n')] ?? '') . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin · Alam Nusantara</title>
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

        *{box-sizing:border-box;}

        body{
            margin:0;
            min-height:100vh;
            font-family:'Poppins',sans-serif;
            font-optical-sizing:auto;
            color:var(--ink);
            background: linear-gradient(135deg, #72ae65 100%, #72ae65 100%);
            display:flex;
            align-items:center;
            justify-content:center;
            padding:26px;
            -webkit-font-smoothing:antialiased;
        }

        body::before{
            content:"";
            position:fixed; inset:0; z-index:0; pointer-events:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            opacity:.05; mix-blend-mode:overlay;
        }

        .shell{
            position:relative; z-index:1;
            display:flex;
            width:min(1320px,96vw);
            height:min(884px, calc(100vh - 52px));
            background:var(--parchment);
            border-radius:var(--r-shell);
            box-shadow:var(--shadow-shell);
            overflow:hidden;
        }

        /* SIDEBAR styling now lives in the shared Admin/_sidebar.php */
        /* ============ CANVAS ============ */
        .canvas{
            flex:1; overflow-y:auto;
            padding:38px 42px 46px;
            background:
                radial-gradient(720px 380px at 100% -5%, rgba(134,193,102,.09), transparent 60%),
                var(--parchment);
        }
        .canvas::-webkit-scrollbar{ width:10px; }
        .canvas::-webkit-scrollbar-thumb{ background:#cbd2c4; border-radius:10px; border:3px solid var(--parchment); }
        .canvas::-webkit-scrollbar-thumb:hover{ background:#b6bfad; }

        .eyebrow{ font-size:.66rem; text-transform:uppercase; letter-spacing:.22em; font-weight:700; color:var(--ink-faint); }

        .page-head{ display:flex; justify-content:space-between; align-items:flex-start; gap:22px; margin-bottom:32px; }
        .greet h2{
            font-family:'Poppins',sans-serif; font-weight:500;
            font-size:2.15rem; line-height:1.08; margin:9px 0 0; color:var(--ink);
        }
        .greet h2 b{ font-style:italic; font-weight:600; color:var(--fern); }
        .datebox{
            display:inline-flex; align-items:center; gap:9px;
            background:var(--paper); border:1px solid var(--line);
            padding:10px 16px; border-radius:var(--r-pill);
            font-size:.82rem; font-weight:600; color:var(--ink-soft);
            box-shadow:var(--shadow-card); white-space:nowrap; flex-shrink:0;
        }
        .datebox svg{ width:16px; height:16px; color:var(--fern); }

        /* ============ METRIC CARDS ============ */
        .metrics{ display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-bottom:22px; }
        .card{
            position:relative; overflow:hidden;
            background:var(--paper); border:1px solid var(--line);
            border-radius:var(--r-card); padding:20px 21px 19px;
            box-shadow:var(--shadow-card);
            opacity:0; animation:riseIn .62s cubic-bezier(.22,.7,.3,1) forwards;
            transition:transform .26s ease, box-shadow .26s ease;
        }
        .card:hover{ transform:translateY(-5px); box-shadow:0 22px 40px -24px rgba(31,42,32,.55); }
        .card .chip{
            width:38px; height:38px; border-radius:11px;
            display:grid; place-items:center; margin-bottom:15px;
            background:rgba(0,0,0,.05);
            background:color-mix(in srgb, var(--accent) 15%, transparent);
            color:var(--accent);
        }
        .card .chip svg{ width:20px; height:20px; stroke-width:2; }
        .card .label{ font-size:.66rem; text-transform:uppercase; letter-spacing:.17em; color:var(--ink-faint); font-weight:700; }
        .card .value{ font-family:'Poppins',sans-serif; font-weight:600; color:var(--ink); font-size:2rem; line-height:1; margin-top:5px; }
        .card .value.name{ font-size:1.34rem; line-height:1.16; }
        .card .sub{ margin-top:12px; font-size:.8rem; color:var(--ink-soft); display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .card .sub .trend{ color:var(--fern); font-weight:700; }
        .card .ghost{ position:absolute; right:-14px; bottom:-16px; width:104px; height:104px; color:var(--accent); opacity:.07; pointer-events:none; }
        .card .ghost svg{ width:100%; height:100%; stroke-width:1.4; }

        .status-pill{
            display:inline-flex; align-items:center; gap:7px;
            padding:4px 11px; border-radius:var(--r-pill);
            font-size:.73rem; font-weight:700; color:var(--sc);
            background:rgba(0,0,0,.05);
            background:color-mix(in srgb, var(--sc) 15%, transparent);
        }
        .status-pill .dot{ width:7px; height:7px; border-radius:50%; background:var(--sc); }
        .likechip{
            display:inline-flex; align-items:center; gap:5px;
            padding:4px 10px; border-radius:var(--r-pill);
            background:#f1ead7; color:var(--clay); font-weight:700; font-size:.78rem;
        }
        .likechip svg{ width:13px; height:13px; fill:var(--clay); stroke:none; }

        /* ============ PANELS ROW ============ */
        .panels{ display:grid; grid-template-columns:1.85fr 1fr; gap:18px; }
        .panel{
            background:var(--paper); border:1px solid var(--line);
            border-radius:var(--r-card); padding:22px 24px;
            box-shadow:var(--shadow-card);
            opacity:0; animation:riseIn .62s cubic-bezier(.22,.7,.3,1) forwards;
        }
        .panel-head{ display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:18px; }
        .panel-title{ font-family:'Poppins',sans-serif; font-weight:600; font-size:1.34rem; margin:3px 0 0; color:var(--ink); }
        .panel-meta{ font-size:.72rem; color:var(--ink-faint); font-weight:700; text-transform:uppercase; letter-spacing:.14em; }

        .chart-wrap{ position:relative; }
        .like-chart{ display:block; width:100%; height:auto; }
        .grid-line{ stroke:var(--line-soft); stroke-width:1; }
        .axis-txt{ fill:var(--ink-faint); font-size:11px; font-family:'Poppins',sans-serif; }
        .line-path{ fill:none; stroke:var(--fern); stroke-width:2.6; stroke-linecap:round; stroke-linejoin:round; }
        .dot{ fill:var(--paper); stroke:var(--fern); stroke-width:2.4; cursor:pointer; transition:r .15s ease; }
        .chart-tip{
            position:absolute; display:none;
            transform:translate(-50%,-132%);
            background:var(--canopy-deep); color:#fff;
            padding:7px 12px; border-radius:10px;
            font-size:.78rem; pointer-events:none; white-space:nowrap;
            box-shadow:0 10px 22px rgba(0,0,0,.32); z-index:5;
        }
        .chart-tip strong{ font-family:'Poppins',sans-serif; font-weight:600; }
        .chart-tip span{ display:block; font-size:.64rem; color:var(--leaf-soft); margin-top:1px; }
        .chart-tip::after{
            content:""; position:absolute; left:50%; bottom:-5px;
            transform:translateX(-50%); width:0; height:0;
            border:5px solid transparent; border-top-color:var(--canopy-deep); border-bottom:0;
        }

        .dist-bar{ display:flex; height:14px; border-radius:8px; overflow:hidden; background:var(--line-soft); margin-bottom:20px; }
        .dist-seg{ height:100%; transition:flex-basis .4s ease; }
        .legend{ display:flex; flex-direction:column; gap:13px; }
        .leg-row{ display:flex; align-items:center; gap:10px; font-size:.86rem; }
        .leg-row .dot{ width:9px; height:9px; border-radius:3px; background:var(--sc); flex-shrink:0; }
        .leg-row .nm{ color:var(--ink); font-weight:500; }
        .leg-row .ct{ margin-left:auto; font-family:'Poppins',sans-serif; font-weight:600; color:var(--ink); }
        .leg-row .pc{ font-size:.72rem; color:var(--ink-faint); min-width:40px; text-align:right; }
        .empty{ color:var(--ink-faint); font-size:.86rem; padding:24px 4px; text-align:center; line-height:1.6; }

        @keyframes riseIn{ from{ opacity:0; transform:translateY(14px); } to{ opacity:1; transform:translateY(0); } }
        .page-head{ opacity:0; animation:riseIn .55s cubic-bezier(.22,.7,.3,1) forwards .04s; }
        .metrics .card:nth-child(1){ animation-delay:.1s; }
        .metrics .card:nth-child(2){ animation-delay:.17s; }
        .metrics .card:nth-child(3){ animation-delay:.24s; }
        .metrics .card:nth-child(4){ animation-delay:.31s; }
        .panels .panel:nth-child(1){ animation-delay:.38s; }
        .panels .panel:nth-child(2){ animation-delay:.45s; }

        /* ============ RESPONSIVE ============ */
        @media (max-width:1150px){ .metrics{ grid-template-columns:repeat(2,1fr); } }
        @media (max-width:1000px){ .panels{ grid-template-columns:1fr; } }
        @media (max-width:820px){
            body{ padding:0; }
            .shell{ flex-direction:column; width:100vw; height:auto; min-height:100vh; border-radius:0; }
            .sidebar{ width:100%; flex-direction:row; align-items:center; justify-content:space-between; padding:14px 18px; }
            .sidebar::after{ display:none; }
            .logo-section{ padding:0; margin:0; border:none; }
            .logo-text p{ display:none; }
            .nav-menu, .admin-chip{ display:none; }
            .btn-logout-section{ margin:0; padding:0; border:none; }
            .canvas{ padding:26px 20px 34px; }
        }
        @media (max-width:560px){ .metrics{ grid-template-columns:1fr; } .greet h2{ font-size:1.7rem; } }
    </style>
</head>
<body>
    <div class="shell">

        <!-- ============ SIDEBAR ============ -->
        <?php $activeAdmin = 'dashboard'; require __DIR__ . '/_sidebar.php'; ?>

        <!-- ============ CANVAS ============ -->
        <main class="canvas">

            <div class="page-head">
                <div class="greet">
                    <span class="eyebrow">Dasbor &middot; Alam Nusantara</span>
                    <h2><?= $sapaan ?>, <b><?= htmlspecialchars($adminNama) ?></b></h2>
                </div>
                <div class="datebox">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18M8 2v4M16 2v4"/></svg>
                    <?= htmlspecialchars($tanggalID) ?>
                </div>
            </div>

            <section class="metrics">

                <!-- Total Pengguna -->
                <div class="card" style="--accent:#2f8f56">
                    <span class="chip"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                    <div class="label">Total Pengguna</div>
                    <div class="value"><?= number_format($totalPengguna, 0, ',', '.') ?></div>
                    <div class="sub">
                        <?php if ($penggunaBaru > 0): ?>
                            <span class="trend">&#9650; <?= $penggunaBaru ?></span> pengguna baru &middot; 7 hari
                        <?php else: ?>
                            Pengguna terdaftar
                        <?php endif; ?>
                    </div>
                    <span class="ghost"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                </div>

                <!-- Total Spesies -->
                <div class="card" style="--accent:#1d5124">
                    <span class="chip"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/></svg></span>
                    <div class="label">Total Spesies</div>
                    <div class="value"><?= number_format($totalSpesies, 0, ',', '.') ?></div>
                    <div class="sub"><?= $totalFlora ?> flora &middot; <?= $totalFauna ?> fauna</div>
                    <span class="ghost"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/></svg></span>
                </div>

                <!-- Like Tertinggi Flora -->
                <div class="card" style="--accent:#4caf50">
                    <span class="chip"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 16.5A4.5 4.5 0 1 1 7.5 12 4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 1 1 4.5 4.5 4.5 4.5 0 1 1-4.5 4.5"/></svg></span>
                    <div class="label">Flora Terfavorit</div>
                    <div class="value name"><?= htmlspecialchars($topFlora['name'] ?? 'Belum ada') ?></div>
                    <div class="sub">
                        <?php if (!empty($topFlora['status'])): ?>
                            <span class="status-pill" style="--sc:<?= status_color($topFlora['status']) ?>"><span class="dot"></span><?= htmlspecialchars($topFlora['status']) ?></span>
                        <?php endif; ?>
                        <span class="likechip"><svg viewBox="0 0 24 24"><path d="M12 21s-8-5.3-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.7-8 11-8 11z"/></svg><?= (int)$topFlora['count'] ?></span>
                    </div>
                    <span class="ghost"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 16.5A4.5 4.5 0 1 1 7.5 12 4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 1 1 4.5 4.5 4.5 4.5 0 1 1-4.5 4.5"/></svg></span>
                </div>

                <!-- Like Tertinggi Fauna -->
                <div class="card" style="--accent:#d9663b">
                    <span class="chip"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg></span>
                    <div class="label">Fauna Terfavorit</div>
                    <div class="value name"><?= htmlspecialchars($topFauna['name'] ?? 'Belum ada') ?></div>
                    <div class="sub">
                        <?php if (!empty($topFauna['status'])): ?>
                            <span class="status-pill" style="--sc:<?= status_color($topFauna['status']) ?>"><span class="dot"></span><?= htmlspecialchars($topFauna['status']) ?></span>
                        <?php endif; ?>
                        <span class="likechip"><svg viewBox="0 0 24 24"><path d="M12 21s-8-5.3-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.7-8 11-8 11z"/></svg><?= (int)$topFauna['count'] ?></span>
                    </div>
                    <span class="ghost"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg></span>
                </div>

            </section>

            <section class="panels">

                <!-- Like activity chart -->
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <span class="eyebrow">Aktivitas</span>
                            <h2 class="panel-title">Like Harian</h2>
                        </div>
                        <span class="panel-meta">15 hari terakhir</span>
                    </div>
                    <div class="chart-wrap">
                        <svg class="like-chart" role="img" aria-label="Grafik like harian"></svg>
                        <div class="chart-tip"></div>
                    </div>
                </div>

                <!-- Conservation status breakdown -->
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <span class="eyebrow">Konservasi</span>
                            <h2 class="panel-title">Status Spesies</h2>
                        </div>
                        <span class="panel-meta"><?= (int)$statusTotal ?> spesies</span>
                    </div>
                    <?php if ($statusTotal > 0): ?>
                        <div class="dist-bar">
                            <?php foreach ($statusBreakdown as $st => $ct): ?>
                                <div class="dist-seg" style="flex:0 0 <?= ($ct / $statusTotal * 100) ?>%; background:<?= status_color($st) ?>" title="<?= htmlspecialchars($st) ?>: <?= $ct ?>"></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="legend">
                            <?php foreach ($statusBreakdown as $st => $ct): ?>
                                <div class="leg-row" style="--sc:<?= status_color($st) ?>">
                                    <span class="dot"></span>
                                    <span class="nm"><?= htmlspecialchars($st) ?></span>
                                    <span class="ct"><?= $ct ?></span>
                                    <span class="pc"><?= round($ct / $statusTotal * 100) ?>%</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty">Belum ada data spesies.<br>Impor <strong>seed_flora.sql</strong> &amp; <strong>seed_fauna.sql</strong> untuk melihat ringkasan.</div>
                    <?php endif; ?>
                </div>

            </section>
        </main>
    </div>

    <script>
        // ---- Sidebar submenu toggle ----
        document.querySelectorAll('.submenu-toggle').forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                const li = t.closest('.nav-item');
                li.classList.toggle('expanded');
                const sub = li.querySelector('.submenu-list');
                if (sub) sub.classList.toggle('visible');
            });
        });

        // ---- Like activity chart ----
        (function () {
            const svg = document.querySelector('.like-chart');
            if (!svg) return;

            const data   = <?= json_encode(array_values($chartData)) ?>;
            const labels = <?= json_encode(array_values($chartLabels)) ?>;

            const W = 900, H = 320, padL = 46, padR = 18, padT = 22, padB = 36;
            const cw = W - padL - padR, ch = H - padT - padB;
            const rawMax = Math.max(0, ...data);
            const maxVal = rawMax <= 5 ? 5 : Math.ceil(rawMax / 5) * 5;
            const xStep = data.length > 1 ? cw / (data.length - 1) : 0;
            const pts = data.map((v, i) => ({
                x: padL + i * xStep,
                y: padT + ch - (v / maxVal) * ch,
                v: v,
                l: labels[i]
            }));

            // Smooth the line with a light Catmull-Rom -> bezier conversion.
            function smooth(p) {
                if (p.length < 2) return p.length ? `M ${p[0].x},${p[0].y}` : '';
                let d = `M ${p[0].x},${p[0].y}`;
                const t = 0.16;
                for (let i = 0; i < p.length - 1; i++) {
                    const p0 = p[i - 1] || p[i], p1 = p[i], p2 = p[i + 1], p3 = p[i + 2] || p2;
                    d += ` C ${p1.x + (p2.x - p0.x) * t},${p1.y + (p2.y - p0.y) * t} ${p2.x - (p3.x - p1.x) * t},${p2.y - (p3.y - p1.y) * t} ${p2.x},${p2.y}`;
                }
                return d;
            }

            const linePath = smooth(pts);
            const areaPath = linePath + ` L ${pts[pts.length - 1].x},${padT + ch} L ${pts[0].x},${padT + ch} Z`;

            let grid = '';
            for (let i = 0; i <= 4; i++) {
                const val = maxVal * (1 - i / 4);
                const y = padT + (ch * i / 4);
                grid += `<line class="grid-line" x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}"/>`;
                grid += `<text class="axis-txt" x="${padL - 10}" y="${y + 4}" text-anchor="end">${Math.round(val)}</text>`;
            }

            let xlab = '';
            pts.forEach((p, i) => {
                if (i % 3 === 0 || i === pts.length - 1) {
                    xlab += `<text class="axis-txt" x="${p.x}" y="${H - 12}" text-anchor="middle">${p.l}</text>`;
                }
            });

            const dots = pts.map(p =>
                `<circle class="dot" cx="${p.x}" cy="${p.y}" r="3.5" data-r-small="3.5" data-r-big="6" data-value="${p.v}" data-label="${p.l}"/>`
            ).join('');

            svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
            svg.innerHTML = `
                <defs>
                    <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#2f8f56" stop-opacity="0.26"/>
                        <stop offset="100%" stop-color="#2f8f56" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                ${grid}
                <path class="area-fill" d="${areaPath}" fill="url(#areaGrad)" opacity="0"/>
                <path class="line-path" d="${linePath}"/>
                ${xlab}
                ${dots}
            `;

            // Animate the line drawing in.
            const lp = svg.querySelector('.line-path');
            const len = lp.getTotalLength();
            lp.style.strokeDasharray = len;
            lp.style.strokeDashoffset = len;
            lp.getBoundingClientRect();
            lp.style.transition = 'stroke-dashoffset 1.3s cubic-bezier(.25,.8,.3,1)';
            lp.style.strokeDashoffset = '0';

            const area = svg.querySelector('.area-fill');
            area.style.transition = 'opacity 1s ease .45s';
            requestAnimationFrame(() => { area.style.opacity = '1'; });

            // Hover tooltip.
            const wrap = document.querySelector('.chart-wrap');
            const tip = document.querySelector('.chart-tip');
            svg.querySelectorAll('.dot').forEach(dot => {
                dot.addEventListener('mouseenter', () => {
                    tip.innerHTML = `<strong>${dot.dataset.value}</strong> like<span>${dot.dataset.label}</span>`;
                    tip.style.display = 'block';
                    const r = dot.getBoundingClientRect(), wr = wrap.getBoundingClientRect();
                    tip.style.left = (r.left - wr.left + r.width / 2) + 'px';
                    tip.style.top = (r.top - wr.top) + 'px';
                    dot.setAttribute('r', dot.dataset.rBig);
                });
                dot.addEventListener('mouseleave', () => {
                    tip.style.display = 'none';
                    dot.setAttribute('r', dot.dataset.rSmall);
                });
            });
        })();
    </script>
</body>
</html>