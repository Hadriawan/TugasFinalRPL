<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'anggota') header('Location: pages/anggota/dashboard.php');
    elseif ($role === 'pustakawan') header('Location: pages/pustakawan/dashboard.php');
    elseif ($role === 'kepala') header('Location: pages/kepala/dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['user_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($id) || empty($password) || empty($role)) {
        $error = 'Semua field harus diisi.';
    } else {
        $conn = getConnection();
        $user = null;

        if ($role === 'anggota') {
            $stmt = $conn->prepare("SELECT * FROM anggota WHERE anggotaID = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            if ($user && $user['status'] === 'nonaktif') {
                $error = 'Akun Anda tidak aktif. Hubungi perpustakaan.';
                $user = null;
            }
        } elseif ($role === 'pustakawan') {
            $stmt = $conn->prepare("SELECT * FROM pustakawan WHERE pustakawanID = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        } elseif ($role === 'kepala') {
            $stmt = $conn->prepare("SELECT * FROM kepala_perpustakaan WHERE kepalaID = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        }

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $id;
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $role;
            $_SESSION['jabatan'] = $user['jabatan'] ?? null;

            $conn->close();

            if ($role === 'anggota') header('Location: pages/anggota/dashboard.php');
            elseif ($role === 'pustakawan') header('Location: pages/pustakawan/dashboard.php');
            elseif ($role === 'kepala') header('Location: pages/kepala/dashboard.php');
            exit();
        } else {
            if (empty($error)) $error = 'ID atau password salah.';
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiPerpus – Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --navy: #0f2342;
            --navy-mid: #1a3a5c;
            --accent: #e8a020;
            --accent-light: #f5c96a;
            --cream: #faf8f3;
            --white: #ffffff;
            --text-dark: #1a1a2e;
            --text-muted: #6b7897;
            --border: #dde3f0;
            --danger: #e53e3e;
            --success: #38a169;
            --card-shadow: 0 20px 60px rgba(15,35,66,0.15);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--navy);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Animated background */
        .bg-orbs {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.12;
            animation: orbFloat 8s ease-in-out infinite;
        }
        .orb-1 { width: 500px; height: 500px; background: var(--accent); top: -150px; left: -100px; animation-delay: 0s; }
        .orb-2 { width: 400px; height: 400px; background: #4a90d9; bottom: -100px; right: -100px; animation-delay: 3s; }
        .orb-3 { width: 300px; height: 300px; background: #7c5cbf; top: 50%; left: 50%; animation-delay: 5s; }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(20px, -30px) scale(1.05); }
        }

        /* Grid pattern */
        .bg-grid {
            position: fixed;
            inset: 0;
            background-image: 
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            z-index: 0;
        }

        /* Main container */
        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 1000px;
            min-height: 580px;
            margin: 20px;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            position: relative;
            z-index: 1;
        }

        /* Left panel */
        .left-panel {
            flex: 1;
            background: linear-gradient(145deg, var(--navy-mid), #0a1628);
            padding: 50px 44px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 250px;
            height: 250px;
            background: var(--accent);
            opacity: 0.08;
            border-radius: 50%;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: var(--accent);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .brand-name {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            color: var(--white);
            letter-spacing: -0.5px;
        }

        .brand-tagline {
            font-size: 12px;
            color: rgba(255,255,255,0.45);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .left-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 40px 0;
        }

        .left-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            color: var(--white);
            line-height: 1.2;
            margin-bottom: 16px;
        }

        .left-content h1 span {
            color: var(--accent);
        }

        .left-content p {
            color: rgba(255,255,255,0.55);
            font-size: 15px;
            line-height: 1.7;
            max-width: 280px;
        }

        /* Feature pills */
        .feature-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 36px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.7);
            font-size: 13px;
        }

        .feature-dot {
            width: 7px;
            height: 7px;
            background: var(--accent);
            border-radius: 50%;
            flex-shrink: 0;
        }

        .stats-row {
            display: flex;
            gap: 24px;
        }

        .stat-item {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 12px;
        }

        .stat-number {
            font-size: 22px;
            font-weight: 700;
            color: var(--accent);
        }

        .stat-label {
            font-size: 11px;
            color: rgba(255,255,255,0.4);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Right panel - form */
        .right-panel {
            flex: 1;
            background: var(--cream);
            padding: 50px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header {
            margin-bottom: 36px;
        }

        .form-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-header p {
            color: var(--text-muted);
            font-size: 14px;
        }

        /* Role tabs */
        .role-tabs {
            display: flex;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 28px;
            gap: 2px;
        }

        .role-tab {
            flex: 1;
            padding: 9px 6px;
            border: none;
            background: transparent;
            border-radius: 9px;
            cursor: pointer;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--text-muted);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .role-tab.active {
            background: var(--navy);
            color: var(--white);
            box-shadow: 0 2px 8px rgba(15,35,66,0.25);
        }

        /* Form fields */
        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 7px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 16px;
            pointer-events: none;
        }

        .form-input {
            width: 100%;
            padding: 13px 14px 13px 42px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px;
            color: var(--text-dark);
            background: var(--white);
            transition: all 0.2s;
            outline: none;
        }

        .form-input:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(15,35,66,0.08);
        }

        .form-input::placeholder { color: #b0b8cc; }

        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 15px;
            padding: 0;
        }

        /* Error */
        .alert-error {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            color: var(--danger);
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Submit btn */
        .btn-login {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            color: var(--white);
            border: none;
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            letter-spacing: 0.3px;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
            margin-top: 6px;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(15,35,66,0.3);
        }

        .btn-login:active { transform: translateY(0); }

        .btn-login::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, transparent, rgba(232,160,32,0.15));
        }

        /* Hint */
        .login-hint {
            margin-top: 20px;
            padding: 14px;
            background: rgba(232,160,32,0.08);
            border: 1px solid rgba(232,160,32,0.2);
            border-radius: 10px;
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        .login-hint strong { color: var(--navy); }

        @media (max-width: 768px) {
            .login-wrapper { flex-direction: column; max-width: 420px; }
            .left-panel { padding: 32px 28px; min-height: auto; }
            .left-content h1 { font-size: 28px; }
            .stats-row { display: none; }
            .right-panel { padding: 32px 28px; }
        }
    </style>
</head>
<body>
    <div class="bg-orbs">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>
    <div class="bg-grid"></div>

    <div class="login-wrapper">
        <!-- Left Panel -->
        <div class="left-panel">
            <div class="brand">
                <div class="brand-icon">📚</div>
                <div>
                    <div class="brand-name">SiPerpus</div>
                    <div class="brand-tagline">Sistem Perpustakaan Digital</div>
                </div>
            </div>

            <div class="left-content">
                <h1>Kelola <span>Perpustakaan</span> Lebih Cerdas</h1>
                <p>Platform manajemen peminjaman buku yang terintegrasi untuk anggota, pustakawan, dan kepala perpustakaan.</p>
                <div class="feature-list">
                    <div class="feature-item"><div class="feature-dot"></div> Peminjaman & pengembalian buku real-time</div>
                    <div class="feature-item"><div class="feature-dot"></div> Riwayat transaksi lengkap dan akurat</div>
                    <div class="feature-item"><div class="feature-dot"></div> Laporan harian & bulanan otomatis</div>
                    <div class="feature-item"><div class="feature-dot"></div> Notifikasi denda dan jatuh tempo</div>
                </div>
            </div>

            <div class="stats-row">
                <div class="stat-item">
                    <div class="stat-number">500+</div>
                    <div class="stat-label">Koleksi Buku</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">1.2K</div>
                    <div class="stat-label">Anggota</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">98%</div>
                    <div class="stat-label">Kepuasan</div>
                </div>
            </div>
        </div>

        <!-- Right Panel -->
        <div class="right-panel">
            <div class="form-header">
                <h2>Selamat Datang 👋</h2>
                <p>Masuk ke akun Anda untuk melanjutkan</p>
            </div>

            <?php if ($error): ?>
            <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <!-- Role tabs -->
                <div class="role-tabs">
                    <button type="button" class="role-tab active" onclick="setRole('anggota', this)">
                        👤 Anggota
                    </button>
                    <button type="button" class="role-tab" onclick="setRole('pustakawan', this)">
                        📋 Pustakawan
                    </button>
                    <button type="button" class="role-tab" onclick="setRole('kepala', this)">
                        🏛️ Kepala
                    </button>
                </div>
                <input type="hidden" name="role" id="roleInput" value="anggota">

                <div class="form-group">
                    <label class="form-label" id="idLabel">ID Anggota</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🪪</span>
                        <input type="text" name="user_id" class="form-input" id="userIdInput"
                               placeholder="Contoh: ANG001" required
                               value="<?= htmlspecialchars($_POST['user_id'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" class="form-input" id="pwInput"
                               placeholder="Masukkan password" required>
                        <button type="button" class="toggle-pw" onclick="togglePw()">👁️</button>
                    </div>
                </div>

                <button type="submit" class="btn-login">Masuk ke Sistem →</button>
            </form>

            <div class="login-hint">
                💡 <strong>Demo:</strong> Gunakan ID <strong>ANG001</strong> / <strong>PUS001</strong> / <strong>KEP001</strong> dengan password <strong>password</strong>
            </div>
        </div>
    </div>

    <script>
        const roleLabels = {
            anggota: { label: 'ID Anggota', placeholder: 'Contoh: ANG001' },
            pustakawan: { label: 'ID Pustakawan', placeholder: 'Contoh: PUS001' },
            kepala: { label: 'ID Kepala Perpustakaan', placeholder: 'Contoh: KEP001' }
        };

        function setRole(role, el) {
            document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
            el.classList.add('active');
            document.getElementById('roleInput').value = role;
            const cfg = roleLabels[role];
            document.getElementById('idLabel').textContent = cfg.label;
            document.getElementById('userIdInput').placeholder = cfg.placeholder;
            document.getElementById('userIdInput').value = '';
        }

        function togglePw() {
            const input = document.getElementById('pwInput');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        // Set active tab from POST
        const roleVal = '<?= htmlspecialchars($_POST['role'] ?? 'anggota') ?>';
        if (roleVal !== 'anggota') {
            const tabs = document.querySelectorAll('.role-tab');
            tabs.forEach(t => t.classList.remove('active'));
            if (roleVal === 'pustakawan') { tabs[1].classList.add('active'); setRole('pustakawan', tabs[1]); }
            if (roleVal === 'kepala') { tabs[2].classList.add('active'); setRole('kepala', tabs[2]); }
        }
    </script>
</body>
</html>