<?php
require_once '../../includes/config.php';
requireRole('kepala');
$conn = getConnection();

$kepalaID = $_SESSION['user_id'];
$jenis = $_GET['jenis'] ?? 'harian';
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$bulan = $_GET['bulan'] ?? date('Y-m');

$msg = ''; $msgType = '';

// Generate & save report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $j = $_POST['jenis_laporan'];
    $periode = $j === 'harian' ? $_POST['tgl_laporan'] : $_POST['bln_laporan'];
    $r = $conn->query("SELECT COUNT(*) as c FROM laporan")->fetch_assoc();
    $lapID = 'LAP' . str_pad($r['c']+1,3,'0',STR_PAD_LEFT);
    $stmt = $conn->prepare("INSERT INTO laporan (laporanID,kepalaID,jenis,periode) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss",$lapID,$kepalaID,$j,$periode);
    $stmt->execute();
    $msg = "✅ Laporan $j berhasil dibuat. ID: <strong>$lapID</strong>";
    $msgType = 'success';
}

// Load data based on filter
if ($jenis === 'harian') {
    $filterDate = $tanggal;
    $rows = $conn->query("
        SELECT tp.*, a.nama as nama_a, b.judul, b.penulis, p.nama as nama_p
        FROM transaksi_peminjaman tp
        JOIN anggota a ON tp.anggotaID=a.anggotaID
        JOIN buku b ON tp.barcode=b.barcode
        JOIN pustakawan p ON tp.pustakawanID=p.pustakawanID
        WHERE DATE(tp.created_at)='$filterDate'
        ORDER BY tp.created_at ASC
    ");
    $summary = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(status='dipinjam') as dipinjam,
            SUM(status='dikembalikan') as kembali,
            SUM(status='terlambat') as terlambat,
            COALESCE(SUM(denda),0) as total_denda
        FROM transaksi_peminjaman
        WHERE DATE(created_at)='$filterDate'
    ")->fetch_assoc();
    $periodeLabel = 'Tanggal ' . formatTanggal($filterDate);
} else {
    $filterMonth = $bulan;
    $rows = $conn->query("
        SELECT tp.*, a.nama as nama_a, b.judul, b.penulis, p.nama as nama_p
        FROM transaksi_peminjaman tp
        JOIN anggota a ON tp.anggotaID=a.anggotaID
        JOIN buku b ON tp.barcode=b.barcode
        JOIN pustakawan p ON tp.pustakawanID=p.pustakawanID
        WHERE DATE_FORMAT(tp.created_at,'%Y-%m')='$filterMonth'
        ORDER BY tp.created_at DESC
    ");
    $summary = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(status='dipinjam') as dipinjam,
            SUM(status='dikembalikan') as kembali,
            SUM(status='terlambat') as terlambat,
            COALESCE(SUM(denda),0) as total_denda
        FROM transaksi_peminjaman
        WHERE DATE_FORMAT(created_at,'%Y-%m')='$filterMonth'
    ")->fetch_assoc();
    $bln = explode('-', $filterMonth);
    $monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $periodeLabel = 'Bulan ' . $monthNames[(int)$bln[1]] . ' ' . $bln[0];
}

// Chart: daily trend for monthly view
$chartData = [];
if ($jenis === 'bulanan') {
    $daysInMonth = date('t', strtotime($bulan.'-01'));
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dt = $bulan . '-' . str_pad($d,2,'0',STR_PAD_LEFT);
        $c = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE DATE(created_at)='$dt'")->fetch_assoc()['c'];
        $chartData[] = (int)$c;
    }
}

// History of generated reports
$laporanHistory = $conn->query("SELECT l.*, k.nama as nama_k FROM laporan l JOIN kepala_perpustakaan k ON l.kepalaID=k.kepalaID ORDER BY l.tgl_generate DESC LIMIT 10");

$pageTitle = 'Laporan Peminjaman';
$pageSubtitle = 'Rekapitulasi data peminjaman harian & bulanan';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<!-- Filter tabs -->
<div style="display:flex;gap:0;margin-bottom:20px;background:var(--white);border:1.5px solid var(--border);border-radius:12px;padding:4px;width:fit-content">
    <a href="?jenis=harian&tanggal=<?= $tanggal ?>" 
       class="btn <?= $jenis==='harian'?'btn-primary':'btn-outline' ?>" 
       style="border:none;border-radius:9px">📅 Laporan Harian</a>
    <a href="?jenis=bulanan&bulan=<?= $bulan ?>" 
       class="btn <?= $jenis==='bulanan'?'btn-primary':'btn-outline' ?>" 
       style="border:none;border-radius:9px">📆 Laporan Bulanan</a>
</div>

<!-- Filter form -->
<div class="card" style="margin-bottom:20px">
    <div class="card-body-full">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
            <input type="hidden" name="jenis" value="<?= $jenis ?>">
            <?php if ($jenis === 'harian'): ?>
            <div>
                <label class="form-label">Pilih Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= $tanggal ?>" style="width:200px">
            </div>
            <?php else: ?>
            <div>
                <label class="form-label">Pilih Bulan</label>
                <input type="month" name="bulan" class="form-control" value="<?= $bulan ?>" style="width:200px">
            </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">🔍 Tampilkan Laporan</button>
            <form method="POST" style="display:inline">
                <input type="hidden" name="jenis_laporan" value="<?= $jenis ?>">
                <?php if ($jenis==='harian'): ?>
                <input type="hidden" name="tgl_laporan" value="<?= $tanggal ?>">
                <?php else: ?>
                <input type="hidden" name="bln_laporan" value="<?= $bulan ?>">
                <?php endif; ?>
                <button type="submit" name="generate" class="btn btn-accent">💾 Simpan Laporan</button>
            </form>
            <button onclick="window.print()" type="button" class="btn btn-outline">🖨️ Cetak</button>
        </form>
    </div>
</div>

<!-- Summary cards -->
<div style="margin-bottom:6px;font-size:13px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">
    RINGKASAN <?= strtoupper($jenis) ?> — <?= $periodeLabel ?>
</div>
<div class="stats-grid" style="grid-template-columns:repeat(5,1fr);margin-bottom:24px">
    <div class="stat-card blue" style="margin:0">
        <div class="stat-top"><div><div class="stat-value"><?= $summary['total'] ?></div><div class="stat-label-card">Total Transaksi</div></div><div class="stat-icon-wrap blue">📋</div></div>
    </div>
    <div class="stat-card blue" style="margin:0">
        <div class="stat-top"><div><div class="stat-value"><?= $summary['dipinjam'] ?></div><div class="stat-label-card">Dipinjam</div></div><div class="stat-icon-wrap blue">📖</div></div>
    </div>
    <div class="stat-card green" style="margin:0">
        <div class="stat-top"><div><div class="stat-value"><?= $summary['kembali'] ?></div><div class="stat-label-card">Dikembalikan</div></div><div class="stat-icon-wrap green">✅</div></div>
    </div>
    <div class="stat-card red" style="margin:0">
        <div class="stat-top"><div><div class="stat-value"><?= $summary['terlambat'] ?></div><div class="stat-label-card">Terlambat</div></div><div class="stat-icon-wrap red">⚠️</div></div>
    </div>
    <div class="stat-card orange" style="margin:0">
        <div class="stat-top"><div><div class="stat-value" style="font-size:16px"><?= formatRupiah($summary['total_denda']) ?></div><div class="stat-label-card">Total Denda</div></div><div class="stat-icon-wrap orange">💰</div></div>
    </div>
</div>

<?php if ($jenis === 'bulanan' && !empty($chartData)): ?>
<!-- Monthly trend chart -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div class="card-title">📈 Tren Peminjaman — <?= $periodeLabel ?></div>
    </div>
    <div class="card-body">
        <canvas id="chartBulanan" height="100"></canvas>
    </div>
</div>
<?php endif; ?>

<!-- Detail table -->
<div class="card" style="margin-bottom:20px" id="printable">
    <div class="card-header">
        <div class="card-title">📋 Detail Transaksi — <?= $periodeLabel ?></div>
        <div style="font-size:13px;color:var(--text-muted)"><?= $rows->num_rows ?> transaksi</div>
    </div>
    <div class="card-body">
        <?php if ($rows->num_rows === 0): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <h3>Tidak ada transaksi</h3>
            <p>Belum ada data untuk periode <?= $periodeLabel ?></p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>ID Transaksi</th><th>Anggota</th><th>Buku</th>
                        <th>Pustakawan</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th>
                        <th>Tgl Kembali</th><th>Denda</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($r = $rows->fetch_assoc()): ?>
                    <tr>
                        <td style="color:var(--text-muted);font-size:13px"><?= $no++ ?></td>
                        <td style="font-family:monospace;font-size:12px"><?= $r['transaksiID'] ?></td>
                        <td>
                            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama_a']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted)"><?= $r['anggotaID'] ?></div>
                        </td>
                        <td>
                            <div style="font-size:13px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted)"><?= $r['barcode'] ?></div>
                        </td>
                        <td style="font-size:13px"><?= htmlspecialchars($r['nama_p']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_pinjam']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_kembali']) ?></td>
                        <td style="font-size:13px"><?= $r['tgl_dikembalikan'] ? formatTanggal($r['tgl_dikembalikan']) : '-' ?></td>
                        <td style="font-size:13px;font-weight:<?= $r['denda']>0?700:400 ?>;color:<?= $r['denda']>0?'var(--danger)':'var(--text-muted)' ?>">
                            <?= $r['denda']>0 ? formatRupiah($r['denda']) : '-' ?>
                        </td>
                        <td>
                            <?php
                            $bc=['dipinjam'=>'badge-dipinjam','dikembalikan'=>'badge-dikembalikan','terlambat'=>'badge-terlambat'];
                            $lbl=['dipinjam'=>'📖 Dipinjam','dikembalikan'=>'✅ Kembali','terlambat'=>'⏰ Terlambat'];
                            ?>
                            <span class="badge <?= $bc[$r['status']] ?>"><?= $lbl[$r['status']] ?></span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Laporan history -->
