<?php
include_once(__DIR__ . "/../config/database.php");
include_once(__DIR__ . "/cours_traitement.php"); 

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idc'])) {
    
    $data = [
        'id'            => $_POST['idc'],
        'titre'         => $_POST['titre'],
        'niveau'        => $_POST['niveau'],
        'id_matiere'    => $_POST['id_matiere'] ?? null,
        'video_url'     => $_POST['video_url'] ?? ''
    ];
    
    $res = updateCours($cnx, $data);
    
    if ($res) {
        header('Location: ../view/student/manage_courses.php?msg=updated');
    } else {
        header('Location: ../view/student/manage_courses.php?msg=error');
    }
    exit();
}
?>