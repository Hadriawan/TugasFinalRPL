<?php
require_once '../../includes/config.php';
requireRole('pustakawan');
$conn = getConnection();
$pusID = $_SESSION['user_id'];

$msg = '';
$msgType = '';
$anggotaData = null;
$bukuData = null;

// AJAX: verify anggota
if (isset($_GET['verify_anggota'])) {
    $id = trim($_GET['verify_anggota']);
    $stmt = $conn->prepare("SELECT * FROM anggota WHERE anggotaID=? AND status='aktif'");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    if ($r) {
        // Count active loans
        $rc = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$id' AND status='dipinjam'")->fetch_assoc();
        $r['aktif_pinjam'] = $rc['cnt'];
        $rd = $conn->query("SELECT COALESCE(SUM(denda),0) as d FROM transaksi_peminjaman WHERE anggotaID='$id' AND status='terlambat'")->fetch_assoc();
        $r['denda'] = $rd['d'];
        echo json_encode(['ok'=>true,'data'=>$r]);
    } else {
        echo json_encode(['ok'=>false,'msg'=>'Anggota tidak ditemukan atau tidak aktif']);
    }
    exit();
}

// AJAX: check buku
if (isset($_GET['check_buku'])) {
    $bc = trim($_GET['check_buku']);
    $stmt = $conn->prepare("SELECT * FROM buku WHERE barcode=?");
    $stmt->bind_param("s", $bc);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    if ($r) {
        echo json_encode(['ok'=>true,'data'=>$r]);
    } else {
        echo json_encode(['ok'=>false,'msg'=>'Buku dengan barcode ini tidak ditemukan']);
    }
    exit();
}

// POST: save transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $anggotaID = trim($_POST['anggotaID'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $tgl_pinjam = $_POST['tgl_pinjam'] ?? date('Y-m-d');
    $tgl_kembali = date('Y-m-d', strtotime($tgl_pinjam . ' +14 days'));

    // Validations
    $errors = [];

    // Check anggota exists & active
    $a = $conn->query("SELECT * FROM anggota WHERE anggotaID='$anggotaID' AND status='aktif'")->fetch_assoc();
    if (!$a) $errors[] = 'Anggota tidak valid atau tidak aktif';

    // Check max loans
    $rc = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND status='dipinjam'")->fetch_assoc();
    if ($rc['cnt'] >= 3) $errors[] = 'Anggota sudah mencapai batas maksimal pinjaman (3 buku)';

    // Check book exists & available
    $b = $conn->query("SELECT * FROM buku WHERE barcode='$barcode'")->fetch_assoc();
    if (!$b) $errors[] = 'Buku tidak ditemukan';
    elseif ($b['stok_tersedia'] < 1) $errors[] = 'Buku tidak tersedia (stok habis)';

    // Check not already borrowed same book by same member
    $dup = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND barcode='$barcode' AND status='dipinjam'")->fetch_assoc();
    if ($dup['cnt'] > 0) $errors[] = 'Anggota sudah meminjam buku ini';

    if (empty($errors)) {
        // Generate ID
        $r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman")->fetch_assoc();
        $trxID = 'TRX' . str_pad($r['cnt'] + 1, 3, '0', STR_PAD_LEFT);

        $conn->begin_transaction();
        try {
            // Insert transaction
            $stmt = $conn->prepare("INSERT INTO transaksi_peminjaman (transaksiID,anggotaID,barcode,pustakawanID,tgl_pinjam,tgl_kembali,status) VALUES (?,?,?,?,?,?,'dipinjam')");
            $stmt->bind_param("ssssss", $trxID, $anggotaID, $barcode, $pusID, $tgl_pinjam, $tgl_kembali);
            $stmt->execute();

            // Update stok
            $conn->query("UPDATE buku SET stok_tersedia=stok_tersedia-1 WHERE barcode='$barcode'");

            // Insert riwayat
            $detail = "Peminjaman buku: " . $b['judul'];
            $stmt2 = $conn->prepare("INSERT INTO riwayat_peminjaman (anggotaID,barcode,transaksiID,detail,status) VALUES (?,?,?,?,'dipinjam')");
            $stmt2->bind_param("ssss", $anggotaID, $barcode, $trxID, $detail);
            $stmt2->execute();

            $conn->commit();
            $msg = "✅ Peminjaman berhasil dicatat! ID Transaksi: <strong>$trxID</strong> · Jatuh tempo: <strong>" . formatTanggal($tgl_kembali) . "</strong>";
            $msgType = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $msg = 'Gagal menyimpan transaksi: ' . $e->getMessage();
            $msgType = 'error';
        }
    } else {
        $msg = implode('<br>', array_map(fn($e) => "⚠️ $e", $errors));
        $msgType = 'error';
    }
}

