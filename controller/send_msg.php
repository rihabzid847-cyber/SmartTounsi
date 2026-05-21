<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once("../config/database.php");
require_once("../controller/traitement.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['message']) || empty($_POST['destinataire'])) {
    header("Location: ../view/student/messagerie.php?error=empty");
    exit();
}

$exp  = (int)($_SESSION['user_id'] ?? 0);
$dest = (int)$_POST['destinataire'];
$msg  = trim($_POST['message']);
$role = $_SESSION['role'] ?? 'eleve';

if (!$exp || !$dest || $msg === '') {
    header("Location: ../view/student/messagerie.php?error=empty");
    exit();
}

try {
    $stmt = $cnx->prepare("INSERT INTO messages (expediteur, destinataire, message) VALUES (?, ?, ?)");
    $stmt->execute([$exp, $dest, $msg]);

    $s = $cnx->prepare("SELECT nom FROM users WHERE id = ?");
    $s->execute([$exp]);
    $sender = $s->fetch(PDO::FETCH_ASSOC);
    addNotification($cnx, $dest, "💬 Nouveau message de " . ($sender['nom'] ?? 'un utilisateur'), 'system');

    if ($role === 'eleve') {
        header("Location: ../view/student/messagerie.php?id={$dest}&sent=1");
    } else {
        header("Location: ../view/prof/message.php?to={$dest}&sent=1");
    }
} catch (PDOException $e) {
    die("Erreur envoi message : " . $e->getMessage());
}
exit();
?>