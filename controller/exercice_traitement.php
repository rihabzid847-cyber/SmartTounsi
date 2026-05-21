<?php
include_once(__DIR__ . "/../config/database.php");


function getAllExercices($cnx, $id_enseignant) {
    $sql  = "SELECT e.*, ch.titre as nom_chapitre, m.nom as nom_matiere
             FROM exercices e
             LEFT JOIN chapitres ch ON e.chapitre_id = ch.id
             LEFT JOIN matieres  m  ON ch.matiere_id = m.id
             WHERE e.id_enseignant = :id_prof
             ORDER BY e.id DESC";
    $stmt = $cnx->prepare($sql);
    $stmt->execute(['id_prof' => $id_enseignant]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function getExercicesByChapitreAndNiveau($cnx, $chapitre_id, $niveau) {
    $sql  = "SELECT e.*, et.correcte, et.xp_donne
             FROM exercices e
             LEFT JOIN exercice_tentatives et ON e.id = et.exercice_id AND et.user_id = :uid
             WHERE e.chapitre_id = :cid AND (e.niveau = :niv OR e.niveau IS NULL OR e.niveau = '')
             ORDER BY e.id ASC";

    $stmt = $cnx->prepare("SELECT e.* FROM exercices e WHERE e.chapitre_id = ? AND (e.niveau = ? OR e.niveau IS NULL)");
    $stmt->execute([$chapitre_id, $niveau]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function addExercice($cnx, $data, $id_enseignant) {
    try {
        $req  = "INSERT INTO exercices (titre, question, reponse, chapitre_id, niveau, difficulte, id_enseignant)
                 VALUES (:titre, :question, :reponse, :chap_id, :niveau, :difficulte, :id_prof)";
        $stmt = $cnx->prepare($req);
        return $stmt->execute([
            ':titre'      => $data['titre'],
            ':question'   => $data['question'],
            ':reponse'    => $data['reponse'],
            ':chap_id'    => $data['chapitre_id'],
            ':niveau'     => $data['niveau'],
            ':difficulte' => $data['difficulte'],
            ':id_prof'    => $id_enseignant
        ]);
    } catch (PDOException $e) {

        die("Erreur SQL addExercice: " . $e->getMessage());
    }
}


function updateExercice($cnx, $data) {
    try {
        $req  = "UPDATE exercices SET titre = :titre, niveau = :niveau, difficulte = :difficulte,
                 question = :question, reponse = :reponse WHERE id = :id";
        $stmt = $cnx->prepare($req);
        return $stmt->execute([
            ':titre'      => $data['titre'],
            ':niveau'     => $data['niveau'],
            ':difficulte' => $data['difficulte'],
            ':question'   => $data['question'] ?? null,
            ':reponse'    => $data['reponse'] ?? null,
            ':id'         => $data['id']
        ]);
    } catch (PDOException $e) {
        return false;
    }
}
?>