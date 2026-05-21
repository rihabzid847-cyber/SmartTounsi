<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once("../config/database.php");

$user_id = $_SESSION['user_id'] ?? null;
if ($user_id) {
    $cnx->prepare("UPDATE notifications SET lu = 1 WHERE user_id = ?")->execute([$user_id]);
}
header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../view/student/dashboard.php'));
exit();
?>