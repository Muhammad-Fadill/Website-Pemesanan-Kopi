<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('admin');

// Hanya menerima gambar asli, dan nama file diganti acak
function unggah_foto() {
    $f = $_FILES['foto'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    $jenis = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $tipe = $f['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
    if (!isset($jenis[$tipe]) || $f['size'] > 2000000 || !getimagesize($f['tmp_name'])) throw new RuntimeException('Foto harus JPG, PNG, atau WEBP, maksimal 2 MB.');
    $nama = bin2hex(random_bytes(12)) . '.' . $jenis[$tipe];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/foto/' . $nama)) throw new RuntimeException('Foto gagal disimpan.');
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
echo '<h2>Tambah menu</h2>';
form_menu(['id' => 0, 'foto' => null, 'nama' => '', 'harga' => '', 'kategori' => 'minuman', 'tersedia' => 1]);
echo '<h2>Daftar menu</h2>';
foreach (sql('SELECT * FROM menu WHERE dihapus_pada IS NULL ORDER BY kategori, nama') as $m) form_menu($m);
bawah();
