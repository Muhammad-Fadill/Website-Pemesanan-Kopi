<?php
require __DIR__ . '/../Fitur/config.php';
$halaman = ['kasir' => 'kasir.php', 'admin' => 'admin.php', 'koki' => 'koki.php', 'owner' => 'laporan.php'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = sql('SELECT *, dikunci_sampai > NOW() AS terkunci FROM users WHERE username = ? AND aktif = 1', [teks('username')])->fetch();
    if ($u && !$u['terkunci'] && password_verify(teks('sandi'), $u['password_hash'])) {
        sql('UPDATE users SET gagal = 0, dikunci_sampai = NULL WHERE id = ?', [$u['id']]);
        session_regenerate_id(true);
        $_SESSION['id'] = $u['id'];
        $_SESSION['cap'] = hash('sha256', $u['password_hash']);
        pindah($halaman[$u['peran']]);
    }
    if ($u && !$u['terkunci']) {
        // Salah ke-5: kunci 5 menit
        sql('UPDATE users SET dikunci_sampai = IF(gagal >= 4, NOW() + INTERVAL 5 MINUTE, NULL), gagal = IF(gagal >= 4, 0, gagal + 1) WHERE id = ?', [$u['id']]);
    }
    $_SESSION['pesan'] = 'Username atau kata sandi salah. Setelah 5 kali salah, tunggu 5 menit.';
    pindah('index.php');
}
atas('Masuk staf');
?>
<form method="post" class="sempit"><?= token() ?>
  <label>Username <input name="username" required autocomplete="username"></label>
  <label>Kata sandi <input type="password" name="sandi" required autocomplete="current-password"></label>
  <button>Masuk</button>
</form>
<?php bawah();
