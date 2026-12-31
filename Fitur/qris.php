<?php
// Membuat teks QRIS berisi nominal dari QRIS statis milik toko.
const QRIS_TOKO = '';

// Kode pemeriksa di 4 huruf terakhir QRIS (CRC16-CCITT)
function crc16($teks) {
    $crc = 0xFFFF;
    foreach (str_split($teks) as $huruf) {
        $crc ^= ord($huruf) << 8;
        for ($i = 0; $i < 8; $i++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return sprintf('%04X', $crc);
}
function qris_nominal($nominal) {
    $q = substr(QRIS_TOKO, 0, -4);
    $q = str_replace('010211', '010212', $q); // 12 = QR sekali pakai
    $tag = '54' . sprintf('%02d', strlen((string) $nominal)) . $nominal;
    $q = str_replace('5802ID', $tag . '5802ID', $q);
    return $q . crc16($q);
}
