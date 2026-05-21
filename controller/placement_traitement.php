<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once(__DIR__ . "/../config/database.php");
require_once(__DIR__ . "/traitement.php");



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['placement_submit'])) {

    $user_id  = $_SESSION['user_id'] ?? null;
    $class_id = $_SESSION['class_id'] ?? null;

    if (!$user_id) {
        header("Location: ../view/student/login.php");
        exit();
    }

    $score       = 0;
    $total       = 0;
    $answers     = $_POST['ans'] ?? [];

    foreach ($answers as $q_id => $user_ans) {
        $stmt = $cnx->prepare("SELECT bonne_reponse FROM placement_qcm WHERE id = ?");
        $stmt->execute([$q_id]);
        $q = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($q) {
            $total++;
            if ($q['bonne_reponse'] === $user_ans) $score++;
        }
    }

    $pct = ($total > 0) ? ($score / $total) * 100 : 0;

    if ($pct >= 70) {
        $niveau    = 'avance';
        $xp_init   = 1500;
        $xp_label  = '1500 XP (Avancé)';
    } elseif ($pct >= 40) {
        $niveau    = 'moyen';
        $xp_init   = 1000;
        $xp_label  = '1000 XP (Intermédiaire)';
    } else {
        $niveau    = 'debutant';
        $xp_init   = 500;
        $xp_label  = '500 XP (Débutant)';
    }

    $upd = $cnx->prepare("UPDATE users SET niveau = ?, xp = ?, placement_done = 1 WHERE id = ?");
    $upd->execute([$niveau, $xp_init, $user_id]);

    $_SESSION['niveau'] = $niveau;

    addNotification($cnx, $user_id, "Test de placement terminé ! Niveau : {$niveau} | {$xp_label}", 'niveau');

    header("Location: ../view/student/dashboard.php?placement=done&niveau={$niveau}");
    exit();
}


function getPlacementQuestions($cnx, $class_id) {
    $stmt = $cnx->prepare("SELECT * FROM placement_qcm WHERE class_id = ? ORDER BY RAND() LIMIT 10");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>