<?php
// Memuat fungsi helper dan memastikan pengguna sudah login sebelum mengakses halaman
require_once 'functions.php';
requireLogin();

// Menyiapkan variabel pesan error awal
$error = '';

// Memproses pengiriman form saat request menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Memvalidasi token CSRF untuk mencegah serangan Cross-Site Request Forgery
    checkCsrf();

    // Mengambil dan membersihkan input dari form
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $category = $_POST['category'] ?? '';

    // Memvalidasi bahwa judul, isi, dan kategori valid sesuai daftar kategori
    if ($title === '' || $body === '' || !in_array($category, categoryList(), true)) {
        $error = 'Judul, isi, dan kategori wajib diisi.';
    } else {
        // Menyimpan pertanyaan baru ke database menggunakan prepared statement
        $stmt = $pdo->prepare('INSERT INTO questions(user_id,title,body,category) VALUES(?,?,?,?)');
        $stmt->execute([user()['id'], $title, $body, $category]);

        // Mengarahkan pengguna ke halaman detail pertanyaan yang baru dibuat
        go('view.php?id=' . $pdo->lastInsertId());
    }
}

// Mengatur judul halaman dan menyertakan template header
$pageTitle = 'Buat Pertanyaan';
include 'header.php';
?>
<main class="container">
    <div class="card form-card">
        <h1>Buat pertanyaan baru</h1>
        <p class="muted">Jelaskan pertanyaanmu dengan jelas agar mudah dipahami.</p>

        <!-- Menampilkan pesan error jika validasi gagal -->
        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Form pembuatan pertanyaan baru -->
        <form method="post">
            <!-- Token CSRF tersembunyi untuk keamanan form -->
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

            <!-- Input judul pertanyaan -->
            <label>Judul pertanyaan</label>
            <input name="title" maxlength="180" required placeholder="Contoh: Apa perbedaan HTML dan PHP?">

            <!-- Dropdown pilihan kategori -->
            <label>Kategori</label>
            <select name="category" required>
                <option value="">Pilih kategori</option>
                <?php foreach (categoryList() as $c): ?>
                    <option><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- Area teks untuk detail pertanyaan -->
            <label>Detail pertanyaan</label>
            <textarea name="body" required placeholder="Tuliskan konteks dan detail pertanyaanmu..."></textarea>

            <!-- Tombol submit dan tombol batal -->
            <button class="btn" type="submit">Publikasikan pertanyaan</button>
            <a class="btn secondary" href="index.php">Batal</a>
        </form>
    </div>
</main>
<?php include 'footer.php'; ?>