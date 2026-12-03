<?php

// Memanggil file functions.php
require_once 'functions.php';

// Mengambil ID pertanyaan dari URL
$id = (int) ($_GET['id'] ?? 0);

// Mengambil data pertanyaan beserta nama dan role pengguna
$stmt = $pdo->prepare(
    'SELECT questions.*, users.name, users.role
     FROM questions
     JOIN users ON users.id = questions.user_id
     WHERE questions.id = ?'
);

$stmt->execute([$id]);
$q = $stmt->fetch(PDO::FETCH_ASSOC);

// Memeriksa apakah pertanyaan ditemukan
if (!$q) die('Pertanyaan tidak ditemukan.');

// Memproses jawaban ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Memastikan pengguna sudah login dan memeriksa CSRF
    requireLogin();
    checkCsrf();

    // Mengambil isi jawaban dari form
    $body = trim($_POST['body'] ?? '');

    // Memastikan isi jawaban tidak kosong
    if ($body !== '') {

        // Menyimpan jawaban ke database
        $add = $pdo->prepare(
            'INSERT INTO answers(question_id, user_id, body)
             VALUES(?,?,?)'
        );

        $add->execute([$id, user()['id'], $body]);

        // Mengarahkan kembali ke halaman pertanyaan
        go('view.php?id=' . $id);
    }
}

// Mengambil seluruh jawaban berdasarkan ID pertanyaan
// Jawaban diurutkan berdasarkan waktu pembuatan secara ascending
$ans = $pdo->prepare(
    'SELECT answers.*, users.name, users.role
     FROM answers
     JOIN users ON users.id = answers.user_id
     WHERE question_id = ?
     ORDER BY answers.created_at ASC'
);

$ans->execute([$id]);
$answers = $ans->fetchAll(PDO::FETCH_ASSOC);

// Menentukan judul halaman dan menampilkan header
$pageTitle = $q['title'];
include 'header.php';

?>

