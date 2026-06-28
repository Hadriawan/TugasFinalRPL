<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'perpustakaan_digital');

// App Config
define('APP_NAME', 'SiPerpus');
define('APP_VERSION', '1.0.0');
define('DENDA_PER_HARI', 3000); // Rp 3.000 per hari

// Create connection
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode(['error' => 'Koneksi database gagal: ' . $conn->connect_error]));
    }
    $conn->set_charset("utf8");
    return $conn;
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth check
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../index.php');
        exit();
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ../index.php?error=unauthorized');
        exit();
    }
}

// Helper: format rupiah
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Helper: format tanggal
function formatTanggal($date) {
    if (!$date) return '-';
    $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
    $d = date('j', strtotime($date));
    $m = $months[date('n', strtotime($date)) - 1];
    $y = date('Y', strtotime($date));
    return "$d $m $y";
}

// Helper: hitung denda
function hitungDenda($tgl_kembali, $tgl_dikembalikan = null) {
    $today = $tgl_dikembalikan ?? date('Y-m-d');
    $diff = (strtotime($today) - strtotime($tgl_kembali)) / 86400;
    return $diff > 0 ? ceil($diff) * DENDA_PER_HARI : 0;
}

// Generate ID
function generateID($prefix, $table, $idField) {
    $conn = getConnection();
    $result = $conn->query("SELECT COUNT(*) as cnt FROM $table");
    $row = $result->fetch_assoc();
    $num = str_pad($row['cnt'] + 1, 3, '0', STR_PAD_LEFT);
    $conn->close();
    return $prefix . $num;
}
?>