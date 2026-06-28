<?php
require_once '../../includes/config.php';
requireRole('pustakawan');
$conn = getConnection();

$msg = ''; $msgType = '';

// Add anggota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $r = $conn->query("SELECT COUNT(*) as c FROM anggota")->fetch_assoc();
    $newID = 'ANG' . str_pad($r['c'] + 1, 3, '0', STR_PAD_LEFT);
    $nama = $_POST['nama']; $alamat = $_POST['alamat']; $telp = $_POST['no_telp'];
    $pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $tgl = date('Y-m-d');
    $stmt = $conn->prepare("INSERT INTO anggota (anggotaID,nama,alamat,no_telp,tgl_gabung,password) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss",$newID,$nama,$alamat,$telp,$tgl,$pw);
    if ($stmt->execute()) { $msg = "✅ Anggota berhasil ditambahkan. ID: <strong>$newID</strong>"; $msgType = 'success'; }
    else { $msg = 'Gagal menambahkan anggota'; $msgType = 'error'; }
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT a.*, (SELECT COUNT(*) FROM transaksi_peminjaman t WHERE t.anggotaID=a.anggotaID AND t.status='dipinjam') as aktif FROM anggota a WHERE 1=1";
if ($search) $sql .= " AND (a.nama LIKE '%$search%' OR a.anggotaID LIKE '%$search%')";
$sql .= " ORDER BY a.tgl_gabung DESC";
$anggota = $conn->query($sql);

$pageTitle = 'Data Anggota';
$pageSubtitle = 'Kelola anggota perpustakaan';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="grid-2" style="margin-bottom:20px">
    <div class="card">
        <div class="card-header"><div class="card-title">➕ Daftarkan Anggota Baru</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group"><label class="form-label">Nama Lengkap *</label><input type="text" name="nama" class="form-control" placeholder="Nama anggota" required></div>
                <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"></textarea></div>
                <div class="form-group"><label class="form-label">No. Telepon</label><input type="text" name="no_telp" class="form-control" placeholder="08xx..."></div>
                <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" placeholder="Password login" required></div>
                <button type="submit" class="btn btn-primary" style="width:100%">➕ Daftarkan</button>
            </form>
        </div>
    </div>

    <div>
        <?php $totals = $conn->query("SELECT COUNT(*) as total, SUM(status='aktif') as aktif, SUM(status='nonaktif') as nonaktif FROM anggota")->fetch_assoc(); ?>
        <div class="stats-grid" style="grid-template-columns:1fr 1fr 1fr">
            <div class="stat-card blue" style="margin:0"><div class="stat-top"><div><div class="stat-value" style="font-size:24px"><?= $totals['total'] ?></div><div class="stat-label-card">Total</div></div><div class="stat-icon-wrap blue">👥</div></div></div>
            <div class="stat-card green" style="margin:0"><div class="stat-top"><div><div class="stat-value" style="font-size:24px"><?= $totals['aktif'] ?></div><div class="stat-label-card">Aktif</div></div><div class="stat-icon-wrap green">✅</div></div></div>
            <div class="stat-card red" style="margin:0"><div class="stat-top"><div><div class="stat-value" style="font-size:24px"><?= $totals['nonaktif'] ?></div><div class="stat-label-card">Non-aktif</div></div><div class="stat-icon-wrap red">❌</div></div></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">👥 Daftar Anggota</div>
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="q" class="form-control" placeholder="🔍 Cari nama/ID..." value="<?= htmlspecialchars($search) ?>" style="width:200px">
            <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>ID</th><th>Nama</th><th>No. Telp</th><th>Tgl Bergabung</th><th>Pinjaman Aktif</th><th>Status</th></tr></thead>
                <tbody>
                    <?php while ($r = $anggota->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px;font-weight:600"><?= $r['anggotaID'] ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#d4850a);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:white;flex-shrink:0"><?= strtoupper(substr($r['nama'],0,1)) ?></div>
                                <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama']) ?></div>
                            </div>
                        </td>
                        <td style="font-size:13px"><?= $r['no_telp'] ?: '-' ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_gabung']) ?></td>
                        <td style="font-weight:700;color:<?= $r['aktif']>0?'var(--info)':'var(--text-muted)' ?>"><?= $r['aktif'] ?>/3</td>
                        <td><span class="badge <?= $r['status']==='aktif'?'badge-aktif':'badge-nonaktif' ?>"><?= $r['status']==='aktif'?'✅ Aktif':'⛔ Non-aktif' ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>