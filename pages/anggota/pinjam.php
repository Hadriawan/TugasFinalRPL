<?php
require_once '../../includes/config.php';
requireRole('anggota');
$conn = getConnection();

$anggotaID = $_SESSION['user_id'];
// Check active loans count
$r = $conn->query("SELECT COUNT(*) as cnt FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND status='dipinjam'")->fetch_assoc();
$aktifPinjam = $r['cnt'];

// Check unpaid fines
$r = $conn->query("SELECT COALESCE(SUM(denda),0) as total FROM transaksi_peminjaman WHERE anggotaID='$anggotaID' AND status='terlambat'")->fetch_assoc();
$dendaBelumBayar = $r['total'];

$pageTitle = 'Pinjam Buku';
$pageSubtitle = 'Informasi cara meminjam buku di perpustakaan';
include '../../includes/header.php';
?>

<?php if ($aktifPinjam >= 3): ?>
<div class="alert alert-error">⚠️ Anda telah mencapai batas maksimal peminjaman (3 buku). Kembalikan buku terlebih dahulu.</div>
<?php endif; ?>

<?php if ($dendaBelumBayar > 0): ?>
<div class="alert alert-warning">💰 Anda memiliki denda belum terbayar sebesar <?= formatRupiah($dendaBelumBayar) ?>. Harap lunasi ke pustakawan.</div>
<?php endif; ?>

<!-- Status card -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card blue">
        <div class="stat-top">
            <div>
                <div class="stat-value"><?= $aktifPinjam ?>/3</div>
                <div class="stat-label-card">Kuota Pinjam Terpakai</div>
            </div>
            <div class="stat-icon-wrap blue">📚</div>
        </div>
    </div>
    <div class="stat-card <?= $dendaBelumBayar > 0 ? 'red' : 'green' ?>">
        <div class="stat-top">
            <div>
                <div class="stat-value" style="font-size:20px"><?= formatRupiah($dendaBelumBayar) ?></div>
                <div class="stat-label-card">Denda Belum Dibayar</div>
            </div>
            <div class="stat-icon-wrap <?= $dendaBelumBayar > 0 ? 'red' : 'green' ?>">💰</div>
        </div>
    </div>
</div>

<!-- How to borrow -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div class="card-title">📋 Cara Meminjam Buku</div>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
            <?php
            $steps = [
                ['icon'=>'🔍','title'=>'1. Cari Buku','desc'=>'Temukan buku yang ingin dipinjam di katalog. Pastikan stok tersedia.'],
                ['icon'=>'📋','title'=>'2. Ambil Buku','desc'=>'Ambil buku dari rak dan bawa ke meja sirkulasi.'],
                ['icon'=>'🪪','title'=>'3. Serahkan Kartu','desc'=>'Serahkan kartu anggota dan buku kepada pustakawan.'],
                ['icon'=>'🖨️','title'=>'4. Scan Barcode','desc'=>'Pustakawan akan memindai kartu anggota dan barcode buku.'],
                ['icon'=>'✅','title'=>'5. Selesai','desc'=>'Transaksi tercatat. Bawa buku Anda! Jatuh tempo 14 hari.'],
            ];
            foreach ($steps as $s): ?>
            <div style="text-align:center;padding:20px;background:var(--bg);border-radius:12px">
                <div style="font-size:32px;margin-bottom:10px"><?= $s['icon'] ?></div>
                <div style="font-weight:700;font-size:14px;margin-bottom:6px;color:var(--navy)"><?= $s['title'] ?></div>
                <div style="font-size:12.5px;color:var(--text-muted);line-height:1.5"><?= $s['desc'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Rules -->
<div class="card">
    <div class="card-header"><div class="card-title">📜 Peraturan Peminjaman</div></div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div>
                <h4 style="color:var(--navy);margin-bottom:12px;font-size:14px">Ketentuan Umum</h4>
                <ul style="list-style:none;display:flex;flex-direction:column;gap:8px">
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>✅</span> Maksimal meminjam <strong>3 buku</strong> sekaligus</li>
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>✅</span> Masa pinjam <strong>14 hari</strong> dari tanggal pinjam</li>
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>✅</span> Buku harus dalam kondisi baik saat dikembalikan</li>
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>✅</span> Kartu anggota wajib dibawa saat meminjam</li>
                </ul>
            </div>
            <div>
                <h4 style="color:var(--danger);margin-bottom:12px;font-size:14px">Sanksi & Denda</h4>
                <ul style="list-style:none;display:flex;flex-direction:column;gap:8px">
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>⚠️</span> Terlambat: <strong>Rp 3.000</strong> per hari</li>
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>⚠️</span> Buku hilang: ganti buku + denda Rp 50.000</li>
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>⚠️</span> Buku rusak: biaya perbaikan ditanggung peminjam</li>
                    <li style="display:flex;gap:8px;font-size:13.5px"><span>⚠️</span> Denda belum lunas = tidak bisa meminjam</li>
                </ul>
            </div>
        </div>
        <div style="margin-top:16px;padding:14px;background:#ebf8ff;border-radius:10px;font-size:13px;color:#2c5282">
            ℹ️ Perpanjangan masa pinjam dapat dilakukan ke meja pustakawan, maksimal <strong>1 kali perpanjangan (7 hari)</strong>.
        </div>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>