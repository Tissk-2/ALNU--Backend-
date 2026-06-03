<?php
require_once '../config.php';
require_once '../species_meta.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

/* ============================================================
   Comment moderation — lists every comment across all species
   in one place. Admin can delete any comment. Each comment is
   tagged Flora / Fauna by mapping its species_slug through
   species_meta.php. All DB access is wrapped so the page still
   renders even if the comments table has not been created yet.
   ============================================================ */

// Handle DELETE (mirrors the prepared-statement logic in comments.php).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    if ($del_id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
            $stmt->bind_param('i', $del_id);
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            // table missing or query failed — ignore, page still loads
        }
    }
    header('Location: data_komentar.php?success=deleted');
    exit();
}

// Optional type filter from the query string: 'flora', 'fauna', or '' (all).
$filter = strtolower($_GET['filter'] ?? '');
if (!in_array($filter, ['flora', 'fauna'], true)) {
    $filter = '';
}

// Fetch all comments, newest first, with the commenter's username if present.
$commentRows = [];
try {
    $sql = "SELECT c.id, c.species_slug, c.author_name, c.comment_text,
                   c.created_at, c.updated_at, u.username
              FROM comments c
         LEFT JOIN users u ON c.user_id = u.id
          ORDER BY c.created_at DESC";
    if ($res = $conn->query($sql)) {
        while ($row = $res->fetch_assoc()) {
            $meta = get_species_meta($row['species_slug']);
            $row['species_name'] = $meta['name'];
            $row['species_type'] = $meta['type']; // 'Flora' | 'Fauna' | ''
            $row['species_link'] = $meta['link'];
            $commentRows[] = $row;
        }
    }
} catch (Throwable $e) {
    $commentRows = [];
}

// Totals for the filter chips (counted before filtering).
$totalAll   = count($commentRows);
$totalFlora = 0;
$totalFauna = 0;
foreach ($commentRows as $r) {
    if ($r['species_type'] === 'Flora') { $totalFlora++; }
    elseif ($r['species_type'] === 'Fauna') { $totalFauna++; }
}

// Apply the active filter for display.
$visible = $commentRows;
if ($filter === 'flora') {
    $visible = array_values(array_filter($commentRows, fn($r) => $r['species_type'] === 'Flora'));
} elseif ($filter === 'fauna') {
    $visible = array_values(array_filter($commentRows, fn($r) => $r['species_type'] === 'Fauna'));
}

// Map a Flora/Fauna type to a badge colour.
function type_color($type) {
    if ($type === 'Flora') return ['bg' => '#e4efd9', 'fg' => '#3f6b2f'];
    if ($type === 'Fauna') return ['bg' => '#f6e2cf', 'fg' => '#9a4f1c'];
    return ['bg' => '#ece7da', 'fg' => '#6a6256'];
}

// Trim a long comment for the table preview.
function preview($text, $len = 140) {
    $text = trim((string)$text);
    if (function_exists('mb_strlen')) {
        if (mb_strlen($text) <= $len) return $text;
        return rtrim(mb_substr($text, 0, $len)) . '…';
    }
    if (strlen($text) <= $len) return $text;
    return rtrim(substr($text, 0, $len)) . '…';
}

