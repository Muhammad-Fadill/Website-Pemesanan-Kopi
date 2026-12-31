<?php
require __DIR__ . '/../Fitur/config.php';
require __DIR__ . '/../Fitur/qris.php';
$u = wajib_peran('kasir');
$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = teks('aksi') === 'lunas'
        ? "UPDATE pesanan SET status = 'antrian', dibayar_pada = NOW() WHERE id = ? AND status = 'menunggu_bayar'"
        : "UPDATE pesanan SET status = 'batal' WHERE id = ? AND status = 'menunggu_bayar'";
    coba(fn() => sql($sql, [$id]), 'bayar.php');
}

$p = sql('SELECT * FROM pesanan WHERE id = ?', [$id])->fetch();
if ($p && $p['status'] === 'menunggu_bayar') {
    atas('Bayar ' . rp($p['total']), $u);
    ?>
    <div class="sempit tengah">
      <p><?= kode($p['id']) ?>, meja <?= h($p['nomor_meja']) ?></p>
      <div id="qr" data-isi="<?= h(qris_nominal($p['total'])) ?>"></div>
      <p>Cek dulu uang masuk di aplikasi QRIS.</p>
      <form method="post"><?= token() ?>
        <button class="emas" name="aksi" value="lunas">Uang sudah masuk, kirim ke koki</button>
        <button class="polos merah" name="aksi" value="batal">Batalkan pesanan</button>
      </form>
    </div>
    <script src="qrcode.min.js"></script><script src="qr.js"></script>
    <?php
} else {
    atas('Status pesanan', $u);
    $label = ['menunggu_bayar' => 'Menunggu bayar', 'antrian' => 'Antrian koki', 'dibuat' => 'Sedang dibuat', 'diantar' => 'Sedang diantar', 'selesai' => 'Selesai', 'batal' => 'Batal'];
    echo '<table><tr><th>Pesanan</th><th>Nama</th><th>Meja</th><th>Total</th><th>Status</th></tr>';
    foreach (sql('SELECT * FROM pesanan WHERE DATE(dibuat_pada) = CURDATE() ORDER BY id DESC') as $p) {
        $nama = kode($p['id']);
        if ($p['status'] === 'menunggu_bayar') $nama = '<a href="bayar.php?id=' . $p['id'] . '">' . $nama . '</a>';
        echo '<tr><td>' . $nama . '</td><td>' . h($p['nama_pelanggan']) . '</td><td>' . h($p['nomor_meja']) . '</td><td>' . rp($p['total']) . '</td><td><span class="tanda ' . $p['status'] . '">' . $label[$p['status']] . '</span></td></tr>';
    }
    echo '</table>';
    if (!sql('SELECT 1 FROM pesanan WHERE DATE(dibuat_pada) = CURDATE()')->fetch()) echo '<p class="kosong">Belum ada pesanan hari ini. Mulai dari menu Buat pesanan.</p>';
}
bawah();
