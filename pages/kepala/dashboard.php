<?php
require_once '../../includes/config.php';
requireRole('kepala');
$conn = getConnection();

$today = date('Y-m-d');
$thisMonth = date('Y-m');

// Stats overview
$totalBuku = $conn->query("SELECT COUNT(*) as c FROM buku")->fetch_assoc()['c'];
$totalAnggota = $conn->query("SELECT COUNT(*) as c FROM anggota WHERE status='aktif'")->fetch_assoc()['c'];
$totalDipinjam = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE status='dipinjam'")->fetch_assoc()['c'];
$totalTerlambat = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE status='dipinjam' AND tgl_kembali < CURDATE()")->fetch_assoc()['c'];
$totalDenda = $conn->query("SELECT COALESCE(SUM(denda),0) as d FROM transaksi_peminjaman")->fetch_assoc()['d'];
$transaksiHariIni = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE DATE(created_at)='$today'")->fetch_assoc()['c'];
$transaksiBulanIni = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE DATE_FORMAT(created_at,'%Y-%m')='$thisMonth'")->fetch_assoc()['c'];
$bukuTersedia = $conn->query("SELECT SUM(stok_tersedia) as s FROM buku")->fetch_assoc()['s'];

// Chart data: transaksi per hari 7 hari terakhir
$chartDays = []; $chartValues = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $label = date('d/m', strtotime($d));
    $cnt = $conn->query("SELECT COUNT(*) as c FROM transaksi_peminjaman WHERE DATE(created_at)='$d'")->fetch_assoc()['c'];
    $chartDays[] = $label;
    $chartValues[] = (int)$cnt;
}

// Chart data: kategori buku
$katData = $conn->query("SELECT kategori, COUNT(*) as c FROM buku GROUP BY kategori ORDER BY c DESC");
$katLabels = []; $katVals = [];
while ($k = $katData->fetch_assoc()) { $katLabels[] = $k['kategori']; $katVals[] = (int)$k['c']; }

// Top borrowed books
$topBuku = $conn->query("SELECT b.judul, b.penulis, COUNT(*) as cnt FROM transaksi_peminjaman tp JOIN buku b ON tp.barcode=b.barcode GROUP BY tp.barcode ORDER BY cnt DESC LIMIT 5");

// Status distribution
$statDist = $conn->query("SELECT status, COUNT(*) as c FROM transaksi_peminjaman GROUP BY status");
$distData = ['dipinjam'=>0,'dikembalikan'=>0,'terlambat'=>0];
while ($d = $statDist->fetch_assoc()) $distData[$d['status']] = (int)$d['c'];

// Recent 5 transactions
$recentTrx = $conn->query("SELECT tp.*,a.nama as nama_a,b.judul,p.nama as nama_p FROM transaksi_peminjaman tp JOIN anggota a ON tp.anggotaID=a.anggotaID JOIN buku b ON tp.barcode=b.barcode JOIN pustakawan p ON tp.pustakawanID=p.pustakawanID ORDER BY tp.created_at DESC LIMIT 5");

$pageTitle = 'Dashboard Kepala Perpustakaan';
$pageSubtitle = 'Ringkasan & analisis sistem perpustakaan';
include '../../includes/header.php';
?>

<!-- Stats row 1 -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card blue">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalAnggota ?></div><div class="stat-label-card">Anggota Aktif</div></div>
            <div class="stat-icon-wrap blue">👥</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalBuku ?></div><div class="stat-label-card">Koleksi Buku</div></div>
            <div class="stat-icon-wrap green">📚</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalDipinjam ?></div><div class="stat-label-card">Sedang Dipinjam</div></div>
            <div class="stat-icon-wrap orange">📖</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalTerlambat ?></div><div class="stat-label-card">Terlambat</div></div>
            <div class="stat-icon-wrap red">⚠️</div>
        </div>
    </div>
</div>

<!-- Stats row 2 -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-top:0">
    <div class="stat-card blue">
        <div class="stat-top">
            <div><div class="stat-value"><?= $transaksiHariIni ?></div><div class="stat-label-card">Transaksi Hari Ini</div></div>
            <div class="stat-icon-wrap blue">📋</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-top">
            <div><div class="stat-value"><?= $transaksiBulanIni ?></div><div class="stat-label-card">Transaksi Bulan Ini</div></div>
            <div class="stat-icon-wrap green">📅</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-top">
            <div><div class="stat-value" style="font-size:20px"><?= formatRupiah($totalDenda) ?></div><div class="stat-label-card">Total Denda Terkumpul</div></div>
            <div class="stat-icon-wrap orange">💰</div>
        </div>
    </div>
