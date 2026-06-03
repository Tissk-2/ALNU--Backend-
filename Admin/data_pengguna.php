<?php
require_once '../config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle AJAX update_user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_user') {
    header('Content-Type: application/json');
    $user_id    = (int)($_POST['user_id'] ?? 0);
    $nama       = $conn->real_escape_string(trim($_POST['nama']   ?? ''));
    $role       = $conn->real_escape_string(trim($_POST['role']   ?? 'user'));
    $status     = $conn->real_escape_string(trim($_POST['status'] ?? 'aktif'));
    $role_db    = strtolower($role)   === 'admin' ? 'admin' : 'user';
    $status_db  = strtolower($status) === 'aktif' ? 'aktif' : 'nonaktif';
    if ($user_id > 0 && $nama) {
        $sql = "UPDATE users SET nama_lengkap='$nama', role='$role_db', status='$status_db' WHERE id=$user_id";
        if ($conn->query($sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid data']);
    }
    exit();
}

// Handle DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    if ($del_id > 0) {
        $conn->query("DELETE FROM users WHERE id = $del_id");
    }
    header('Location: data_pengguna.php?success=deleted');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna - ALNU</title>
    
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

        /* ===== SHELL ===== */
        .main-wrapper{
            position:relative; z-index:1; display:flex;
            width:min(1320px,96vw); height:min(884px, calc(100vh - 52px));
            background:var(--parchment); border-radius:var(--r-shell);
            box-shadow:var(--shadow-shell); overflow:hidden;
        }

        /* SIDEBAR styling now lives in the shared Admin/_sidebar.php */
        /* ===== CANVAS ===== */
        .main-content-area{
            flex-grow:1; overflow-y:auto; margin-left:0;
            padding:38px 42px 46px; border-radius:0; box-shadow:none;
            background:
                radial-gradient(720px 380px at 100% -5%, rgba(134,193,102,.09), transparent 60%),
                var(--parchment);
        }
        .main-content-area::-webkit-scrollbar{ width:10px; }
        .main-content-area::-webkit-scrollbar-thumb{ background:#d9d1bd; border-radius:10px; border:3px solid var(--parchment); }
        .main-content-area::-webkit-scrollbar-thumb:hover{ background:#c9c0a8; }

        .header-content{ margin-bottom:26px; opacity:0; animation:riseIn .55s cubic-bezier(.22,.7,.3,1) forwards .04s; }
        .header-content h1{ font-family:'Poppins',sans-serif; font-size:2.05rem; font-weight:600; color:var(--ink); margin:0 0 6px; line-height:1.1; }
        .header-content p{ font-size:1rem; color:var(--ink-soft); font-weight:500; margin:0; }

        /* ===== DATA CARD + TABLE ===== */
        .data-card{
            background:var(--paper); border:1px solid var(--line); border-radius:var(--r-card);
            box-shadow:var(--shadow-card); padding:24px;
            opacity:0; animation:riseIn .6s cubic-bezier(.22,.7,.3,1) forwards .12s;
        }
        .table-controls{ display:flex; justify-content:flex-end; margin-bottom:20px; }
        .btn-add{
            display:inline-flex; align-items:center; gap:8px;
            background:linear-gradient(135deg,var(--fern),#4f8159); color:#fff;
            padding:11px 20px; border:none; border-radius:var(--r-pill);
            font-weight:600; font-size:.9rem; cursor:pointer; text-decoration:none;
            box-shadow:0 10px 22px -12px rgba(63,107,73,.8); transition:transform .2s ease, box-shadow .2s ease;
        }
        .btn-add:hover{ transform:translateY(-2px); box-shadow:0 14px 26px -12px rgba(63,107,73,.9); }
        .btn-add svg{ width:18px; height:18px; stroke-width:2.4; }

        .data-table-container{ overflow-x:auto; }
        .data-table{ width:100%; border-collapse:separate; border-spacing:0; }
        .data-table thead{ background:var(--canopy); color:#eef3e9; }
        .data-table thead th{
            padding:13px 18px; text-align:left; font-size:.72rem; font-weight:700;
            text-transform:uppercase; letter-spacing:.1em;
        }
        .data-table thead th:first-child{ border-top-left-radius:12px; border-bottom-left-radius:12px; }
        .data-table thead th:last-child{ border-top-right-radius:12px; border-bottom-right-radius:12px; }
        .data-table tbody td{ padding:14px 18px; text-align:left; border-bottom:1px solid var(--line-soft); color:var(--ink); font-size:.9rem; }
        .data-table tbody tr:last-child td{ border-bottom:none; }
        .data-table tbody tr{ transition:background .15s ease; }
        .data-table tbody tr:nth-child(even){ background:#faf7ef; }
        .data-table tbody tr:hover{ background:rgba(134,193,102,.12); }

        .action-buttons{ display:flex; gap:6px; justify-content:center; }
        .action-buttons a, .action-buttons button{
            background:none; border:none; cursor:pointer; padding:7px; border-radius:9px;
            display:inline-flex; align-items:center; justify-content:center; text-decoration:none;
            transition:background .18s ease, transform .18s ease;
        }
        .action-buttons a:hover, .action-buttons button:hover{ transform:translateY(-1px); }
        .action-buttons .btn-edit{ color:var(--fern); }
        .action-buttons .btn-edit:hover{ background:rgba(63,107,73,.14); }
        .action-buttons .btn-delete{ color:var(--clay); }
        .action-buttons .btn-delete:hover{ background:rgba(192,112,60,.16); }

        /* ===== BADGES ===== */
        .status-badge, .role-badge{
            display:inline-flex; align-items:center; gap:6px;
            padding:4px 12px; border-radius:var(--r-pill);
            font-size:.74rem; font-weight:700; text-transform:capitalize; letter-spacing:.01em;
        }
        .status-aman      { background:#e4efd9; color:#3f6b2f; }
        .status-rentan    { background:#f7eccf; color:#8a6516; }
        .status-terancam  { background:#f6e2cf; color:#9a4f1c; }
        .status-kritis    { background:#f3d6d2; color:#9e2b22; }
        .role-admin       { background:#e0e9df; color:#2f5236; }
        .role-viewer      { background:#ece7da; color:#6a6256; }
        .status-aktif     { background:#e4efd9; color:#3f6b2f; }
        .status-nonaktif  { background:#efe3d6; color:#9a5b3c; }

        /* ===== MODAL ===== */
        .modal{
            position:fixed; inset:0; width:100%; height:100%;
            background:rgba(19,33,26,.55); backdrop-filter:blur(3px);
            display:none; justify-content:center; align-items:center; z-index:1000;
        }
        .modal-content{
            background:var(--paper); padding:30px; border-radius:var(--r-card);
            width:90%; max-width:520px; position:relative;
            border:1px solid var(--line); box-shadow:0 30px 70px -28px rgba(0,0,0,.6);
            animation:riseIn .3s cubic-bezier(.22,.7,.3,1);
        }
        .modal-content h3{ font-family:'Poppins',sans-serif; font-weight:600; font-size:1.5rem; color:var(--ink); margin:0 0 18px; }
        .modal-content p{ color:var(--ink-soft); font-size:.92rem; line-height:1.55; }
        .modal-content label{ display:block; font-size:.72rem; text-transform:uppercase; letter-spacing:.12em; font-weight:700; color:var(--ink-faint); margin:16px 0 7px; }
        .modal-content input, .modal-content select, .modal-content textarea{
            width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:11px;
            background:#fffefb; font-family:inherit; font-size:.92rem; color:var(--ink);
            transition:border-color .18s ease, box-shadow .18s ease;
        }
        .modal-content input:focus, .modal-content select:focus, .modal-content textarea:focus{
            outline:none; border-color:var(--fern); box-shadow:0 0 0 3px rgba(63,107,73,.14);
        }
        .modal-content input[readonly], .modal-content select[readonly]{ background:#f4f1e8; color:var(--ink-soft); cursor:not-allowed; }

        .password-control{ display:flex; align-items:center; gap:14px; background:#f6f2e8; border:1px solid var(--line); border-radius:12px; padding:13px 15px; }
        .password-control p{ margin:0; font-size:.8rem; color:var(--ink-soft); line-height:1.5; }
        .btn-reset-password{
            flex-shrink:0; width:auto; padding:9px 15px; border-radius:var(--r-pill);
            border:1px solid var(--clay); background:transparent; color:var(--clay);
            font-weight:700; font-size:.8rem; cursor:pointer; transition:background .18s ease, color .18s ease;
        }
        .btn-reset-password:hover{ background:var(--clay); color:#fff; }

        .modal-footer{ display:flex; justify-content:flex-end; gap:10px; margin-top:24px; }
        .btn-cancel{ background:#e9e3d5; color:var(--ink); padding:10px 20px; border:none; border-radius:var(--r-pill); font-weight:600; cursor:pointer; }
        .btn-cancel:hover{ background:#ded7c6; }
        .btn-submit{ background:linear-gradient(135deg,var(--fern),#4f8159); color:#fff; padding:10px 22px; border:none; border-radius:var(--r-pill); font-weight:600; cursor:pointer; box-shadow:0 10px 22px -12px rgba(63,107,73,.8); }
        .btn-submit:hover{ transform:translateY(-1px); }
        #deleteModal .modal-content h3{ color:#9e2b22; }
        #confirmDeleteButton{ background:linear-gradient(135deg,#c0392b,#a93226); box-shadow:0 10px 22px -12px rgba(192,57,43,.8); }

        @keyframes riseIn{ from{ opacity:0; transform:translateY(14px); } to{ opacity:1; transform:translateY(0); } }

        /* ===== RESPONSIVE ===== */
        @media (max-width:768px){
            body{ padding:0; }
            .main-wrapper{ flex-direction:column; width:100vw; height:auto; min-height:100vh; border-radius:0; }
            .sidebar{ width:100%; flex-direction:row; align-items:center; justify-content:space-between; padding:12px 18px; }
            .sidebar::after{ display:none; }
            .logo-section{ padding:0; margin:0; border:none; }
            .logo-text p{ display:none; }
            .nav-menu{ display:none; }
            .btn-logout-section{ margin:0; padding:0; border:none; }
            .admin-chip{ display:none; }
            .main-content-area{ margin-left:0; padding:26px 20px 34px; border-radius:0; }
            .header-content h1{ font-size:1.6rem; }
            .data-card{ padding:16px; }
            .data-table thead th, .data-table tbody td{ padding:11px 12px; }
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
    <script>
        // ===============================================
        // Data dari database (via PHP)
        <?php
        $userRows = [];
        $res = $conn->query("SELECT id, nama_lengkap, username, email, role, status, last_login, created_at FROM users ORDER BY id ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $userRows[] = [
                    'id'        => (int)$row['id'],
                    'nama'      => $row['nama_lengkap'],
                    'username'  => $row['username'],
                    'email'     => $row['email'],
                    'role'      => ucfirst($row['role']),
                    'status'    => ucfirst($row['status']),
                    'createdAt' => $row['created_at'],
                    'lastLogin' => $row['last_login'] ?? '-',
                ];
            }
        }
        ?>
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


        let userData = <?= json_encode($userRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        let currentEditingId = null;

        function initializeLucideIcons() {
            if (typeof lucide !== 'undefined' && lucide.createIcons) {
                lucide.createIcons();
            }
        }

        // FUNGSI RENDER TABEL UNTUK PENGGUNA
        function renderTable() {
            const mount = document.getElementById('userTableMount');
            if (!mount) return;
            if (!window.__userTable) {
                window.__userTable = new AdminTable({
                    mount: mount,
                    data: userData,
                    pageSize: 6,
                    searchKeys: ['nama', 'username', 'email'],
                    searchPlaceholder: 'Cari nama / username / email...',
                    numbering: true,
                    filters: [
                        { id: 'role', label: 'Semua Role', key: 'role',
                          options: [{value:'Admin',label:'Admin'},{value:'User',label:'User'}] },
                        { id: 'status', label: 'Semua Status', key: 'status',
                          options: [{value:'Aktif',label:'Aktif'},{value:'Nonaktif',label:'Nonaktif'}] },
                    ],
                    columns: [
                        { label: 'Nama Lengkap', sortKey: 'nama', cell: r => { const d=document.createElement('div'); d.textContent=r.nama; return d; } },
                        { label: 'Username/Email', sortKey: 'username', cell: r => {
                            const d=document.createElement('div'); d.textContent=r.username;
                            const e=document.createElement('div'); e.textContent=r.email;
                            e.style.cssText='font-size:.76rem;color:var(--ink-faint);';
                            const w=document.createElement('div'); w.appendChild(d); w.appendChild(e); return w; } },
                        { label: 'Role Akses', sortKey: 'role', cell: r => {
                            const b=document.createElement('span'); b.textContent=r.role;
                            b.className='role-badge '+getRoleClass(r.role); return b; } },
                        { label: 'Status Akun', sortKey: 'status', cell: r => {
                            const b=document.createElement('span'); b.textContent=r.status;
                            b.className='status-badge '+getStatusClass(r.status); return b; } },
                        { label: 'Terakhir Login', sortKey: 'lastLogin', cell: r => { const d=document.createElement('div'); d.textContent=r.lastLogin; return d; } },
                    ],
                    actions: r => {
                        const wrap=document.createElement('div'); wrap.className='action-buttons'; wrap.style.justifyContent='center';
                        const ed=document.createElement('button'); ed.className='btn-edit'; ed.title='Kelola Pengguna';
                        ed.innerHTML='<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-user-cog\"><path d=\"M10 21v-2a4 4 0 0 0-4-4H2a4 4 0 0 0-4 4v2\"/><circle cx=\"6\" cy=\"7\" r=\"4\"/><circle cx=\"18\" cy=\"15\" r=\"3\"/><path d=\"M21.5 9.5v2\"/><path d=\"M19 13.5l1.5 1.5\"/><path d=\"M16.5 15l-1.5 1.5\"/><path d=\"M15 18.5v2\"/><path d=\"M16.5 21.5l1.5-1.5\"/><path d=\"M19 17.5l1.5 1.5\"/><path d=\"M21.5 19l-1.5 1.5\"/></svg>';
                        ed.onclick=() => editItem(r.id);
                        const del=document.createElement('button'); del.className='btn-delete'; del.title='Hapus Pengguna';
                        del.innerHTML='<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-trash-2\"><path d=\"M3 6h18\"/><path d=\"M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6\"/><path d=\"M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2\"/><line x1=\"10\" x2=\"10\" y1=\"11\" y2=\"17\"/><line x1=\"14\" x2=\"14\" y1=\"11\" y2=\"17\"/></svg>';
                        del.onclick=() => confirmDelete(r.id);
                        wrap.appendChild(ed); wrap.appendChild(del); return wrap;
                    },
                    emptyText: 'Tidak ada pengguna yang cocok.',
                });
            } else {
                window.__userTable.setData(userData);
            }
            if (typeof initializeLucideIcons === 'function') initializeLucideIcons();
        }

        // REVISI: Mengganti kelas 'role-user' menjadi 'role-viewer'
        function getRoleClass(role) {
            return (role.toLowerCase() === 'admin') ? 'role-admin' : 'role-viewer';
        }

        function getStatusClass(status) {
            return (status.toLowerCase() === 'aktif') ? 'status-aktif' : 'status-nonaktif';
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // FUNGSI SUBMIT FORM (Update Role/Status/Nama) - posts to server
        function handleFormSubmit(event) {
            event.preventDefault();
            
            const form = event.target;
            const formData = new FormData();
            formData.append('action', 'update_user');
            formData.append('user_id', currentEditingId);
            formData.append('nama', form.nama.value);
            formData.append('role', form.role.value);
            formData.append('status', form.status.value.toLowerCase());

            fetch('data_pengguna.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(result => {
                    if (result.success) {
                        const index = userData.findIndex(item => item.id === currentEditingId);
                        if (index !== -1) {
                            userData[index].nama   = form.nama.value;
                            userData[index].role   = form.role.value;
                            userData[index].status = form.status.value;
                        }
                        renderTable();
                        closeModal('addEditModal');
                        currentEditingId = null;
                    } else {
                        alert('Gagal menyimpan: ' + (result.error || 'Unknown error'));
                    }
                });
        }

        // FUNGSI EDIT ITEM
        function editItem(id) {
            const item = userData.find(i => i.id === id);
            if (!item) return;

            currentEditingId = id;
            document.getElementById('modalTitle').textContent = 'Kelola Detail Pengguna';
            document.getElementById('submitButton').textContent = 'Simpan Perubahan';
            
            document.getElementById('nama').value = item.nama;
            
            document.getElementById('email').value = item.email;
            document.getElementById('email').setAttribute('readonly', 'readonly');
            
            const roleSelect = document.getElementById('role');
            roleSelect.value = item.role;

            if (item.role === 'Admin') {
                roleSelect.setAttribute('readonly', 'readonly');
                roleSelect.style.backgroundColor = '#f7f7f7';
                roleSelect.style.cursor = 'not-allowed';
            } else {
                roleSelect.removeAttribute('readonly');
                roleSelect.style.backgroundColor = '';
                roleSelect.style.cursor = 'default';
            }

            document.getElementById('status').value = item.status;
            
            openModal('addEditModal');
        }
        
        // (Reset Password simulation removed per request.)


        function confirmDelete(id) {
            currentEditingId = id;
            openModal('deleteModal');
            
            document.getElementById('confirmDeleteButton').onclick = () => {
                deleteItem();
                closeModal('deleteModal');
            };
        }

        function deleteItem() {
            if (!currentEditingId) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            const inp  = document.createElement('input');
            inp.type   = 'hidden'; inp.name = 'delete_id'; inp.value = currentEditingId;
            form.appendChild(inp);
            document.body.appendChild(form);
            form.submit();
        }
        
        // Logika Sidebar
        function toggleSubmenu(event) {
            event.preventDefault();
            const parentLi = event.currentTarget.closest('.nav-item');
            const submenuList = parentLi.querySelector('.submenu-list');
            
            if (submenuList) {
                parentLi.classList.toggle('expanded');
                submenuList.classList.toggle('visible');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderTable();
            initializeLucideIcons(); 
            
            // Menggunakan ID Form yang sudah ada di HTML
            const userForm = document.getElementById('userForm');
            if (userForm) {
                userForm.addEventListener('submit', handleFormSubmit);
            }
            
            // (Reset Password button removed — no listener needed.)
            
            const submenuToggle = document.querySelector('.submenu-toggle');
            if (submenuToggle) {
                submenuToggle.addEventListener('click', toggleSubmenu);
            }
        });

    </script>
</head>
<body>
    
    <div class="main-wrapper">
        <?php $activeAdmin = 'data_pengguna'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="main-content-area">
            
            <div class="header-content">
                <h1>Manajemen Akun Pengguna</h1>
            </div>

            <div class="data-card">
                <div id="userTableMount"></div>
            </div>
            
        </div>
    </div>

    <div id="addEditModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Kelola Detail Pengguna</h3>
            <form id="userForm">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" required>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" readonly required>
                
                <!-- Pengaturan Password section removed per request -->

                <label for="role">Role Akses</label>
                <select id="role" name="role" required>
                    <option value="Viewer">Viewer (Peninjau Data)</option>
                    <option value="Admin">Admin</option> 
                </select>

                <label for="status">Status Akun</label>
                <select id="status" name="status" required>
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('addEditModal')">Batal</button>
                    <button type="submit" id="submitButton" class="btn-submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="deleteModal" class="modal">
        <div class="modal-content" style="max-width: 400px; text-align: center;">
            <h3 style="font-size: 1.3rem;">Konfirmasi Hapus</h3>
            <p>Anda yakin ingin menghapus data pengguna ini? Aksi ini tidak dapat dibatalkan.</p>
            <div class="modal-footer" style="justify-content: center;">
                <button type="button" class="btn-cancel" onclick="closeModal('deleteModal')">Batal</button>
                <button type="button" id="confirmDeleteButton" class="btn-submit">Hapus</button>
            </div>
        </div>
    </div>
    
</body>
</html>