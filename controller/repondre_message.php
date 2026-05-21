<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once("../config/database.php");
require_once("../controller/traitement.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../view/prof/message.php");
    exit();
}

$id_message  = (int)($_POST['idm']     ?? 0);
$reponse_txt = trim($_POST['reponse']  ?? '');
$dest_id     = (int)($_POST['dest_id'] ?? 0);   
$prof_id     = (int)($_SESSION['user_id'] ?? 0);
$role        = $_SESSION['role'] ?? 'enseignant';

if (!$id_message || $reponse_txt === '' || !$prof_id) {
    header("Location: ../view/prof/message.php?reponse=error");
    exit();
}

try {
    if (!$dest_id) {
        $get = $cnx->prepare("SELECT expediteur FROM messages WHERE id = ?");
        $get->execute([$id_message]);
        $row = $get->fetch(PDO::FETCH_ASSOC);
        $dest_id = (int)($row['expediteur'] ?? 0);
    }

    $cnx->prepare("UPDATE messages SET reponse = ?, lu = 1 WHERE id = ?")
        ->execute([$reponse_txt, $id_message]);

    $cnx->prepare("INSERT INTO messages (expediteur, destinataire, message) VALUES (?, ?, ?)")
        ->execute([$prof_id, $dest_id, $reponse_txt]);

    if ($dest_id) {
        addNotification($cnx, $dest_id, "📩 Votre professeur a répondu à votre message.", 'system');
    }

    if ($role === 'admin') {
        header("Location: ../view/student/dashadmin.php?msg=replied");
    } else {
        header("Location: ../view/student/message.php?reponse=ok&to={$dest_id}");
    }
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
exit();
?>