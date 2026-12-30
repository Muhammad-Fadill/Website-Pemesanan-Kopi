<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('gudang');
$tab = ($_GET['tab'] ?? '') === 'keluar' ? 'keluar' : 'bahan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    coba(function () use ($u) {
        $id = angka('id');
        $aksi = teks('aksi');
        $wajib = function (...$nama) { foreach ($nama as $n) if (teks($n) === '') throw new RuntimeException('Lengkapi isian.'); };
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
atas($tab === 'bahan' ? 'Stok bahan' : 'Stok keluar', $u, ['gudang.php' => 'Stok bahan', 'gudang.php?tab=keluar' => 'Stok keluar']);

if ($tab === 'bahan'):
    foreach ([['id' => 0, 'nama' => '', 'satuan' => '', 'stok' => 0, 'stok_minimum' => 0], ...$bahan] as $b): ?>
    <article>
      <b><?= $b['id'] ? h($b['nama']) . ': ' . (int) $b['stok'] . ' ' . h($b['satuan']) . ($b['stok'] <= $b['stok_minimum'] ? ' (menipis)' : '') : 'Tambah bahan' ?></b>
      <form method="post" class="isian"><?= token() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
        <label>Nama <input name="nama" value="<?= h($b['nama']) ?>" required></label>
        <label>Satuan <input name="satuan" value="<?= h($b['satuan']) ?>" maxlength="20" required></label>
        <label>Minimum <input type="number" name="minimum" min="0" value="<?= (int) $b['stok_minimum'] ?>"></label>
        <?php if (!$b['id']): ?><label>Stok awal <input type="number" name="stok" min="0" value="0"></label><?php endif ?>
        <button name="aksi" value="bahan">Simpan</button>
        <?php if ($b['id']): ?><button class="polos merah" name="aksi" value="hapus">Hapus</button><?php endif ?>
      </form>
      <?php if ($b['id']): ?>
      <form method="post" class="isian"><?= token() ?><input type="hidden" name="id" value="<?= $b['id'] ?>">
        <label>Jumlah masuk <input type="number" name="jumlah" min="1" required></label>
        <label>Nama pemasok <input name="pemasok" required></label>
        <button class="emas" name="aksi" value="masuk">Catat stok masuk</button>
      </form>
      <?php endif ?>
    </article>
    <?php endforeach;
else: ?>
    <form method="post" class="isian"><?= token() ?>
      <label>Bahan <select name="bahan"><?php foreach ($bahan as $b): ?><option value="<?= $b['id'] ?>"><?= h($b['nama']) ?> (sisa <?= (int) $b['stok'] ?>)</option><?php endforeach ?></select></label>
      <label>Jumlah <input type="number" name="jumlah" min="1" required></label>
      <label>Nama penerima <input name="penerima" required></label>
      <button class="emas" name="aksi" value="keluar">Catat stok keluar</button>
    </form>
    <p>Catatan stok keluar bisa diubah, tetapi tidak bisa dihapus.</p>
    <?php foreach (sql('SELECT k.*, b.nama FROM stok_keluar k JOIN bahan b ON b.id = k.bahan_id ORDER BY k.id DESC LIMIT 100') as $k): ?>
    <form method="post" class="isian"><?= token() ?><input type="hidden" name="id" value="<?= $k['id'] ?>">
      <span><?= h($k['waktu']) ?><br><b><?= h($k['nama']) ?></b></span>
      <label>Jumlah <input type="number" name="jumlah" min="1" value="<?= (int) $k['jumlah'] ?>"></label>
      <label>Penerima <input name="penerima" value="<?= h($k['nama_penerima']) ?>" required></label>
      <button name="aksi" value="ubah_keluar">Ubah</button>
    </form>
    <?php endforeach;
endif;
bawah();
