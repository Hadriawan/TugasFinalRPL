<?php
require_once '../../includes/config.php';
requireRole('anggota');
$anggotaID = $_SESSION['user_id'];
$conn = getConnection();

$filter = $_GET['status'] ?? '';
$sql = "SELECT tp.*, b.judul, b.penulis FROM transaksi_peminjaman tp 
        JOIN buku b ON tp.barcode=b.barcode 
        WHERE tp.anggotaID='$anggotaID'";
if ($filter) $sql .= " AND tp.status='$filter'";
$sql .= " ORDER BY tp.tgl_pinjam DESC";
$rows = $conn->query($sql);

$pageTitle = 'Riwayat Peminjaman';
$pageSubtitle = 'Daftar semua transaksi peminjaman Anda';
include '../../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title">🕐 Riwayat Peminjaman</div>
        <div style="display:flex;gap:8px">
            <a href="?status=" class="btn btn-sm <?= !$filter ? 'btn-primary' : 'btn-outline' ?>">Semua</a>
            <a href="?status=dipinjam" class="btn btn-sm <?= $filter==='dipinjam' ? 'btn-primary' : 'btn-outline' ?>">Dipinjam</a>
            <a href="?status=dikembalikan" class="btn btn-sm <?= $filter==='dikembalikan' ? 'btn-primary' : 'btn-outline' ?>">Dikembalikan</a>
            <a href="?status=terlambat" class="btn btn-sm <?= $filter==='terlambat' ? 'btn-primary' : 'btn-outline' ?>">Terlambat</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($rows->num_rows === 0): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <h3>Belum ada riwayat</h3>
            <p>Tidak ada transaksi yang ditemukan</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID Transaksi</th><th>Buku</th><th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Denda</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $rows->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px"><?= $r['transaksiID'] ?></td>
                        <td>
                            <div style="font-weight:600"><?= htmlspecialchars($r['judul']) ?></div>
                            <div style="color:var(--text-muted);font-size:12px"><?= htmlspecialchars($r['penulis']) ?></div>
                        </td>
                        <td><?= formatTanggal($r['tgl_pinjam']) ?></td>
                        <td><?= formatTanggal($r['tgl_kembali']) ?></td>
                        <td><?= $r['tgl_dikembalikan'] ? formatTanggal($r['tgl_dikembalikan']) : '<span style="color:var(--text-muted)">-</span>' ?></td>
                        <td><?= $r['denda'] > 0 ? '<span style="color:var(--danger);font-weight:600">'.formatRupiah($r['denda']).'</span>' : '<span style="color:var(--text-muted)">-</span>' ?></td>
                        <td>
                            <?php
                            $badges = ['dipinjam'=>'badge-dipinjam 📖','dikembalikan'=>'badge-dikembalikan ✅','terlambat'=>'badge-terlambat ⏰'];
                            $labels = ['dipinjam'=>'Dipinjam','dikembalikan'=>'Dikembalikan','terlambat'=>'Terlambat'];
                            $cls = explode(' ', $badges[$r['status']] ?? 'badge-dipinjam 📖');
                            ?>
                            <span class="badge <?= $cls[0] ?>"><?= ($cls[1]??'').' '.($labels[$r['status']]??$r['status']) ?></span>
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