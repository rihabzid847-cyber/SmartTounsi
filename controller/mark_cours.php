<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once("../config/database.php");
require_once("../controller/traitement.php");

$user_id  = $_SESSION['user_id'] ?? null;
$cours_id = (int)($_GET['id'] ?? 0);
$redirect = $_GET['redirect'] ?? null;

if ($user_id && $cours_id) {
    $check = $cnx->prepare("SELECT * FROM cours_vus WHERE user_id = ? AND cours_id = ?");
    $check->execute([$user_id, $cours_id]);
    if (!$check->fetch()) {
        $cnx->prepare("INSERT INTO cours_vus (user_id, cours_id) VALUES (?, ?)")
            ->execute([$user_id, $cours_id]);
        addXP($cnx, $user_id, 50, 'cours', $cours_id);
    }
}

if ($redirect) {
    $target = urldecode($redirect);

    if (filter_var($target, FILTER_VALIDATE_URL)) {
        header("Location: " . $target);
        exit();
    } 
    
    elseif (file_exists($target)) {
        if (ob_get_length()) ob_end_clean(); 
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($target) . '"');
        header('Content-Length: ' . filesize($target));
        
        readfile($target);
        exit();
    } 
    else {
        header("Location: " . $target);
        exit();
    }
} else {
    header("Location: ../view/student/dashboard.php");
}
exit();