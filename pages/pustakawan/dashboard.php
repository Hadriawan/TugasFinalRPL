<?php
require_once '../../includes/config.php';
requireRole('pustakawan');
$conn = getConnection();
$pusID = $_SESSION['user_id'];

// Stats today
$today = date('Y-m-d');
$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE DATE(created_at)='$today'")->fetch_assoc();
$transaksiHari = $r['cnt'];

$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE status='dipinjam'")->fetch_assoc();
$totalAktif = $r['cnt'];

$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE status='terlambat'")->fetch_assoc();
$totalTerlambat = $r['cnt'];

$r = $conn->query("SELECT COUNT(*) as cnt FROM anggota WHERE status='aktif'")->fetch_assoc();
$totalAnggota = $r['cnt'];

// Recent transactions
$recent = $conn->query("
    SELECT tp.*, a.nama as nama_anggota, b.judul
    FROM transaksi_peminjaman tp
    JOIN anggota a ON tp.anggotaID=a.anggotaID
    JOIN buku b ON tp.barcode=b.barcode
    ORDER BY tp.created_at DESC LIMIT 8
");

// Overdue books
$overdue = $conn->query("
    SELECT tp.*, a.nama as nama_anggota, b.judul,
           DATEDIFF(CURDATE(), tp.tgl_kembali) as hari_terlambat
    FROM transaksi_peminjaman tp
    JOIN anggota a ON tp.anggotaID=a.anggotaID
    JOIN buku b ON tp.barcode=b.barcode
    WHERE tp.status='dipinjam' AND tp.tgl_kembali < CURDATE()
    ORDER BY tp.tgl_kembali ASC LIMIT 5
");

$pageTitle = 'Dashboard Pustakawan';
$pageSubtitle = 'Ringkasan aktivitas hari ini';
include '../../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-top">
            <div><div class="stat-value"><?= $transaksiHari ?></div><div class="stat-label-card">Transaksi Hari Ini</div></div>
            <div class="stat-icon-wrap blue">📋</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalAktif ?></div><div class="stat-label-card">Buku Dipinjam</div></div>
            <div class="stat-icon-wrap green">📖</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalTerlambat ?></div><div class="stat-label-card">Terlambat</div></div>
            <div class="stat-icon-wrap red">⚠️</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-top">
            <div><div class="stat-value"><?= $totalAnggota ?></div><div class="stat-label-card">Anggota Aktif</div></div>
            <div class="stat-icon-wrap orange">👥</div>
        </div>
    </div>
</div>

<!-- Quick actions -->
<div style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap">
    <a href="catat_pinjam.php" class="btn btn-primary" style="font-size:14px;padding:12px 20px">➕ Catat Peminjaman Baru</a>
    <a href="pengembalian.php" class="btn btn-success" style="font-size:14px;padding:12px 20px">↩️ Proses Pengembalian</a>
</div>

<div class="grid-2" style="margin-bottom:20px">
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
                        <?php while ($r = $recent->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama_anggota']) ?></div>
                                <div style="color:var(--text-muted);font-size:11px"><?= $r['anggotaID'] ?></div>
                            </td>
                            <td style="font-size:13px;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></td>
                            <td>
                                <?php
                                $bc = ['dipinjam'=>'badge-dipinjam','dikembalikan'=>'badge-dikembalikan','terlambat'=>'badge-terlambat'];
                                $lbl = ['dipinjam'=>'📖 Dipinjam','dikembalikan'=>'✅ Kembali','terlambat'=>'⏰ Terlambat'];
                                ?>
                                <span class="badge <?= $bc[$r['status']] ?>"><?= $lbl[$r['status']] ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Overdue -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">⚠️ Buku Terlambat Dikembalikan</div>
        </div>
        <div class="card-body">
            <?php if ($overdue->num_rows === 0): ?>
            <div class="empty-state" style="padding:30px 20px">
                <div class="empty-state-icon">🎉</div>
                <h3>Tidak ada buku terlambat</h3>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Anggota</th><th>Buku</th><th>Terlambat</th></tr></thead>
                    <tbody>
                        <?php while ($r = $overdue->fetch_assoc()): ?>
                        <tr>
                            <td style="font-size:13px"><?= htmlspecialchars($r['nama_anggota']) ?></td>
                            <td style="font-size:13px;max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></td>
                            <td><span style="color:var(--danger);font-weight:700;font-size:13px">+<?= $r['hari_terlambat'] ?> hari</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>