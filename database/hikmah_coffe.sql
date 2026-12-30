-- Database Hikmah Coffe (MySQL / MariaDB, XAMPP)
CREATE DATABASE IF NOT EXISTS hikmah_coffe CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE hikmah_coffe;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL, -- diisi dari password_hash() PHP
  peran ENUM('kasir','admin','koki','owner','keuangan','gudang') NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kategori ENUM('makanan','minuman','barang') NOT NULL,
  harga INT UNSIGNED NOT NULL,
  foto VARCHAR(255) NULL,
  tersedia TINYINT(1) NOT NULL DEFAULT 1,
  dihapus_pada DATETIME NULL -- menu "dihapus" tetap ada di riwayat pesanan
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kasir_id INT NOT NULL,
  nama_pelanggan VARCHAR(100) NOT NULL,
  nomor_meja VARCHAR(10) NOT NULL,
  catatan VARCHAR(255) NULL,
  total INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('menunggu_bayar','antrian','dibuat','diantar','selesai','batal') NOT NULL DEFAULT 'menunggu_bayar',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dibayar_pada DATETIME NULL,
  FOREIGN KEY (kasir_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  menu_id INT NOT NULL,
  nama_menu VARCHAR(100) NOT NULL, -- disalin agar riwayat tidak berubah
  harga INT UNSIGNED NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
  FOREIGN KEY (menu_id) REFERENCES menu(id)
) ENGINE=InnoDB;

CREATE TABLE bahan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  stok INT NOT NULL DEFAULT 0, -- stok awal; setelah itu berubah lewat stok_masuk / stok_keluar
  stok_minimum INT NOT NULL DEFAULT 0,
  dihapus_pada DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE stok_masuk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bahan_id INT NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  nama_pemasok VARCHAR(100) NOT NULL,
  dicatat_oleh INT NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (bahan_id) REFERENCES bahan(id),
  FOREIGN KEY (dicatat_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE stok_keluar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bahan_id INT NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  nama_penerima VARCHAR(100) NOT NULL,
  dicatat_oleh INT NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah_pada DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (bahan_id) REFERENCES bahan(id),
  FOREIGN KEY (dicatat_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pengeluaran (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  dicatat_oleh INT NOT NULL,
  FOREIGN KEY (dicatat_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pengaturan (
  kunci VARCHAR(50) PRIMARY KEY,
  nilai TEXT NOT NULL
) ENGINE=InnoDB;

CREATE VIEW arus_kas AS
  SELECT dibayar_pada AS waktu, CONCAT('Pesanan #', id) AS keterangan, total AS masuk, 0 AS keluar
  FROM pesanan WHERE dibayar_pada IS NOT NULL AND status <> 'batal'
  UNION ALL
  SELECT CAST(tanggal AS DATETIME), keterangan, 0, jumlah FROM pengeluaran;

DELIMITER //
CREATE TRIGGER stok_masuk_tambah AFTER INSERT ON stok_masuk FOR EACH ROW
BEGIN
  UPDATE bahan SET stok = stok + NEW.jumlah WHERE id = NEW.bahan_id;
END//

CREATE TRIGGER stok_keluar_cek BEFORE INSERT ON stok_keluar FOR EACH ROW
BEGIN
  IF NEW.jumlah = 0 OR NEW.jumlah > (SELECT stok FROM bahan WHERE id = NEW.bahan_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah 0 atau stok tidak cukup';
  END IF;
END//

CREATE TRIGGER stok_keluar_kurang AFTER INSERT ON stok_keluar FOR EACH ROW
BEGIN
  UPDATE bahan SET stok = stok - NEW.jumlah WHERE id = NEW.bahan_id;
END//

CREATE TRIGGER stok_keluar_ubah BEFORE UPDATE ON stok_keluar FOR EACH ROW
BEGIN
  IF NEW.jumlah = 0 OR CAST(NEW.jumlah AS SIGNED) >
     (SELECT stok + IF(id = OLD.bahan_id, OLD.jumlah, 0) FROM bahan WHERE id = NEW.bahan_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah 0 atau stok tidak cukup';
  END IF;
  UPDATE bahan SET stok = stok + OLD.jumlah WHERE id = OLD.bahan_id;
  UPDATE bahan SET stok = stok - NEW.jumlah WHERE id = NEW.bahan_id;
END//

CREATE TRIGGER stok_keluar_tolak_hapus BEFORE DELETE ON stok_keluar FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Catatan stok keluar tidak boleh dihapus';
END//
DELIMITER ;

INSERT INTO pengaturan VALUES ('nama_toko','Hikmah Coffe'), ('qris_kode','');

-- Contoh menu, silakan ganti
INSERT INTO menu (nama, kategori, harga) VALUES
  ('Kopi Susu Gula Aren','minuman',18000),
  ('Americano','minuman',15000),
  ('Cappuccino','minuman',22000),
  ('Roti Bakar Cokelat','makanan',16000),
  ('Kentang Goreng','makanan',14000);