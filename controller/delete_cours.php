<?php
include_once(__DIR__ . "/../config/database.php");

if (isset($_GET['idc'])) {
    $id_cours = $_GET['idc'];

  
    $stmt_file = $cnx->prepare("SELECT pdf_path FROM cours WHERE id = ?");
    $stmt_file->execute([$id_cours]);
    $row = $stmt_file->fetch();
    
    if ($row && !empty($row['pdf_path'])) {
        $file_path = "../uploads/cours/" . $row['pdf_path'];
        if (file_exists($file_path)) {
            unlink($file_path); 
        }
    }

    
    $stmt = $cnx->prepare("DELETE FROM cours WHERE id = ?");
    $res = $stmt->execute([$id_cours]);

    if ($res) {
    header('Location: ../view/student/manage_courses.php?msg=deleted');
} else {
    header('Location: ../view/student/manage_courses.php?msg=error');
}
    exit();
}
?>