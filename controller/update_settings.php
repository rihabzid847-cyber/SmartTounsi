<?php
session_start();
require_once("../config/database.php");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    $notif_xp = isset($_POST['notif_xp']) ? 1 : 0;
    $notif_messages = isset($_POST['notif_messages']) ? 1 : 0;
    $notif_niveau = isset($_POST['notif_niveau']) ? 1 : 0;

    $sql = "UPDATE user_parametres SET notif_xp = ?, notif_messages = ?, notif_niveau = ? WHERE user_id = ?";
    $stmt = $cnx->prepare($sql);
    $res = $stmt->execute([$notif_xp, $notif_messages, $notif_niveau, $user_id]);

    if ($res) {
        header("Location: ../view/student/dashboard.php?msg=settings_updated");
    } else {
        echo "Erreur SQL.";
    }
}
?>