$pageTitle = 'Catat Peminjaman';
$pageSubtitle = 'Rekam transaksi peminjaman buku baru';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="grid-2">
    <!-- Form -->
    <div class="card">
        <div class="card-header"><div class="card-title">📋 Form Peminjaman</div></div>
        <div class="card-body">
            <form method="POST" id="formPinjam">
                <!-- Anggota -->
                <div class="form-group">
                    <label class="form-label">ID Anggota *</label>
                    <div style="display:flex;gap:8px">
                        <input type="text" name="anggotaID" id="anggotaID" class="form-control" 
                               placeholder="Scan atau ketik ID Anggota..." 
                               value="<?= htmlspecialchars($_POST['anggotaID'] ?? '') ?>" required>
                        <button type="button" class="btn btn-outline" onclick="verifyAnggota()">Verifikasi</button>
                    </div>
                    <div id="anggotaInfo" style="margin-top:10px"></div>
                </div>

                <!-- Buku -->
                <div class="form-group">
                    <label class="form-label">Barcode Buku *</label>
                    <div style="display:flex;gap:8px">
                        <input type="text" name="barcode" id="barcode" class="form-control" 
                               placeholder="Scan atau ketik barcode buku..." 
                               value="<?= htmlspecialchars($_POST['barcode'] ?? '') ?>" required>
                        <button type="button" class="btn btn-outline" onclick="checkBuku()">Cek</button>
                    </div>
                    <div id="bukuInfo" style="margin-top:10px"></div>
                </div>

                <!-- Date -->
                <div class="form-group">
                    <label class="form-label">Tanggal Pinjam *</label>
                    <input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px">
                        ⏰ Jatuh tempo otomatis dihitung 14 hari ke depan
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;font-size:15px" id="submitBtn">
                    ✅ Catat Peminjaman
                </button>
            </form>
        </div>
    </div>

    <!-- Info panel -->
    <div>
        <!-- Anggota detail -->
        <div class="card" style="margin-bottom:16px" id="cardAnggota" style="display:none">
            <div class="card-header"><div class="card-title">👤 Info Anggota</div></div>
            <div class="card-body" id="anggotaDetail">
                <div style="text-align:center;color:var(--text-muted);padding:20px;font-size:13px">
                    Masukkan ID anggota dan klik Verifikasi
                </div>
            </div>
        </div>

        <!-- Buku detail -->
        <div class="card" id="cardBuku">
            <div class="card-header"><div class="card-title">📚 Info Buku</div></div>
            <div class="card-body" id="bukuDetail">
                <div style="text-align:center;color:var(--text-muted);padding:20px;font-size:13px">
                    Scan atau masukkan barcode buku
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function verifyAnggota() {
    const id = document.getElementById('anggotaID').value.trim();
    if (!id) return alert('Masukkan ID anggota');
    
    fetch(`?verify_anggota=${encodeURIComponent(id)}`)
        .then(r => r.json())
        .then(data => {
            const div = document.getElementById('anggotaDetail');
            if (data.ok) {
                const d = data.data;
                const warningDenda = d.denda > 0 ? `<div style="background:#fff5f5;border:1px solid #fed7d7;border-radius:8px;padding:10px;font-size:12.5px;color:#c53030;margin-top:10px">⚠️ Denda belum dibayar: <strong>Rp ${parseInt(d.denda).toLocaleString('id-ID')}</strong></div>` : '';
                const warningKuota = d.aktif_pinjam >= 3 ? `<div style="background:#fff5f5;border:1px solid #fed7d7;border-radius:8px;padding:10px;font-size:12.5px;color:#c53030;margin-top:10px">❌ Kuota penuh: ${d.aktif_pinjam}/3 buku dipinjam</div>` : '';
                div.innerHTML = `
                    <div style="display:flex;gap:12px;align-items:flex-start">
                        <div style="width:44px;height:44px;background:linear-gradient(135deg,#e8a020,#d4850a);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700;color:white;flex-shrink:0">${d.nama.charAt(0)}</div>
                        <div style="flex:1">
                            <div style="font-weight:700;font-size:15px">${d.nama}</div>
                            <div style="color:var(--text-muted);font-size:12.5px">${d.anggotaID}</div>
                            <div style="margin-top:8px;display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:12.5px">
                                <div><span style="color:var(--text-muted)">Bergabung:</span> ${d.tgl_gabung}</div>
                                <div><span style="color:var(--text-muted)">Pinjaman aktif:</span> <strong>${d.aktif_pinjam}/3</strong></div>
                                <div><span style="color:var(--text-muted)">No. Telp:</span> ${d.no_telp}</div>
                            </div>
                        </div>
                    </div>
                    ${warningDenda}${warningKuota}
                `;
                document.getElementById('anggotaInfo').innerHTML = '<span style="color:var(--success);font-size:12.5px">✅ Anggota valid</span>';
            } else {
                div.innerHTML = `<div style="color:var(--danger);font-size:13px;padding:16px;text-align:center">❌ ${data.msg}</div>`;
                document.getElementById('anggotaInfo').innerHTML = `<span style="color:var(--danger);font-size:12.5px">❌ ${data.msg}</span>`;
            }
        });
}

