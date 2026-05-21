<?php
require_once(__DIR__ . "/../config/database.php");
include_once(__DIR__ . "/../model/User.php");
include_once(__DIR__ . "/../model/Matiere.php");


function getUserById($cnx, $id) {
    $req = $cnx->prepare("SELECT * FROM users WHERE id = ?");
    $req->execute([$id]);
    $data = $req->fetch(PDO::FETCH_ASSOC);
    return $data ? new User($data) : null;
}

function getAllUsers($cnx) {
    $res = $cnx->query("SELECT * FROM users ORDER BY id DESC");
    $users = [];
    foreach ($res as $row) { $users[] = new User($row); }
    return $users;
}

function addUser($cnx, $nom, $prenom, $email, $password, $role, $class_id, $matiere_id = null) {
    try {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $cnx->prepare("INSERT INTO users (nom, prenom, email, password, role, class_id, matiere_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$nom, $prenom, $email, $hashed, $role, $class_id, $matiere_id]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) return false;
        throw $e;
    }
}

function deleteUser($cnx, $id) {
    return $cnx->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
}

function updateUser($cnx, $id, $nom, $prenom, $email, $role, $matiere_id = null) {
    $stmt = $cnx->prepare("UPDATE users SET nom=?, prenom=?, email=?, role=?, matiere_id=? WHERE id=?");
    return $stmt->execute([$nom, $prenom, $email, $role, $matiere_id, $id]);
}

function getTop3($cnx) {
    $res = $cnx->query("SELECT * FROM users WHERE role='eleve' ORDER BY xp DESC LIMIT 3");
    $users = [];
    foreach ($res as $row) { $users[] = new User($row); }
    return $users;
}

function getStats($cnx) {
    return [
        'total'       => $cnx->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'eleves'      => $cnx->query("SELECT COUNT(*) FROM users WHERE role='eleve'")->fetchColumn(),
        'enseignants' => $cnx->query("SELECT COUNT(*) FROM users WHERE role='enseignant'")->fetchColumn(),
        'matieres'    => $cnx->query("SELECT COUNT(*) FROM matieres")->fetchColumn(),
    ];
}

// ============================================================
// FONCTIONS MATIÈRES
// ============================================================
function getAllMatieres($cnx) {
    $res = $cnx->query("SELECT * FROM matieres");
    $matieres = [];
    while ($row = $res->fetch(PDO::FETCH_ASSOC)) { $matieres[] = new Matiere($row); }
    return $matieres;
}

function getMatieresByClass($cnx, $class_id) {
    if (!$class_id) return [];
    $req = $cnx->prepare("SELECT * FROM matieres WHERE class_id = ?");
    $req->execute([$class_id]);
    $matieres = [];
    while ($row = $req->fetch(PDO::FETCH_ASSOC)) { $matieres[] = new Matiere($row); }
    return $matieres;
}

function addMatiere($cnx, $nom, $class_id) {
    return $cnx->prepare("INSERT INTO matieres (nom, class_id) VALUES (?, ?)")->execute([$nom, $class_id]);
}

function deleteMatiere($cnx, $id) {
    return $cnx->prepare("DELETE FROM matieres WHERE id = ?")->execute([$id]);
}

// ============================================================
// FONCTIONS NOTIFICATIONS
// ============================================================
function addNotification($cnx, $user_id, $message, $type = 'system') {
    try {
        return $cnx->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)")
                   ->execute([$user_id, $message, $type]);
    } catch (PDOException $e) { return false; }
}

