<?php

// Memanggil file functions.php dan memeriksa token CSRF
require_once 'functions.php';
checkCsrf();

// Mengubah tema dari light ke dark atau sebaliknya
$_SESSION['theme'] = (($_SESSION['theme'] ?? 'light') === 'light') ? 'dark' : 'light';

// Mengambil alamat halaman sebelumnya
// Jika tidak tersedia, pengguna diarahkan ke index.php
$back = $_SERVER['HTTP_REFERER'] ?? 'index.php';

// Memastikan alamat tujuan berasal dari host yang sama
// Jika berbeda, arahkan kembali ke index.php
if (strpos($back, $_SERVER['HTTP_HOST']) === false) {
    $back = 'index.php';
}

// Mengarahkan pengguna kembali ke halaman sebelumnya
go($back);