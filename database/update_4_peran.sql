-- Untuk database yang sudah terlanjur diimpor
USE hikmah_coffe;
-- Akun lama keuangan dan gudang dinonaktifkan (riwayatnya tetap ada)
UPDATE users SET aktif = 0, peran = 'admin' WHERE peran IN ('keuangan','gudang');
ALTER TABLE users MODIFY peran ENUM('kasir','koki','admin','owner') NOT NULL;
