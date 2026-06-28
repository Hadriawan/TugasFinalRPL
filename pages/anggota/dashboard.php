<?php
require_once '../../includes/config.php';
requireRole('anggota');

$anggotaID = $_SESSION['user_id'];
$conn = getConnection();

// Stats
$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND status='dipinjam'")->fetch_assoc();
$sedangDipinjam = $r['cnt'];

$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND status='dikembalikan'")->fetch_assoc();
$sudahKembali = $r['cnt'];

$r = $conn->query("SELECT COALESCE(SUM(denda),0) as total FROM transaksi_peminjaman WHERE anggotaID='$anggotaID'")->fetch_assoc();
$totalDenda = $r['total'];

$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND status='terlambat'")->fetch_assoc();
$terlambat = $r['cnt'];

// Active loans
$aktivPinjam = $conn->query("
    SELECT tp.*, b.judul, b.penulis, b.barcode as buku_barcode,
           DATEDIFF(tp.tgl_kembali, CURDATE()) as sisa_hari
    FROM transaksi_peminjaman tp
    JOIN buku b ON tp.barcode = b.barcode
    WHERE tp.anggotaID='$anggotaID' AND tp.status='dipinjam'
    ORDER BY tp.tgl_kembali ASC
    LIMIT 5
");

$pageTitle = 'Dashboard';
$pageSubtitle = 'Selamat datang, ' . $_SESSION['nama'];
include '../../includes/header.php';
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-top">
            <div>
                <div class="stat-value"><?= $sedangDipinjam ?></div>
                <div class="stat-label-card">Sedang Dipinjam</div>
            </div>
            <div class="stat-icon-wrap blue">📖</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-top">
            <div>
                <div class="stat-value"><?= $sudahKembali ?></div>
                <div class="stat-label-card">Sudah Dikembalikan</div>
            </div>
            <div class="stat-icon-wrap green">✅</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-top">
            <div>
                <div class="stat-value"><?= $terlambat ?></div>
                <div class="stat-label-card">Terlambat</div>
            </div>
            <div class="stat-icon-wrap red">⚠️</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-top">
            <div>
                <div class="stat-value"><?= formatRupiah($totalDenda) ?></div>
                <div class="stat-label-card">Total Denda</div>
            </div>
            <div class="stat-icon-wrap orange">💰</div>
        </div>
    </div>
</div>

<!-- Active Loans -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div class="card-title">📚 Pinjaman Aktif</div>
        <a href="riwayat.php" class="btn btn-outline btn-sm">Lihat Semua</a>
    </div>
    <div class="card-body">
        <?php if ($aktivPinjam->num_rows === 0): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <h3>Tidak ada pinjaman aktif</h3>
            <p>Anda belum meminjam buku apapun saat ini</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Sisa Hari</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $aktivPinjam->fetch_assoc()): 
                        $sisa = $row['sisa_hari'];
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600"><?= htmlspecialchars($row['judul']) ?></div>
                            <div style="color:var(--text-muted);font-size:12px"><?= htmlspecialchars($row['penulis']) ?> · <?= $row['buku_barcode'] ?></div>
                        </td>
                        <td><?= formatTanggal($row['tgl_pinjam']) ?></td>
                        <td><?= formatTanggal($row['tgl_kembali']) ?></td>
                        <td>
                            <?php if ($sisa < 0): ?>
                                <span style="color:var(--danger);font-weight:700"><?= abs($sisa) ?> hari terlambat</span>
                            <?php elseif ($sisa <= 3): ?>
                                <span style="color:var(--warning);font-weight:700"><?= $sisa ?> hari lagi</span>
                            <?php else: ?>
                                <span style="color:var(--success)"><?= $sisa ?> hari lagi</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-dipinjam">📖 Dipinjam</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Info -->
<div class="card">
    <div class="card-body-full">
        <div style="display:flex;align-items:center;gap:12px;padding:14px;background:#fffaf0;border:1px solid #feebc8;border-radius:10px">
            <span style="font-size:24px">💡</span>
            <div>
                <div style="font-weight:600;color:#c05621;margin-bottom:2px">Info Peminjaman</div>
                <div style="font-size:13px;color:#7b341e">Masa pinjam: <strong>14 hari</strong> · Denda keterlambatan: <strong>Rp 3.000/hari</strong> · Maks. pinjam: <strong>3 buku</strong></div>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
include '../../includes/footer.php';
?>