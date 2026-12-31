<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('admin');

// Hanya menerima gambar asli. Gambar dibuat ulang agar kode tersembunyi ikut terbuang.
function unggah_foto() {
    $f = $_FILES['foto'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if (!function_exists('imagecreatefromstring')) throw new RuntimeException('Aktifkan extension=gd di php.ini, lalu restart Apache.');
    $tolak = 'Foto harus JPG, PNG, atau WEBP, maksimal 2 MB dan 4000 piksel.';
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 2000000) throw new RuntimeException($tolak);
    $tipe = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ukuran = @getimagesize($f['tmp_name']);
    if (!in_array($tipe, ['image/jpeg', 'image/png', 'image/webp'], true) || !$ukuran || max($ukuran[0], $ukuran[1]) > 4000) throw new RuntimeException($tolak);
    $gambar = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$gambar) throw new RuntimeException($tolak);
    imagepalettetotruecolor($gambar);
    imagesavealpha($gambar, true);
    $nama = bin2hex(random_bytes(12)) . '.png';
    if (!imagepng($gambar, __DIR__ . '/foto/' . $nama)) throw new RuntimeException('Foto gagal disimpan.');
    return $nama;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    coba(function () {
        $id = angka('id');
        if (teks('aksi') === 'hapus') return sql('UPDATE menu SET dihapus_pada = NOW() WHERE id = ?', [$id]);
        if (teks('nama') === '' || !angka('harga')) throw new RuntimeException('Nama dan harga wajib diisi.');
        $isi = [teks('nama'), teks('kategori'), angka('harga'), isset($_POST['tersedia']) ? 1 : 0, unggah_foto()];
        if (!in_array($isi[1], ['makanan', 'minuman', 'barang'], true)) throw new RuntimeException('Kategori tidak dikenal.');
        if ($id) sql('UPDATE menu SET nama=?, kategori=?, harga=?, tersedia=?, foto=COALESCE(?, foto) WHERE id=?', [...$isi, $id]);
        else sql('INSERT INTO menu (nama, kategori, harga, tersedia, foto) VALUES (?,?,?,?,?)', $isi);
    }, 'admin.php');
}

function form_menu($m) { ?>
  <form method="post" enctype="multipart/form-data" class="isian"><?= token() ?>
    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
    <img class="kecil" src="<?= foto($m['foto']) ?>" alt="">
    <label>Nama <input name="nama" value="<?= h($m['nama']) ?>" maxlength="100" required></label>
    <label>Harga <input type="number" name="harga" min="1" value="<?= h($m['harga']) ?>" required></label>
    <label>Kategori <select name="kategori">
      <?php foreach (['makanan', 'minuman', 'barang'] as $k): ?><option <?= $k === $m['kategori'] ? 'selected' : '' ?>><?= $k ?></option><?php endforeach ?>
    </select></label>
    <label>Foto <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
    <label><input type="checkbox" name="tersedia" <?= $m['tersedia'] ? 'checked' : '' ?>> Tersedia</label>
    <button>Simpan</button>
    <?php if ($m['id']): ?><button class="polos merah" name="aksi" value="hapus">Hapus</button><?php endif ?>
  </form>
<?php }

atas('Kelola menu', $u);
$ubah = sql('SELECT * FROM menu WHERE id = ? AND dihapus_pada IS NULL', [(int) ($_GET['ubah'] ?? 0)])->fetch();
echo '<h2>' . ($ubah ? 'Ubah menu' : 'Tambah menu') . '</h2>';
form_menu($ubah ?: ['id' => 0, 'foto' => null, 'nama' => '', 'harga' => '', 'kategori' => 'minuman', 'tersedia' => 1]);
echo '<h2>Daftar menu</h2><div class="gulir"><table><tr><th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>';
foreach (sql('SELECT * FROM menu WHERE dihapus_pada IS NULL ORDER BY kategori, nama') as $m) {
    echo '<tr><td><img class="kecil" src="' . foto($m['foto']) . '" alt=""></td><td>' . h($m['nama']) . '</td><td>' . h($m['kategori']) . '</td><td>' . rp($m['harga']) . '</td><td>' . ($m['tersedia'] ? 'Tersedia' : 'Habis') . '</td><td><a href="admin.php?ubah=' . $m['id'] . '">Ubah</a></td></tr>';
}
echo '</table></div>';
bawah();
