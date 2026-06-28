<?php
require_once '../../includes/config.php';
requireRole('kepala');
$conn = getConnection();

$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $bc = trim($_POST['barcode']);
            $exist = $conn->query("SELECT barcode FROM buku WHERE barcode='$bc'")->num_rows;
            if ($exist) { $msg = 'Barcode sudah ada'; $msgType = 'error'; }
            else {
                $j=$_POST['judul'];$p=$_POST['penulis'];$pn=$_POST['penerbit'];
                $th=$_POST['tahun_terbit'];$st=(int)$_POST['stok'];$kat=$_POST['kategori'];$dsk=$_POST['deskripsi'];
                $stmt=$conn->prepare("INSERT INTO buku (barcode,judul,penulis,penerbit,tahun_terbit,stok_tersedia,stok_total,kategori,deskripsi) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssiiissi",$bc,$j,$p,$pn,$th,$st,$st,$kat,$dsk);
                // fix bind
                $stmt=$conn->prepare("INSERT INTO buku (barcode,judul,penulis,penerbit,tahun_terbit,stok_tersedia,stok_total,kategori,deskripsi) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssiiiss",$bc,$j,$p,$pn,$th,$st,$st,$kat,$dsk);
                $stmt->execute();
                $msg="✅ Buku ditambahkan"; $msgType='success';
            }
        } elseif ($_POST['action'] === 'delete') {
            $bc = $_POST['barcode'];
            // Check if borrowed
            $used = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE barcode='$bc' AND status='dipinjam'")->fetch_assoc()['c'];
            if ($used > 0) { $msg = '❌ Buku sedang dipinjam, tidak dapat dihapus'; $msgType = 'error'; }
            else {
                $conn->query("DELETE FROM riwayat_peminjaman WHERE barcode='$bc'");
                $conn->query("DELETE FROM buku WHERE barcode='$bc'");
                $msg = '✅ Buku berhasil dihapus'; $msgType = 'success';
            }
        }
    }
}

$search = trim($_GET['q'] ?? '');
$kat = $_GET['kat'] ?? '';
$sql = "SELECT b.*, (SELECT COUNT(*) FROM transaksi_peminjaman t WHERE t.barcode=b.barcode AND t.status='dipinjam') as sedang_dipinjam FROM buku b WHERE 1=1";
if ($search) $sql .= " AND (judul LIKE '%$search%' OR penulis LIKE '%$search%' OR barcode LIKE '%$search%')";
if ($kat) $sql .= " AND kategori='$kat'";
$sql .= " ORDER BY judul ASC";
$buku = $conn->query($sql);
$katList = $conn->query("SELECT DISTINCT kategori FROM buku ORDER BY kategori");

// Stats
$stats = $conn->query("SELECT COUNT(*) as total, SUM(stok_total) as st, SUM(stok_tersedia) as sa FROM buku")->fetch_assoc();

$pageTitle = 'Manajemen Koleksi Buku';
$pageSubtitle = 'Kelola seluruh koleksi perpustakaan';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px">
    <div class="stat-card blue" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label-card">Total Judul</div></div><div class="stat-icon-wrap blue">📚</div></div></div>
    <div class="stat-card green" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $stats['st'] ?></div><div class="stat-label-card">Total Eksemplar</div></div><div class="stat-icon-wrap green">📗</div></div></div>
    <div class="stat-card orange" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $stats['sa'] ?></div><div class="stat-label-card">Tersedia</div></div><div class="stat-icon-wrap orange">✅</div></div></div>
    <div class="stat-card red" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= ($stats['st']-$stats['sa']) ?></div><div class="stat-label-card">Sedang Dipinjam</div></div><div class="stat-icon-wrap red">📖</div></div></div>
</div>

