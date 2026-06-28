<?php
require_once '../../includes/config.php';
requireRole('kepala');
$conn = getConnection();

$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $r = $conn->query("SELECT COUNT(*) as c FROM pustakawan")->fetch_assoc();
        $newID = 'PUS' . str_pad($r['c']+1,3,'0',STR_PAD_LEFT);
        $nama=$_POST['nama'];$jbt=$_POST['jabatan'];
        $pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt=$conn->prepare("INSERT INTO pustakawan (pustakawanID,nama,jabatan,password) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss",$newID,$nama,$jbt,$pw);
        $stmt->execute();
        $msg="✅ Pustakawan ditambahkan. ID: <strong>$newID</strong>"; $msgType='success';
    } elseif ($_POST['action'] === 'delete') {
        $id = $_POST['pustakawanID'];
        // Check if has transactions
        $used = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE pustakawanID='$id'")->fetch_assoc()['c'];
        if ($used > 0) { $msg='❌ Pustakawan memiliki riwayat transaksi, tidak dapat dihapus'; $msgType='error'; }
        else { $conn->query("DELETE FROM pustakawan WHERE pustakawanID='$id'"); $msg='✅ Data pustakawan dihapus'; $msgType='success'; }
    }
}

$pus = $conn->query("SELECT p.*, 
    (SELECT COUNT(*) FROM transaksi_peminjaman t WHERE t.pustakawanID=p.pustakawanID) as total_trx,
    (SELECT COUNT(*) FROM transaksi_peminjaman t WHERE t.pustakawanID=p.pustakawanID AND DATE(t.created_at)=CURDATE()) as trx_hari
    FROM pustakawan p ORDER BY p.nama");

$pageTitle = 'Manajemen Pustakawan';
$pageSubtitle = 'Kelola data pustakawan perpustakaan';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="grid-2" style="margin-bottom:20px">
    <!-- Add form -->
    <div class="card">
        <div class="card-header"><div class="card-title">➕ Tambah Pustakawan</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group"><label class="form-label">Nama Lengkap *</label><input type="text" name="nama" class="form-control" placeholder="Nama pustakawan" required></div>
                <div class="form-group">
                    <label class="form-label">Jabatan</label>
                    <select name="jabatan" class="form-control">
                        <option>Pustakawan</option>
                        <option>Pustakawan Senior</option>
                        <option>Kepala Divisi Layanan</option>
                        <option>Staf Sirkulasi</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" placeholder="Password login" required></div>
                <button type="submit" class="btn btn-primary" style="width:100%">➕ Tambah Pustakawan</button>
            </form>
        </div>
    </div>

    <!-- Stats -->
    <div class="card">
        <div class="card-header"><div class="card-title">📊 Performa Pustakawan (Hari Ini)</div></div>
        <div class="card-body">
            <?php
            $perfData = $conn->query("SELECT p.nama, p.pustakawanID, COUNT(t.transaksiID) as trx FROM pustakawan p LEFT JOIN transaksi_peminjaman t ON p.pustakawanID=t.pustakawanID AND DATE(t.created_at)=CURDATE() GROUP BY p.pustakawanID ORDER BY trx DESC");
            $maxTrx = 1;
            $perfRows = [];
            while ($pr=$perfData->fetch_assoc()) { $perfRows[]=$pr; if($pr['trx']>$maxTrx) $maxTrx=$pr['trx']; }
            foreach ($perfRows as $pr):
                $pct = $maxTrx > 0 ? ($pr['trx']/$maxTrx*100) : 0;
            ?>
            <div style="margin-bottom:14px">
                <div style="display:flex;justify-content:space-between;margin-bottom:5px">
                    <span style="font-size:13px;font-weight:600"><?= htmlspecialchars($pr['nama']) ?></span>
                    <span style="font-size:13px;font-weight:700;color:var(--navy)"><?= $pr['trx'] ?> transaksi</span>
                </div>
                <div style="height:8px;background:var(--bg);border-radius:4px;overflow:hidden">
                    <div style="width:<?= $pct ?>%;height:100%;background:linear-gradient(90deg,var(--navy),var(--accent));border-radius:4px;transition:width 0.5s"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Pustakawan list -->
<div class="card">
    <div class="card-header"><div class="card-title">👤 Daftar Pustakawan</div></div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
            <?php $pus->data_seek(0); while ($p=$pus->fetch_assoc()): ?>
            <div style="border:1.5px solid var(--border);border-radius:14px;padding:20px;background:var(--white);transition:box-shadow 0.15s"
                 onmouseover="this.style.boxShadow='var(--card-shadow-hover)'"
                 onmouseout="this.style.boxShadow=''">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
                    <div style="width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,var(--navy),var(--navy-mid));display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;color:white;flex-shrink:0">
                        <?= strtoupper(substr($p['nama'],0,1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:15px"><?= htmlspecialchars($p['nama']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)"><?= $p['jabatan'] ?></div>
                        <div style="font-family:monospace;font-size:11px;color:var(--accent);font-weight:600"><?= $p['pustakawanID'] ?></div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px">
                    <div style="background:var(--bg);border-radius:8px;padding:10px;text-align:center">
                        <div style="font-size:20px;font-weight:800;color:var(--navy)"><?= $p['total_trx'] ?></div>
                        <div style="font-size:11px;color:var(--text-muted)">Total Transaksi</div>
                    </div>
                    <div style="background:<?= $p['trx_hari']>0?'#fffaf0':'var(--bg)' ?>;border-radius:8px;padding:10px;text-align:center">
                        <div style="font-size:20px;font-weight:800;color:<?= $p['trx_hari']>0?'var(--accent)':'var(--text-dark)' ?>"><?= $p['trx_hari'] ?></div>
                        <div style="font-size:11px;color:var(--text-muted)">Hari Ini</div>
                    </div>
                </div>
                <form method="POST" onsubmit="return confirm('Hapus pustakawan ini?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="pustakawanID" value="<?= $p['pustakawanID'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" style="width:100%">🗑️ Hapus Akun</button>
                </form>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>