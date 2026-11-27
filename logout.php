<?php

// Memanggil file functions.php
require_once 'functions.php';

// Mengosongkan seluruh data session
$_SESSION = [];

// Menghapus session yang sedang aktif
session_destroy();

// Mengarahkan pengguna kembali ke halaman utama
go('index.php');