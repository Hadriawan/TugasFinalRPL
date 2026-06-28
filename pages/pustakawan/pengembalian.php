<?php
require_once '../../includes/config.php';
requireRole('pustakawan');
$conn = getConnection();

$msg = ''; $msgType = '';

// AJAX search transaksi
if (isset($_GET['find_trx'])) {
    $id = trim($_GET['find_trx']);
    $stmt = $conn->prepare("SELECT tp.*, a.nama as nama_anggota, b.judul, b.penulis FROM transaksi_peminjaman tp JOIN anggota a ON tp.anggotaID=a.anggotaID JOIN buku b ON tp.barcode=b.barcode WHERE (tp.transaksiID=? OR a.anggotaID=?) AND tp.status='dipinjam'");
    $stmt->bind_param("ss",$id,$id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$r) {
        $r['denda_hitung'] = hitungDenda($r['tgl_kembali']);
        $r['hari_terlambat'] = max(0, (strtotime(date('Y-m-d')) - strtotime($r['tgl_kembali'])) / 86400);
    }
    echo json_encode(['ok'=>true,'data'=>$rows]);
    exit();
}

// POST: process return
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trxID = trim($_POST['transaksiID'] ?? '');
    $tgl_kembali_jatuh = $_POST['tgl_kembali_jatuh'] ?? '';

    $trx = $conn->query("SELECT * FROM transaksi_peminjaman WHERE transaksiID='$trxID' AND status='dipinjam'")->fetch_assoc();
    if (!$trx) {
        $msg = 'Transaksi tidak ditemukan atau sudah dikembalikan';
        $msgType = 'error';
    } else {
        $today = date('Y-m-d');
        $denda = hitungDenda($trx['tgl_kembali'], $today);
        $status = $denda > 0 ? 'terlambat' : 'dikembalikan';

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE transaksi_peminjaman SET status=?, tgl_dikembalikan=?, denda=? WHERE transaksiID=?");
            $stmt->bind_param("ssds", $status, $today, $denda, $trxID);
            $stmt->execute();

            $conn->query("UPDATE buku SET stok_tersedia=stok_tersedia+1 WHERE barcode='{$trx['barcode']}'");

            // Update riwayat
            $detail = "Pengembalian buku" . ($denda > 0 ? " - Denda: Rp ".number_format($denda,0,',','.') : "");
            $stmt2 = $conn->prepare("INSERT INTO riwayat_peminjaman (anggotaID,barcode,transaksiID,detail,status) VALUES (?,?,?,?,?)");
            $stmt2->bind_param("sssss", $trx['anggotaID'], $trx['barcode'], $trxID, $detail, $status);
            $stmt2->execute();

            $conn->commit();

            $msg = "✅ Pengembalian berhasil!" . ($denda > 0 ? " Denda: <strong>" . formatRupiah($denda) . "</strong>" : " Tidak ada denda.");
            $msgType = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $msg = 'Gagal: ' . $e->getMessage();
            $msgType = 'error';
        }
    }
}

$pageTitle = 'Pengembalian Buku';
$pageSubtitle = 'Proses pengembalian buku dari anggota';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="grid-2">
    <!-- Search -->
    <div class="card">
        <div class="card-header"><div class="card-title">🔍 Cari Transaksi</div></div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">ID Transaksi atau ID Anggota</label>
                <div style="display:flex;gap:8px">
                    <input type="text" id="searchInput" class="form-control" placeholder="TRX001 atau ANG001...">
                    <button class="btn btn-primary" onclick="findTrx()">Cari</button>
                </div>
            </div>
            <div id="searchResult"></div>
        </div>
    </div>

    <!-- Process form -->
    <div class="card" id="returnCard">
        <div class="card-header"><div class="card-title">↩️ Proses Pengembalian</div></div>
        <div class="card-body">
            <div style="text-align:center;color:var(--text-muted);padding:30px;font-size:13px">
                Cari transaksi di sebelah kiri, lalu pilih buku yang dikembalikan
            </div>
        </div>
    </div>
</div>

