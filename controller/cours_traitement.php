<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once(__DIR__ . "/../config/database.php");



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] == 'add') {
        $titre         = trim($_POST['titre'] ?? 'Sans titre');
        $contenu       = trim($_POST['contenu'] ?? '');
        $id_matiere    = !empty($_POST['id_matiere']) ? (int)$_POST['id_matiere'] : null;
        $chapitre_id   = !empty($_POST['chapitre_id']) ? (int)$_POST['chapitre_id'] : null;
        $niveau        = $_POST['niveau'] ?? 'debutant';
        $video_url     = trim($_POST['video_url'] ?? '');
        $id_enseignant = $_SESSION['user_id'] ?? null;
        $nouveau_nom   = null;

        if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] == 0) {
            $extension   = strtolower(pathinfo($_FILES['fichier_pdf']['name'], PATHINFO_EXTENSION));
            if ($extension === 'pdf') {
                $nouveau_nom = "cours_" . time() . "_" . uniqid() . ".pdf";
                $dir = __DIR__ . "/../uploads/cours/";
                if (!is_dir($dir)) { mkdir($dir, 0777, true); }
                if (!move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], $dir . $nouveau_nom)) {
                    $nouveau_nom = null;
                }
            }
        }

        try {
            $req  = "INSERT INTO cours (titre, contenu, pdf_path, video_url, niveau, id_enseignant, id_matiere, chapitre_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $cnx->prepare($req);
            $stmt->execute([$titre, $contenu, $nouveau_nom, $video_url, $niveau, $id_enseignant, $id_matiere, $chapitre_id]);
            header("Location: ../view/student/manage_courses.php?msg=added");
            exit();
        } catch (PDOException $e) {
            die("Erreur SQL : " . $e->getMessage());
        }
    }
}


function getAllCours($cnx, $id_enseignant) {
    try {
        $req  = "SELECT c.*, m.nom as nom_matiere, ch.titre as nom_chapitre
                 FROM cours c
                 LEFT JOIN matieres m  ON c.id_matiere  = m.id
                 LEFT JOIN chapitres ch ON c.chapitre_id = ch.id
                 WHERE c.id_enseignant = :id_prof
                 ORDER BY c.id DESC";
        $stmt = $cnx->prepare($req);
        $stmt->execute(['id_prof' => $id_enseignant]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}


function getMatieresByProf($cnx, $matiere_id_prof) {
    try {
        if ($matiere_id_prof) {
            $stmt = $cnx->prepare("SELECT id, nom as nom_matiere FROM matieres WHERE id = ?");
            $stmt->execute([$matiere_id_prof]);
        } else {
            $stmt = $cnx->query("SELECT id, nom as nom_matiere FROM matieres ORDER BY nom ASC");
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}


function getMatieres($cnx) {
    try {
        $res = $cnx->query("SELECT id, nom as nom_matiere FROM matieres ORDER BY nom ASC");
        return $res->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}


function getChapitresByMatiere($cnx, $matiere_id) {
    if (!$matiere_id) return [];
    $stmt = $cnx->prepare("SELECT id, titre FROM chapitres WHERE matiere_id = ? ORDER BY id ASC");
    $stmt->execute([$matiere_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateCours($cnx, $data) {
    try {
        $req  = "UPDATE cours SET titre = :titre, niveau = :niveau,
                 id_matiere = :id_matiere, chapitre_id = :chapitre_id, video_url = :video_url
                 WHERE id = :id";
        $stmt = $cnx->prepare($req);
        return $stmt->execute([
            ':titre'       => $data['titre'],
            ':niveau'      => $data['niveau'],
            ':id_matiere'  => $data['id_matiere'],
            ':chapitre_id' => $data['chapitre_id'] ?? null,
            ':video_url'   => $data['video_url'],
            ':id'          => $data['id']
        ]);
    } catch (PDOException $e) {
        return false;
    }
}
?>