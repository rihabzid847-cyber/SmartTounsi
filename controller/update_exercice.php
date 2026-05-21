<?php
include("../config/database.php");
include("../controller/exercice_traitement.php");

if (isset($_POST['ide'])) {
    $data = [
        'id'         => $_POST['ide'],
        'titre'      => $_POST['titre'],
        'niveau'     => $_POST['niveau'],
        'difficulte' => $_POST['difficulte']
    ];
    
    $res = updateExercice($cnx, $data);
    
    if ($res) {
        header('Location: ../view/student/manage_exercices.php?modif=ok');
    } else {
        header('Location: ../view/student/manage_exercices.php?modif=error');
    }
    exit();
}
?>