function getNombreNonLues($cnx, $user_id) {
    $stmt = $cnx->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

// ============================================================
// XP & NIVEAU — FONCTION PRINCIPALE
// ============================================================

function calculerNiveau($xp) {
    if ($xp >= 1500) return 'avance';
    if ($xp >= 1000) return 'moyen';
    return 'debutant';
}

/**
 * addXP — ajoute XP, recalcule niveau, met à jour BDD + session.
 *
 * IMPORTANT :
 *  - xp_log.source est un ENUM('cours','quiz','exercice','chapitre','bonus')
 *    → passer uniquement ces valeurs exactes.
 *
 * @param string $source  'cours' | 'quiz' | 'exercice' | 'chapitre' | 'bonus'
 */
function addXP($cnx, $user_id, $xp_gain, $source, $source_id = null) {
    if ($xp_gain <= 0) return false;

    // 1. Lire état actuel
    $stmt = $cnx->prepare("SELECT xp, niveau FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) return false;

    $xp_avant     = (int)$user['xp'];
    $niveau_avant = $user['niveau'];
    $xp_apres     = $xp_avant + $xp_gain;
    $niveau_apres = calculerNiveau($xp_apres);

    // 2. Mettre à jour BDD
    $cnx->prepare("UPDATE users SET xp = ?, niveau = ? WHERE id = ?")
        ->execute([$xp_apres, $niveau_apres, $user_id]);

    // 3. Logger (source doit être dans l'enum — on sécurise)
    $sources_valides = ['cours', 'quiz', 'exercice', 'chapitre', 'bonus'];
    $source_log      = in_array($source, $sources_valides) ? $source : 'bonus';
    try {
        $cnx->prepare("INSERT INTO xp_log (user_id, source, source_id, xp_gagne) VALUES (?, ?, ?, ?)")
            ->execute([$user_id, $source_log, $source_id, $xp_gain]);
    } catch (PDOException $e) {
        // xp_log optionnel — ne pas bloquer
    }

    // 4. Notifications XP
    addNotification($cnx, $user_id, "+{$xp_gain} XP gagné ({$source}) !", 'xp');

    $niveau_change = ($niveau_apres !== $niveau_avant);

    // 5. Notification + session si niveau changé
    if ($niveau_change) {
        $labels = ['debutant' => '🌱 Débutant', 'moyen' => '🌿 Intermédiaire', 'avance' => '🚀 Avancé'];
        addNotification($cnx, $user_id,
            "🎉 Nouveau niveau : " . ($labels[$niveau_apres] ?? $niveau_apres) . " !",
            'niveau'
        );

        // Mise à jour immédiate de la session
        if (session_status() !== PHP_SESSION_NONE
            && isset($_SESSION['user_id'])
            && (int)$_SESSION['user_id'] === (int)$user_id) {
            $_SESSION['niveau'] = $niveau_apres;
        }
    }

    return [
        'xp_avant'      => $xp_avant,
        'xp_apres'      => $xp_apres,
        'xp_gain'       => $xp_gain,
        'niveau_avant'  => $niveau_avant,
        'niveau_apres'  => $niveau_apres,
        'niveau_change' => $niveau_change,
    ];
}

// ============================================================
// ACTIONS (GET/POST depuis dashadmin.php)
// ============================================================
$action = $_GET['action'] ?? null;
if ($action) {
    $id = $_GET['id'] ?? null;

    if ($action == 'delete' && $id) {
        deleteUser($cnx, $id);
        header("Location: ../view/student/dashadmin.php?msg=deleted"); exit();
    }
    if ($action == 'deleteMatiere' && $id) {
        deleteMatiere($cnx, $id);
        header("Location: ../view/student/dashadmin.php#matieres"); exit();
    }
    if ($action == 'add_matiere') {
        $nom = $_POST['nom_matiere'] ?? null; $class_id = $_POST['class_id'] ?? null;
        if ($nom && $class_id) addMatiere($cnx, $nom, $class_id);
        header("Location: ../view/student/dashadmin.php#matieres"); exit();
    }
    if ($action == 'add_user') {
        $nom=$_POST['nom']??null; $prenom=$_POST['prenom']??''; $email=$_POST['email']??null;
        $password=$_POST['password']??null; $role=$_POST['role']??'eleve';
        $class_id=$_POST['class_id']??null; $matiere_id=$_POST['matiere_id']??null;
        if ($nom && $email && $password) {
            $ok = addUser($cnx,$nom,$prenom,$email,$password,$role,$class_id,$matiere_id);
            header($ok
                ? "Location: ../view/student/dashadmin.php?msg=added#users"
                : "Location: ../view/student/dashadmin.php?error=failed#users");
            exit();
        }
    }
    if ($action == 'update') {
        $id=$_POST['id']??null; $nom=$_POST['nom']??null; $prenom=$_POST['prenom']??'';
        $email=$_POST['email']??null; $role=$_POST['role']??null; $matiere_id=$_POST['matiere_id']??null;
        if ($id && $nom && $email && $role) {
            updateUser($cnx,$id,$nom,$prenom,$email,$role,$matiere_id);
            header("Location: ../view/student/dashadmin.php?msg=updated#users"); exit();
        }
    }
}

?>