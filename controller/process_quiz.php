<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once("../config/database.php");
require_once("../controller/traitement.php");

header('Content-Type: application/json');

$user_id      = $_SESSION['user_id'] ?? null;
$quiz_id      = (int)($_POST['quiz_id'] ?? 0);
$reponse_user = $_POST['reponse'] ?? '';

if (!$user_id || !$quiz_id) {
    echo json_encode(['error' => 'Session expirée']);
    exit();
}

$check = $cnx->prepare("SELECT * FROM quiz_tentatives WHERE user_id = ? AND quiz_id = ?");
$check->execute([$user_id, $quiz_id]);
$deja = $check->fetch();

$stmt = $cnx->prepare("SELECT bonne_reponse, niveau FROM quiz WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    echo json_encode(['error' => 'Quiz introuvable']);
    exit();
}

$is_correct = ($reponse_user === $quiz['bonne_reponse']) ? 1 : 0;
$xp         = 0;
$niveau_change = false;
$niveau_apres  = '';

if ($is_correct && !$deja) {
    $xp_map = ['avance' => 150, 'moyen' => 100, 'debutant' => 75];
    $xp = $xp_map[$quiz['niveau']] ?? 75;
    $result = addXP($cnx, $user_id, $xp, 'quiz', $quiz_id);
    $niveau_change = $result['niveau_change'] ?? false;
    $niveau_apres  = $result['niveau_apres'] ?? '';
}

if (!$deja) {
    $cnx->prepare("INSERT INTO quiz_tentatives (user_id, quiz_id, reponse, correcte, xp_donne) VALUES (?, ?, ?, ?, ?)")
        ->execute([$user_id, $quiz_id, $reponse_user, $is_correct, $xp]);
} else {
    $cnx->prepare("UPDATE quiz_tentatives SET reponse=?, correcte=?, xp_donne=? WHERE user_id=? AND quiz_id=?")
        ->execute([$reponse_user, $is_correct, $xp, $user_id, $quiz_id]);
}

echo json_encode([
    'is_correct'    => $is_correct,
    'xp'            => $xp,
    'correct_ans'   => $quiz['bonne_reponse'],
    'deja_fait'     => (bool)$deja,
    'niveau_change' => $niveau_change,
    'niveau_apres'  => $niveau_apres,
]);
?>