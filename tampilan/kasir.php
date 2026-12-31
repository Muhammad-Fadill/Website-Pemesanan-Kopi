<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    coba(function () use ($db, $u) {
        $jumlah = is_array($_POST['jumlah'] ?? null) ? $_POST['jumlah'] : [];
        $item = [];
        $total = 0;
        // Harga diambil dari database, bukan dari browser
        foreach (sql('SELECT * FROM menu WHERE tersedia = 1 AND dihapus_pada IS NULL') as $m) {
            $n = max(0, min(99, (int) ($jumlah[$m['id']] ?? 0)));
            if ($n) {
                $item[] = [$m['id'], $m['nama'], $m['harga'], $n];
                $total += $m['harga'] * $n;
            }
        }
        if (!$item || teks('pelanggan') === '' || teks('meja') === '') throw new RuntimeException('Isi nama, meja, dan minimal satu menu.');
        $db->beginTransaction();
        sql('INSERT INTO pesanan (kasir_id, nama_pelanggan, nomor_meja, catatan, total) VALUES (?,?,?,?,?)', [$u['id'], teks('pelanggan'), teks('meja'), teks('catatan'), $total]);
        $id = $db->lastInsertId();
        foreach ($item as $i) sql('INSERT INTO pesanan_item (pesanan_id, menu_id, nama_menu, harga, jumlah) VALUES (?,?,?,?,?)', [$id, ...$i]);
        $db->commit();
        pindah("bayar.php?id=$id");
    }, 'kasir.php');
}
atas('Buat pesanan', $u);
$menu = sql('SELECT * FROM menu WHERE tersedia = 1 AND dihapus_pada IS NULL ORDER BY kategori, nama')->fetchAll();
?>
<div class="saring">
  <?php foreach (['semua', 'makanan', 'minuman', 'barang'] as $k): ?>
    <button type="button" data-saring="<?= $k ?>" aria-pressed="<?= $k === 'semua' ? 'true' : 'false' ?>"><?= ucfirst($k) ?></button>
  <?php endforeach ?>
</div>
<form method="post" class="dua"><?= token() ?>
  <div class="kisi">
  <?php foreach ($menu as $m): ?>
    <div class="kartu" data-kategori="<?= h($m['kategori']) ?>" data-nama="<?= h($m['nama']) ?>" data-harga="<?= (int) $m['harga'] ?>">
      <img src="<?= foto($m['foto']) ?>" alt="">
      <b><?= h($m['nama']) ?></b><span><?= rp($m['harga']) ?></span>
      <div class="hitung">
        <button type="button" data-ubah="-1" aria-label="Kurangi <?= h($m['nama']) ?>">&minus;</button>
        <input type="number" name="jumlah[<?= $m['id'] ?>]" min="0" max="99" value="0" aria-label="Jumlah <?= h($m['nama']) ?>">
        <button type="button" data-ubah="1" aria-label="Tambah <?= h($m['nama']) ?>">+</button>
      </div>
    </div>
  <?php endforeach ?>
  <?php if (!$menu): ?><p class="kosong">Belum ada menu. Minta admin menambahkannya.</p><?php endif ?>
  </div>
  <aside class="struk">
    <h2>Pesanan</h2>
    <ul id="daftar"><li>Belum ada menu dipilih.</li></ul>
    <p class="total">Total <b id="total">Rp0</b></p>
    <label>Nama pelanggan <input name="pelanggan" maxlength="100" required></label>
    <label>Nomor meja <input name="meja" maxlength="10" required></label>
    <label>Catatan untuk koki <input name="catatan" maxlength="255"></label>
    <button class="emas penuh">Lanjut bayar pakai QRIS</button>
  </aside>
</form>
<script src="kasir.js"></script>
<?php bawah();
