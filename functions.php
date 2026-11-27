
<?php

// Memanggil file config.php untuk menghubungkan aplikasi dengan database
require_once 'config.php';

// Mengamankan output agar karakter HTML tidak dieksekusi oleh browser
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Mengambil data pengguna yang sedang login dari session
function user() {
    return $_SESSION['user'] ?? null;
}

// Memeriksa apakah pengguna yang sedang login memiliki role Developer
function isDeveloper() {
    return user() && user()['role'] === 'developer';
}

// Memastikan pengguna sudah login sebelum mengakses halaman tertentu
function requireLogin() {
    if (!user()) {
        header('Location: login.php');
        exit;
    }
}

// Memeriksa apakah pengguna memiliki izin untuk mengelola pertanyaan
// Developer dapat mengelola semua pertanyaan, sedangkan Member hanya miliknya sendiri
function canManage($question) {
    return user() && (isDeveloper() || user()['id'] == $question['user_id']);
}

// Mengarahkan pengguna ke halaman atau URL yang ditentukan
function go($url) {
    header("Location: $url");
    exit;
}

// Membuat token CSRF jika belum tersedia dalam session
function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// Memeriksa token CSRF ketika formulir dikirim menggunakan metode POST
function checkCsrf() {
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']))
    ) {
        die('Permintaan tidak valid. Silakan kembali dan coba lagi.');
    }
}

// Menyediakan daftar kategori yang dapat digunakan dalam forum
function categoryList() {
    return [
        'Pemrograman',
        'Matematika',
        'Jaringan',
        'Basis Data',
        'Kecerdasan Buatan',
        'Skripsi & Penelitian',
        'Umum'
    ];
}