<!-- Bagian utama halaman detail pertanyaan -->
<main class="container">

    <!-- Tautan untuk kembali ke halaman forum -->
    <a class="muted small" href="index.php">← Kembali ke forum</a>

    <!-- Menampilkan informasi utama pertanyaan -->
    <article class="card" style="margin-top:15px">

        <!-- Menampilkan kategori pertanyaan -->
        <span class="tag">
            <?= e($q['category']) ?>
        </span>

        <!-- Menampilkan judul pertanyaan -->
        <h1 style="margin-bottom:8px">
            <?= e($q['title']) ?>
        </h1>

        <!-- Menampilkan informasi pembuat pertanyaan dan tanggal -->
        <div class="meta">

            <span>Oleh <?= e($q['name']) ?></span>

            <?php if ($q['role'] === 'developer'): ?>
                <span class="developer">✦ Developer</span>
            <?php endif; ?>

            <span>
                <?= date('d M Y, H:i', strtotime($q['created_at'])) ?>
            </span>

        </div>

        <!-- Menampilkan isi pertanyaan -->
        <p class="question-text" style="font-size:16px;margin:10px 0 12px"><?= e(trim($q['body'])) ?></p>

        <!-- Menampilkan tombol ubah dan hapus jika pengguna memiliki izin -->
        <!-- Menampilkan tombol ubah (khusus pemilik) dan hapus (pemilik atau developer) -->
        <?php
        $currentUser = user();
        $canEditQuestion = $currentUser && ((int) $currentUser['id'] === (int) $q['user_id']);
        $canDeleteQuestion = $currentUser && (
            (int) $currentUser['id'] === (int) $q['user_id'] ||
            ($currentUser['role'] ?? '') === 'developer'
        );
        ?>
        <?php if ($canEditQuestion || $canDeleteQuestion): ?>

            <div class="actions">

                <?php if ($canEditQuestion): ?>
                    <a class="btn secondary" href="edit.php?id=<?= $id ?>">
                        Ubah pertanyaan
                    </a>
                <?php endif; ?>

                <?php if ($canDeleteQuestion): ?>
                    <!-- Form untuk menghapus pertanyaan -->
                    <form method="post" action="delete.php">

                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <button class="btn danger" type="submit">
                            Hapus
                        </button>

                    </form>
                <?php endif; ?>

            </div>

        <?php endif; ?>

    </article>

    <!-- Bagian diskusi dan daftar jawaban -->
    <section class="card">

        <h2>Diskusi (<?= count($answers) ?> jawaban)</h2>

        <!-- Menampilkan pesan jika belum ada jawaban -->
        <?php if (!$answers): ?>
            <p class="muted">
                Belum ada jawaban. Jadilah yang pertama membantu!
            </p>
        <?php endif; ?>

        <!-- Mengulang dan menampilkan seluruh jawaban -->
        <!-- Mengulang dan menampilkan seluruh jawaban -->
        <?php foreach ($answers as $a): ?>

            <div class="answer">

                <strong><?= e($a['name']) ?></strong>

                <!-- Menampilkan badge jika penjawab adalah Developer -->
                <?php if ($a['role'] === 'developer'): ?>
                    <span class="developer">✦ Developer</span>
                <?php endif; ?>

                <!-- Menampilkan tanggal dan waktu jawaban -->
                <div class="muted small">
                    <?= date('d M Y, H:i', strtotime($a['created_at'])) ?>
                </div>

                <!-- Menampilkan isi jawaban -->
                <p style="white-space:pre-wrap;margin:6px 0 0"><?= e(trim($a['body'])) ?></p>

                <!-- Tombol ubah hanya untuk penulis jawaban; hapus untuk penulis jawaban atau developer -->
                <?php
                $canEditAnswer = $currentUser && ((int) $currentUser['id'] === (int) $a['user_id']);
                $canDeleteAnswer = $currentUser && (
                    (int) $currentUser['id'] === (int) $a['user_id'] ||
                    ($currentUser['role'] ?? '') === 'developer'
                );
                ?>
                <?php if ($canEditAnswer || $canDeleteAnswer): ?>
                    <div class="actions" style="margin-top:8px">

                        <?php if ($canEditAnswer): ?>
                            <a class="btn secondary" href="edit_answer.php?id=<?= (int) $a['id'] ?>" style="padding:6px 11px;font-size:12px">
                                Ubah jawaban
                            </a>
                        <?php endif; ?>

                        <?php if ($canDeleteAnswer): ?>
                            <form method="post" action="delete_answer.php" onsubmit="return confirm('Hapus jawaban ini?');">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="answer_id" value="<?= (int) $a['id'] ?>">
                                <input type="hidden" name="question_id" value="<?= (int) $id ?>">
                                <button class="btn danger" type="submit" style="padding:6px 11px;font-size:12px">
                                    Hapus
                                </button>
                            </form>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- Menampilkan form jawaban jika pengguna sudah login -->
    <?php if (user()): ?>

        <section class="card">

            <h3>Tulis jawaban</h3>

            <form method="post">

                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                <!-- Kolom untuk menulis jawaban -->
                <textarea
                    name="body"
                    required
                    placeholder="Bagikan jawaban atau pendapatmu..."
                ></textarea>

                <button class="btn" type="submit">
                    Kirim jawaban
                </button>

            </form>

        </section>

    <!-- Menampilkan tautan masuk atau daftar jika belum login -->
    <?php else: ?>

        <div class="card">

            <p class="muted">
                Ingin ikut menjawab?
                <a href="login.php" style="color:var(--primary)">Masuk</a>
                atau
                <a href="register.php" style="color:var(--primary)">daftar akun</a>.
            </p>

        </div>

    <?php endif; ?>

</main>

<!-- Memanggil footer halaman -->
<?php include 'footer.php'; ?>