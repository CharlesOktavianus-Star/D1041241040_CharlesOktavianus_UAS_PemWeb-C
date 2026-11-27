<?php
// Ubah pengaturan ini sesuai database di komputer/server kamu.
$host   = 'localhost'; // Nama host database (umumnya localhost)
$dbname = 'tanyain';   // Nama database aplikasi
$dbuser = 'root';      // Username database
$dbpass = '';          // Password database (kosongkan jika default XAMPP/Laragon)

try {
    // Membuat koneksi ke database MySQL menggunakan PDO dengan encoding UTF-8
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);

    // Mengatur agar PDO melempar exception jika terjadi error query/koneksi
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Menghentikan eksekusi dan menampilkan pesan jika koneksi gagal
    die('Koneksi database gagal. Periksa pengaturan di config.php.');
}

// Memulai session PHP jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}