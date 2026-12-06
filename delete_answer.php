<?php

require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('index.php');
}

requireLogin();
checkCsrf();

$answerId   = (int) ($_POST['answer_id'] ?? 0);
$questionId = (int) ($_POST['question_id'] ?? 0);

if ($answerId <= 0) {
    go($questionId > 0 ? 'view.php?id=' . $questionId : 'index.php');
}

// Ambil data jawaban dulu untuk cek kepemilikan & question_id yang valid
$stmt = $pdo->prepare('SELECT id, question_id, user_id FROM answers WHERE id = ?');
$stmt->execute([$answerId]);
$answer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$answer) {
    go($questionId > 0 ? 'view.php?id=' . $questionId : 'index.php');
}

$targetQuestionId = (int) $answer['question_id'];
$currentUser      = user();
$isOwner          = (int) $currentUser['id'] === (int) $answer['user_id'];
$isDeveloper      = ($currentUser['role'] ?? '') === 'developer';

if (!$isOwner && !$isDeveloper) {
    die('Kamu tidak memiliki izin untuk menghapus jawaban ini.');
}

// Hapus jawaban (balasan di bawahnya otomatis terhapus jika FK memakai ON DELETE CASCADE)
$del = $pdo->prepare('DELETE FROM answers WHERE id = ?');
$del->execute([$answerId]);

go('view.php?id=' . $targetQuestionId);