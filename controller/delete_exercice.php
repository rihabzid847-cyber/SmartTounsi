<?php
include("../config/database.php");

if (isset($_GET['ide'])) {
    $stmt = $cnx->prepare("DELETE FROM exercices WHERE id = ?");
    $res = $stmt->execute([$_GET['ide']]);
    
    if ($res) {
        header('location:../view/student/manage_exercices.php?delete=ok');
    } else {
        header('location:../view/student/manage_exercices.php?delete=error');
    }
    exit();
}
?>