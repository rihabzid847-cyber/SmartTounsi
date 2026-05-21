<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; 
}

require_once("../../config/database.php");
require_once("../../controller/traitement.php");

$user_id = $_SESSION['user_id'];
$user = getUserById($cnx, $user_id);

if (!$user) {
    die("Utilisateur non trouvé !");
}

// ====================== PROGRESSION RÉELLE ======================

// 1. Récupérer class_id de l'utilisateur
$stmt_class = $cnx->prepare("SELECT class_id FROM users WHERE id = ?");
$stmt_class->execute([$user_id]);
$class_id = $stmt_class->fetchColumn();

// 2. Nombre total de chapitres pour sa classe
$total_stmt = $cnx->prepare("
    SELECT COUNT(*) 
    FROM chapitres c 
    JOIN matieres m ON c.matiere_id = m.id 
    WHERE m.class_id = ?
");
$total_stmt->execute([$class_id]);
$total_chapitres = (int)$total_stmt->fetchColumn();

// 3. Nombre de chapitres commencés (au moins un cours vu)
$started_stmt = $cnx->prepare("
    SELECT COUNT(DISTINCT c.chapitre_id)
    FROM cours_vus cv
    JOIN cours c ON cv.cours_id = c.id
    JOIN chapitres ch ON c.chapitre_id = ch.id
    JOIN matieres m ON ch.matiere_id = m.id
    WHERE cv.user_id = ?
      AND cv.vu_le IS NOT NULL
      AND m.class_id = ?
");
$started_stmt->execute([$user_id, $class_id]);
$chapitres_commences = (int)$started_stmt->fetchColumn();

// 4. Calcul de la progression réelle (en %)
$progression = ($total_chapitres > 0) 
    ? round(($chapitres_commences / $total_chapitres) * 100) 
    : 0;

// ====================== AFFICHAGE ======================
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil Élève - Smart Tounsi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="profil.css">
    <link rel="stylesheet" href="style.css">
    <script>
    (function () {
        const savedTheme = localStorage.getItem('st_theme') || 'light';
        if (savedTheme !== 'light') {
            document.documentElement.setAttribute('data-theme', savedTheme);
        }
    })();
    </script>
</head>
<body>

<nav class="navbar">
    <div class="container nav-container">
        <div style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid #ff8f5e; overflow: hidden; display: flex; align-items: center; justify-content: center; background-color: white; margin-right: 10px;">
            <img src="mascot.jpeg" alt="Smart Tounsi Logo" style="width: 100%; height: 100%; object-fit: contain; padding: 5px;">
        </div>

        <div class="logo" style="font-weight: 800; font-size: 1.3rem; color: #333;">
            Smart <span style="color: #ff8f5e;">Tounsi</span>
        </div>

        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li>
        </ul>
        <button class="btn-back" onclick="history.back()">← Retour</button>
    </div>
</nav>

<section class="hero">
    <h1>Bienvenue, <?= htmlspecialchars($user->nom) ?></h1>
    <p>Suivez votre progression et vos accomplissements</p>
</section>

<section class="profile-section">
    <div class="profile-card">

        <div class="profile-avatar">
            <div class="avatar-circle">
                <?= strtoupper(substr($user->nom, 0, 2)) ?>
            </div>
        </div>

        <div class="profile-info">
            <h2>Mon Profil</h2>
            <p class="role">
                Niveau: <span class="highlight"><?= ucfirst($user->niveau ?? 'Débutant') ?></span>
            </p>

            <div class="profile-details">
                <div><span class="label">Nom :</span> <span class="value"><?= htmlspecialchars($user->nom) ?></span></div>
                <div><span class="label">Email :</span> <span class="value"><?= htmlspecialchars($user->email ?? 'Non renseigné') ?></span></div>
                <div><span class="label">Niveau :</span> <span class="value"><?= ucfirst($user->niveau ?? '') ?></span></div>
                <div><span class="label">XP Total :</span> <span class="value"><?= number_format($user->xp) ?> XP</span></div>
                
                <!-- Progression réelle -->
                <div>
                    <span class="label">Progression Globale :</span> 
                    <span class="value"><?= $progression ?>%</span>
                </div>
                
                <div>
                    <span class="label">Chapitres commencés :</span> 
                    <span class="value"><?= $chapitres_commences ?> / <?= $total_chapitres ?></span>
                </div>
            </div>

            <!-- Barre de progression visuelle -->
            <div class="mt-4">
                <div class="progress" style="height: 12px; border-radius: 10px;">
                    <div class="progress-bar bg-warning" role="progressbar" 
                         style="width: <?= $progression ?>%;" 
                         aria-valuenow="<?= $progression ?>" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
                <small class="text-muted"><?= $progression ?>% complété</small>
            </div>
        </div>

    </div>

    <!-- Statistiques -->
    <div class="profile-stats">
        <div class="stat">
            <h3><?= $chapitres_commences ?></h3>
            <p>Chapitres commencés</p>
        </div>
        <div class="stat">
            <h3><?= number_format($user->xp) ?></h3>
            <p>Points XP</p>
        </div>
        <div class="stat">
            <h3><?= floor($user->xp / 100) ?></h3>
            <p>Badges débloqués</p>
        </div>
        <div class="stat">
            <h3><?= ucfirst($user->niveau ?? 'Débutant') ?></h3>
            <p>Niveau actuel</p>
        </div>
    </div>
</section>

<footer>
    <p>© 2026 Smart Tounsi - <?= htmlspecialchars($user->nom) ?></p>
    <p><a href="logout.php" style="color: #ff6b6b;">Déconnexion</a></p>
</footer>

</body>
</html>