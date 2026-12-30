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
atas('Mau pesan apa?', $u, ['kasir.php' => 'Buat pesanan', 'bayar.php' => 'Status pesanan']);
?>
<nav><a href="#makanan">Makanan</a> <a href="#minuman">Minuman</a> <a href="#barang">Barang</a></nav>
<form method="post" class="dua"><?= token() ?>
  <div>
  <?php foreach (['makanan', 'minuman', 'barang'] as $k): ?>
    <h2 id="<?= $k ?>"><?= ucfirst($k) ?></h2>
    <div class="kisi">
    <?php foreach (sql('SELECT * FROM menu WHERE kategori = ? AND tersedia = 1 AND dihapus_pada IS NULL', [$k]) as $m): ?>
      <label class="kartu"><img src="<?= foto($m['foto']) ?>" alt=""><b><?= h($m['nama']) ?></b><?= rp($m['harga']) ?>
        <input type="number" name="jumlah[<?= $m['id'] ?>]" min="0" max="99" value="0"></label>
    <?php endforeach ?>
    </div>
  <?php endforeach ?>
  </div>
  <aside>
    <label>Nama pelanggan <input name="pelanggan" maxlength="100" required></label>
    <label>Nomor meja <input name="meja" maxlength="10" required></label>
    <label>Catatan untuk koki <input name="catatan" maxlength="255"></label>
    <button class="emas">Lanjut bayar pakai QRIS</button>
  </aside>
</form>
<?php bawah();
