<?php

require_once 'functions.php';

requireLogin();

$answerId = (int) ($_GET['id'] ?? $_POST['answer_id'] ?? 0);
if ($answerId <= 0) {
    go('index.php');
}

// Ambil data jawaban beserta judul pertanyaan untuk ditampilkan di halaman
$stmt = $pdo->prepare(
    'SELECT answers.*, questions.title AS question_title
     FROM answers
     JOIN questions ON questions.id = answers.question_id
     WHERE answers.id = ?'
);
$stmt->execute([$answerId]);
$answer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$answer) {
    die('Jawaban tidak ditemukan.');
}

$currentUser = user();
$isOwner = (int) $currentUser['id'] === (int) $answer['user_id'];

// Hanya orang yang menulis jawaban yang boleh mengubahnya (developer tidak boleh)
if (!$isOwner) {
    die('Kamu tidak memiliki izin untuk mengubah jawaban ini.');
}

$isReply    = !empty($answer['parent_id']);
$labelItem  = $isReply ? 'balasan' : 'jawaban';
$questionId = (int) $answer['question_id'];
$error      = '';
$body       = $answer['body'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $body = trim($_POST['body'] ?? '');

    if ($body === '') {
        $error = 'Isi ' . $labelItem . ' tidak boleh kosong.';
    } else {
        $upd = $pdo->prepare('UPDATE answers SET body = ? WHERE id = ? AND user_id = ?');
        $upd->execute([$body, $answerId, $currentUser['id']]);

        go('view.php?id=' . $questionId);
    }
}

$pageTitle = $isReply ? 'Ubah Balasan' : 'Ubah Jawaban';
include 'header.php';
?>

<main class="container">
    <a class="muted small" href="view.php?id=<?= $questionId ?>">← Kembali ke pertanyaan</a>

    <div class="card form-card" style="margin-top:15px">
        <h1><?= $isReply ? 'Ubah balasan' : 'Ubah jawaban' ?></h1>
        <p class="muted small">
            Pertanyaan: <strong><?= e($answer['question_title']) ?></strong>
        </p>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="answer_id" value="<?= $answerId ?>">

            <label for="body"><?= $isReply ? 'Isi balasan' : 'Isi jawaban' ?></label>
            <textarea id="body" name="body" required><?= e($body) ?></textarea>

            <div class="actions">
                <button class="btn" type="submit">Simpan perubahan</button>
                <a class="btn secondary" href="view.php?id=<?= $questionId ?>">Batal</a>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>