<?php
require_once __DIR__ . '/../config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

/* ============================================================
   Auto-create the site_settings table on first visit.
   ============================================================ */
$conn->query("CREATE TABLE IF NOT EXISTS `site_settings` (
    `setting_key`   VARCHAR(100) NOT NULL PRIMARY KEY,
    `setting_value` TEXT,
    `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* ============================================================
   The slots we expose to the admin.
   - "any"    = combined dropdown of both flora + fauna ("type:id")
   - "flora"  = flora-only dropdown (numeric id)
   - "fauna"  = fauna-only dropdown (numeric id)
   ============================================================ */
$slots = [
    'list_flora_id_1' => ['type' => 'flora', 'label' => 'Daftar Flora #1'],
    'list_flora_id_2' => ['type' => 'flora', 'label' => 'Daftar Flora #2'],
    'list_flora_id_3' => ['type' => 'flora', 'label' => 'Daftar Flora #3'],
    'list_fauna_id_1' => ['type' => 'fauna', 'label' => 'Daftar Fauna #1'],
    'list_fauna_id_2' => ['type' => 'fauna', 'label' => 'Daftar Fauna #2'],
    'list_fauna_id_3' => ['type' => 'fauna', 'label' => 'Daftar Fauna #3'],
];

$success = '';
$error   = '';

/* ============================================================
   Handle POST: save selections or reset all to default.
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? 'save';

    if ($action === 'reset') {
        $conn->query("DELETE FROM site_settings");
        $success = 'Pengaturan dikembalikan ke nilai default (akan menampilkan spesies pertama dari database).';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO site_settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        );
        foreach ($slots as $key => $cfg) {
            $val = trim($_POST[$key] ?? '');

            // Validate format per slot type. Reject anything weird so the DB
            // stays clean even if someone posts a manipulated form.
            if ($val !== '') {
                if ($cfg['type'] === 'any') {
                    if (!preg_match('/^(flora|fauna):\d+$/', $val)) {
                        $val = '';
                    }
                } else {
                    if (!ctype_digit($val)) {
                        $val = '';
                    }
                }
            }

            $stmt->bind_param('ss', $key, $val);
            $stmt->execute();
        }
        $stmt->close();
        $success = 'Pilihan spesies berhasil disimpan!';
    }
}

/* ============================================================
   Fetch the option lists from the database.
   ============================================================ */
$floraOptions = [];
if ($res = $conn->query("SELECT id, nama_lokal, nama_latin FROM flora ORDER BY nama_lokal ASC")) {
    while ($row = $res->fetch_assoc()) $floraOptions[] = $row;
}
$faunaOptions = [];
if ($res = $conn->query("SELECT id, nama_lokal, nama_latin FROM fauna ORDER BY nama_lokal ASC")) {
    while ($row = $res->fetch_assoc()) $faunaOptions[] = $row;
}

/* ============================================================
   Load current selections.
   ============================================================ */
$current = array_fill_keys(array_keys($slots), '');
if ($res = $conn->query("SELECT setting_key, setting_value FROM site_settings")) {
    while ($row = $res->fetch_assoc()) {
        if (array_key_exists($row['setting_key'], $current)) {
            $current[$row['setting_key']] = (string)$row['setting_value'];
        }
    }
}

/* ---------- header chrome ---------- */
$adminNama    = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
$adminTrim    = trim($adminNama);
$adminInisial = strtoupper(function_exists('mb_substr') ? mb_substr($adminTrim, 0, 1) : substr($adminTrim, 0, 1));

/* ---------- helper to render a <select> for a slot ---------- */
function render_select($key, $cfg, $current, $floraOptions, $faunaOptions) {
    $val = $current[$key] ?? '';
    $html = '<select name="' . htmlspecialchars($key) . '" id="' . htmlspecialchars($key) . '">';
    $html .= '<option value="">— Tidak dipilih —</option>';
    if ($cfg['type'] === 'any') {
        if ($floraOptions) {
            $html .= '<optgroup label="Flora">';
            foreach ($floraOptions as $f) {
                $v = 'flora:' . $f['id'];
                $sel = ($val === $v) ? ' selected' : '';
                $label = htmlspecialchars($f['nama_lokal']) . ' &mdash; <em>' . htmlspecialchars($f['nama_latin']) . '</em>';
                $html .= '<option value="' . $v . '"' . $sel . '>' . $label . '</option>';
            }
            $html .= '</optgroup>';
        }
        if ($faunaOptions) {
            $html .= '<optgroup label="Fauna">';
            foreach ($faunaOptions as $f) {
                $v = 'fauna:' . $f['id'];
                $sel = ($val === $v) ? ' selected' : '';
                $label = htmlspecialchars($f['nama_lokal']) . ' &mdash; <em>' . htmlspecialchars($f['nama_latin']) . '</em>';
                $html .= '<option value="' . $v . '"' . $sel . '>' . $label . '</option>';
            }
            $html .= '</optgroup>';
        }
    } elseif ($cfg['type'] === 'flora') {
        foreach ($floraOptions as $f) {
            $sel = ($val === (string)$f['id']) ? ' selected' : '';
            $label = htmlspecialchars($f['nama_lokal']) . ' &mdash; <em>' . htmlspecialchars($f['nama_latin']) . '</em>';
            $html .= '<option value="' . (int)$f['id'] . '"' . $sel . '>' . $label . '</option>';
        }
    } else { // fauna
        foreach ($faunaOptions as $f) {
            $sel = ($val === (string)$f['id']) ? ' selected' : '';
            $label = htmlspecialchars($f['nama_lokal']) . ' &mdash; <em>' . htmlspecialchars($f['nama_latin']) . '</em>';
            $html .= '<option value="' . (int)$f['id'] . '"' . $sel . '>' . $label . '</option>';
        }
    }
    $html .= '</select>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kustomisasi Landing Page · Alam Nusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --accent:#2f8f56; --accent-dark:#1d5124; --accent-bright:#4caf50;
            --accent-light:#e6f7eb; --lime:#8bc34a;
            --canopy-deep:#143a22; --canopy:#1d5124; --moss:#246233;
            --fern:#2f8f56; --leaf:#4caf50; --leaf-soft:#8bc34a; --lichen:#c7e6cf;
            --parchment:#e9ede4; --paper:#ffffff; --line:#e3e7df; --line-soft:#eef1ea;
            --ink:#0f172a; --ink-soft:#475569; --ink-faint:#6b7280;
            --clay:#d9663b; --amber:#e0a93c;
            --r-shell:18px; --r-card:14px; --r-pill:999px; --sidebar-width:272px;
            --shadow-shell:0 18px 48px -24px rgba(15,23,42,.5), 0 8px 24px -14px rgba(15,23,42,.18);
            --shadow-card:0 8px 24px rgba(15,23,42,.08);
        }
        *{box-sizing:border-box;}
        body{
            margin:0; min-height:100vh; font-family:'Poppins',sans-serif; color:var(--ink);
            background:linear-gradient(135deg, #72ae65 100%, #72ae65 100%);
            display:flex; align-items:center; justify-content:center; padding:26px;
            -webkit-font-smoothing:antialiased;
        }
        body::before{
            content:""; position:fixed; inset:0; z-index:0; pointer-events:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
            opacity:.05; mix-blend-mode:overlay;
        }
        .shell{
            position:relative; z-index:1; display:flex; width:min(1320px,96vw);
            height:min(884px, calc(100vh - 52px));
            background:var(--parchment); border-radius:var(--r-shell);
            box-shadow:var(--shadow-shell); overflow:hidden;
        }

        /* SIDEBAR styling now lives in the shared Admin/_sidebar.php */
        /* ===== CANVAS ===== */
        .canvas{
            flex:1; overflow-y:auto;
            padding:38px 42px 46px;
            background:
                radial-gradient(720px 380px at 100% -5%, rgba(134,193,102,.09), transparent 60%),
                var(--parchment);
        }
        .canvas::-webkit-scrollbar{ width:10px; }
        .canvas::-webkit-scrollbar-thumb{ background:#cbd2c4; border-radius:10px; border:3px solid var(--parchment); }

        .eyebrow{ font-size:.66rem; text-transform:uppercase; letter-spacing:.22em; font-weight:700; color:var(--ink-faint); }
        .page-head{ margin-bottom:28px; }
        .page-head h2{
            font-weight:500; font-size:2.1rem; line-height:1.08; margin:9px 0 6px; color:var(--ink);
        }
        .page-head h2 b{ font-style:italic; font-weight:600; color:var(--fern); }
        .page-head p{ color:var(--ink-soft); font-size:.95rem; max-width:680px; line-height:1.5; }

        /* ===== ALERTS ===== */
        .alert{
            padding:13px 18px; border-radius:12px; margin-bottom:22px;
            font-size:.92rem; font-weight:500;
            display:flex; align-items:center; gap:10px;
        }
        .alert-success{ background:#d1fae5; color:#065f46; border:1px solid #a7f3d0; }
        .alert-error  { background:#fee2e2; color:#b91c1c; border:1px solid #fecaca; }

        /* ===== PANELS ===== */
        .panel{
            background:var(--paper); border:1px solid var(--line);
            border-radius:var(--r-card); padding:22px 24px;
            box-shadow:var(--shadow-card); margin-bottom:18px;
        }
        .panel-title{
            font-size:1.06rem; font-weight:600; color:var(--ink);
            margin:0 0 4px; display:flex; align-items:center; gap:9px;
        }
        .panel-title svg{ width:18px; height:18px; color:var(--fern); }
        .panel-hint{ font-size:.82rem; color:var(--ink-faint); margin-bottom:18px; }

        .field{ margin-bottom:14px; }
        .field:last-child{ margin-bottom:0; }
        .field label{ display:block; font-size:.83rem; font-weight:600; color:var(--ink); margin-bottom:6px; }
        .field select{
            width:100%; padding:11px 38px 11px 14px;
            border:1px solid var(--line); border-radius:10px;
            font-family:inherit; font-size:.92rem; color:var(--ink);
            background:#fbfcf9 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E") no-repeat right 14px center;
            -webkit-appearance:none; -moz-appearance:none; appearance:none;
            cursor:pointer;
            transition:border-color .2s, box-shadow .2s, background-color .2s;
        }
        .field select:focus{
            outline:none; background-color:#fff;
            border-color:var(--fern);
            box-shadow:0 0 0 3px rgba(47,143,86,.15);
        }

        /* Slot groupings: Mini cards in 2-col grid, list cards in 3-col */
        .slot-grid{ display:grid; gap:12px; }
        .slot-grid.cols-2{ grid-template-columns:repeat(2,1fr); }
        .slot-grid.cols-3{ grid-template-columns:repeat(3,1fr); }
        @media (max-width:760px){ .slot-grid.cols-2, .slot-grid.cols-3{ grid-template-columns:1fr; } }

        /* ===== ACTIONS ===== */
        .actions{
            display:flex; justify-content:space-between; align-items:center;
            gap:14px; padding-top:6px; flex-wrap:wrap;
        }
        .actions .left{ display:flex; gap:10px; flex-wrap:wrap; }
        .btn{
            display:inline-flex; align-items:center; gap:8px;
            padding:11px 22px; border-radius:10px;
            font-family:inherit; font-size:.92rem; font-weight:600;
            border:1px solid transparent; cursor:pointer;
            text-decoration:none; transition:transform .15s ease, background .2s, box-shadow .2s;
        }
        .btn:active{ transform:scale(.98); }
        .btn svg{ width:16px; height:16px; }
        .btn-primary{
            background:var(--fern); color:#fff;
            box-shadow:0 6px 14px rgba(47,143,86,.28);
        }
        .btn-primary:hover{ background:var(--canopy); box-shadow:0 8px 18px rgba(47,143,86,.36); }
        .btn-ghost{
            background:transparent; color:var(--ink-soft); border-color:var(--line);
        }
        .btn-ghost:hover{ background:#f3f6ef; color:var(--ink); }
        .btn-danger{
            background:#fff; color:var(--clay); border-color:#f0d2c5;
        }
        .btn-danger:hover{ background:#fdf0e8; }

        .empty-note{
            padding:14px 16px; border-radius:10px;
            background:#fff8ec; color:#8a6d18; border:1px solid #f3e3b3;
            font-size:.88rem;
        }

        /* ===== RESPONSIVE ===== */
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
    </style>
</head>
<body>
<div class="shell">

    <!-- ============ SIDEBAR ============ -->
    <?php $activeAdmin = 'edit_landing'; require __DIR__ . '/_sidebar.php'; ?>

    <!-- ============ CANVAS ============ -->
    <main class="canvas">
        <div class="page-head">
            <span class="eyebrow">Pengaturan &middot; Konten Landing</span>
            <h2>Pilih <b>Spesies</b> yang Tampil</h2>
            <p>Pilih flora atau fauna yang akan ditampilkan di halaman beranda pengunjung. Slot yang kosong akan terisi otomatis dari spesies pertama di database.</p>
        </div>

        <?php if (!$floraOptions && !$faunaOptions): ?>
            <div class="empty-note">
                Database belum berisi data flora atau fauna. Tambahkan dulu data melalui menu <strong>Data Flora</strong> / <strong>Data Fauna</strong>.
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_landing_page.php">
            <input type="hidden" name="action" value="save">

            <!-- ===== LIST FLORA ===== -->
            <div class="panel">
                <h3 class="panel-title">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 16.5A4.5 4.5 0 1 1 7.5 12 4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 1 1 4.5 4.5 4.5 4.5 0 1 1-4.5 4.5"/></svg>
                    Daftar Flora (3 kartu)
                </h3>
                <p class="panel-hint">Ditampilkan di bagian "Daftar Flora dan Fauna" &rarr; Flora.</p>
                <div class="slot-grid cols-3">
                    <?php foreach (['list_flora_id_1','list_flora_id_2','list_flora_id_3'] as $k): ?>
                        <div class="field">
                            <label for="<?= $k ?>"><?= htmlspecialchars($slots[$k]['label']) ?></label>
                            <?= render_select($k, $slots[$k], $current, $floraOptions, $faunaOptions) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ===== LIST FAUNA ===== -->
            <div class="panel">
                <h3 class="panel-title">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg>
                    Daftar Fauna (3 kartu)
                </h3>
                <p class="panel-hint">Ditampilkan di bagian "Daftar Flora dan Fauna" &rarr; Fauna.</p>
                <div class="slot-grid cols-3">
                    <?php foreach (['list_fauna_id_1','list_fauna_id_2','list_fauna_id_3'] as $k): ?>
                        <div class="field">
                            <label for="<?= $k ?>"><?= htmlspecialchars($slots[$k]['label']) ?></label>
                            <?= render_select($k, $slots[$k], $current, $floraOptions, $faunaOptions) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="actions">
                <div class="left">
                    <button type="submit" class="btn btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Simpan Pilihan
                    </button>
                    <a href="../Landing-Page2.php" target="_blank" class="btn btn-ghost">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                        Pratinjau
                    </a>
                </div>
            </div>
        </form>

        <form method="POST" action="edit_landing_page.php" style="margin-top:16px" onsubmit="return confirm('Yakin ingin mengembalikan semua pilihan ke default?');">
            <input type="hidden" name="action" value="reset">
            <button type="submit" class="btn btn-danger">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
                Kembalikan ke Default
            </button>
        </form>
    </main>
</div>

<script>
    // Sidebar submenu toggle (parity with dashboard)
    document.querySelectorAll('.submenu-toggle').forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            const li = t.closest('.nav-item');
            li.classList.toggle('expanded');
            const sub = li.querySelector('.submenu-list');
            if (sub) sub.classList.toggle('visible');
        });
    });
</script>
</body>
</html>
