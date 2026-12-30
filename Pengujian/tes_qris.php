<?php
// php Pengujian/tes_qris.php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../Fitur/qris.php';
$asli = crc16(substr(QRIS_TOKO, 0, -4)) === substr(QRIS_TOKO, -4);
$baru = str_contains(qris_nominal(34000), '5405340005802ID');
echo $asli && $baru ? "LULUS\n" : "GAGAL\n";
