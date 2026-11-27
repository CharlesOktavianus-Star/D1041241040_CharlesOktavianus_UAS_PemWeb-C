
<?php

// Memanggil file functions.php
require_once 'functions.php';

// Mengarahkan pengguna ke halaman utama jika sudah login
if (user()) go('index.php');

// Menyiapkan variabel untuk menampung pesan kesalahan
$error = '';

// Memeriksa apakah formulir dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Memeriksa token CSRF untuk keamanan formulir
    checkCsrf();

    // Mengambil data nama, email, dan password dari formulir
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Memvalidasi nama, format email, dan panjang password
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Isi semua data dengan benar. Password minimal 6 karakter.';
    } else {

        // Memeriksa apakah email sudah terdaftar di database
        $check = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $check->execute([$email]);

        // Menampilkan pesan jika email sudah digunakan
        if ($check->fetch()) {
            $error = 'Email sudah terdaftar.';
        } else {

            // Menentukan role pengguna berdasarkan jumlah akun
            // Pendaftar pertama menjadi Developer, berikutnya menjadi Member
            $role = ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() == 0) ? 'developer' : 'member';

            // Menyiapkan query untuk menyimpan data pengguna baru
            $stmt = $pdo->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');

            // Menyimpan data pengguna dengan password yang sudah di-hash
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);

            // Membuat session pengguna setelah berhasil mendaftar
            $_SESSION['user'] = ['id' => $pdo->lastInsertId(), 'name' => $name, 'role' => $role];

            // Mengarahkan pengguna ke halaman utama
            go('index.php');
        }
    }
}

// Menentukan judul halaman dan memanggil header
$pageTitle = 'Daftar';
include 'header.php';

?>

<!-- Bagian utama halaman pendaftaran -->
<main class="container">

    <div class="card form-card">

        <h1>Bergabung dengan Tanyain</h1>

        <p class="muted">Buat akun untuk mulai bertanya dan berdiskusi.</p>

        <!-- Menampilkan pesan kesalahan jika terdapat kesalahan -->
        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Formulir pendaftaran akun -->
        <form method="post">

            <!-- Menyimpan token CSRF untuk keamanan formulir -->
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

            <label>Nama lengkap</label>
            <input name="name" required maxlength="80" placeholder="Nama kamu">

            <label>Email</label>
            <input type="email" name="email" required placeholder="nama@email.com">

            <label>Password</label>
            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter">

            <button class="btn" type="submit">Daftar sekarang</button>

        </form>

        <!-- Tautan menuju halaman login bagi pengguna yang sudah memiliki akun -->
        <p class="muted small">
            Sudah punya akun?
            <a href="login.php" style="color:var(--primary)">Masuk</a>
        </p>

        <!-- Informasi mengenai akun Developer pertama -->
        <p class="muted small">Akun pertama yang mendaftar otomatis menjadi Developer.</p>

    </div>

</main>

<!-- Memanggil footer halaman -->
<?php include 'footer.php'; ?>