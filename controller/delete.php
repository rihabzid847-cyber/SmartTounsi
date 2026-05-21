<?php  
include("../config/database.php");
session_start();


if (isset($_GET['id']) && isset($_GET['type'])) {
    $id = $_GET['id'];
    $type = $_GET['type'];

    if ($type == 'user') {
        $sql = "DELETE FROM users WHERE id = ?";
    } elseif ($type == 'matiere') {
        $sql = "DELETE FROM matieres WHERE id = ?";
    }

    $stmt = $cnx->prepare($sql);
    
    if ($stmt->execute([$id])) {

        header("Location: ../view/student/dashadmin.php?msg=deleted");
        exit(); 
    } else {
        echo "Erreur lors de la suppression.";
    }
} else {
    echo "Paramètres manquants.";
}
?>