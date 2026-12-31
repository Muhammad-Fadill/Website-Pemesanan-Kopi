<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('admin');
$tab = ($_GET['tab'] ?? '') === 'keluar' ? 'keluar' : 'bahan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    coba(function () use ($u) {
        $id = angka('id');
        $aksi = teks('aksi');
        $wajib = function (...$nama) { foreach ($nama as $n) if (teks($n) === '') throw new RuntimeException('Lengkapi isian.'); };
        // Bahan yang sudah dihapus tidak boleh dipakai lagi
        $dipakai = $aksi === 'masuk' ? $id : ($aksi === 'keluar' ? angka('bahan') : 0);
        if ($dipakai && !sql('SELECT 1 FROM bahan WHERE id = ? AND dihapus_pada IS NULL', [$dipakai])->fetch()) throw new RuntimeException('Bahan tidak ditemukan.');
        if ($aksi === 'bahan') {
            $wajib('nama', 'satuan');
            if ($id) sql('UPDATE bahan SET nama=?, satuan=?, stok_minimum=? WHERE id=?', [teks('nama'), teks('satuan'), angka('minimum'), $id]);
            else sql('INSERT INTO bahan (nama, satuan, stok_minimum, stok) VALUES (?,?,?,?)', [teks('nama'), teks('satuan'), angka('minimum'), angka('stok')]);
        } elseif ($aksi === 'hapus') {
            sql('UPDATE bahan SET dihapus_pada = NOW() WHERE id = ?', [$id]);
        } elseif ($aksi === 'masuk') {
            $wajib('pemasok');
            if (!angka('jumlah')) throw new RuntimeException('Jumlah harus lebih dari 0.');
            sql('INSERT INTO stok_masuk (bahan_id, jumlah, nama_pemasok, dicatat_oleh) VALUES (?,?,?,?)', [$id, angka('jumlah'), teks('pemasok'), $u['id']]);
        } elseif ($aksi === 'keluar') {
            $wajib('penerima');
            sql('INSERT INTO stok_keluar (bahan_id, jumlah, nama_penerima, dicatat_oleh) VALUES (?,?,?,?)', [angka('bahan'), angka('jumlah'), teks('penerima'), $u['id']]);
        } elseif ($aksi === 'ubah_keluar') {
            $wajib('penerima');
            sql('UPDATE stok_keluar SET jumlah=?, nama_penerima=? WHERE id=?', [angka('jumlah'), teks('penerima'), $id]);
        }
    }, "gudang.php?tab=$tab");
}
$bahan = sql('SELECT * FROM bahan WHERE dihapus_pada IS NULL ORDER BY nama')->fetchAll();
atas($tab === 'bahan' ? 'Stok bahan' : 'Stok keluar', $u);

if ($tab === 'bahan'):
    $b = ['id' => 0, 'nama' => '', 'satuan' => '', 'stok_minimum' => 0];
    foreach ($bahan as $x) if ($x['id'] == ($_GET['ubah'] ?? 0)) $b = $x; ?>
    <h2><?= $b['id'] ? 'Ubah bahan' : 'Tambah bahan' ?></h2>
    <form method="post" class="isian"><?= token() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
      <label>Nama <input name="nama" value="<?= h($b['nama']) ?>" required></label>
      <label>Satuan <input name="satuan" value="<?= h($b['satuan']) ?>" maxlength="20" required></label>
      <label>Minimum <input type="number" name="minimum" min="0" value="<?= (int) $b['stok_minimum'] ?>"></label>
      <?php if (!$b['id']): ?><label>Stok awal <input type="number" name="stok" min="0" value="0"></label><?php endif ?>
      <button name="aksi" value="bahan">Simpan</button>
      <?php if ($b['id']): ?><button class="polos merah" name="aksi" value="hapus">Hapus</button><?php endif ?>
    </form>
    <h2>Stok masuk</h2>
    <form method="post" class="isian"><?= token() ?>
      <label>Bahan <select name="id"><?php foreach ($bahan as $x): ?><option value="<?= (int) $x['id'] ?>"><?= h($x['nama']) ?></option><?php endforeach ?></select></label>
      <label>Jumlah <input type="number" name="jumlah" min="1" required></label>
      <label>Nama pemasok <input name="pemasok" required></label>
      <button class="emas" name="aksi" value="masuk">Catat stok masuk</button>
    </form>
    <h2>Daftar bahan</h2>
    <div class="gulir"><table><tr><th>Bahan</th><th>Stok</th><th>Satuan</th><th>Minimum</th><th>Keadaan</th><th>Aksi</th></tr>
    <?php foreach ($bahan as $x): ?>
      <tr><td><?= h($x['nama']) ?></td><td><?= (int) $x['stok'] ?></td><td><?= h($x['satuan']) ?></td><td><?= (int) $x['stok_minimum'] ?></td>
        <td><?= $x['stok'] <= $x['stok_minimum'] ? 'Menipis' : 'Aman' ?></td><td><a href="gudang.php?ubah=<?= (int) $x['id'] ?>">Ubah</a></td></tr>
    <?php endforeach ?>
    </table></div>
<?php else: ?>
    <form method="post" class="isian"><?= token() ?>
      <label>Bahan <select name="bahan"><?php foreach ($bahan as $x): ?><option value="<?= (int) $x['id'] ?>"><?= h($x['nama']) ?> (sisa <?= (int) $x['stok'] ?>)</option><?php endforeach ?></select></label>
      <label>Jumlah <input type="number" name="jumlah" min="1" required></label>
      <label>Nama penerima <input name="penerima" required></label>
      <button class="emas" name="aksi" value="keluar">Catat stok keluar</button>
    </form>
    <p>Catatan stok keluar bisa diubah, tetapi tidak bisa dihapus.</p>
    <div class="gulir"><table><tr><th>Waktu</th><th>Bahan</th><th>Jumlah</th><th>Penerima</th><th>Aksi</th></tr>
    <?php foreach (sql('SELECT k.*, b.nama FROM stok_keluar k JOIN bahan b ON b.id = k.bahan_id ORDER BY k.id DESC LIMIT 100') as $k): $f = 'k' . $k['id']; ?>
      <tr><td><?= h($k['waktu']) ?></td><td><?= h($k['nama']) ?></td>
        <td><input form="<?= $f ?>" type="number" name="jumlah" min="1" value="<?= (int) $k['jumlah'] ?>" aria-label="Jumlah"></td>
        <td><input form="<?= $f ?>" name="penerima" value="<?= h($k['nama_penerima']) ?>" required aria-label="Penerima"></td>
        <td><form method="post" id="<?= $f ?>"><?= token() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button name="aksi" value="ubah_keluar">Ubah</button></form></td></tr>
    <?php endforeach ?>
    </table></div>
<?php endif;
bawah();
