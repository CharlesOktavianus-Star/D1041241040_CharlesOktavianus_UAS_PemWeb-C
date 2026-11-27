
<?php

// Memanggil file functions.php
require_once 'functions.php';

// Menentukan judul halaman
$pageTitle = 'Forum Diskusi Akademik';

// Mengambil kata kunci pencarian dari URL
$search = trim($_GET['q'] ?? '');

// Mengambil kategori yang dipilih dari URL
$category = trim($_GET['category'] ?? '');

// Menyiapkan query untuk mengambil pertanyaan beserta nama dan role pembuatnya
$sql = "SELECT questions.*, users.name, users.role FROM questions JOIN users ON users.id=questions.user_id WHERE 1=1";

// Menyiapkan array untuk menampung parameter query
$params = [];

// Menambahkan kondisi pencarian berdasarkan judul atau isi pertanyaan
if ($search !== '') {
    $sql .= " AND (questions.title LIKE ? OR questions.body LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Menambahkan kondisi berdasarkan kategori yang dipilih
if ($category !== '') {
    $sql .= " AND questions.category=?";
    $params[] = $category;
}

// Mengurutkan pertanyaan berdasarkan waktu terbaru
$sql .= " ORDER BY questions.created_at DESC";

// Menjalankan query untuk mengambil daftar pertanyaan
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung jumlah seluruh pengguna terdaftar
$countUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Menghitung jumlah seluruh pertanyaan
$countQuestions = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();

// Memanggil header halaman
include 'header.php';

?>

<!-- Bagian utama halaman forum -->
<main class="container">

    <!-- Bagian pengenalan atau hero halaman -->
    <section class="hero">
        <h1>Punya pertanyaan?<br>Yuk, tanyain di sini.</h1>
        <p>Temukan jawaban, berbagi pengetahuan, dan berdiskusi bersama komunitas akademik. Tidak ada pertanyaan yang terlalu sederhana untuk dipelajari.</p>
    </section>

    <!-- Mengatur bagian diskusi dan sidebar -->
    <div class="grid">

        <section>

            <!-- Bagian daftar diskusi dan fitur pencarian -->
            <div class="card">

                <div class="layout-title">

                    <h2>Diskusi terbaru</h2>

                    <!-- Menampilkan tombol buat pertanyaan jika pengguna sudah login -->
                    <?php if (user()): ?>
                        <a class="btn" href="ask.php">+ Buat Pertanyaan</a>
                    <?php endif; ?>

                </div>

                <!-- Formulir pencarian pertanyaan -->
                <form class="searchrow" method="get">
                    <input type="text" name="q" placeholder="Cari topik atau pertanyaan..." value="<?= e($search) ?>">
                    <button class="btn" type="submit">Cari</button>
                </form>

                <!-- Formulir untuk memilih kategori diskusi -->
                <form method="get" style="margin-top:10px">

                    <select name="category" onchange="this.form.submit()">

                        <option value="">Semua kategori</option>

                        <!-- Menampilkan seluruh pilihan kategori -->
                        <?php foreach (categoryList() as $c): ?>
                            <option value="<?= e($c) ?>" <?= $category === $c ? 'selected' : '' ?>>
                                <?= e($c) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                </form>

            </div>

            <!-- Menampilkan pesan jika tidak ada pertanyaan yang ditemukan -->
            <?php if (!$questions): ?>
                <div class="card empty">
                    Belum ada pertanyaan yang cocok. Jadilah orang pertama yang memulai diskusi!
                </div>
            <?php endif; ?>

            <!-- Mengulang dan menampilkan seluruh pertanyaan -->
            <?php foreach ($questions as $q): ?>

                <article class="card">

                    <!-- Menampilkan kategori pertanyaan -->
                    <span class="tag"><?= e($q['category']) ?></span>

                    <!-- Menampilkan judul pertanyaan beserta tautan detailnya -->
                    <div class="question-title">
                        <a href="view.php?id=<?= $q['id'] ?>"><?= e($q['title']) ?></a>
                    </div>

                    <!-- Menampilkan informasi pembuat pertanyaan dan tanggal -->
                    <div class="meta">

                        <span>Oleh <?= e($q['name']) ?></span>

                        <!-- Menampilkan badge jika pembuat pertanyaan adalah Developer -->
                        <?php if ($q['role'] === 'developer'): ?>
                            <span class="developer">✦ Developer</span>
                        <?php endif; ?>

                        <span><?= date('d M Y, H:i', strtotime($q['created_at'])) ?></span>

                    </div>

                    <!-- Menampilkan ringkasan isi pertanyaan maksimal 190 karakter -->
                    <p class="question-text"><?= e(mb_strimwidth($q['body'], 0, 190, '...')) ?></p>

                    <!-- Tautan untuk membaca diskusi secara lengkap -->
                    <a class="muted small" href="view.php?id=<?= $q['id'] ?>">Baca diskusi →</a>

                </article>

            <?php endforeach; ?>

        </section>

        <!-- Bagian sidebar di sebelah daftar diskusi -->
        <aside class="sidebar">

            <!-- Menampilkan informasi dan statistik Tanyain -->
            <div class="card">

                <h3>Tentang Tanyain</h3>

                <p class="muted small">Forum tanya jawab untuk membantu mahasiswa saling berbagi ilmu dan pengalaman akademik.</p>

                <!-- Menampilkan jumlah pertanyaan -->
                <div class="stat"><?= $countQuestions ?></div>
                <div class="muted small">Pertanyaan terpublikasi</div>

                <!-- Menampilkan jumlah pengguna terdaftar -->
                <div class="stat" style="margin-top:12px"><?= $countUsers ?></div>
                <div class="muted small">Pengguna terdaftar</div>

            </div>

            <!-- Menampilkan daftar kategori diskusi -->
            <div class="card">

                <h3>Kategori diskusi</h3>

                <!-- Mengulang seluruh kategori dan membuat tautan penyaringan -->
                <?php foreach (categoryList() as $c): ?>
                    <p style="margin:9px 0">
                        <a class="muted small" href="index.php?category=<?= urlencode($c) ?>">› <?= e($c) ?></a>
                    </p>
                <?php endforeach; ?>

            </div>

            <!-- Bagian ajakan untuk mulai berdiskusi -->
            <div class="card">

                <h3>Mulai berdiskusi</h3>

                <p class="muted small">Daftar akun untuk membuat pertanyaan dan ikut berdiskusi.</p>

                <!-- Menampilkan tombol sesuai status login pengguna -->
                <?php if (!user()): ?>
                    <a class="btn" href="register.php">Buat akun gratis</a>
                <?php else: ?>
                    <a class="btn" href="ask.php">Tulis pertanyaan</a>
                <?php endif; ?>

            </div>

        </aside>

    </div>

</main>

<!-- Memanggil footer halaman -->
<?php include 'footer.php'; ?>