<?php
require_once '../../includes/config.php';
requireRole('kepala');
$conn = getConnection();

$status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$anggotaID = $_GET['anggota'] ?? '';

$sql = "SELECT tp.*, a.nama as nama_a, b.judul, b.kategori, p.nama as nama_p
        FROM transaksi_peminjaman tp
        JOIN anggota a ON tp.anggotaID=a.anggotaID
        JOIN buku b ON tp.barcode=b.barcode
        JOIN pustakawan p ON tp.pustakawanID=p.pustakawanID
        WHERE 1=1";

if ($status) $sql .= " AND tp.status='$status'";
if ($search) $sql .= " AND (a.nama LIKE '%$search%' OR b.judul LIKE '%$search%' OR tp.transaksiID LIKE '%$search%' OR tp.anggotaID LIKE '%$search%')";
if ($dateFrom) $sql .= " AND DATE(tp.created_at) >= '$dateFrom'";
if ($dateTo) $sql .= " AND DATE(tp.created_at) <= '$dateTo'";
if ($anggotaID) $sql .= " AND tp.anggotaID='$anggotaID'";
$sql .= " ORDER BY tp.created_at DESC";

$rows = $conn->query($sql);

// Aggregate stats for filtered result
$statsFiltered = $conn->query("
    SELECT COUNT(*) as total,
           SUM(tp.status='dipinjam') as dipinjam,
           SUM(tp.status='dikembalikan') as kembali,
           SUM(tp.status='terlambat') as terlambat,
           COALESCE(SUM(tp.denda),0) as total_denda
    FROM transaksi_peminjaman tp
    JOIN anggota a ON tp.anggotaID=a.anggotaID
    JOIN buku b ON tp.barcode=b.barcode
    WHERE 1=1
    " . ($status ? " AND tp.status='$status'" : "")
      . ($search ? " AND (a.nama LIKE '%$search%' OR b.judul LIKE '%$search%' OR tp.transaksiID LIKE '%$search%')" : "")
      . ($dateFrom ? " AND DATE(tp.created_at) >= '$dateFrom'" : "")
      . ($dateTo ? " AND DATE(tp.created_at) <= '$dateTo'" : "")
)->fetch_assoc();

// Anggota list for dropdown
$anggotaList = $conn->query("SELECT anggotaID, nama FROM anggota ORDER BY nama");

$pageTitle = 'Semua Riwayat Transaksi';
$pageSubtitle = 'Pantau seluruh aktivitas peminjaman & pengembalian';
include '../../includes/header.php';
?>

<!-- Filters -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header"><div class="card-title">🔍 Filter & Pencarian</div></div>
    <div class="card-body">
        <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;align-items:end">
            <div>
                <label class="form-label">Kata Kunci</label>
                <input type="text" name="q" class="form-control" placeholder="Nama, buku, ID..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div>
                <label class="form-label">Anggota</label>
                <select name="anggota" class="form-control">
                    <option value="">Semua Anggota</option>
                    <?php while ($a = $anggotaList->fetch_assoc()): ?>
                    <option value="<?= $a['anggotaID'] ?>" <?= $anggotaID===$a['anggotaID']?'selected':'' ?>><?= htmlspecialchars($a['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="dipinjam" <?= $status==='dipinjam'?'selected':'' ?>>Dipinjam</option>
                    <option value="dikembalikan" <?= $status==='dikembalikan'?'selected':'' ?>>Dikembalikan</option>
                    <option value="terlambat" <?= $status==='terlambat'?'selected':'' ?>>Terlambat</option>
                </select>
            </div>
            <div>
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="from" class="form-control" value="<?= $dateFrom ?>">
            </div>
            <div>
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="to" class="form-control" value="<?= $dateTo ?>">
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn btn-primary" style="flex:1">Filter</button>
                <a href="riwayat.php" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary of filtered -->
<div class="stats-grid" style="grid-template-columns:repeat(5,1fr);margin-bottom:20px">
    <div class="stat-card blue" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $statsFiltered['total'] ?></div><div class="stat-label-card">Total</div></div><div class="stat-icon-wrap blue">📋</div></div></div>
    <div class="stat-card blue" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $statsFiltered['dipinjam'] ?></div><div class="stat-label-card">Dipinjam</div></div><div class="stat-icon-wrap blue">📖</div></div></div>
    <div class="stat-card green" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $statsFiltered['kembali'] ?></div><div class="stat-label-card">Kembali</div></div><div class="stat-icon-wrap green">✅</div></div></div>
    <div class="stat-card red" style="margin:0"><div class="stat-top"><div><div class="stat-value"><?= $statsFiltered['terlambat'] ?></div><div class="stat-label-card">Terlambat</div></div><div class="stat-icon-wrap red">⚠️</div></div></div>
    <div class="stat-card orange" style="margin:0"><div class="stat-top"><div><div class="stat-value" style="font-size:15px"><?= formatRupiah($statsFiltered['total_denda']) ?></div><div class="stat-label-card">Total Denda</div></div><div class="stat-icon-wrap orange">💰</div></div></div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 Data Transaksi</div>
        <div style="font-size:13px;color:var(--text-muted)"><?= $rows->num_rows ?> data ditemukan</div>
    </div>
    <div class="card-body">
        <?php if ($rows->num_rows === 0): ?>
        <div class="empty-state">
            <div class="empty-state-icon">🔍</div>
            <h3>Tidak ada data</h3>
            <p>Coba ubah filter pencarian</p>
        </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>ID Transaksi</th><th>Anggota</th><th>Buku</th>
                        <th>Pustakawan</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th>
                        <th>Tgl Dikembalikan</th><th>Denda</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($r = $rows->fetch_assoc()): ?>
                    <tr>
                        <td style="color:var(--text-muted);font-size:13px"><?= $no++ ?></td>
                        <td style="font-family:monospace;font-size:12px;font-weight:600"><?= $r['transaksiID'] ?></td>
                        <td>
                            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama_a']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted)"><?= $r['anggotaID'] ?></div>
                        </td>
                        <td>
                            <div style="font-size:13px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted)"><?= $r['kategori'] ?> · <?= $r['barcode'] ?></div>
                        </td>
                        <td style="font-size:13px"><?= htmlspecialchars($r['nama_p']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_pinjam']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_kembali']) ?></td>
                        <td style="font-size:13px"><?= $r['tgl_dikembalikan'] ? formatTanggal($r['tgl_dikembalikan']) : '<span style="color:var(--text-muted)">-</span>' ?></td>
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

<?php $conn->close(); include '../../includes/footer.php'; ?>