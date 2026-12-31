# Fitur Website Hikmah Coffe

Dibuat dengan PHP dan MySQL (XAMPP), untuk dipakai di komputer.

## Alur pesanan
Kasir membuat pesanan → pelanggan bayar QRIS → kasir cek uang masuk → koki membuat → diantar → selesai.

## Login (semua peran)
- Masuk dengan username dan kata sandi, lalu keluar.
- Halaman yang terbuka sesuai peran.

## Kasir
- Pilih menu bergambar per kategori: makanan, minuman, barang.
- Isi nama pelanggan, nomor meja, jumlah, dan catatan.
- Total dihitung otomatis.
- Tampilkan QRIS dari kode milik toko.
- Tombol "Uang sudah masuk, kirim ke koki".
- Lihat status pesanan.

## Koki
- Lihat pesanan yang sudah dibayar beserta gambar dan catatannya.
- Ubah status: mulai buat, antar pesanan, sudah sampai.

## Admin
- Tambah, ubah, dan hapus menu (nama, harga, kategori, foto).
- Tandai menu tersedia atau habis.

## Admin: gudang
- Tambah, ubah, dan hapus bahan.
- Catat stok masuk beserta nama pemasok.
- Catat stok keluar beserta nama penerima.
- Catatan stok keluar bisa diubah, tidak bisa dihapus.
- Tanda untuk stok yang menipis.

## Admin: keuangan
- Lihat uang masuk dari penjualan.
- Catat pengeluaran.
- Lihat arus kas dan selisihnya.
- Unduh laporan.

## Owner
- Ubah nama, username, dan kata sandi akun staf.
- Ringkasan pendapatan dan jumlah pesanan hari ini.
- Lihat semua pesanan, keuangan, dan stok (hanya melihat).
- Menu terlaris.

## Belum diputuskan
- QRIS dengan nominal otomatis: perlu kode QRIS toko dan persetujuan penyedianya. Cadangannya, pelanggan mengetik nominal sendiri.
- Kelola akun staf oleh admin.