</div>

<!-- Charts row -->
<div class="grid-2" style="margin-bottom:20px">
    <!-- Bar chart: transaksi 7 hari -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📈 Transaksi 7 Hari Terakhir</div>
        </div>
        <div class="card-body">
            <canvas id="chartTrx" height="200"></canvas>
        </div>
    </div>

    <!-- Donut chart: status transaksi -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🍩 Distribusi Status Transaksi</div>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:20px;align-items:center">
                <div style="flex:1;max-width:200px;margin:0 auto">
                    <canvas id="chartDonut" height="200"></canvas>
                </div>
                <div style="flex:1">
                    <?php
                    $donutItems = [
                        ['label'=>'Dipinjam','val'=>$distData['dipinjam'],'color'=>'#3182ce'],
                        ['label'=>'Dikembalikan','val'=>$distData['dikembalikan'],'color'=>'#38a169'],
                        ['label'=>'Terlambat','val'=>$distData['terlambat'],'color'=>'#e53e3e'],
                    ];
                    $total_trx = array_sum(array_column($donutItems,'val'));
                    foreach ($donutItems as $di): ?>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
                        <div style="width:12px;height:12px;border-radius:3px;background:<?= $di['color'] ?>;flex-shrink:0"></div>
                        <div style="flex:1">
                            <div style="font-size:13px;font-weight:600"><?= $di['label'] ?></div>
                            <div style="font-size:12px;color:var(--text-muted)"><?= $di['val'] ?> transaksi</div>
                        </div>
                        <div style="font-size:14px;font-weight:700;color:var(--text-dark)">
                            <?= $total_trx > 0 ? round($di['val']/$total_trx*100) : 0 ?>%
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bottom row -->
<div class="grid-2">
    <!-- Top books -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🏆 Buku Paling Banyak Dipinjam</div>
        </div>
        <div class="card-body">
            <?php $rank = 1; while ($b = $topBuku->fetch_assoc()): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
                <div style="width:28px;height:28px;border-radius:8px;background:<?= $rank===1?'var(--accent)':($rank===2?'#a0aec0':($rank===3?'#d4a472':'var(--bg)')) ?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:<?= $rank<=3?'white':'var(--text-muted)' ?>;flex-shrink:0">
                    <?= $rank ?>
                </div>
                <div style="flex:1;min-width:0">
                    <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($b['judul']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($b['penulis']) ?></div>
                </div>
                <div style="text-align:right">
                    <div style="font-weight:800;font-size:16px;color:var(--navy)"><?= $b['cnt'] ?>x</div>
                    <div style="font-size:11px;color:var(--text-muted)">dipinjam</div>
                </div>
            </div>
            <?php $rank++; endwhile; ?>
        </div>
    </div>

    <!-- Recent transactions -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🕐 Transaksi Terbaru</div>
            <a href="riwayat.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body">
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Anggota</th><th>Buku</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while ($r = $recentTrx->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama_a']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted)"><?= formatTanggal($r['tgl_pinjam']) ?></div>
                            </td>
                            <td style="font-size:12.5px;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></td>
                            <td>
                                <?php
                                $bc=['dipinjam'=>'badge-dipinjam','dikembalikan'=>'badge-dikembalikan','terlambat'=>'badge-terlambat'];
                                $lbl=['dipinjam'=>'📖','dikembalikan'=>'✅','terlambat'=>'⏰'];
                                ?>
                                <span class="badge <?= $bc[$r['status']] ?>"><?= $lbl[$r['status']].' '.ucfirst($r['status']) ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Bar chart: transaksi per hari
const ctxBar = document.getElementById('chartTrx').getContext('2d');
new Chart(ctxBar, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartDays) ?>,
        datasets: [{
            label: 'Transaksi',
            data: <?= json_encode($chartValues) ?>,
            backgroundColor: 'rgba(15,35,66,0.75)',
            borderRadius: 6,
            hoverBackgroundColor: '#e8a020'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(0,0,0,0.05)' } },
            x: { grid: { display: false } }
        }
    }
});

// Donut chart
const ctxDnt = document.getElementById('chartDonut').getContext('2d');
new Chart(ctxDnt, {
    type: 'doughnut',
    data: {
        labels: ['Dipinjam', 'Dikembalikan', 'Terlambat'],
        datasets: [{
            data: [<?= $distData['dipinjam'] ?>, <?= $distData['dikembalikan'] ?>, <?= $distData['terlambat'] ?>],
            backgroundColor: ['#3182ce','#38a169','#e53e3e'],
            borderWidth: 0,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});
</script>

<?php $conn->close(); include '../../includes/footer.php'; ?>