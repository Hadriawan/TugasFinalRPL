<?php
require_once '../../includes/config.php';
requireRole('pustakawan');
$conn = getConnection();

$status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$date = $_GET['date'] ?? '';

$sql = "SELECT tp.*, a.nama as nama_a, b.judul, b.penulis, p.nama as nama_p
        FROM transaksi_peminjaman tp
        JOIN anggota a ON tp.anggotaID=a.anggotaID
        JOIN buku b ON tp.barcode=b.barcode
        JOIN pustakawan p ON tp.pustakawanID=p.pustakawanID
        WHERE 1=1";
if ($status) $sql .= " AND tp.status='$status'";
if ($search) $sql .= " AND (a.nama LIKE '%$search%' OR b.judul LIKE '%$search%' OR tp.transaksiID LIKE '%$search%')";
if ($date) $sql .= " AND DATE(tp.created_at)='$date'";
$sql .= " ORDER BY tp.created_at DESC";
$rows = $conn->query($sql);

$pageTitle = 'Riwayat Peminjaman';
$pageSubtitle = 'Semua transaksi peminjaman dan pengembalian';
include '../../includes/header.php';
?>

<!-- Filter -->
<div class="card" style="margin-bottom:20px">
    <div class="card-body-full">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <input type="text" name="q" class="form-control" placeholder="🔍 Cari anggota, buku, ID..." value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:200px">
            <input type="date" name="date" class="form-control" value="<?= $date ?>" style="width:160px">
            <select name="status" class="form-control" style="width:150px">
                <option value="">Semua Status</option>
                <option value="dipinjam" <?= $status==='dipinjam'?'selected':'' ?>>Dipinjam</option>
                <option value="dikembalikan" <?= $status==='dikembalikan'?'selected':'' ?>>Dikembalikan</option>
                <option value="terlambat" <?= $status==='terlambat'?'selected':'' ?>>Terlambat</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="riwayat.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">📋 Daftar Transaksi</div>
        <div style="color:var(--text-muted);font-size:13px"><?= $rows->num_rows ?> transaksi ditemukan</div>
    </div>
    <div class="card-body">
        <?php if ($rows->num_rows === 0): ?>
        <div class="empty-state"><div class="empty-state-icon">📭</div><h3>Tidak ada data</h3></div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>ID</th><th>Anggota</th><th>Buku</th><th>Pustakawan</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Denda</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php while ($r = $rows->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px"><?= $r['transaksiID'] ?></td>
                        <td>
                            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama_a']) ?></div>
                            <div style="color:var(--text-muted);font-size:11px"><?= $r['anggotaID'] ?></div>
                        </td>
                        <td>
                            <div style="font-size:13px;max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></div>
                            <div style="color:var(--text-muted);font-size:11px"><?= $r['barcode'] ?></div>
                        </td>
                        <td style="font-size:13px"><?= htmlspecialchars($r['nama_p']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_pinjam']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_kembali']) ?></td>
                        <td style="font-size:13px"><?= $r['tgl_dikembalikan'] ? formatTanggal($r['tgl_dikembalikan']) : '-' ?></td>
                        <td style="font-size:13px;color:<?= $r['denda']>0?'var(--danger)':'var(--text-muted)' ?>;font-weight:<?= $r['denda']>0?'700':'400' ?>">
                            <?= $r['denda'] > 0 ? formatRupiah($r['denda']) : '-' ?>
                        </td>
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
        <?php endif; ?>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>