// Admin identity for the sidebar chip.
$__an = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
$__ai = strtoupper(function_exists('mb_substr') ? mb_substr(trim($__an), 0, 1) : substr(trim($__an), 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Komentar - ALNU</title>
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
                radial-gradient(720px 380px at 100% -5%, rgba(134,193,102,.09), transparent 60%),
                var(--parchment);
        }
        .main-content-area::-webkit-scrollbar{ width:10px; }
        .main-content-area::-webkit-scrollbar-thumb{ background:#d9d1bd; border-radius:10px; border:3px solid var(--parchment); }
        .main-content-area::-webkit-scrollbar-thumb:hover{ background:#c9c0a8; }

        .header-content{ margin-bottom:24px; opacity:0; animation:riseIn .55s cubic-bezier(.22,.7,.3,1) forwards .04s; }
        .header-content h1{ font-family:'Poppins',sans-serif; font-size:2.05rem; font-weight:600; color:var(--ink); margin:0 0 6px; line-height:1.1; }
        .header-content p{ font-size:1rem; color:var(--ink-soft); font-weight:500; margin:0; }

        /* ===== FILTER CHIPS ===== */
        .filter-bar{ display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;
            opacity:0; animation:riseIn .55s cubic-bezier(.22,.7,.3,1) forwards .1s; }
        .filter-chip{
            display:inline-flex; align-items:center; gap:8px;
            padding:9px 17px; border-radius:var(--r-pill); text-decoration:none;
            font-size:.86rem; font-weight:600; cursor:pointer;
            background:var(--paper); color:var(--ink-soft); border:1px solid var(--line);
            transition:transform .18s ease, box-shadow .18s ease, background .18s ease, color .18s ease;
        }
        .filter-chip:hover{ transform:translateY(-2px); box-shadow:0 10px 20px -14px rgba(31,42,32,.5); }
        .filter-chip .count{
            font-size:.74rem; font-weight:700; padding:1px 9px; border-radius:var(--r-pill);
            background:var(--line-soft); color:var(--ink-soft);
        }
        .filter-chip.active{ background:linear-gradient(135deg,var(--fern),#4f8159); color:#fff; border-color:transparent; box-shadow:0 10px 22px -12px rgba(63,107,73,.8); }
        .filter-chip.active .count{ background:rgba(255,255,255,.25); color:#fff; }

        /* ===== DATA CARD + TABLE ===== */
        .data-card{
            background:var(--paper); border:1px solid var(--line); border-radius:var(--r-card);
            box-shadow:var(--shadow-card); padding:24px;
            opacity:0; animation:riseIn .6s cubic-bezier(.22,.7,.3,1) forwards .16s;
        }
        .data-table-container{ overflow-x:auto; }
        .data-table{ width:100%; border-collapse:separate; border-spacing:0; }
        .data-table thead{ background:var(--canopy); color:#eef3e9; }
        .data-table thead th{ padding:13px 18px; text-align:left; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.1em; }
        .data-table thead th:first-child{ border-top-left-radius:12px; border-bottom-left-radius:12px; }
        .data-table thead th:last-child{ border-top-right-radius:12px; border-bottom-right-radius:12px; }
        .data-table tbody td{ padding:14px 18px; text-align:left; border-bottom:1px solid var(--line-soft); color:var(--ink); font-size:.9rem; vertical-align:top; }
        .data-table tbody tr:last-child td{ border-bottom:none; }
        .data-table tbody tr{ transition:background .15s ease; }
        .data-table tbody tr:nth-child(even){ background:#faf7ef; }
        .data-table tbody tr:hover{ background:rgba(134,193,102,.12); }

        .author{ font-weight:600; color:var(--ink); }
        .author .uname{ display:block; font-size:.74rem; color:var(--ink-faint); font-weight:500; }
        .ctext{ color:var(--ink-soft); line-height:1.5; max-width:420px; }
        .species-cell a{ color:var(--fern); font-weight:600; text-decoration:none; }
        .species-cell a:hover{ text-decoration:underline; }
        .when{ color:var(--ink-faint); font-size:.8rem; white-space:nowrap; }

        .type-badge{
            display:inline-flex; align-items:center; gap:6px;
            padding:4px 12px; border-radius:var(--r-pill);
            font-size:.74rem; font-weight:700; letter-spacing:.01em;
        }
        .type-badge .dot{ width:6px; height:6px; border-radius:50%; background:currentColor; opacity:.8; }

        .action-buttons{ display:flex; gap:6px; justify-content:center; }
        .action-buttons button{
            background:none; border:none; cursor:pointer; padding:7px; border-radius:9px;
            display:inline-flex; align-items:center; justify-content:center; color:var(--clay);
            transition:background .18s ease, transform .18s ease;
        }
        .action-buttons button:hover{ background:rgba(192,112,60,.16); transform:translateY(-1px); }

        .empty{ text-align:center; color:var(--ink-faint); font-size:.92rem; padding:50px 20px; line-height:1.7; }
        .empty svg{ width:40px; height:40px; stroke:var(--ink-faint); opacity:.5; margin-bottom:12px; }

        /* ===== MODAL ===== */
        .modal{ position:fixed; inset:0; background:rgba(19,33,26,.55); backdrop-filter:blur(3px); display:none; justify-content:center; align-items:center; z-index:1000; }
        .modal-content{ background:var(--paper); padding:30px; border-radius:var(--r-card); width:90%; max-width:400px; text-align:center; border:1px solid var(--line); box-shadow:0 30px 70px -28px rgba(0,0,0,.6); animation:riseIn .3s cubic-bezier(.22,.7,.3,1); }
        .modal-content h3{ font-family:'Poppins',sans-serif; font-weight:600; font-size:1.3rem; color:#9e2b22; margin:0 0 14px; }
        .modal-content p{ color:var(--ink-soft); font-size:.92rem; line-height:1.55; margin:0; }
        .modal-footer{ display:flex; justify-content:center; gap:10px; margin-top:24px; }
        .btn-cancel{ background:#e9e3d5; color:var(--ink); padding:10px 20px; border:none; border-radius:var(--r-pill); font-weight:600; cursor:pointer; }
        .btn-cancel:hover{ background:#ded7c6; }
        .btn-submit{ background:linear-gradient(135deg,#c0392b,#a93226); color:#fff; padding:10px 22px; border:none; border-radius:var(--r-pill); font-weight:600; cursor:pointer; box-shadow:0 10px 22px -12px rgba(192,57,43,.8); }
        .btn-submit:hover{ transform:translateY(-1px); }

        @keyframes riseIn{ from{ opacity:0; transform:translateY(14px); } to{ opacity:1; transform:translateY(0); } }

        @media (max-width:768px){
            body{ padding:0; }
            .main-wrapper{ flex-direction:column; width:100vw; height:auto; min-height:100vh; border-radius:0; }
            .sidebar{ width:100%; flex-direction:row; align-items:center; justify-content:space-between; padding:12px 18px; }
            .sidebar::after{ display:none; }
            .logo-section{ padding:0; margin:0; border:none; }
            .logo-text p{ display:none; }
            .nav-menu, .admin-chip{ display:none; }
            .btn-logout-section{ margin:0; padding:0; border:none; }
            .main-content-area{ padding:26px 20px 34px; }
            .header-content h1{ font-size:1.6rem; }
            .data-card{ padding:16px; }
            .ctext{ max-width:none; }
        }
    
/* ===== AdminTable: toolbar, sorting, pagination (field-journal theme) ===== */
.at-toolbar{ display:flex; align-items:center; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
.at-search{
    position:relative; display:flex; align-items:center; flex:1 1 240px; min-width:200px; max-width:360px;
}
.at-search svg{ position:absolute; left:14px; width:17px; height:17px; stroke:var(--ink-faint); pointer-events:none; }
.at-search input{
    width:100%; padding:10px 14px 10px 40px;
    border:1px solid var(--line); border-radius:var(--r-pill);
    background:var(--paper); font-family:inherit; font-size:.9rem; color:var(--ink);
    transition:border-color .18s ease, box-shadow .18s ease;
}
.at-search input:focus{ outline:none; border-color:var(--fern); box-shadow:0 0 0 3px rgba(63,107,73,.14); }
.at-search input::placeholder{ color:var(--ink-faint); }

.at-filter select{
    appearance:none; -webkit-appearance:none;
    padding:10px 36px 10px 15px; border:1px solid var(--line); border-radius:var(--r-pill);
    background:var(--paper) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%238f9784' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 14px center;
    font-family:inherit; font-size:.88rem; font-weight:600; color:var(--ink-soft); cursor:pointer;
    transition:border-color .18s ease, box-shadow .18s ease;
}
.at-filter select:focus{ outline:none; border-color:var(--fern); box-shadow:0 0 0 3px rgba(63,107,73,.14); }
.at-extra{ margin-left:auto; }

.at-table th.at-sortable{ cursor:pointer; user-select:none; white-space:nowrap; }
.at-table th.at-sortable:hover{ color:#fff; background:rgba(255,255,255,.06); }
.at-sort-ind{ display:inline-block; width:1em; margin-left:4px; font-size:.85em; opacity:.9; }
.at-table th.at-sorted{ color:#fff; }

.at-foot{ display:flex; align-items:center; justify-content:space-between; gap:14px; margin-top:18px; flex-wrap:wrap; }
.at-summary{ font-size:.82rem; color:var(--ink-faint); font-weight:500; }
.at-pagination{ display:flex; align-items:center; gap:5px; margin-left:auto; }
.at-page{
    min-width:34px; height:34px; padding:0 9px; border-radius:10px;
    border:1px solid var(--line); background:var(--paper);
    font-family:inherit; font-size:.86rem; font-weight:600; color:var(--ink-soft);
    cursor:pointer; transition:background .16s ease, color .16s ease, border-color .16s ease, transform .16s ease;
}
.at-page:hover:not(:disabled):not(.active){ border-color:var(--fern); color:var(--fern); transform:translateY(-1px); }
.at-page.active{ background:linear-gradient(135deg,var(--fern),#4f8159); color:#fff; border-color:transparent; box-shadow:0 8px 18px -10px rgba(63,107,73,.8); }
.at-page:disabled{ opacity:.4; cursor:default; }
.at-page.gap{ border:none; background:transparent; cursor:default; min-width:20px; padding:0; }
.at-empty{ text-align:center; color:var(--ink-faint); font-size:.9rem; padding:38px 16px !important; }

@media (max-width:768px){
    .at-toolbar{ gap:8px; }
    .at-search{ flex-basis:100%; max-width:none; }
    .at-extra{ margin-left:0; }
    .at-foot{ justify-content:center; }
    .at-pagination{ margin-left:0; }
}

    </style>
</head>
<body>
    <div class="main-wrapper">
        <?php $activeAdmin = 'data_komentar'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="main-content-area">
            <div class="header-content">
                <h1>Moderasi Komentar</h1>
                <p>Kelola seluruh komentar pengunjung pada halaman flora &amp; fauna.</p>
            </div>

            <div id="komentarTableMount"></div>
        </div>
    </div>

    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Konfirmasi Hapus</h3>
            <p>Anda yakin ingin menghapus komentar ini? Aksi ini tidak dapat dibatalkan.</p>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                <button type="button" id="confirmDeleteButton" class="btn-submit">Hapus</button>
            </div>
        </div>
    </div>

    <script>
        <?php
        // Emit comment rows for the client-side table (search/filter/sort/paginate).
        $jsRows = [];
        foreach ($commentRows as $c) {
            $jsRows[] = [
                'id'         => (int)$c['id'],
                'author'     => $c['author_name'] ?: ($c['username'] ?: 'Anon'),
                'username'   => $c['username'] ?? '',
                'species'    => $c['species_name'],
                'link'       => $c['species_link'],
                'type'       => $c['species_type'],          // 'Flora' | 'Fauna' | ''
                'text'       => (string)$c['comment_text'],
                'preview'    => preview($c['comment_text']),
                'created_at' => (string)$c['created_at'],
            ];
        }
        ?>
        const komentarData = <?= json_encode($jsRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        /* ============================================================================
   AdminTable — a small, dependency-free table controller used by every admin
   table page. Provides: search, structured filters, column sorting, pagination
   and continuous row numbering. The same code is inlined into each page; only
   the config object differs.

   config = {
     mount:       container element that holds toolbar + table + pagination,
     data:        array of row objects,
     pageSize:    rows per page (default 10),
     searchKeys:  [keys] to match the search box against,
     searchPlaceholder: string,
     filters:     [{ id, label, options:[{value,label}], key?|match? }],
     columns:     [{ label, sortKey?|sortValue?, align?, cell:(row)=>node|string }],
     numbering:   true to prepend an auto "No." column,
     actions:     (row) => node|string  (optional trailing actions cell),
     emptyText:   message when no rows match,
   }
   The data logic (processRows/paginate/pageList) is identical to the
   node-tested table_core_test.js.
   ============================================================================ */
class AdminTable {
  constructor(cfg) {
    this.cfg = cfg;
    this.data = cfg.data || [];
    this.pageSize = cfg.pageSize || 10;
    this.state = { search: '', sort: { sid: null, key: null, value: null, dir: 1 }, page: 1, filters: {} };
    this._build();
    this.render();
  }

  // ---- tested core ----
  _process() {
    const { search, sort, filters } = this.state;
    let rows = this.data.slice();
    const q = String(search).trim().toLowerCase();
    if (q) {
      const keys = this.cfg.searchKeys || [];
      rows = rows.filter(r => keys.some(k => String(r[k] ?? '').toLowerCase().includes(q)));
    }
    (this.cfg.filters || []).forEach(f => {
      const val = filters[f.id];
      if (val !== undefined && val !== '' && val !== null) {
        rows = rows.filter(r => f.match ? f.match(r, val) : String(r[f.key] ?? '') === String(val));
      }
    });
    if (sort.sid) {
      const getv = sort.value || (r => r[sort.key]);
      rows.sort((a, b) => {
        let av = getv(a), bv = getv(b);
        const sAv = String(av ?? '').trim(), sBv = String(bv ?? '').trim();
        const an = Number(sAv), bn = Number(sBv);
        const bothNum = sAv !== '' && sBv !== '' && !isNaN(an) && !isNaN(bn);
        if (bothNum) return (an - bn) * sort.dir;
        av = sAv.toLowerCase(); bv = sBv.toLowerCase();
        if (av < bv) return -1 * sort.dir;
        if (av > bv) return 1 * sort.dir;
        return 0;
      });
    }
    return rows;
  }
  _paginate(rows) {
    const total = rows.length;
    const pages = Math.max(1, Math.ceil(total / this.pageSize));
    const page = Math.min(Math.max(1, this.state.page), pages);
    const start = (page - 1) * this.pageSize;
    return { slice: rows.slice(start, start + this.pageSize), page, pages, total, start };
  }
  _pageList(current, pages) {
    if (pages <= 7) return Array.from({ length: pages }, (_, i) => i + 1);
    const out = [1];
    const lo = Math.max(2, current - 1), hi = Math.min(pages - 1, current + 1);
    if (lo > 2) out.push('…');
    for (let i = lo; i <= hi; i++) out.push(i);
    if (hi < pages - 1) out.push('…');
    out.push(pages);
    return out;
  }

  // ---- DOM scaffolding ----
  _build() {
    const c = this.cfg, m = c.mount;
    m.innerHTML = '';

    // toolbar
    const bar = document.createElement('div');
    bar.className = 'at-toolbar';

    const search = document.createElement('div');
    search.className = 'at-search';
    search.innerHTML =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
    const input = document.createElement('input');
    input.type = 'text';
    input.placeholder = c.searchPlaceholder || 'Cari...';
    input.addEventListener('input', () => { this.state.search = input.value; this.state.page = 1; this.render(); });
    search.appendChild(input);
    bar.appendChild(search);

    // filter selects
    (c.filters || []).forEach(f => {
      const wrap = document.createElement('div');
      wrap.className = 'at-filter';
      const sel = document.createElement('select');
      const opt0 = document.createElement('option');
      opt0.value = ''; opt0.textContent = f.label;
      sel.appendChild(opt0);
      f.options.forEach(o => {
        const op = document.createElement('option');
        op.value = o.value; op.textContent = o.label;
        sel.appendChild(op);
      });
      sel.addEventListener('change', () => { this.state.filters[f.id] = sel.value; this.state.page = 1; this.render(); });
      wrap.appendChild(sel);
      bar.appendChild(wrap);
    });

    // optional extra controls (e.g. an "Add" button) passed in by the page
    if (c.extra) { c.extra.classList.add('at-extra'); bar.appendChild(c.extra); }

    m.appendChild(bar);

    // table
    const tcont = document.createElement('div');
    tcont.className = 'at-table-container';
    const table = document.createElement('table');
    table.className = 'data-table at-table';
    const thead = document.createElement('thead');
    const htr = document.createElement('tr');

    this._headerCells = [];
    const cols = [];
    if (c.numbering) cols.push({ label: 'No.', _num: true });
    c.columns.forEach(col => cols.push(col));
    if (c.actions) cols.push({ label: 'Aksi', _act: true, align: 'center' });

    cols.forEach((col, ci) => {
      const th = document.createElement('th');
      th.textContent = col.label;
      if (col.align === 'center') th.style.textAlign = 'center';
      const sortable = col.sortKey || col.sortValue;
      if (sortable) {
        col._sid = col.sortKey || ('col' + ci);   // stable per-column sort id
        th.classList.add('at-sortable');
        const ind = document.createElement('span');
        ind.className = 'at-sort-ind';
        th.appendChild(ind);
        th.addEventListener('click', () => this._toggleSort(col));
        this._headerCells.push({ col, th, ind });
      }
      htr.appendChild(th);
    });
    thead.appendChild(htr);
    table.appendChild(thead);

    this._tbody = document.createElement('tbody');
    table.appendChild(this._tbody);
    tcont.appendChild(table);
    m.appendChild(tcont);

    this._cols = cols;

    // footer: summary + pagination
    const foot = document.createElement('div');
    foot.className = 'at-foot';
    this._summary = document.createElement('div');
    this._summary.className = 'at-summary';
    this._pager = document.createElement('div');
    this._pager.className = 'at-pagination';
    foot.appendChild(this._summary);
    foot.appendChild(this._pager);
    m.appendChild(foot);
  }

  _toggleSort(col) {
    const s = this.state.sort;
    if (s.sid === col._sid) { s.dir = -s.dir; }
    else { s.sid = col._sid; s.dir = 1; }
    s.key = col.sortKey || null;
    s.value = col.sortValue || null;
    this.render();
  }

  render() {
    const rows = this._process();
    const pg = this._paginate(rows);
    this.state.page = pg.page;

    // body
    this._tbody.innerHTML = '';
    if (pg.slice.length === 0) {
      const tr = document.createElement('tr');
      const td = document.createElement('td');
      td.colSpan = this._cols.length;
      td.className = 'at-empty';
      td.textContent = this.cfg.emptyText || 'Tidak ada data yang cocok.';
      tr.appendChild(td);
      this._tbody.appendChild(tr);
    } else {
      pg.slice.forEach((row, i) => {
        const tr = document.createElement('tr');
        this._cols.forEach(col => {
          const td = document.createElement('td');
          if (col.align === 'center') td.style.textAlign = 'center';
          if (col._num) {
            td.textContent = pg.start + i + 1;            // continuous numbering
          } else if (col._act) {
            const out = this.cfg.actions(row);
            if (out instanceof Node) td.appendChild(out); else td.innerHTML = out;
          } else {
            const out = col.cell(row);
            if (out instanceof Node) td.appendChild(out); else td.innerHTML = out;
          }
          tr.appendChild(td);
        });
        this._tbody.appendChild(tr);
      });
    }

    // sort indicators
    (this._headerCells || []).forEach(({ col, th, ind }) => {
      const active = this.state.sort.sid === col._sid;
      th.classList.toggle('at-sorted', active);
      ind.textContent = active ? (this.state.sort.dir === 1 ? '↑' : '↓') : '';
    });

    // summary: the per-page row-count line is hidden per request.
    this._summary.textContent = pg.total === 0 ? 'Tidak ada data' : '';

    // pagination
    this._pager.innerHTML = '';
    if (pg.pages > 1) {
      const mk = (label, page, opts = {}) => {
        const b = document.createElement('button');
        b.className = 'at-page' + (opts.active ? ' active' : '') + (opts.gap ? ' gap' : '');
        b.innerHTML = label;
        if (opts.disabled || opts.gap) b.disabled = true;
        else b.addEventListener('click', () => { this.state.page = page; this.render(); });
        return b;
      };
      this._pager.appendChild(mk('‹', pg.page - 1, { disabled: pg.page === 1 }));
      this._pageList(pg.page, pg.pages).forEach(n => {
        if (n === '…') this._pager.appendChild(mk('…', 0, { gap: true }));
        else this._pager.appendChild(mk(String(n), n, { active: n === pg.page }));
      });
      this._pager.appendChild(mk('›', pg.page + 1, { disabled: pg.page === pg.pages }));
    }

    // Re-render Lucide icons for the freshly-built rows (action buttons),
    // else their <svg data-lucide> placeholders stay blank after paging,
    // sorting, or searching.
    if (typeof lucide !== 'undefined' && lucide.createIcons) lucide.createIcons();
  }

  // let a page replace the dataset (e.g. after an edit) and re-render
  setData(data) { this.data = data || []; this.render(); }
}


        function typeBadge(type) {
            const map = { 'Flora': ['#e4efd9', '#3f6b2f'], 'Fauna': ['#f6e2cf', '#9a4f1c'] };
            const c = map[type] || ['#ece7da', '#6a6256'];
            const span = document.createElement('span');
            span.className = 'type-badge';
            span.style.background = c[0]; span.style.color = c[1];
            const dot = document.createElement('span'); dot.className = 'dot';
            span.appendChild(dot);
            span.appendChild(document.createTextNode(type !== '' ? type : '—'));
            return span;
        }

        function renderTable() {
            const mount = document.getElementById('komentarTableMount');
            if (!mount) return;
            if (!window.__komentarTable) {
                window.__komentarTable = new AdminTable({
                    mount: mount,
                    data: komentarData,
                    pageSize: 6,
                    searchKeys: ['author', 'username', 'species', 'text'],
                    searchPlaceholder: 'Cari komentar / pengguna / spesies...',
                    numbering: true,
                    filters: [
                        { id: 'type', label: 'Semua Tipe', key: 'type',
                          options: [{ value: 'Flora', label: 'Flora' }, { value: 'Fauna', label: 'Fauna' }] }
                    ],
                    columns: [
                        { label: 'Pengguna', sortKey: 'author', cell: r => {
                            const w = document.createElement('div'); w.className = 'author';
                            w.appendChild(document.createTextNode(r.author));
                            if (r.username) { const u = document.createElement('span'); u.className = 'uname'; u.textContent = '@' + r.username; w.appendChild(u); }
                            return w; } },
                        { label: 'Spesies', sortKey: 'species', cell: r => {
                            const w = document.createElement('div'); w.className = 'species-cell';
                            const a = document.createElement('a'); a.href = '../' + r.link; a.target = '_blank'; a.rel = 'noopener';
                            a.textContent = r.species; w.appendChild(a); return w; } },
                        { label: 'Tipe', sortKey: 'type', cell: r => typeBadge(r.type) },
                        { label: 'Komentar', cell: r => { const d = document.createElement('div'); d.className = 'ctext'; d.textContent = r.preview; return d; } },
                        { label: 'Waktu', sortKey: 'created_at', cell: r => { const s = document.createElement('span'); s.className = 'when'; s.textContent = r.created_at; return s; } },
                    ],
                    actions: r => {
                        const wrap = document.createElement('div'); wrap.className = 'action-buttons';
                        const del = document.createElement('button'); del.type = 'button'; del.title = 'Hapus komentar';
                        del.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>';
                        del.onclick = () => confirmDelete(r.id);
                        wrap.appendChild(del); return wrap;
                    },
                    emptyText: <?= $totalAll === 0 ? "'Belum ada komentar yang masuk.'" : "'Tidak ada komentar yang cocok.'" ?>,
                });
            } else {
                window.__komentarTable.setData(komentarData);
            }
        }

        let currentDeleteId = null;

        function confirmDelete(id) {
            currentDeleteId = id;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
            currentDeleteId = null;
        }
        document.getElementById('confirmDeleteButton').addEventListener('click', function () {
            if (!currentDeleteId) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'delete_id'; inp.value = currentDeleteId;
            form.appendChild(inp);
            document.body.appendChild(form);
            form.submit();
        });

        // Sidebar submenu toggle (matches the other admin pages)
        const submenuToggle = document.querySelector('.submenu-toggle');
        if (submenuToggle) {
            submenuToggle.addEventListener('click', function (e) {
                e.preventDefault();
                const li = e.currentTarget.closest('.nav-item');
                li.classList.toggle('expanded');
                li.querySelector('.submenu-list').classList.toggle('visible');
            });
        }

        document.addEventListener('DOMContentLoaded', renderTable);
    </script>

</body>
</html>