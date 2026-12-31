<?php
// Dipanggil di awal setiap halaman: database, keamanan, dan kerangka tampilan.
ini_set('display_errors', '0'); // pesan error jangan sampai dibaca pengunjung
date_default_timezone_set('Asia/Jakarta');

// Sesuaikan jika MySQL Anda memakai kata sandi
$db = new PDO('mysql:host=127.0.0.1;dbname=hikmah_coffe;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$db->exec("SET time_zone = '+07:00'");

// Data dari pengguna selalu dikirim lewat $isi, tidak digabung ke SQL (mencegah SQL injection)
function sql($query, $isi = []) {
    global $db;
    $s = $db->prepare($query);
    $s->execute($isi);
    return $s;
}
// Semua teks yang ditampilkan lewat h() (mencegah XSS)
function h($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); }
function rp($angka) { return 'Rp' . number_format((int) $angka, 0, ',', '.'); }
function kode($id) { return 'A-' . str_pad($id, 3, '0', STR_PAD_LEFT); }
function teks($nama) { return trim(is_string($_POST[$nama] ?? null) ? $_POST[$nama] : ''); }
function angka($nama) { return max(0, min(100000000, (int) teks($nama))); }
function pindah($url) { header("Location: $url"); exit; }

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
ini_set('session.use_strict_mode', '1');
session_start();
// Keluar otomatis setelah 2 jam tidak dipakai (halaman koki memuat ulang sendiri, jadi tetap aktif)
if (time() - ($_SESSION['terakhir'] ?? time()) > 7200) $_SESSION = [];
$_SESSION['terakhir'] = time();
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

// Token CSRF: form dari situs lain akan ditolak
$_SESSION['token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['token'], teks('token'))) {
    http_response_code(403);
    exit('Form kedaluwarsa. Muat ulang halaman.');
}
function token() { return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">'; }

// Hanya peran yang disebut yang boleh membuka halaman
function wajib_peran(...$peran) {
    $u = sql('SELECT * FROM users WHERE id = ? AND aktif = 1', [$_SESSION['id'] ?? 0])->fetch();
    if (!$u || !hash_equals($_SESSION['cap'] ?? '', hash('sha256', $u['password_hash']))) pindah('index.php');
    if (!in_array($u['peran'], $peran, true)) {
        http_response_code(403);
        exit('Anda tidak boleh membuka halaman ini.');
    }
    return $u;
}
// Menjalankan aksi, lalu menyimpan pesan hasilnya
function coba($aksi, $url) {
    try {
        $aksi();
        $_SESSION['pesan'] = 'Tersimpan.';
    } catch (PDOException $e) {
        // 45000 = pesan dari trigger, aman ditampilkan
        $_SESSION['pesan'] = $e->getCode() === '45000' ? $e->errorInfo[2] : 'Gagal menyimpan. Periksa isian.';
    } catch (RuntimeException $e) {
        $_SESSION['pesan'] = $e->getMessage();
    }
    pindah($url);
}
function foto($nama) { return $nama ? 'foto/' . h($nama) : 'gelas.svg'; }

function atas($judul, $u = null) {
    $semua = [
        'kasir' => ['kasir.php' => 'Buat pesanan', 'bayar.php' => 'Status pesanan'],
        'koki' => ['koki.php' => 'Antrian'],
        'admin' => ['admin.php' => 'Menu', 'laporan.php' => 'Keuangan', 'gudang.php' => 'Stok bahan', 'gudang.php?tab=keluar' => 'Stok keluar'],
        'owner' => ['laporan.php' => 'Ringkasan', 'akun.php' => 'Akun staf'],
    ];
    $sekarang = basename($_SERVER['SCRIPT_NAME']) . (($_GET['tab'] ?? '') === 'keluar' ? '?tab=keluar' : '');
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($judul) . ' - Hikmah Coffe</title><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bitter:wght@700&family=Figtree:wght@400;600;800&display=swap"><link rel="stylesheet" href="gaya.css"></head><body>';
    echo '<header><b>Hikmah Coffe</b><nav>';
    foreach ($semua[$u['peran'] ?? ''] ?? [] as $url => $nama) echo '<a href="' . $url . '"' . ($url === $sekarang ? ' aria-current="page"' : '') . '>' . $nama . '</a>';
    echo '</nav>';
    if ($u) echo '<form method="post" action="keluar.php">' . token() . '<span>' . h($u['nama']) . '</span> <button class="garis">Keluar</button></form>';
    echo '</header><main><h1>' . h($judul) . '</h1>';
    if (isset($_SESSION['pesan'])) {
        echo '<p class="pesan" role="status">' . h($_SESSION['pesan']) . '</p>';
        unset($_SESSION['pesan']);
    }
}
function bawah() { echo '</main></body></html>'; }