<div class="card">
    <div class="card-header"><div class="card-title">📁 Riwayat Laporan Tersimpan</div></div>
    <div class="card-body">
        <?php if ($laporanHistory->num_rows === 0): ?>
        <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:13px">Belum ada laporan tersimpan</div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>ID Laporan</th><th>Jenis</th><th>Periode</th><th>Dibuat Oleh</th><th>Tgl Generate</th></tr></thead>
                <tbody>
                    <?php while ($l = $laporanHistory->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px;font-weight:600"><?= $l['laporanID'] ?></td>
                        <td><span class="badge <?= $l['jenis']==='harian'?'badge-dipinjam':'badge-dikembalikan' ?>"><?= $l['jenis']==='harian'?'📅 Harian':'📆 Bulanan' ?></span></td>
                        <td style="font-size:13px"><?= $l['periode'] ?></td>
                        <td style="font-size:13px"><?= htmlspecialchars($l['nama_k']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($l['tgl_generate']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<?php if ($jenis === 'bulanan' && !empty($chartData)): ?>
<script>
const daysInMonth = <?= $daysInMonth ?? 30 ?>;
const labels = Array.from({length: daysInMonth}, (_, i) => i + 1);
new Chart(document.getElementById('chartBulanan').getContext('2d'), {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Transaksi',
            data: <?= json_encode($chartData) ?>,
            borderColor: '#0f2342',
            backgroundColor: 'rgba(15,35,66,0.08)',
            borderWidth: 2.5,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#e8a020',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.04)' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
<?php endif; ?>

<style>
@media print {
    .sidebar, .top-header, form, .btn, .role-tabs, #chartBulanan, .stats-grid { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .page-content { padding: 0 !important; }
    #printable { box-shadow: none !important; border: 1px solid #ccc; }
}
</style>

<?php $conn->close(); include '../../includes/footer.php'; ?>