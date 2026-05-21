<?php
session_start();
require_once("../../config/database.php");
require_once("../../controller/traitement.php");

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt_u = $cnx->prepare("SELECT class_id FROM users WHERE id = ?");
$stmt_u->execute([$user_id]);
$u_info = $stmt_u->fetch(PDO::FETCH_ASSOC);
$class_id = $u_info['class_id'] ?? null;

if (!$class_id) {
    header("Location: dashboard.php");
    exit();
}

// ==================== STATISTIQUES RÉELLES ====================

// 1. Nombre total de chapitres pour la classe
$total_stmt = $cnx->prepare("
    SELECT COUNT(*) as total 
    FROM chapitres c 
    JOIN matieres m ON c.matiere_id = m.id 
    WHERE m.class_id = ?
");
$total_stmt->execute([$class_id]);
$total = (int)$total_stmt->fetchColumn();

// 2. Nombre de chapitres commencés (au moins un cours vu)
$commences_stmt = $cnx->prepare("
    SELECT COUNT(DISTINCT c.chapitre_id) as commences
    FROM cours_vus cv
    JOIN cours c ON cv.cours_id = c.id
    JOIN chapitres ch ON c.chapitre_id = ch.id
    JOIN matieres m ON ch.matiere_id = m.id
    WHERE cv.user_id = ?
      AND cv.vu_le IS NOT NULL
      AND m.class_id = ?
");
$commences_stmt->execute([$user_id, $class_id]);
$chapitres_commences = (int)$commences_stmt->fetchColumn();

// 3. Nombre de chapitres terminés
$termines_stmt = $cnx->prepare("
    SELECT COUNT(DISTINCT chapitre_id) as termines
    FROM progression 
    WHERE user_id = ? AND completed = 1
");
$termines_stmt->execute([$user_id]);
$chapitres_termines = (int)$termines_stmt->fetchColumn();

// Pourcentage global
$percent = ($total > 0) ? round(($chapitres_commences / $total) * 100) : 0;

// ==================== DONNÉES DÉTAILLÉES ====================

$query = "
    SELECT 
        m.nom as matiere, 
        c.titre as chapitre, 
        p.completed,
        COUNT(cv.cours_id) as nb_cours_vus,           -- Correction ici
        (SELECT COUNT(*) FROM cours WHERE chapitre_id = c.id) as total_cours_chapitre
    FROM chapitres c
    JOIN matieres m ON c.matiere_id = m.id
    LEFT JOIN progression p ON c.id = p.chapitre_id AND p.user_id = :uid
    LEFT JOIN cours_vus cv 
           ON cv.cours_id IN (SELECT id FROM cours WHERE chapitre_id = c.id) 
          AND cv.user_id = :uid
    WHERE m.class_id = :cid
    GROUP BY m.id, c.id, m.nom, c.titre, p.completed
    ORDER BY m.nom ASC, c.id ASC
";

$stmt = $cnx->prepare($query);
$stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':cid', $class_id, PDO::PARAM_INT);
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progression | Smart Tounsi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="prog.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <nav class="navbar">
        <div class="nav-container">
            <div style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid #ff8f5e; overflow: hidden; display: flex; align-items: center; justify-content: center; background-color: white; margin-right: 10px;">
                <img src="mascot.jpeg" alt="Smart Tounsi Logo" style="width: 100%; height: 100%; object-fit: contain; padding: 5px;">
            </div>
            <div class="logo" style="font-weight: 800; font-size: 1.3rem; color: #333;">
                Smart <span style="color: #ff8f5e;">Tounsi</span>
            </div>
            <div class="nav-links">
                <a href="dashboard.php">Accueil</a>
                <a href="profil.php">Profil</a>
                <a href="progression.php" style="font-weight: 800; border-bottom: 2px solid #ff8c42;">Progression</a>
            </div>
        </div>
    </nav>

    <div class="profile-section">
        <div class="hero">
            <h1>Ma Progression</h1>
            <p>Suivez votre avancement en temps réel</p>
        </div>

        <div class="profile-card" style="margin-bottom: 30px; justify-content: space-around;">
            <div class="avatar-circle" style="font-size: 2.2rem; font-weight: 700;">
                <?= $percent ?>%
            </div>
            <div class="profile-info">
                <h2>Progression Globale</h2>
                <div class="profile-details">
                    <div>
                        <span class="label">Chapitres commencés:</span>
                        <span class="value"><?= $chapitres_commences ?> / <?= $total ?></span>
                    </div>
                    <div>
                        <span class="label">Chapitres terminés:</span>
                        <span class="value"><?= $chapitres_termines ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="profile-card" style="display: block;">
            <table class="progression-table">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Chapitre</th>
                        <th>Cours vus</th>
                        <th>Progression</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data as $row): 
                        $progression_chap = $row['total_cours_chapitre'] > 0 
                            ? round(($row['nb_cours_vus'] / $row['total_cours_chapitre']) * 100) 
                            : 0;
                    ?>
                    <tr>
                        <td class="matiere-name"><?= htmlspecialchars($row['matiere']) ?></td>
                        <td class="chapitre-title"><?= htmlspecialchars($row['chapitre']) ?></td>
                        <td class="text-center">
                            <strong><?= (int)$row['nb_cours_vus'] ?></strong> / <?= (int)$row['total_cours_chapitre'] ?>
                        </td>
                        <td>
                            <div class="progress-bar-small" style="background:#eee; height:8px; border-radius:4px; overflow:hidden;">
                                <div class="progress-fill" style="width: <?= $progression_chap ?>%; height:100%; background:#ff8c42;"></div>
                            </div>
                            <small><?= $progression_chap ?>%</small>
                        </td>
                        <td>
                            <?php if($row['completed'] == 1): ?>
                                <span class="badge badge-done"><i class="fas fa-check-circle"></i> Terminé</span>
                            <?php elseif($row['nb_cours_vus'] > 0): ?>
                                <span class="badge badge-progress"><i class="fas fa-play-circle"></i> En cours</span>
                            <?php else: ?>
                                <span class="badge badge-pending">Non commencé</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer>
        &copy; 2026 Smart Tounsi - Éducation Interactive
    </footer>

</body>
</html>