<?php
require_once '../../includes/config.php';
requireRole('anggota');
$conn = getConnection();

$search = trim($_GET['q'] ?? '');
$kategori = $_GET['kat'] ?? '';

$sql = "SELECT * FROM buku WHERE 1=1";
if ($search) $sql .= " AND (judul LIKE '%$search%' OR penulis LIKE '%$search%' OR barcode LIKE '%$search%')";
if ($kategori) $sql .= " AND kategori='$kategori'";
$sql .= " ORDER BY judul ASC";
$buku = $conn->query($sql);

$kategoriList = $conn->query("SELECT DISTINCT kategori FROM buku ORDER BY kategori");

$pageTitle = 'Katalog Buku';
$pageSubtitle = 'Temukan buku yang ingin Anda baca';
include '../../includes/header.php';
?>

<!-- Search bar -->
<div class="card" style="margin-bottom:20px">
    <div class="card-body-full">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap">
            <input type="text" name="q" class="form-control" placeholder="🔍 Cari judul, penulis, atau barcode..." 
                   value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:200px">
            <select name="kat" class="form-control" style="width:160px">
                <option value="">Semua Kategori</option>
                <?php while ($k = $kategoriList->fetch_assoc()): ?>
                <option value="<?= $k['kategori'] ?>" <?= $kategori===$k['kategori']?'selected':'' ?>><?= $k['kategori'] ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            <a href="katalog.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Book grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px">
    <?php while ($b = $buku->fetch_assoc()): ?>
    <div class="card" style="transition:transform 0.15s,box-shadow 0.15s" 
         onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='var(--card-shadow-hover)'"
         onmouseout="this.style.transform='';this.style.boxShadow=''">
        <div style="background:linear-gradient(135deg,var(--navy),var(--navy-mid));padding:28px 20px;text-align:center">
            <div style="font-size:44px;margin-bottom:8px">📗</div>
            <span style="background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.7);padding:3px 10px;border-radius:20px;font-size:11px"><?= $b['kategori'] ?></span>
        </div>
        <div style="padding:16px">
            <div style="font-weight:700;font-size:14px;margin-bottom:4px;line-height:1.3"><?= htmlspecialchars($b['judul']) ?></div>
            <div style="color:var(--text-muted);font-size:12.5px;margin-bottom:4px">✍️ <?= htmlspecialchars($b['penulis']) ?></div>
            <div style="color:var(--text-muted);font-size:12px;margin-bottom:12px">🏢 <?= $b['penerbit'] ?> · <?= $b['tahun_terbit'] ?></div>
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div>
                    <div style="font-size:11px;color:var(--text-muted)">Tersedia</div>
                    <div style="font-weight:700;color:<?= $b['stok_tersedia']>0?'var(--success)':'var(--danger)' ?>;font-size:16px">
                        <?= $b['stok_tersedia'] ?>/<?= $b['stok_total'] ?>
                    </div>
                </div>
                <span class="badge <?= $b['stok_tersedia']>0 ? 'badge-tersedia' : 'badge-habis' ?>">
                    <?= $b['stok_tersedia']>0 ? '✅ Tersedia' : '❌ Habis' ?>
                </span>
            </div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:8px;font-family:monospace"><?= $b['barcode'] ?></div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php if ($buku->num_rows === 0): ?>
<div class="empty-state">
    <div class="empty-state-icon">🔍</div>
    <h3>Buku tidak ditemukan</h3>
    <p>Coba kata kunci yang berbeda</p>
</div>
<?php endif; ?>

<?php $conn->close(); include '../../includes/footer.php'; ?>