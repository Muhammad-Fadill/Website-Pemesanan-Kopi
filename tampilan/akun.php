<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('owner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    coba(function () use ($u) {
        // Owner harus mengetik kata sandinya sendiri sebelum mengubah akun
        if (!password_verify(teks('sandi_owner'), $u['password_hash'])) throw new RuntimeException('Kata sandi owner salah.');
        $id = angka('id');
        $nama = teks('nama');
        $username = teks('username');
        $baru = teks('sandi_baru');
        if ($nama === '' || !preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) throw new RuntimeException('Username 3-30 huruf, angka, atau garis bawah.');
        // bcrypt hanya membaca 72 karakter pertama
        if ($baru !== '' && (strlen($baru) < 8 || strlen($baru) > 72)) throw new RuntimeException('Kata sandi baru harus 8-72 karakter.');
        sql('UPDATE users SET nama = ?, username = ?, gagal = 0, dikunci_sampai = NULL WHERE id = ?', [$nama, $username, $id]);
        if ($baru !== '') {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            sql('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
            if ($id === (int) $u['id']) $_SESSION['cap'] = hash('sha256', $hash);
        }
    }, 'akun.php');
}
atas('Akun staf', $u);
?>
<p>Kosongkan "Kata sandi baru" jika tidak ingin menggantinya.</p>
<div class="gulir"><table>
  <tr><th>Peran</th><th>Nama</th><th>Username</th><th>Kata sandi baru</th><th>Kata sandi owner</th><th>Aksi</th></tr>
  <?php foreach (sql('SELECT * FROM users WHERE aktif = 1 ORDER BY peran') as $a): $f = 'akun' . $a['id']; ?>
  <tr>
    <td><?= h($a['peran']) ?></td>
    <td><input form="<?= $f ?>" name="nama" value="<?= h($a['nama']) ?>" maxlength="100" required aria-label="Nama"></td>
    <td><input form="<?= $f ?>" name="username" value="<?= h($a['username']) ?>" maxlength="30" required aria-label="Username"></td>
    <td><input form="<?= $f ?>" type="password" name="sandi_baru" minlength="8" maxlength="72" autocomplete="new-password" aria-label="Kata sandi baru"></td>
    <td><input form="<?= $f ?>" type="password" name="sandi_owner" required autocomplete="off" aria-label="Kata sandi owner"></td>
    <td><form method="post" id="<?= $f ?>"><?= token() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button>Simpan</button></form></td>
  </tr>
  <?php endforeach ?>
</table></div>
<?php bawah();