<div class="grid-2" style="margin-bottom:20px">
    <!-- Add form -->
    <div class="card">
        <div class="card-header"><div class="card-title">➕ Tambah Buku Baru</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Barcode *</label>
                        <input type="text" name="barcode" class="form-control" placeholder="BK009" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" class="form-control" placeholder="2024" min="1900" max="2099">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Judul Buku *</label>
                    <input type="text" name="judul" class="form-control" placeholder="Judul lengkap buku" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Penulis *</label>
                        <input type="text" name="penulis" class="form-control" placeholder="Penulis" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Penerbit</label>
                        <input type="text" name="penerbit" class="form-control" placeholder="Penerbit">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-control">
                            <option>Teknologi</option><option>Komputer</option><option>Matematika</option>
                            <option>Sains</option><option>Manajemen</option><option>Sastra</option><option>Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah Stok</label>
                        <input type="number" name="stok" class="form-control" value="1" min="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="2" placeholder="Deskripsi singkat buku..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">➕ Tambah Buku</button>
            </form>
        </div>
    </div>

    <!-- Category chart -->
    <div class="card">
        <div class="card-header"><div class="card-title">📊 Distribusi Kategori</div></div>
        <div class="card-body">
            <canvas id="chartKat" height="250"></canvas>
        </div>
    </div>
</div>

<!-- Book list -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📚 Daftar Koleksi</div>
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="q" class="form-control" placeholder="🔍 Cari..." value="<?= htmlspecialchars($search) ?>" style="width:180px">
            <select name="kat" class="form-control" style="width:140px">
                <option value="">Semua Kat.</option>
                <?php $katList->data_seek(0); while ($k=$katList->fetch_assoc()): ?>
                <option value="<?= $k['kategori'] ?>" <?= $kat===$k['kategori']?'selected':'' ?>><?= $k['kategori'] ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Barcode</th><th>Judul</th><th>Penulis</th><th>Penerbit</th><th>Tahun</th><th>Kategori</th><th>Stok</th><th>Dipinjam</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($b=$buku->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px;font-weight:600"><?= $b['barcode'] ?></td>
                        <td style="max-width:160px">
                            <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($b['judul']) ?></div>
                        </td>
                        <td style="font-size:13px"><?= htmlspecialchars($b['penulis']) ?></td>
                        <td style="font-size:12.5px;color:var(--text-muted)"><?= $b['penerbit'] ?></td>
                        <td style="font-size:13px"><?= $b['tahun_terbit'] ?></td>
                        <td><span style="background:var(--bg);padding:3px 8px;border-radius:6px;font-size:11.5px"><?= $b['kategori'] ?></span></td>
                        <td style="font-weight:700;color:<?= $b['stok_tersedia']>0?'var(--success)':'var(--danger)' ?>"><?= $b['stok_tersedia'] ?>/<?= $b['stok_total'] ?></td>
                        <td style="font-size:13px;color:<?= $b['sedang_dipinjam']>0?'var(--info)':'var(--text-muted)' ?>;font-weight:<?= $b['sedang_dipinjam']>0?700:400 ?>"><?= $b['sedang_dipinjam'] ?></td>
                        <td><span class="badge <?= $b['stok_tersedia']>0?'badge-tersedia':'badge-habis' ?>"><?= $b['stok_tersedia']>0?'✅ Ada':'❌ Habis' ?></span></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Hapus buku ini?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="barcode" value="<?= $b['barcode'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
<?php
$katChartData = $conn->query("SELECT kategori, COUNT(*) as c FROM buku GROUP BY kategori ORDER BY c DESC");
$katL=[]; $katV=[];
while ($k=$katChartData->fetch_assoc()){ $katL[]=$k['kategori']; $katV[]=(int)$k['c']; }
?>
new Chart(document.getElementById('chartKat').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($katL) ?>,
        datasets: [{
            label: 'Jumlah Buku',
            data: <?= json_encode($katV) ?>,
            backgroundColor: ['#0f2342','#1a3a5c','#e8a020','#38a169','#3182ce','#e53e3e','#718096'],
            borderRadius: 6
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } }, y: { grid: { display: false } } }
    }
});
</script>

<?php $conn->close(); include '../../includes/footer.php'; ?>