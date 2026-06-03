<?php
/* ============================================================
   Shared admin sidebar.
   Include from any admin page with:
       <?php $activeAdmin = 'data_flora'; require __DIR__ . '/_sidebar.php'; ?>

   Valid $activeAdmin values:
     - 'dashboard'
     - 'data_flora'
     - 'data_fauna'
     - 'data_pengguna'
     - 'data_komentar'
     - 'edit_landing'
   ============================================================ */
$activeAdmin = $activeAdmin ?? '';

$sb_nama = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Admin');
$sb_trim = trim($sb_nama);
$sb_init = strtoupper(function_exists('mb_substr') ? mb_substr($sb_trim, 0, 1) : substr($sb_trim, 0, 1));

$_isData = in_array($activeAdmin, ['data_flora','data_fauna','data_pengguna','data_komentar'], true);
?>
<style>
/* === Canonical admin sidebar — COMPLETE styling ===
   The sidebar's HTML lives in this file and so does ALL of its CSS, so every
   admin page renders an identical sidebar. (Each page used to carry its own
   copy of these rules, which had drifted apart.) Scoped to .sidebar and
   loaded with the sidebar, so it wins over anything left in a page's <style>.
   >>> To restyle the admin sidebar everywhere, edit THIS one block. <<< */
.sidebar{ width:272px; flex-shrink:0; background:linear-gradient(180deg,#1d5124 0%, #143a22 100%); color:#e9efe4; display:flex; flex-direction:column; padding:24px 18px; position:relative; overflow:hidden; }
.sidebar::after{ content:""; position:absolute; right:-26px; bottom:64px; width:190px; height:190px; opacity:.06; transform:rotate(-12deg); pointer-events:none; background:no-repeat center/contain url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2386c166' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z'/%3E%3Cpath d='M2 21c0-3 1.85-5.36 5.08-6'/%3E%3C/svg%3E"); }
.sidebar .logo-section{ display:flex; align-items:center; gap:13px; padding:6px 8px 20px; margin-bottom:14px; border-bottom:1px solid rgba(255,255,255,.09); position:relative; z-index:1; }
.sidebar .logo-shape-wrapper{ position:relative; width:50px; height:50px; flex-shrink:0; display:flex; align-items:center; justify-content:center; }
.sidebar .logo-shape{ position:absolute; inset:0; background:#fff; border-radius:15px; transform:rotate(-7deg); box-shadow:0 7px 16px rgba(0,0,0,.32); }
.sidebar .logo-section img{ position:relative; z-index:2; height:30px; width:auto; object-fit:contain; transform:rotate(7deg); }
.sidebar .logo-text h3{ font-family:'Poppins',sans-serif; font-size:1.18rem; font-weight:600; margin:0; color:#fff; line-height:1.15; letter-spacing:.2px; }
.sidebar .logo-text p{ font-size:.62rem; text-transform:uppercase; letter-spacing:.22em; color:#8bc34a; margin:3px 0 0; font-weight:600; }
.sidebar .nav-menu{ flex-grow:1; padding:0; list-style:none; position:relative; z-index:1; }
.sidebar .nav-menu ul{ list-style:none; padding:0; margin:0; }
.sidebar .nav-item a{ display:flex; align-items:center; gap:12px; padding:11px 13px; margin:3px 0; border-radius:12px; color:rgba(233,239,228,.82); text-decoration:none; font-weight:500; font-size:.92rem; transition:background .18s ease, color .18s ease, box-shadow .18s ease; }
.sidebar .nav-item a:hover{ background:rgba(255,255,255,.07); color:#fff; }
.sidebar .nav-item a svg{ width:19px; height:19px; flex-shrink:0; stroke-width:2; stroke:rgba(233,239,228,.85); }
.sidebar .nav-item.active > a{ background:linear-gradient(100deg, rgba(134,193,102,.22), rgba(134,193,102,.06)); color:#fff; font-weight:600; box-shadow:inset 0 0 0 1px rgba(134,193,102,.32); }
.sidebar .nav-item.active > a svg{ stroke:#4caf50; }
.sidebar .chevron{ margin-left:auto; width:15px; height:15px; transition:transform .3s ease; stroke:rgba(233,239,228,.7); }
.sidebar .nav-item.expanded .chevron{ transform:rotate(-180deg); }
.sidebar .submenu-list{ list-style:none; margin:2px 0 4px; padding:0; max-height:0; overflow:hidden; transition:max-height .32s ease; }
.sidebar .submenu-list.visible{ max-height:300px; }
.sidebar .submenu-item a{ padding:9px 13px 9px 44px; margin:1px 0; color:rgba(233,239,228,.66); font-size:.85rem; border-radius:10px; text-decoration:none; }
.sidebar .submenu-item a:hover{ color:#fff; background:rgba(255,255,255,.05); }
.sidebar .submenu-item a svg{ width:15px; height:15px; flex-shrink:0; stroke-width:1.9; stroke:rgba(233,239,228,.7); opacity:.85; }
.sidebar .submenu-item.active a{ background:linear-gradient(100deg, rgba(134,193,102,.22), rgba(134,193,102,.06)); color:#fff; font-weight:600; box-shadow:inset 0 0 0 1px rgba(134,193,102,.32); }
.sidebar .submenu-item.active a svg{ stroke:#4caf50; opacity:1; }
.sidebar .btn-logout-section{ margin-top:auto; padding:14px 0 0; border-top:1px solid rgba(255,255,255,.09); position:relative; z-index:1; }
.sidebar .admin-chip{ display:flex; align-items:center; gap:11px; padding:6px 8px 12px; }
.sidebar .avatar{ width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,#2f8f56,#4caf50); display:grid; place-items:center; flex-shrink:0; font-family:'Poppins',sans-serif; font-weight:600; color:#fff; font-size:1.02rem; box-shadow:0 4px 10px rgba(0,0,0,.25); }
.sidebar .admin-chip .nm{ font-size:.86rem; font-weight:600; color:#fff; line-height:1.15; }
.sidebar .admin-chip .rl{ font-size:.62rem; text-transform:uppercase; letter-spacing:.16em; color:#8bc34a; }
.sidebar .btn-logout{ display:flex; align-items:center; gap:11px; width:100%; padding:11px 13px; border-radius:12px; background:transparent; color:rgba(233,239,228,.8); border:none; text-decoration:none; font-weight:500; font-size:.9rem; transition:background .18s ease, color .18s ease; cursor:pointer; }
.sidebar .btn-logout:hover{ background:rgba(192,112,60,.2); color:#fff; }
.sidebar .btn-logout svg{ width:18px; height:18px; stroke:rgba(233,239,228,.85); }
@media (max-width:768px){
  .sidebar{ width:100%; flex-direction:row; align-items:center; justify-content:space-between; padding:14px 18px; }
  .sidebar::after{ display:none; }
  .sidebar .logo-section{ padding:0; margin:0; border:none; }
  .sidebar .logo-text p{ display:none; }
  .sidebar .nav-menu, .sidebar .admin-chip{ display:none; }
  .sidebar .btn-logout-section{ margin:0; padding:0; border:none; }
}
</style>
        <div class="sidebar">
            <div class="logo-section">
                <div class="logo-shape-wrapper">
                    <div class="logo-shape"></div>
                    <img src="../NU2.jpg" alt="ALNU Logo">
                </div>
                <div class="logo-text">
                    <h3>ALNU Dashboard</h3>
                    <p>Alam Nusantara</p>
                </div>
            </div>

            <div class="nav-menu">
                <ul>
                    <li class="nav-item<?= $activeAdmin === 'dashboard' ? ' active' : '' ?>">
                        <a href="dashboard_admin.php">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item expanded">
                        <a href="#" class="submenu-toggle">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/></svg>
                            Data
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" class="chevron"><path d="m6 9 6 6 6-6"/></svg>
                        </a>
                        <ul class="submenu-list visible">
                            <li class="submenu-item<?= $activeAdmin === 'data_flora' ? ' active' : '' ?>">
                                <a href="data_flora.php">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 16.5A4.5 4.5 0 1 1 7.5 12 4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 1 1 4.5 4.5 4.5 4.5 0 1 1-4.5 4.5"/></svg>
                                    Data Flora
                                </a>
                            </li>
                            <li class="submenu-item<?= $activeAdmin === 'data_fauna' ? ' active' : '' ?>">
                                <a href="data_fauna.php">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/></svg>
                                    Data Fauna
                                </a>
                            </li>
                            <li class="submenu-item<?= $activeAdmin === 'data_pengguna' ? ' active' : '' ?>">
                                <a href="data_pengguna.php">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    Data Pengguna
                                </a>
                            </li>
                            <li class="submenu-item<?= $activeAdmin === 'data_komentar' ? ' active' : '' ?>">
                                <a href="data_komentar.php">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                                    Data Komentar
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item<?= $activeAdmin === 'edit_landing' ? ' active' : '' ?>">
                        <a href="edit_landing_page.php">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            Kustomisasi Landing
                        </a>
                    </li>
                </ul>
            </div>

            <div class="btn-logout-section">
                <div class="admin-chip">
                    <div class="avatar"><?= htmlspecialchars($sb_init) ?></div>
                    <div>
                        <div class="nm"><?= htmlspecialchars($sb_nama) ?></div>
                        <div class="rl">Administrator</div>
                    </div>
                </div>
                <a href="../logout.php" class="btn-logout">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Keluar
                </a>
            </div>
        </div>
