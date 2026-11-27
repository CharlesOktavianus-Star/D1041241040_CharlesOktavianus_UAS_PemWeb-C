<?php
// Memuat file fungsi helper utama (seperti user(), go(), checkCsrf(), csrfToken(), e(), dll.) serta inisialisasi koneksi/session
require_once 'functions.php';

// Jika pengguna sudah berstatus login, langsung alihkan ke halaman utama (index.php)
if (user()) {
    go('index.php');
}

// Menyiapkan variabel penampung pesan error login
$error = '';

// Memproses data hanya ketika form dikirim dengan metode HTTP POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Memvalidasi token CSRF untuk mencegah serangan Cross-Site Request Forgery
    checkCsrf();

    // Mengambil input email (menghapus spasi di awal/akhir) dan password mentah dari form POST
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Menyiapkan query berparameter (prepared statement) untuk mencari pengguna berdasarkan email (aman dari SQL Injection)
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    // Menjalankan query dengan nilai email yang diinputkan
    $stmt->execute([$email]);

    // Mengambil satu baris data pengguna sebagai array asosiatif
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    // Memeriksa apakah akun ditemukan dan password cocok dengan hash yang tersimpan di database
    if ($account && password_verify($password, $account['password'])) {
        // Memperbarui ID session lama untuk mencegah serangan Session Fixation setelah login berhasil
        session_regenerate_id(true);

        // Menyimpan data penting pengguna yang berhasil login ke dalam session
        $_SESSION['user'] = [
            'id'   => $account['id'],
            'name' => $account['name'],
            'role' => $account['role']
        ];

        // Mengarahkan pengguna ke halaman index.php setelah login sukses
        go('index.php');
    } else {
        // Menetapkan pesan error jika email tidak ditemukan atau password tidak sesuai
        $error = 'Email atau password salah.';
    }
}

// Menentukan judul halaman sebelum memuat template header
$pageTitle = 'Masuk';
// Menyertakan bagian atas/header HTML halaman
include 'header.php';
?>

<!-- Kontainer utama konten halaman -->
<main class="container">
    <!-- Kotak kartu khusus untuk tampilan form -->
    <div class="card form-card">
        <h1>Selamat datang kembali!</h1>

        <!-- Teks pengantar singkat untuk pengguna -->
        <p class="muted">
            Masuk untuk melanjutkan diskusi.
        </p>

        <!-- Menampilkan kotak pesan error jika variabel $error tidak kosong -->
        <?php if ($error): ?>
            <div class="notice error">
                <!-- Mencetak pesan error dengan escaping agar aman dari XSS -->
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Form login yang mengirimkan data ke halaman ini sendiri via metode POST -->
        <form method="post">
            <!-- Input tersembunyi berisi token CSRF untuk verifikasi keamanan saat form disubmit -->
            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrfToken()) ?>"
            >

            <!-- Field input email pengguna (wajib diisi) -->
            <label>Email</label>
            <input
                type="email"
                name="email"
                required
                placeholder="nama@email.com"
            >

            <!-- Field input password pengguna (wajib diisi) -->
            <label>Password</label>
            <input
                type="password"
                name="password"
                required
                placeholder="Password"
            >

            <!-- Tombol submit untuk mengirimkan data login -->
            <button class="btn" type="submit">
                Masuk
            </button>
        </form>

        <!-- Tautan menuju halaman registrasi bagi pengguna yang belum memiliki akun -->
        <p class="muted small">
            Belum punya akun?
            <a href="register.php" style="color:var(--primary)">
                Daftar
            </a>
        </p>
    </div>
</main>

<!-- Menyertakan bagian bawah/footer HTML halaman -->
<?php include 'footer.php'; ?>