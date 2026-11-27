<?php
// Memuat fungsi helper dan memastikan pengguna sudah login
require_once 'functions.php';
requireLogin();

// Mengarahkan ke halaman utama jika request bukan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('index.php');
}

// Memvalidasi token CSRF untuk mencegah serangan Cross-Site Request Forgery
checkCsrf();

// Mengambil ID pertanyaan dari input POST dan mengubahnya menjadi integer
$id = (int)($_POST['id'] ?? 0);

// Mencari data pertanyaan berdasarkan ID di database
$stmt = $pdo->prepare('SELECT * FROM questions WHERE id=?');
$stmt->execute([$id]);
$q = $stmt->fetch(PDO::FETCH_ASSOC);

// Menghentikan proses jika pertanyaan tidak ditemukan
if (!$q) {
    die('Pertanyaan tidak ditemukan.');
}

// Memeriksa hak akses pengguna sebelum menghapus pertanyaan
if (!canManage($q)) {
    die('Kamu tidak memiliki akses untuk menghapus pertanyaan ini.');
}

// Menghapus pertanyaan dari database berdasarkan ID
$del = $pdo->prepare('DELETE FROM questions WHERE id=?');
$del->execute([$id]);

// Mengarahkan kembali ke halaman utama setelah penghapusan berhasil
go('index.php');