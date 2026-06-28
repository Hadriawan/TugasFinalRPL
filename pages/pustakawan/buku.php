<?php
require_once '../../includes/config.php';
requireRole('pustakawan');
$conn = getConnection();

$msg = ''; $msgType = '';

// Add buku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $bc = trim($_POST['barcode']);
        $exist = $conn->query("SELECT barcode FROM buku WHERE barcode='$bc'")->num_rows;
        if ($exist) { $msg = 'Barcode sudah ada'; $msgType = 'error'; }
        else {
            $j = $_POST['judul']; $p = $_POST['penulis']; $pn = $_POST['penerbit'];
            $th = $_POST['tahun_terbit']; $st = (int)$_POST['stok']; $kat = $_POST['kategori'];
            $stmt = $conn->prepare("INSERT INTO buku (barcode,judul,penulis,penerbit,tahun_terbit,stok_tersedia,stok_total,kategori) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssiis",$bc,$j,$p,$pn,$th,$st,$st,$kat);
            $stmt->execute();
            $msg = "✅ Buku berhasil ditambahkan"; $msgType = 'success';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM buku WHERE 1=1";
if ($search) $sql .= " AND (judul LIKE '%$search%' OR penulis LIKE '%$search%' OR barcode LIKE '%$search%')";
$sql .= " ORDER BY judul ASC";
$buku = $conn->query($sql);

$pageTitle = 'Data Buku';
$pageSubtitle = 'Kelola koleksi buku perpustakaan';
include '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="grid-2" style="margin-bottom:20px">
    <!-- Add form -->
    <div class="card">
        <div class="card-header"><div class="card-title">➕ Tambah Buku Baru</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label class="form-label">Barcode *</label>
                    <input type="text" name="barcode" class="form-control" placeholder="BK009" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Judul Buku *</label>
                    <input type="text" name="judul" class="form-control" placeholder="Judul buku..." required>
                </div>
                <div class="form-group">
                    <label class="form-label">Penulis *</label>
                    <input type="text" name="penulis" class="form-control" placeholder="Nama penulis" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Penerbit</label>
                        <input type="text" name="penerbit" class="form-control" placeholder="Penerbit">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" class="form-control" placeholder="2024" min="1900" max="2099">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-control">
                            <option>Teknologi</option><option>Komputer</option><option>Matematika</option>
                            <option>Sains</option><option>Manajemen</option><option>Sastra</option><option>Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah Stok</label>
                        <input type="number" name="stok" class="form-control" placeholder="1" min="1" value="1" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">➕ Tambah Buku</button>
            </form>
        </div>
    </div>

    <!-- Summary -->
    <div>
        <?php
        $total = $conn->query("SELECT COUNT(*) as c, SUM(stok_total) as st, SUM(stok_tersedia) as sa FROM buku")->fetch_assoc();
        ?>
        <div class="stats-grid" style="margin-bottom:16px;grid-template-columns:1fr 1fr">
            <div class="stat-card blue" style="margin:0">
                <div class="stat-top"><div><div class="stat-value"><?= $total['c'] ?></div><div class="stat-label-card">Total Judul</div></div><div class="stat-icon-wrap blue">📚</div></div>
            </div>
            <div class="stat-card green" style="margin:0">
                <div class="stat-top"><div><div class="stat-value"><?= $total['sa'] ?></div><div class="stat-label-card">Tersedia</div></div><div class="stat-icon-wrap green">✅</div></div>
            </div>
        </div>
        <div class="card">
            <div class="card-body-full">
                <div style="padding:14px;background:#fffaf0;border:1px solid #feebc8;border-radius:10px;font-size:13px;color:#c05621">
                    💡 Stok dipinjam: <strong><?= ($total['st']-$total['sa']) ?></strong> dari <strong><?= $total['st'] ?></strong> total eksemplar
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Book list -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📚 Daftar Koleksi Buku</div>
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="q" class="form-control" placeholder="🔍 Cari..." value="<?= htmlspecialchars($search) ?>" style="width:200px">
            <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        </form>
    </div>
    <div class="card-body">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Barcode</th><th>Judul</th><th>Penulis</th><th>Penerbit</th><th>Tahun</th><th>Kategori</th><th>Stok</th><th>Status</th></tr></thead>
                <tbody>
                    <?php while ($b = $buku->fetch_assoc()): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px;font-weight:600"><?= $b['barcode'] ?></td>
                        <td style="font-weight:600;font-size:13px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($b['judul']) ?></td>
                        <td style="font-size:13px"><?= htmlspecialchars($b['penulis']) ?></td>
                        <td style="font-size:12.5px;color:var(--text-muted)"><?= $b['penerbit'] ?></td>
                        <td style="font-size:13px"><?= $b['tahun_terbit'] ?></td>
                        <td><span style="background:var(--bg);padding:3px 8px;border-radius:6px;font-size:11.5px"><?= $b['kategori'] ?></span></td>
                        <td style="font-weight:700;color:<?= $b['stok_tersedia']>0?'var(--success)':'var(--danger)' ?>"><?= $b['stok_tersedia'] ?>/<?= $b['stok_total'] ?></td>
                        <td><span class="badge <?= $b['stok_tersedia']>0?'badge-tersedia':'badge-habis' ?>"><?= $b['stok_tersedia']>0?'✅ Tersedia':'❌ Habis' ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php $conn->close(); include '../../includes/footer.php'; ?>