<?php

// Memanggil file functions.php
require_once 'functions.php';

// Memastikan pengguna sudah login
requireLogin();

// Mengambil ID pertanyaan dari URL
$id = (int) ($_GET['id'] ?? 0);

// Mengambil data pertanyaan berdasarkan ID
$stmt = $pdo->prepare('SELECT * FROM questions WHERE id=?');
$stmt->execute([$id]);
$q = $stmt->fetch(PDO::FETCH_ASSOC);

// Memeriksa apakah pertanyaan ditemukan
if (!$q) {
    die('Pertanyaan tidak ditemukan.');
}

// Memeriksa apakah pengguna adalah pemilik pertanyaan
if ((int) user()['id'] !== (int) $q['user_id']) {
    die('Kamu tidak memiliki akses untuk mengubah pertanyaan ini.');
}

// Menyiapkan variabel untuk menampung pesan kesalahan
$error = '';

// Memeriksa apakah formulir dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Memeriksa token CSRF untuk keamanan formulir
    checkCsrf();

    // Mengambil data judul, isi, dan kategori dari formulir
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $category = $_POST['category'] ?? '';

    // Memvalidasi kelengkapan data dan kategori yang dipilih
    if ($title === '' || $body === '' || !in_array($category, categoryList(), true)) {
        $error = 'Semua kolom wajib diisi.';
    } else {

        // Menyiapkan query untuk memperbarui data pertanyaan
        $up = $pdo->prepare('UPDATE questions SET title=?,body=?,category=?,updated_at=NOW() WHERE id=?');

        // Menyimpan perubahan pertanyaan ke database
        $up->execute([$title, $body, $category, $id]);

        // Mengarahkan pengguna ke halaman detail pertanyaan
        go('view.php?id=' . $id);
    }
}

// Menentukan judul halaman dan memanggil header
$pageTitle = 'Edit Pertanyaan';
include 'header.php';

?>

<!-- Bagian utama halaman edit pertanyaan -->
<main class="container">

    <div class="card form-card">

        <h1>Ubah pertanyaan</h1>

        <!-- Menampilkan pesan kesalahan jika terdapat kesalahan -->
        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Formulir untuk mengubah data pertanyaan -->
        <form method="post">

            <!-- Menyimpan token CSRF untuk keamanan formulir -->
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

            <label>Judul</label>
            <input name="title" required maxlength="180" value="<?= e($q['title']) ?>">

            <label>Kategori</label>
            <select name="category">

                <!-- Menampilkan pilihan kategori yang tersedia -->
                <?php foreach (categoryList() as $c): ?>
                    <option <?= $q['category'] === $c ? 'selected' : '' ?>>
                        <?= e($c) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Isi pertanyaan</label>
            <textarea name="body" required><?= e($q['body']) ?></textarea>

            <!-- Tombol untuk menyimpan perubahan pertanyaan -->
            <button class="btn" type="submit">Simpan perubahan</button>

            <!-- Tautan untuk membatalkan proses edit -->
            <a class="btn secondary" href="view.php?id=<?= $id ?>">Batal</a>

        </form>

    </div>

</main>

<!-- Memanggil footer halaman -->
<?php include 'footer.php'; ?>