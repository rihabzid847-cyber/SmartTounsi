<?php
include_once("../config/database.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    try {
        if ($action == 'update_user') {
            $id = $_POST['id'];
            $nom = $_POST['nom'];
            $prenom = $_POST['prenom'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            
            $sql = "UPDATE users SET nom = ?, prenom = ?, email = ?, role = ? WHERE id = ?";
            $stmt = $cnx->prepare($sql);
            
            if ($stmt->execute([$nom, $prenom, $email, $role, $id])) {
                header("Location: ../view/student/dashadmin.php?msg=updated");
                exit();
            }
        }
    } catch (PDOException $e) {
        header("Location: ../view/student/dashadmin.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}
?>