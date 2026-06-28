<?php
require_once '../../includes/config.php';
requireRole('kepala');
$conn = getConnection();

$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'toggle_status') {
        $id = $_POST['anggotaID'];
        $cur = $conn->query("SELECT status FROM anggota WHERE anggotaID='$id'")->fetch_assoc()['status'];
        $newStatus = $cur === 'aktif' ? 'nonaktif' : 'aktif';
        $conn->query("UPDATE anggota SET status='$newStatus' WHERE anggotaID='$id'");
        $msg = "✅ Status anggota diubah menjadi $newStatus"; $msgType = 'success';
    } elseif ($_POST['action'] === 'add') {
        $r = $conn->query("SELECT COUNT(*) as c FROM anggota")->fetch_assoc();
        $newID = 'ANG' . str_pad($r['c']+1,3,'0',STR_PAD_LEFT);
        $nama=$_POST['nama'];$alamat=$_POST['alamat'];$telp=$_POST['no_telp'];
        $pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $tgl = date('Y-m-d');
        $stmt=$conn->prepare("INSERT INTO anggota (anggotaID,nama,alamat,no_telp,tgl_gabung,password) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssss",$newID,$nama,$alamat,$telp,$tgl,$pw);
        $stmt->execute();
        $msg="✅ Anggota terdaftar. ID: <strong>$newID</strong>"; $msgType='success';
    }
}

$search = trim($_GET['q'] ?? '');
$filterStatus = $_GET['status'] ?? '';

$sql = "SELECT a.*, 
        (SELECT COUNT(*) FROM transaksi_peminjaman t WHERE t.anggotaID=a.anggotaID AND t.status='dipinjam') as aktif_pinjam,
        (SELECT COUNT(*) FROM transaksi_peminjaman t WHERE t.anggotaID=a.anggotaID) as total_pinjam,
        (SELECT COALESCE(SUM(denda),0) FROM transaksi_peminjaman t WHERE t.anggotaID=a.anggotaID) as total_denda
        FROM anggota a WHERE 1=1";
if ($search) $sql .= " AND (a.nama LIKE '%$search%' OR a.anggotaID LIKE '%$search%' OR a.no_telp LIKE '%$search%')";
if ($filterStatus) $sql .= " AND a.status='$filterStatus'";
$sql .= " ORDER BY a.tgl_gabung DESC";
$anggota = $conn->query($sql);

$totals = $conn->query("SELECT COUNT(*) as t, SUM(status='aktif') as a, SUM(status='nonaktif') as n FROM anggota")->fetch_assoc();

$pageTitle = 'Manajemen Anggota';
$pageSubtitle = 'Kelola data anggota perpustakaan';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
    <div class="stat-card blue" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $totals['t'] ?></div><div class="stat-label-card">Total Anggota</div></div><div class="stat-icon-wrap blue">👥</div></div></div>
    <div class="stat-card green" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $totals['a'] ?></div><div class="stat-label-card">Aktif</div></div><div class="stat-icon-wrap green">✅</div></div></div>
    <div class="stat-card red" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $totals['n'] ?></div><div class="stat-label-card">Non-aktif</div></div><div class="stat-icon-wrap red">⛔</div></div></div>
</div>

<div class="grid-2" style="margin-bottom:20px">
    <!-- Add form -->
    <div class="card">
        <div class="card-header"><div class="card-title">➕ Daftarkan Anggota Baru</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group"><label class="form-label">Nama Lengkap *</label><input type="text" name="nama" class="form-control" placeholder="Nama anggota" required></div>
                <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"></textarea></div>
                <div class="form-group"><label class="form-label">No. Telepon</label><input type="text" name="no_telp" class="form-control" placeholder="08xx..."></div>
                <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" placeholder="Buat password login" required></div>
                <button type="submit" class="btn btn-primary" style="width:100%">➕ Daftarkan Anggota</button>
            </form>
        </div>
    </div>

    <!-- Quick stats per anggota -->
    <div class="card">
        <div class="card-header"><div class="card-title">💰 Anggota Denda Terbesar</div></div>
        <div class="card-body">
            <?php
            $topDenda = $conn->query("SELECT a.nama, a.anggotaID, COALESCE(SUM(t.denda),0) as total_d FROM anggota a LEFT JOIN transaksi_peminjaman t ON a.anggotaID=t.anggotaID GROUP BY a.anggotaID ORDER BY total_d DESC LIMIT 5");
            while ($d=$topDenda->fetch_assoc()): ?>
            <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border)">
                <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#d4850a);display:flex;align-items:center;justify-content:center;font-weight:700;color:white;font-size:14px;flex-shrink:0"><?= strtoupper(substr($d['nama'],0,1)) ?></div>
                <div style="flex:1">
                    <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($d['nama']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= $d['anggotaID'] ?></div>
                </div>
                <div style="font-weight:700;font-size:14px;color:<?= $d['total_d']>0?'var(--danger)':'var(--text-muted)' ?>"><?= formatRupiah($d['total_d']) ?></div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<!-- Anggota table -->
<div class="card">
    <div class="card-header">
        <div class="card-title">👥 Daftar Anggota</div>
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="q" class="form-control" placeholder="🔍 Cari nama/ID..." value="<?= htmlspecialchars($search) ?>" style="width:200px">
            <select name="status" class="form-control" style="width:140px">
                <option value="">Semua</option>
                <option value="aktif" <?= $filterStatus==='aktif'?'selected':'' ?>>Aktif</option>
                <option value="nonaktif" <?= $filterStatus==='nonaktif'?'selected':'' ?>>Non-aktif</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Filter</button>
            <a href="anggota.php" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
    <div class="card-body">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>ID</th><th>Nama</th><th>No. Telp</th><th>Alamat</th><th>Tgl Bergabung</th><th>Aktif Pinjam</th><th>Total Pinjam</th><th>Total Denda</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($a=$anggota->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px;font-weight:600"><?= $a['anggotaID'] ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--navy),var(--navy-mid));display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:white;flex-shrink:0"><?= strtoupper(substr($a['nama'],0,1)) ?></div>
                                <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($a['nama']) ?></div>
                            </div>
                        </td>
                        <td style="font-size:13px"><?= $a['no_telp']?:'-' ?></td>
                        <td style="font-size:12.5px;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text-muted)"><?= htmlspecialchars($a['alamat']?:'-') ?></td>
                        <td style="font-size:13px"><?= formatTanggal($a['tgl_gabung']) ?></td>
                        <td style="font-weight:700;color:<?= $a['aktif_pinjam']>0?'var(--info)':'var(--text-muted)' ?>"><?= $a['aktif_pinjam'] ?>/3</td>
                        <td style="font-size:13px"><?= $a['total_pinjam'] ?>x</td>
                        <td style="font-size:13px;font-weight:<?= $a['total_denda']>0?700:400 ?>;color:<?= $a['total_denda']>0?'var(--danger)':'var(--text-muted)' ?>"><?= $a['total_denda']>0?formatRupiah($a['total_denda']):'-' ?></td>
                        <td><span class="badge <?= $a['status']==='aktif'?'badge-aktif':'badge-nonaktif' ?>"><?= $a['status']==='aktif'?'✅ Aktif':'⛔ Non-aktif' ?></span></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="anggotaID" value="<?= $a['anggotaID'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm" onclick="return confirm('Ubah status anggota ini?')">
                                    <?= $a['status']==='aktif'?'🚫 Nonaktifkan':'✅ Aktifkan' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>