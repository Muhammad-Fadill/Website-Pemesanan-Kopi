<?php
// Jalankan sekali dari terminal: C:\xampp\php\php.exe Fitur\setup.php
if (PHP_SAPI !== 'cli') exit;
$db = new PDO('mysql:host=127.0.0.1;dbname=hikmah_coffe;charset=utf8mb4', 'root', '');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// Kolom untuk mengunci akun setelah 5 kali salah kata sandi
$db->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS gagal INT NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS dikunci_sampai DATETIME NULL');

$s = $db->prepare('INSERT INTO users (nama, username, password_hash, peran) VALUES (?,?,?,?)
    ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), gagal = 0, dikunci_sampai = NULL');
foreach (['kasir', 'admin', 'koki', 'owner', 'keuangan', 'gudang'] as $peran) {
    echo "Kata sandi untuk '$peran' (minimal 8 huruf): ";
    $sandi = trim(fgets(STDIN));
    if (strlen($sandi) < 8) { echo "Terlalu pendek, dilewati.\n"; continue; }
    $s->execute([ucfirst($peran), $peran, password_hash($sandi, PASSWORD_DEFAULT), $peran]);
}
echo "Selesai.\n";
