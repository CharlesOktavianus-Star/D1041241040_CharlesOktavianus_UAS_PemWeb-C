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

// Memproses jawaban atau balasan ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Memastikan pengguna sudah login dan memeriksa CSRF
    requireLogin();
    checkCsrf();

    // Mengambil isi jawaban dan ID induk (jika membalas jawaban tertentu)
    $body     = trim($_POST['body'] ?? '');
    $parentId = !empty($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;

    // Memastikan isi jawaban tidak kosong
    if ($body !== '') {

        // Memvalidasi bahwa parent_id valid dan milik pertanyaan yang sama
        if ($parentId !== null) {
            $checkParent = $pdo->prepare(
                'SELECT id FROM answers WHERE id = ? AND question_id = ? LIMIT 1'
            );
            $checkParent->execute([$parentId, $id]);
            if (!$checkParent->fetch()) {
                $parentId = null;
            }
        }

        // Menyimpan jawaban atau balasan ke database
        $add = $pdo->prepare(
            'INSERT INTO answers(question_id, parent_id, user_id, body)
             VALUES(?,?,?,?)'
        );

        $add->execute([$id, $parentId, user()['id'], $body]);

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
     ORDER BY answers.created_at ASC, answers.id ASC'
);

$ans->execute([$id]);
$answers = $ans->fetchAll(PDO::FETCH_ASSOC);

// Memisahkan jawaban menjadi 2 tingkat: jawaban utama (parent_id kosong) dan balasan
$topAnswers      = [];
$repliesByParent = [];

foreach ($answers as $row) {
    $pid = !empty($row['parent_id']) ? (int) $row['parent_id'] : null;
    if ($pid === null) {
        $topAnswers[] = $row;
    } else {
        $repliesByParent[$pid][] = $row;
    }
}

// Menentukan judul halaman dan menampilkan header
$pageTitle = $q['title'];
include 'header.php';
$currentUser = user();

?>

<style>
    .thread-reply {
        margin-left: 26px;
        margin-top: 10px;
        padding: 10px 14px;
        border-left: 3px solid var(--primary, #6366f1);
        border-radius: 0 8px 8px 0;
        background: rgba(99, 102, 241, 0.06);
    }
    .btn-reply {
        background: none;
        border: none;
        color: var(--primary, #6366f1);
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        padding: 4px 0;
    }
    .btn-reply:hover {
        text-decoration: underline;
    }
    .reply-target-bar {
        display: none;
        margin-bottom: 10px;
        padding: 8px 12px;
        border-radius: 6px;
        background: rgba(99, 102, 241, 0.12);
        font-size: 13px;
    }
    .reply-target-bar button {
        margin-left: 8px;
        cursor: pointer;
    }
</style>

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

        <!-- Menampilkan tombol ubah (khusus pemilik) dan hapus (pemilik atau developer) -->
        <?php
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

        <!-- Mengulang dan menampilkan jawaban utama beserta balasannya -->
        <?php foreach ($topAnswers as $a): ?>
            <?php $ansId = (int) $a['id']; ?>

            <div class="answer" id="answer-<?= $ansId ?>">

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

                <!-- Tombol balas jawaban utama -->
                <?php if ($currentUser): ?>
                    <div style="margin-top:6px">
                        <button
                            type="button"
                            class="btn-reply"
                            data-parent-id="<?= $ansId ?>"
                            data-reply-to="<?= e($a['name']) ?>"
                            data-is-root="1"
                        >
                            ↳ Balas
                        </button>
                    </div>
                <?php endif; ?>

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
                            <a class="btn secondary" href="edit_answer.php?id=<?= $ansId ?>" style="padding:6px 11px;font-size:12px">
                                Ubah jawaban
                            </a>
                        <?php endif; ?>

                        <?php if ($canDeleteAnswer): ?>
                            <form method="post" action="delete_answer.php" onsubmit="return confirm('Hapus jawaban ini?');">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="answer_id" value="<?= $ansId ?>">
                                <input type="hidden" name="question_id" value="<?= (int) $id ?>">
                                <button class="btn danger" type="submit" style="padding:6px 11px;font-size:12px">
                                    Hapus
                                </button>
                            </form>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

                <!-- Kelas ke-2: Daftar balasan untuk jawaban ini -->
                <?php if (!empty($repliesByParent[$ansId])): ?>
                    <?php foreach ($repliesByParent[$ansId] as $r): ?>
                        <?php
                        $repId        = (int) $r['id'];
                        $rawReplyBody = trim($r['body']);
                        $replyTarget  = $a['name'];

                        // Jika balasan diawali @Nama, tampilkan nama tersebut sebagai target balasan
                        if (preg_match('/^@([^\r\n]+?)\s{2,}(.*)$/s', $rawReplyBody, $m)) {
                            $replyTarget  = $m[1];
                            $rawReplyBody = $m[2];
                        } elseif (preg_match('/^@([^\s]+)\s+(.*)$/s', $rawReplyBody, $m)) {
                            $replyTarget  = $m[1];
                            $rawReplyBody = $m[2];
                        }
                        ?>

                        <div class="thread-reply" id="answer-<?= $repId ?>">

                            <strong><?= e($r['name']) ?></strong>

                            <?php if ($r['role'] === 'developer'): ?>
                                <span class="developer">✦ Developer</span>
                            <?php endif; ?>

                            <span class="muted small">
                                membalas <strong><?= e($replyTarget) ?></strong>
                            </span>

                            <div class="muted small">
                                <?= date('d M Y, H:i', strtotime($r['created_at'])) ?>
                            </div>

                            <p style="white-space:pre-wrap;margin:6px 0 0"><?= e($rawReplyBody) ?></p>

                            <!-- Tombol balas di dalam thread yang sama -->
                            <?php if ($currentUser): ?>
                                <div style="margin-top:6px">
                                    <button
                                        type="button"
                                        class="btn-reply"
                                        data-parent-id="<?= $ansId ?>"
                                        data-reply-to="<?= e($r['name']) ?>"
                                        data-is-root="0"
                                    >
                                        ↳ Balas
                                    </button>
                                </div>
                            <?php endif; ?>

                            <?php
                            $canEditReply = $currentUser && ((int) $currentUser['id'] === (int) $r['user_id']);
                            $canDeleteReply = $currentUser && (
                                (int) $currentUser['id'] === (int) $r['user_id'] ||
                                ($currentUser['role'] ?? '') === 'developer'
                            );
                            ?>
                            <?php if ($canEditReply || $canDeleteReply): ?>
                                <div class="actions" style="margin-top:8px">

                                    <?php if ($canEditReply): ?>
                                        <a class="btn secondary" href="edit_answer.php?id=<?= $repId ?>" style="padding:6px 11px;font-size:12px">
                                            Ubah balasan
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($canDeleteReply): ?>
                                        <form method="post" action="delete_answer.php" onsubmit="return confirm('Hapus balasan ini?');">
                                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="answer_id" value="<?= $repId ?>">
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
                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- Menampilkan form jawaban jika pengguna sudah login -->
    <?php if ($currentUser): ?>

        <section class="card" id="answerFormSection">

            <h3 id="answerFormTitle">Tulis jawaban</h3>

            <form method="post" id="answerForm">

                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="parent_id" id="parentIdInput" value="">

                <div class="reply-target-bar" id="replyTargetBar">
                    Membalas <strong id="replyTargetName"></strong>
                    <button type="button" id="cancelReplyBtn">Batal</button>
                </div>

                <!-- Kolom untuk menulis jawaban atau balasan -->
                <textarea
                    name="body"
                    id="answerBodyInput"
                    required
                    placeholder="Bagikan jawaban atau pendapatmu..."
                ></textarea>

                <button class="btn" type="submit" id="answerSubmitBtn">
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

<script>
let currentPrefix = '';

document.querySelectorAll('.btn-reply').forEach((btn) => {
    btn.addEventListener('click', () => {
        const parentId = btn.getAttribute('data-parent-id');
        const replyTo = btn.getAttribute('data-reply-to');
        const isRoot = btn.getAttribute('data-is-root') === '1';

        document.getElementById('parentIdInput').value = parentId;
        document.getElementById('replyTargetName').textContent = replyTo;
        document.getElementById('replyTargetBar').style.display = 'block';
        document.getElementById('answerFormTitle').textContent = 'Tulis balasan';
        document.getElementById('answerSubmitBtn').textContent = 'Kirim balasan';

        const textarea = document.getElementById('answerBodyInput');
        if (currentPrefix && textarea.value.startsWith(currentPrefix)) {
            textarea.value = textarea.value.slice(currentPrefix.length);
        }

        // Jika membalas balasan (bukan jawaban utama), sisipkan penanda target nama
        if (!isRoot) {
            currentPrefix = `@${replyTo}  `;
            textarea.value = currentPrefix + textarea.value;
        } else {
            currentPrefix = '';
        }

        textarea.placeholder = `Tulis balasan untuk ${replyTo}...`;
        textarea.focus();
        document.getElementById('answerFormSection').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});

const cancelBtn = document.getElementById('cancelReplyBtn');
if (cancelBtn) {
    cancelBtn.addEventListener('click', () => {
        const textarea = document.getElementById('answerBodyInput');
        if (currentPrefix && textarea.value.startsWith(currentPrefix)) {
            textarea.value = textarea.value.slice(currentPrefix.length);
        }
        currentPrefix = '';

        document.getElementById('parentIdInput').value = '';
        document.getElementById('replyTargetBar').style.display = 'none';
        document.getElementById('answerFormTitle').textContent = 'Tulis jawaban';
        document.getElementById('answerSubmitBtn').textContent = 'Kirim jawaban';
        textarea.placeholder = 'Bagikan jawaban atau pendapatmu...';
    });
}
</script>

<!-- Memanggil footer halaman -->
<?php include 'footer.php'; ?>