<?php
// ═══════════════════════════════════════════════════
//  admin/_layout.php  —  Shared Sidebar + Head HTML
// ═══════════════════════════════════════════════════
$pageTitle  = $pageTitle  ?? 'Admin Panel';
$activeMenu = $activeMenu ?? '';
$depth      = $depth      ?? 1;
$base       = str_repeat('../', $depth);

$logoPath = '/images/logo-new.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($pageTitle) ?> — Shivolution Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:        #0b0c0e;
            --surface:   #131519;
            --surface2:  #1a1d23;
            --border:    rgba(255,255,255,0.07);
            --border2:   rgba(255,255,255,0.12);
            --accent:    #b0b8c8;
            --accent2:   #7a8699;
            --text:      #e8ecf0;
            --text-muted:#6b7280;
            --success:   #22c55e;
            --danger:    #ef4444;
            --warning:   #f59e0b;
            --sidebar-w: 240px;
            --topbar-h:  60px;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg); color: var(--text);
            font-size: 14px; line-height: 1.6;
            -webkit-tap-highlight-color: transparent;
            overflow-x: hidden;
        }

        /* ══════════════════════════
           SIDEBAR
        ══════════════════════════ */
        .adm-sidebar {
            position: fixed; top: 0; left: 0;
            width: var(--sidebar-w); height: 100vh;
            background: var(--surface); border-right: 1px solid var(--border);
            display: flex; flex-direction: column;
            z-index: 1050; transition: transform 0.28s cubic-bezier(.4,0,.2,1);
            overflow-y: auto; overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }
        .adm-sidebar::-webkit-scrollbar { width: 3px; }
        .adm-sidebar::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }

        .sidebar-brand {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 11px;
            text-decoration: none; flex-shrink: 0;
            position: sticky; top: 0;
            background: var(--surface); z-index: 1;
        }
        .sidebar-logo {
            height: 38px; width: auto; max-width: 130px;
            object-fit: contain; flex-shrink: 0;
        }
        .brand-text .brand-name {
            font-family: 'Rajdhani', sans-serif;
            font-size: 16px; font-weight: 700;
            color: var(--text); letter-spacing: 1px; line-height: 1.1;
        }
        .brand-text .brand-sub {
            font-size: 10px; color: var(--text-muted);
            letter-spacing: 0.5px; text-transform: uppercase;
        }

        .sidebar-nav { flex: 1; padding: 10px 0 10px; }
        .nav-label {
            padding: 10px 20px 4px;
            font-size: 9px; font-weight: 700; letter-spacing: 2px;
            text-transform: uppercase; color: var(--text-muted);
        }
        .nav-link-item {
            display: flex; align-items: center; gap: 11px;
            padding: 11px 20px; color: var(--text-muted);
            text-decoration: none; font-size: 13.5px; font-weight: 500;
            border-left: 2px solid transparent; transition: all 0.18s ease;
            min-height: 44px; /* touch-friendly tap targets */
        }
        .nav-link-item i { width: 18px; text-align: center; font-size: 14px; flex-shrink: 0; }
        .nav-link-item span { flex: 1; }
        .nav-link-item:hover  { color: var(--text); background: rgba(255,255,255,0.04); }
        .nav-link-item.active { color: var(--text); background: rgba(176,184,200,0.08); border-left-color: var(--accent); }

        /* Active indicator dot for mobile */
        .nav-link-item.active::after {
            content: '';
            width: 6px; height: 6px; border-radius: 50%;
            background: var(--accent);
            flex-shrink: 0;
        }

        .sidebar-footer {
            padding: 14px 20px; border-top: 1px solid var(--border);
            flex-shrink: 0;
            position: sticky; bottom: 0;
            background: var(--surface);
        }
        .sidebar-footer a {
            display: flex; align-items: center; gap: 10px;
            color: rgba(239,68,68,0.65); text-decoration: none;
            font-size: 13px; transition: color 0.18s;
            padding: 8px 0; min-height: 44px;
        }
        .sidebar-footer a:hover { color: var(--danger); }

        /* ══════════════════════════
           SIDEBAR OVERLAY
        ══════════════════════════ */
        .sidebar-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.65);
            z-index: 1049;
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            transition: opacity 0.28s ease;
            opacity: 0;
        }
        .sidebar-overlay.open { display: block; opacity: 1; }

        /* ══════════════════════════
           TOPBAR
        ══════════════════════════ */
        .adm-topbar {
            position: fixed; top: 0; left: var(--sidebar-w); right: 0;
            height: var(--topbar-h); background: var(--surface);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 18px; z-index: 1040; transition: left 0.28s cubic-bezier(.4,0,.2,1);
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .topbar-title {
            font-family: 'Rajdhani', sans-serif;
            font-size: 18px; font-weight: 700; color: var(--text);
            letter-spacing: 0.5px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .sidebar-toggle {
            display: none; background: none; border: none;
            color: var(--text-muted); font-size: 20px;
            cursor: pointer; padding: 8px; border-radius: 8px;
            min-width: 44px; min-height: 44px;
            align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: background 0.15s, color 0.15s;
        }
        .sidebar-toggle:active { background: rgba(255,255,255,0.08); color: var(--text); }

        .topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .admin-pill {
            background: var(--surface2); border: 1px solid var(--border2);
            border-radius: 50px; padding: 5px 12px;
            font-size: 12px; color: var(--accent);
            display: flex; align-items: center; gap: 6px;
            white-space: nowrap;
        }
        .view-site-btn {
            background: var(--surface2); border: 1px solid var(--border2);
            border-radius: 8px; padding: 7px 13px; font-size: 12px;
            color: var(--text-muted); text-decoration: none;
            display: flex; align-items: center; gap: 6px;
            transition: all 0.2s; white-space: nowrap;
            min-height: 36px;
        }
        .view-site-btn:hover { color: var(--text); border-color: var(--accent2); }

        /* ══════════════════════════
           MAIN CONTENT
        ══════════════════════════ */
        .adm-main {
            margin-left: var(--sidebar-w);
            margin-top: var(--topbar-h);
            padding: 24px 22px 50px;
            min-height: calc(100vh - var(--topbar-h));
            transition: margin-left 0.28s cubic-bezier(.4,0,.2,1);
            overflow-x: hidden;
        }

        /* ══════════════════════════
           CARDS
        ══════════════════════════ */
        .adm-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 22px;
        }
        .adm-card-title {
            font-family: 'Rajdhani', sans-serif; font-size: 16px; font-weight: 700;
            color: var(--text); letter-spacing: 0.5px;
            display: flex; align-items: center; gap: 9px; margin-bottom: 18px;
        }
        .adm-card-title i { color: var(--accent2); }

        /* ══════════════════════════
           FORMS
        ══════════════════════════ */
        .form-label {
            font-size: 11.5px; font-weight: 600; color: var(--text-muted);
            text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;
        }
        .form-control, .form-select {
            background: var(--surface2) !important; border: 1px solid var(--border2) !important;
            color: var(--text) !important; border-radius: 9px !important;
            padding: 10px 13px !important; font-size: 14px; /* 14px = no iOS zoom */
            min-height: 44px;
        }
        .form-control::placeholder { color: var(--text-muted) !important; }
        .form-control:focus, .form-select:focus {
            background: var(--surface2) !important; border-color: var(--accent2) !important;
            box-shadow: 0 0 0 3px rgba(122,134,153,0.15) !important;
            color: var(--text) !important;
        }
        .form-select option { background: #1a1d23; color: var(--text); }
        textarea.form-control { resize: vertical; min-height: 100px; }

        /* ══════════════════════════
           BUTTONS
        ══════════════════════════ */
        .btn-adm-primary {
            background: linear-gradient(135deg, #8a9bb0, #4a5568); color: #fff; border: none;
            border-radius: 9px; padding: 10px 22px; font-size: 13.5px; font-weight: 600;
            cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 7px;
            min-height: 44px; touch-action: manipulation;
        }
        .btn-adm-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,0,0,0.35); color: #fff; }
        .btn-adm-primary:active { transform: translateY(0); }

        .btn-adm-danger {
            background: rgba(239,68,68,0.12); color: var(--danger);
            border: 1px solid rgba(239,68,68,0.25); border-radius: 7px;
            padding: 8px 13px; font-size: 12.5px; cursor: pointer; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 5px;
            min-height: 40px; touch-action: manipulation;
        }
        .btn-adm-danger:hover { background: rgba(239,68,68,0.22); }

        .btn-adm-warn {
            background: rgba(245,158,11,0.12); color: var(--warning);
            border: 1px solid rgba(245,158,11,0.25); border-radius: 7px;
            padding: 8px 13px; font-size: 12.5px; cursor: pointer; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 5px;
            min-height: 40px; touch-action: manipulation;
        }
        .btn-adm-warn:hover { background: rgba(245,158,11,0.22); }

        .btn-adm-ghost {
            background: transparent; color: var(--text-muted); border: 1px solid var(--border2);
            border-radius: 7px; padding: 8px 13px; font-size: 12.5px; cursor: pointer; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 5px; text-decoration: none;
            min-height: 40px; touch-action: manipulation;
        }
        .btn-adm-ghost:hover { color: var(--text); border-color: var(--accent2); }

        /* ══════════════════════════
           BADGES
        ══════════════════════════ */
        .badge-active   { background: rgba(34,197,94,0.12); color: #4ade80; border: 1px solid rgba(34,197,94,0.25); border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .badge-inactive { background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.25); border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .badge-cat      { background: var(--surface2); color: var(--accent); border: 1px solid var(--border2); border-radius: 6px; padding: 3px 8px; font-size: 11px; font-weight: 500; white-space: nowrap; }

        /* ══════════════════════════
           TABLE — Mobile Scroll
        ══════════════════════════ */
        .table-responsive-adm {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 10px;
        }
        .table-responsive-adm::-webkit-scrollbar { height: 4px; }
        .table-responsive-adm::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }

        .adm-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 560px; }
        .adm-table thead tr th {
            background: var(--surface2); color: var(--text-muted);
            font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px;
            padding: 10px 14px; border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }
        .adm-table thead tr th:first-child { border-radius: 8px 0 0 0; }
        .adm-table thead tr th:last-child  { border-radius: 0 8px 0 0; }
        .adm-table tbody tr td {
            padding: 12px 14px; border-bottom: 1px solid var(--border);
            color: var(--text); vertical-align: middle; font-size: 13.5px;
        }
        .adm-table tbody tr:hover td { background: rgba(255,255,255,0.02); }
        .adm-table tbody tr:last-child td { border-bottom: none; }

        /* Action buttons in table */
        .adm-table .action-group {
            display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
        }

        /* ══════════════════════════
           ALERTS
        ══════════════════════════ */
        .adm-alert {
            border-radius: 10px; padding: 12px 16px; font-size: 13.5px;
            margin-bottom: 18px; display: flex; align-items: flex-start; gap: 10px;
        }
        .adm-alert i { flex-shrink: 0; margin-top: 2px; }
        .adm-alert-success { background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.25); color: #4ade80; }
        .adm-alert-danger  { background: rgba(239,68,68,0.1);  border: 1px solid rgba(239,68,68,0.25);  color: #f87171; }

        /* ══════════════════════════
           MISC
        ══════════════════════════ */
        .img-thumb { width: 68px; height: 48px; object-fit: cover; border-radius: 7px; border: 1px solid var(--border); }
        .vid-thumb { width: 90px; height: 52px; object-fit: cover; border-radius: 7px; border: 1px solid var(--border); }
        .vid-placeholder {
            width: 90px; height: 52px; background: var(--surface2);
            border: 1px solid var(--border); border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
            color: var(--text-muted); font-size: 18px;
        }
        .adm-divider { border: none; border-top: 1px solid var(--border); margin: 20px 0; }

        /* ══════════════════════════
           BOTTOM NAV (mobile only)
        ══════════════════════════ */
        .adm-bottom-nav {
            display: none;
            position: fixed; bottom: 0; left: 0; right: 0;
            background: var(--surface); border-top: 1px solid var(--border);
            z-index: 1030; height: 58px;
            padding: 0 4px;
            align-items: stretch;
            safe-area-inset-bottom: env(safe-area-inset-bottom);
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
        .adm-bottom-nav a {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            color: var(--text-muted); text-decoration: none;
            font-size: 9px; font-weight: 600; letter-spacing: 0.3px;
            text-transform: uppercase; gap: 3px;
            border-radius: 8px; transition: color 0.18s, background 0.18s;
            padding: 4px 2px;
        }
        .adm-bottom-nav a i { font-size: 16px; }
        .adm-bottom-nav a.active { color: var(--accent); }
        .adm-bottom-nav a:active { background: rgba(255,255,255,0.05); }
        .adm-bottom-nav .bnav-more { cursor: pointer; }

        /* ══════════════════════════
           RESPONSIVE BREAKPOINTS
        ══════════════════════════ */
        @media (max-width: 1199.98px) {
            :root { --sidebar-w: 220px; }
        }

        @media (max-width: 991.98px) {
            :root { --sidebar-w: 260px; }
            .adm-sidebar { transform: translateX(-100%); box-shadow: none; }
            .adm-sidebar.open {
                transform: translateX(0);
                box-shadow: 8px 0 40px rgba(0,0,0,0.55);
            }
            .adm-topbar { left: 0; padding: 0 14px; }
            .adm-main {
                margin-left: 0;
                padding: 20px 14px 80px;
            }
            .sidebar-toggle { display: inline-flex; }
            .adm-bottom-nav { display: flex; }
        }

        @media (max-width: 575.98px) {
            .adm-main { padding: 14px 12px 76px; }
            .adm-card { padding: 14px; }
            .topbar-title { font-size: 16px; }
            .admin-pill span { max-width: 80px; overflow: hidden; text-overflow: ellipsis; }
            .row.g-3 > [class*="col-"] { padding-left: 8px; padding-right: 8px; }
            .img-thumb { width: 56px; height: 40px; }
            .vid-thumb { width: 72px; height: 42px; }
        }

        @supports (padding: max(0px)) {
            .adm-bottom-nav {
                padding-bottom: max(env(safe-area-inset-bottom), 0px);
            }
            .adm-main {
                padding-bottom: max(76px, calc(env(safe-area-inset-bottom) + 70px));
            }
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ══ SIDEBAR ══ -->
<aside class="adm-sidebar" id="admSidebar">
    <a href="<?= $base ?>admin/dashboard.php" class="sidebar-brand">
        <img src="<?= $logoPath ?>" alt="Shivolution Logo" class="sidebar-logo">
        <div class="brand-text">
            <div class="brand-name">SHIVOLUTION</div>
            <div class="brand-sub">Admin Panel</div>
        </div>
    </a>

    <nav class="sidebar-nav">
        <div class="nav-label">Overview</div>
        <a href="<?= $base ?>admin/dashboard.php" class="nav-link-item <?= $activeMenu==='dashboard'?'active':'' ?>">
            <i class="fas fa-gauge-high"></i> <span>Dashboard</span>
        </a>

        <div class="nav-label" style="margin-top:6px">Content</div>
        <a href="<?= $base ?>admin/gallery/manage.php"  class="nav-link-item <?= $activeMenu==='gallery'?'active':'' ?>">
            <i class="fas fa-photo-film"></i> <span>Gallery Images</span>
        </a>
        <a href="<?= $base ?>admin/videos/manage.php"   class="nav-link-item <?= $activeMenu==='videos'?'active':'' ?>">
            <i class="fas fa-circle-play"></i> <span>Videos</span>
        </a>
        <a href="<?= $base ?>admin/products/manage.php" class="nav-link-item <?= $activeMenu==='products'?'active':'' ?>">
            <i class="fas fa-cubes"></i> <span>Products</span>
        </a>
        <a href="<?= $base ?>admin/services/manage.php" class="nav-link-item <?= $activeMenu==='services'?'active':'' ?>">
            <i class="fas fa-screwdriver-wrench"></i> <span>Services</span>
        </a>
        <!-- ══ NEW ══ -->
        <a href="<?= $base ?>admin/blogs/manage.php" class="nav-link-item <?= $activeMenu==='blogs'?'active':'' ?>">
            <i class="fas fa-pen-nib"></i> <span>Blogs</span>
        </a>
        <a href="<?= $base ?>admin/projects/manage.php" class="nav-link-item <?= $activeMenu==='projects'?'active':'' ?>">
            <i class="fas fa-solar-panel"></i> <span>Projects</span>
        </a>
        <!-- ══ END NEW ══ -->
        <a href="<?= $base ?>admin/hero/manage.php"     class="nav-link-item <?= $activeMenu==='hero'?'active':'' ?>">
            <i class="fas fa-panorama"></i> <span>Hero / Banners</span>
        </a>
        <a href="<?= $base ?>admin/content/manage.php"  class="nav-link-item <?= $activeMenu==='content'?'active':'' ?>">
            <i class="fas fa-file-pen"></i> <span>Page Text</span>
        </a>

        <div class="nav-label" style="margin-top:6px">Settings</div>
        <a href="<?= $base ?>admin/password/change.php" class="nav-link-item <?= $activeMenu==='password'?'active':'' ?>">
            <i class="fas fa-lock"></i> <span>Change Password</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= $base ?>admin/logout.php">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<!-- ══ TOPBAR ══ -->
<header class="adm-topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
            <i class="fas fa-bars"></i>
        </button>
        <span class="topbar-title"><?= htmlspecialchars($pageTitle) ?></span>
    </div>
    <div class="topbar-right">
        <a href="<?= SITE_URL ?>" target="_blank" class="view-site-btn d-none d-sm-flex">
            <i class="fas fa-arrow-up-right-from-square"></i> View Site
        </a>
        <div class="admin-pill">
            <i class="fas fa-user-shield"></i>
            <span><?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></span>
        </div>
    </div>
</header>

<!-- ══ BOTTOM NAV (Mobile) ══ -->
<nav class="adm-bottom-nav">
    <a href="<?= $base ?>admin/dashboard.php"        class="<?= $activeMenu==='dashboard'?'active':'' ?>">
        <i class="fas fa-gauge-high"></i> Home
    </a>
    <a href="<?= $base ?>admin/gallery/manage.php"   class="<?= $activeMenu==='gallery'?'active':'' ?>">
        <i class="fas fa-photo-film"></i> Gallery
    </a>
    <a href="<?= $base ?>admin/products/manage.php"  class="<?= $activeMenu==='products'?'active':'' ?>">
        <i class="fas fa-cubes"></i> Products
    </a>
    <a href="<?= $base ?>admin/services/manage.php"  class="<?= $activeMenu==='services'?'active':'' ?>">
        <i class="fas fa-screwdriver-wrench"></i> Services
    </a>
    <!-- ══ NEW ══ -->
    <a href="<?= $base ?>admin/blogs/manage.php"     class="<?= $activeMenu==='blogs'?'active':'' ?>">
        <i class="fas fa-pen-nib"></i> Blogs
    </a>
    <!-- ══ END NEW ══ -->
    <a href="#" class="bnav-more" onclick="toggleSidebar(); return false;">
        <i class="fas fa-ellipsis"></i> More
    </a>
</nav>

<!-- ══ MAIN CONTENT STARTS ══ -->
<main class="adm-main">
<?php
$flash = getFlash();
if ($flash): ?>
<div class="adm-alert adm-alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-3">
    <i class="fas fa-<?= $flash['type'] === 'success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
    <span><?= htmlspecialchars($flash['msg']) ?></span>
</div>
<?php endif; ?>
<!-- page content injected here -->

<script>
    // ─── Sidebar Toggle ───────────────────────────────
    function openSidebar() {
        document.getElementById('admSidebar').classList.add('open');
        document.getElementById('sidebarOverlay').classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
        document.getElementById('admSidebar').classList.remove('open');
        document.getElementById('sidebarOverlay').classList.remove('open');
        document.body.style.overflow = '';
    }
    function toggleSidebar() {
        const s = document.getElementById('admSidebar');
        s.classList.contains('open') ? closeSidebar() : openSidebar();
    }

    // ─── Close sidebar on Escape ──────────────────────
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeSidebar();
    });

    // ─── Close sidebar on large screen resize ────────
    window.addEventListener('resize', () => {
        if (window.innerWidth > 991) closeSidebar();
    });

    // ─── Swipe-to-open / close sidebar ───────────────
    let touchStartX = 0;
    let touchStartY = 0;

    document.addEventListener('touchstart', e => {
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });

    document.addEventListener('touchend', e => {
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = Math.abs(e.changedTouches[0].clientY - touchStartY);
        if (dy > 60) return; // vertical scroll, ignore

        const sidebar = document.getElementById('admSidebar');
        // Swipe right from left edge → open
        if (dx > 60 && touchStartX < 30 && !sidebar.classList.contains('open')) {
            openSidebar();
        }
        // Swipe left → close
        if (dx < -60 && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    }, { passive: true });
</script>