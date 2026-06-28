<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$role = $_SESSION['role'] ?? '';
$nama = $_SESSION['nama'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Build nav based on role
$navItems = [];
if ($role === 'anggota') {
    $navItems = [
        ['icon'=>'🏠','label'=>'Dashboard','href'=>'dashboard.php','id'=>'dashboard'],
        ['icon'=>'📖','label'=>'Pinjam Buku','href'=>'pinjam.php','id'=>'pinjam'],
        ['icon'=>'🕐','label'=>'Riwayat','href'=>'riwayat.php','id'=>'riwayat'],
        ['icon'=>'📚','label'=>'Katalog','href'=>'katalog.php','id'=>'katalog'],
    ];
} elseif ($role === 'pustakawan') {
    $navItems = [
        ['icon'=>'🏠','label'=>'Dashboard','href'=>'dashboard.php','id'=>'dashboard'],
        ['icon'=>'➕','label'=>'Catat Pinjam','href'=>'catat_pinjam.php','id'=>'catat_pinjam'],
        ['icon'=>'↩️','label'=>'Pengembalian','href'=>'pengembalian.php','id'=>'pengembalian'],
        ['icon'=>'🕐','label'=>'Riwayat','href'=>'riwayat.php','id'=>'riwayat'],
        ['icon'=>'📚','label'=>'Data Buku','href'=>'buku.php','id'=>'buku'],
        ['icon'=>'👥','label'=>'Anggota','href'=>'anggota.php','id'=>'anggota'],
    ];
} elseif ($role === 'kepala') {
    $navItems = [
        ['icon'=>'🏠','label'=>'Dashboard','href'=>'dashboard.php','id'=>'dashboard'],
        ['icon'=>'📊','label'=>'Laporan','href'=>'laporan.php','id'=>'laporan'],
        ['icon'=>'🕐','label'=>'Semua Riwayat','href'=>'riwayat.php','id'=>'riwayat'],
        ['icon'=>'📚','label'=>'Data Buku','href'=>'buku.php','id'=>'buku'],
        ['icon'=>'👥','label'=>'Anggota','href'=>'anggota.php','id'=>'anggota'],
        ['icon'=>'👤','label'=>'Pustakawan','href'=>'pustakawan.php','id'=>'pustakawan'],
    ];
}

$roleLabel = ['anggota'=>'Anggota','pustakawan'=>'Pustakawan','kepala'=>'Kepala Perpustakaan'][$role] ?? '';
$roleColor = ['anggota'=>'#2ecc71','pustakawan'=>'#3498db','kepala'=>'#e8a020'][$role] ?? '#888';
$baseUrl = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiPerpus – <?= $pageTitle ?? 'Dashboard' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --navy: #0f2342;
            --navy-mid: #1a3a5c;
            --navy-light: #243f6b;
            --accent: #e8a020;
            --accent-light: #f5c96a;
            --cream: #faf8f3;
            --white: #ffffff;
            --bg: #f0f2f8;
            --text-dark: #1a1a2e;
            --text-muted: #6b7897;
            --border: #dde3f0;
            --danger: #e53e3e;
            --success: #38a169;
            --warning: #d69e2e;
            --info: #3182ce;
            --sidebar-w: 240px;
            --header-h: 64px;
            --card-radius: 16px;
            --card-shadow: 0 2px 16px rgba(15,35,66,0.08);
            --card-shadow-hover: 0 8px 32px rgba(15,35,66,0.14);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            left: 0; top: 0; bottom: 0;
            width: var(--sidebar-w);
            background: var(--navy);
            display: flex;
            flex-direction: column;
            z-index: 100;
            transition: transform 0.3s;
        }

        .sidebar-brand {
            padding: 24px 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon-sm {
            width: 38px; height: 38px;
            background: var(--accent);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .brand-text { flex: 1; }
        .brand-name-sm {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: var(--white);
        }
        .brand-sub {
            font-size: 10px;
            color: rgba(255,255,255,0.4);
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .sidebar-nav {
            flex: 1;
            padding: 16px 12px;
            overflow-y: auto;
        }

        .nav-section-label {
            font-size: 10px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.3);
            padding: 8px 8px 6px;
            margin-top: 8px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 10px;
            color: rgba(255,255,255,0.65);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.15s;
            margin-bottom: 2px;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.07);
            color: var(--white);
        }

        .nav-item.active {
            background: rgba(232,160,32,0.15);
            color: var(--accent);
            font-weight: 600;
        }

        .nav-item .nav-icon { font-size: 15px; width: 20px; text-align: center; }

        /* User card in sidebar */
        .sidebar-user {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.07);
        }

        .user-card-side {
            background: rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 12px;
        }

        .user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #d4850a);
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
            font-weight: 700;
            color: var(--white);
            flex-shrink: 0;
        }

        .user-info-side { flex: 1; min-width: 0; }
        .user-name-side {
            font-size: 13px;
            font-weight: 600;
            color: var(--white);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .user-role-badge {
            display: inline-block;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 3px;
        }

        .user-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .btn-logout {
            width: 100%;
            padding: 8px;
            background: rgba(229,62,62,0.1);
            border: 1px solid rgba(229,62,62,0.2);
            border-radius: 8px;
            color: #fc8181;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
        }
        .btn-logout:hover { background: rgba(229,62,62,0.2); }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top header */
        .top-header {
            height: var(--header-h);
            background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .page-title-header {
            font-size: 17px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .page-subtitle-header {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 1px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header-date {
            font-size: 12.5px;
            color: var(--text-muted);
            background: var(--bg);
            padding: 6px 12px;
            border-radius: 8px;
        }

        /* Page content */
        .page-content {
            flex: 1;
            padding: 28px;
        }

        /* ===== COMPONENTS ===== */

        /* Cards */
        .card {
            background: var(--white);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 24px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .card-body { padding: 0 24px 24px; }
        .card-body-full { padding: 24px; }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--white);
            border-radius: var(--card-radius);
            padding: 22px;
            box-shadow: var(--card-shadow);
            border-left: 4px solid transparent;
            transition: transform 0.15s, box-shadow 0.15s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--card-shadow-hover);
        }

        .stat-card.blue { border-left-color: var(--info); }
        .stat-card.green { border-left-color: var(--success); }
        .stat-card.orange { border-left-color: var(--accent); }
        .stat-card.red { border-left-color: var(--danger); }

        .stat-top { display: flex; align-items: flex-start; justify-content: space-between; }
        .stat-icon-wrap {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
        }
        .stat-icon-wrap.blue { background: #ebf4ff; }
        .stat-icon-wrap.green { background: #f0fff4; }
        .stat-icon-wrap.orange { background: #fffaf0; }
        .stat-icon-wrap.red { background: #fff5f5; }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-dark);
            margin-top: 14px;
            line-height: 1;
        }
        .stat-label-card {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
            font-weight: 500;
        }

        /* Table */
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th {
            background: var(--bg);
            padding: 12px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 13.5px;
            color: var(--text-dark);
        }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(240,242,248,0.5); }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .badge-dipinjam { background: #ebf8ff; color: #2b6cb0; }
        .badge-dikembalikan { background: #f0fff4; color: #276749; }
        .badge-terlambat { background: #fff5f5; color: #c53030; }
        .badge-tersedia { background: #f0fff4; color: #276749; }
        .badge-habis { background: #fff5f5; color: #c53030; }
        .badge-aktif { background: #f0fff4; color: #276749; }
        .badge-nonaktif { background: #f7fafc; color: #718096; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 9px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.15s;
        }
        .btn-primary { background: var(--navy); color: var(--white); }
        .btn-primary:hover { background: var(--navy-mid); box-shadow: 0 4px 12px rgba(15,35,66,0.25); }
        .btn-accent { background: var(--accent); color: var(--white); }
        .btn-accent:hover { background: #d4850a; }
        .btn-success { background: var(--success); color: var(--white); }
        .btn-success:hover { background: #276749; }
        .btn-danger { background: var(--danger); color: var(--white); }
        .btn-danger:hover { background: #c53030; }
        .btn-outline { background: transparent; border: 1.5px solid var(--border); color: var(--text-dark); }
        .btn-outline:hover { border-color: var(--navy); color: var(--navy); }
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 7px; }

        /* Form styles */
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text-dark); margin-bottom: 6px; }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px;
            color: var(--text-dark);
            background: var(--white);
            transition: all 0.2s;
            outline: none;
        }
        .form-control:focus { border-color: var(--navy); box-shadow: 0 0 0 3px rgba(15,35,66,0.08); }
        .form-control::placeholder { color: #b0b8cc; }

        /* Alert */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-success { background: #f0fff4; border: 1px solid #c6f6d5; color: #276749; }
        .alert-error { background: #fff5f5; border: 1px solid #fed7d7; color: #c53030; }
        .alert-warning { background: #fffaf0; border: 1px solid #feebc8; color: #c05621; }
        .alert-info { background: #ebf8ff; border: 1px solid #bee3f8; color: #2c5282; }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state-icon { font-size: 48px; margin-bottom: 16px; }
        .empty-state h3 { font-size: 16px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px; }
        .empty-state p { font-size: 14px; }

        /* Grid layouts */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }

        /* Mobile hamburger */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            padding: 6px;
        }

        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .sidebar-toggle { display: block; }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .page-content { padding: 16px; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-row">
                <div class="brand-icon-sm">📚</div>
                <div class="brand-text">
                    <div class="brand-name-sm">SiPerpus</div>
                    <div class="brand-sub">Perpustakaan Digital</div>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu Utama</div>
            <?php foreach ($navItems as $item): ?>
            <a href="<?= $item['href'] ?>" 
               class="nav-item <?= $currentPage === $item['id'] ? 'active' : '' ?>">
                <span class="nav-icon"><?= $item['icon'] ?></span>
                <?= $item['label'] ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-user">
            <div class="user-card-side">
                <div class="user-row">
                    <div class="user-avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
                    <div class="user-info-side">
                        <div class="user-name-side"><?= htmlspecialchars($nama) ?></div>
                        <span class="user-role-badge" style="background:<?= $roleColor ?>22;color:<?= $roleColor ?>">
                            <?= $roleLabel ?>
                        </span>
                    </div>
                </div>
                <form method="POST" action="<?= $baseUrl ?>logout.php">
                    <button type="submit" class="btn-logout">🚪 Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main -->
    <div class="main-content">
        <header class="top-header">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
                <div>
                    <div class="page-title-header"><?= $pageTitle ?? 'Dashboard' ?></div>
                    <div class="page-subtitle-header"><?= $pageSubtitle ?? '' ?></div>
                </div>
            </div>
            <div class="header-right">
                <div class="header-date" id="liveDate"></div>
            </div>
        </header>
        <div class="page-content">