<!-- All active loans table -->
<div class="card" style="margin-top:20px">
    <div class="card-header"><div class="card-title">📋 Semua Pinjaman Aktif</div></div>
    <div class="card-body">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>ID Transaksi</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php
                    $actives = $conn->query("SELECT tp.*,a.nama as nama_a,b.judul FROM transaksi_peminjaman tp JOIN anggota a ON tp.anggotaID=a.anggotaID JOIN buku b ON tp.barcode=b.barcode WHERE tp.status='dipinjam' ORDER BY tp.tgl_kembali ASC");
                    while ($r = $actives->fetch_assoc()):
                        $isLate = strtotime(date('Y-m-d')) > strtotime($r['tgl_kembali']);
                    ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px"><?= $r['transaksiID'] ?></td>
                        <td>
                            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($r['nama_a']) ?></div>
                            <div style="color:var(--text-muted);font-size:11px"><?= $r['anggotaID'] ?></div>
                        </td>
                        <td style="font-size:13px;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['judul']) ?></td>
                        <td style="font-size:13px"><?= formatTanggal($r['tgl_pinjam']) ?></td>
                        <td style="font-size:13px;color:<?= $isLate?'var(--danger)':'inherit' ?>;font-weight:<?= $isLate?'700':'400' ?>"><?= formatTanggal($r['tgl_kembali']) ?></td>
                        <td>
                            <?php if ($isLate): ?>
                                <?php $hl = ceil((strtotime(date('Y-m-d'))-strtotime($r['tgl_kembali']))/86400); ?>
                                <span class="badge badge-terlambat">⚠️ +<?= $hl ?> hari</span>
                            <?php else: ?>
                                <span class="badge badge-dipinjam">📖 Dipinjam</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Konfirmasi pengembalian buku ini?')">
                                <input type="hidden" name="transaksiID" value="<?= $r['transaksiID'] ?>">
                                <button type="submit" class="btn btn-success btn-sm">↩️ Kembalikan</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function findTrx() {
    const q = document.getElementById('searchInput').value.trim();
    if (!q) return;
    
    fetch(`?find_trx=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            const div = document.getElementById('searchResult');
            const card = document.getElementById('returnCard').querySelector('.card-body');
            if (!data.data || data.data.length === 0) {
                div.innerHTML = '<div style="color:var(--danger);font-size:13px;margin-top:8px">❌ Tidak ada pinjaman aktif ditemukan</div>';
                return;
            }
            let html = '<div style="margin-top:8px;display:flex;flex-direction:column;gap:8px">';
            data.data.forEach(d => {
                const isLate = d.hari_terlambat > 0;
                html += `
                    <div style="border:1.5px solid var(--border);border-radius:10px;padding:12px;cursor:pointer" onclick="selectTrx('${d.transaksiID}','${d.judul}','${d.nama_anggota}',${d.denda_hitung})">
                        <div style="font-weight:700;font-size:13px">${d.judul}</div>
                        <div style="color:var(--text-muted);font-size:12px">${d.nama_anggota} · ${d.transaksiID}</div>
                        ${isLate ? `<div style="color:var(--danger);font-size:12px;font-weight:600;margin-top:4px">⚠️ Terlambat ${d.hari_terlambat} hari · Denda: Rp ${parseInt(d.denda_hitung).toLocaleString('id-ID')}</div>` : '<div style="color:var(--success);font-size:12px;margin-top:4px">✅ Tepat waktu</div>'}
                    </div>`;
            });
            html += '</div>';
            div.innerHTML = html;
        });
}

function selectTrx(id, judul, anggota, denda) {
    const card = document.getElementById('returnCard').querySelector('.card-body');
    const isLate = denda > 0;
    card.innerHTML = `
        <div style="margin-bottom:16px;padding:14px;background:var(--bg);border-radius:10px">
            <div style="font-weight:700;font-size:15px;margin-bottom:4px">${judul}</div>
            <div style="color:var(--text-muted);font-size:13px">${anggota} · ${id}</div>
            ${isLate ? `<div style="color:var(--danger);font-weight:700;font-size:14px;margin-top:8px">💰 Denda: Rp ${parseInt(denda).toLocaleString('id-ID')}</div>` : '<div style="color:var(--success);font-size:13px;margin-top:8px">✅ Tidak ada denda</div>'}
        </div>
        <form method="POST" onsubmit="return confirm('Konfirmasi pengembalian buku ini? Denda Rp ${parseInt(denda).toLocaleString('id-ID')}')">
            <input type="hidden" name="transaksiID" value="${id}">
            <button type="submit" class="btn btn-success" style="width:100%;padding:14px;font-size:15px">↩️ Konfirmasi Pengembalian</button>
        </form>
    `;
}
</script>

<?php $conn->close(); include '../../includes/footer.php'; ?>