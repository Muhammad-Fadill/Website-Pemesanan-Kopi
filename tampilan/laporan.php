<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('keuangan', 'owner');
$keuangan = $u['peran'] === 'keuangan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $keuangan) {
    coba(function () use ($u) {
        if (teks('keterangan') === '' || !angka('jumlah') || teks('tanggal') === '') throw new RuntimeException('Lengkapi isian.');
        sql('INSERT INTO pengeluaran (tanggal, keterangan, jumlah, dicatat_oleh) VALUES (?,?,?,?)', [teks('tanggal'), teks('keterangan'), angka('jumlah'), $u['id']]);
    }, 'laporan.php');
}
if (isset($_GET['unduh'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="arus-kas.csv"');
    $f = fopen('php://output', 'w');
    fputcsv($f, ['Waktu', 'Keterangan', 'Masuk', 'Keluar']);
    foreach (sql('SELECT * FROM arus_kas ORDER BY waktu') as $r) {
        // Cegah teks dijalankan sebagai rumus di Excel
        if (preg_match('/^\s*[=+\-@]/', $r['keterangan'])) $r['keterangan'] = "'" . $r['keterangan'];
        fputcsv($f, $r);
    }
    exit;
}
function tabel($judul, $query) {
    echo "<h2>$judul</h2><table>";
    foreach (sql($query)->fetchAll() as $n => $r) {
        if (!$n) echo '<tr><th>' . implode('</th><th>', array_map('h', array_keys($r))) . '</th></tr>';
        echo '<tr><td>' . implode('</td><td>', array_map('h', $r)) . '</td></tr>';
    }
    echo '</table>';
}
atas($keuangan ? 'Arus kas' : 'Ringkasan', $u);
$t = sql('SELECT COALESCE(SUM(masuk),0) m, COALESCE(SUM(keluar),0) k FROM arus_kas')->fetch();
$hari = sql("SELECT COALESCE(SUM(total),0) t, COUNT(*) n FROM pesanan WHERE DATE(dibayar_pada) = CURDATE() AND status <> 'batal'")->fetch();
echo '<p>Hari ini: <b>' . rp($hari['t']) . '</b> dari ' . $hari['n'] . ' pesanan.</p>';
echo '<p>Semua waktu: masuk <b>' . rp($t['m']) . '</b>, keluar <b>' . rp($t['k']) . '</b>, selisih <b>' . rp($t['m'] - $t['k']) . '</b></p>';
if ($keuangan): ?>
  <form method="post" class="isian"><?= token() ?>
    <label>Tanggal <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required></label>
    <label>Keterangan <input name="keterangan" maxlength="255" required></label>
    <label>Jumlah <input type="number" name="jumlah" min="1" required></label>
    <button>Catat pengeluaran</button>
    <a href="laporan.php?unduh=1">Unduh laporan</a>
  </form>
<?php endif;
tabel('Arus kas', 'SELECT waktu Waktu, keterangan Keterangan, masuk Masuk, keluar Keluar FROM arus_kas ORDER BY waktu DESC LIMIT 100');
if (!$keuangan) {
    tabel('Pesanan terbaru', 'SELECT id Nomor, nomor_meja Meja, total Total, status Status FROM pesanan ORDER BY id DESC LIMIT 50');
    tabel('Menu terlaris', 'SELECT i.nama_menu Menu, SUM(i.jumlah) Terjual FROM pesanan_item i JOIN pesanan p ON p.id = i.pesanan_id WHERE p.dibayar_pada IS NOT NULL GROUP BY i.nama_menu ORDER BY Terjual DESC LIMIT 5');
    tabel('Stok bahan', 'SELECT nama Bahan, stok Stok, satuan Satuan, stok_minimum Minimum FROM bahan WHERE dihapus_pada IS NULL ORDER BY stok - stok_minimum');
}
bawah();
