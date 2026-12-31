<?php
require __DIR__ . '/../Fitur/config.php';
$u = wajib_peran('koki');
// status sekarang => [status berikutnya, judul kolom, tulisan tombol]
$alur = ['antrian' => ['dibuat', 'Baru masuk', 'Mulai buat'], 'dibuat' => ['diantar', 'Sedang dibuat', 'Antar pesanan'], 'diantar' => ['selesai', 'Sedang diantar', 'Sudah sampai']];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($alur[teks('dari')])) {
    coba(fn() => sql('UPDATE pesanan SET status = ? WHERE id = ? AND status = ?', [$alur[teks('dari')][0], angka('id'), teks('dari')]), 'koki.php');
}
header('Refresh: 15'); // pesanan baru muncul sendiri
atas('Antrian pesanan', $u);
echo '<div class="tiga">';
foreach ($alur as $status => [, $judul, $tombol]) {
    echo "<section class='$status'><h2>$judul</h2>";
    foreach (sql('SELECT * FROM pesanan WHERE status = ? ORDER BY dibayar_pada', [$status]) as $p) {
        echo '<article><b class="nomor">' . kode($p['id']) . '</b><span>Meja ' . h($p['nomor_meja']) . '</span>';
        foreach (sql('SELECT i.*, m.foto FROM pesanan_item i JOIN menu m ON m.id = i.menu_id WHERE pesanan_id = ?', [$p['id']]) as $i) {
            echo '<div class="baris"><img class="kecil" src="' . foto($i['foto']) . '" alt="">' . (int) $i['jumlah'] . ' ' . h($i['nama_menu']) . '</div>';
        }
        if ($p['catatan']) echo '<p>Catatan: ' . h($p['catatan']) . '</p>';
        echo '<form method="post">' . token() . '<input type="hidden" name="id" value="' . $p['id'] . '"><button name="dari" value="' . $status . '">' . $tombol . '</button></form></article>';
    }
    echo '</section>';
}
echo '</div>';
bawah();