function checkBuku() {
    const bc = document.getElementById('barcode').value.trim();
    if (!bc) return alert('Masukkan barcode buku');

    fetch(`?check_buku=${encodeURIComponent(bc)}`)
        .then(r => r.json())
        .then(data => {
            const div = document.getElementById('bukuDetail');
            if (data.ok) {
                const b = data.data;
                const available = b.stok_tersedia > 0;
                div.innerHTML = `
                    <div style="text-align:center;padding:12px 0">
                        <div style="font-size:40px">📗</div>
                    </div>
                    <div style="font-weight:700;font-size:15px;margin-bottom:4px">${b.judul}</div>
                    <div style="color:var(--text-muted);font-size:13px;margin-bottom:2px">✍️ ${b.penulis}</div>
                    <div style="color:var(--text-muted);font-size:13px;margin-bottom:12px">🏢 ${b.penerbit} · ${b.tahun_terbit}</div>
                    <div style="display:flex;justify-content:space-between;align-items:center;background:var(--bg);border-radius:8px;padding:10px">
                        <span style="font-size:13px;color:var(--text-muted)">Stok Tersedia</span>
                        <span style="font-weight:700;color:${available?'var(--success)':'var(--danger)'};font-size:16px">${b.stok_tersedia}/${b.stok_total}</span>
                    </div>
                    <div style="margin-top:8px">
                        <span class="badge ${available?'badge-tersedia':'badge-habis'}">${available?'✅ Tersedia':'❌ Habis'}</span>
                    </div>
                `;
                document.getElementById('bukuInfo').innerHTML = available 
                    ? '<span style="color:var(--success);font-size:12.5px">✅ Buku tersedia</span>'
                    : '<span style="color:var(--danger);font-size:12.5px">❌ Stok habis</span>';
            } else {
                div.innerHTML = `<div style="color:var(--danger);font-size:13px;padding:16px;text-align:center">❌ ${data.msg}</div>`;
                document.getElementById('bukuInfo').innerHTML = `<span style="color:var(--danger);font-size:12.5px">❌ ${data.msg}</span>`;
            }
        });
}

// Auto-verify on Enter
document.getElementById('anggotaID').addEventListener('keydown', e => { if (e.key==='Enter') { e.preventDefault(); verifyAnggota(); } });
document.getElementById('barcode').addEventListener('keydown', e => { if (e.key==='Enter') { e.preventDefault(); checkBuku(); } });
</script>

<?php $conn->close(); include '../../includes/footer.php'; ?>