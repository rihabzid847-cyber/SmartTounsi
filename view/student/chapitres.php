<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once("../../config/database.php");

$matiere_id = (int)($_GET['id'] ?? 0);
if (!$matiere_id) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer la matière
$stmt_m = $cnx->prepare("SELECT m.*, cl.nom_classe FROM matieres m LEFT JOIN classes cl ON m.class_id = cl.id WHERE m.id = ?");
$stmt_m->execute([$matiere_id]);
$matiere = $stmt_m->fetch(PDO::FETCH_ASSOC);

if (!$matiere) {
    header("Location: dashboard.php");
    exit();
}

// Chapitres avec progression de l'élève
$user_id = $_SESSION['user_id'];
$query = "
    SELECT c.*, 
           COALESCE(p.completed, 0) as completed,
           COUNT(DISTINCT co.id) as nb_cours,
           COUNT(DISTINCT e.id) as nb_exercices,
           COUNT(DISTINCT q.id) as nb_quiz
    FROM chapitres c
    LEFT JOIN progression p  ON c.id = p.chapitre_id AND p.user_id = :uid
    LEFT JOIN cours co       ON co.chapitre_id = c.id
    LEFT JOIN exercices e    ON e.chapitre_id = c.id
    LEFT JOIN quiz q         ON q.chapitre_id = c.id
    WHERE c.matiere_id = :mid
    GROUP BY c.id
    ORDER BY c.id ASC
";
$stmt = $cnx->prepare($query);
$stmt->execute(['uid' => $user_id, 'mid' => $matiere_id]);
$chapitres = $stmt->fetchAll(PDO::FETCH_ASSOC);

$colors = ['blue', 'green', 'yellow', 'brown', 'purple', 'orange'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($matiere['nom']) ?> - Smart Tounsi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="chapitre.css">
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

<header>
    <nav class="navbar" style="display: flex; align-items: center; padding: 10px 20px; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
    
    <div class="brand-container" style="display: flex; align-items: center; text-decoration: none;">
        <div style="width: 45px; 
                    height: 45px; 
                    border-radius: 50%; 
                    border: 2px solid #ff8f5e; 
                    overflow: hidden; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center; 
                    background-color: white;
                    margin-right: 10px;
                    flex-shrink: 0;">
            <img src="mascot.jpeg" alt="Smart Tounsi Logo" style="width: 100%; height: 100%; object-fit: contain; padding: 5px; transform: scale(1.1);">
        </div>

        <div class="logo" style="font-weight: 800; font-size: 1.3rem; color: #333; margin: 0; line-height: 1;">
            Smart <span style="color: #ff8f5e;">Tounsi</span>
        </div>
    </div>

    <ul style="display: flex; list-style: none; margin: 0; margin-left: auto; align-items: center;">
        <li style="margin-left: 20px;"><a href="dashboard.php" style="text-decoration: none; color: #666;">Dashboard</a></li>
        <li style="margin-left: 20px;"><a href="dashboard.php" class="active" style="text-decoration: none; color: #ff8f5e; font-weight: bold;">Mes matières</a></li>
    </ul>
</nav>
</header>

<div class="hero">
    <h1>
        <?= htmlspecialchars($matiere['nom']) ?>
        <span style="font-size:0.5em; opacity:0.7;"><?= htmlspecialchars($matiere['nom_classe'] ?? '') ?></span>
    </h1>
    <p>Choisissez un chapitre pour commencer votre apprentissage</p>
</div>

<div class="container bootstrap snippets bootdeys">
    <div class="row">
        <?php if (empty($chapitres)): ?>
            <div class="col-12 text-center py-5">
                <p class="text-muted fs-5">Aucun chapitre disponible pour cette matière.</p>
                <p class="text-muted small">Un professeur doit créer des chapitres et des cours.</p>
                <a href="dashboard.php" class="btn mt-2" style="background:#FF8A65; color:white; border-radius:20px;">← Retour</a>
            </div>
        <?php else: ?>
            <?php foreach ($chapitres as $index => $chap): ?>
            <?php $currentColor = $colors[$index % count($colors)]; ?>
            <div class="col-md-4 col-sm-6 content-card">
                <div class="card-big-shadow">
                    <div class="card card-just-text" data-background="color" data-color="<?= $currentColor ?>">
                        <div class="content">
                            <h6 class="category">
                                Chapitre <?= $index + 1 ?>
                                <?php if ($chap['completed']): ?>
                                    <span style="float:right;">✅</span>
                                <?php endif; ?>
                            </h6>
                            <h4 class="title">
                                <a href="lecons.php?chapitre_id=<?= $chap['id'] ?>">
                                    <?= htmlspecialchars($chap['titre']) ?>
                                </a>
                            </h4>
                            <p class="description">
                                <?= htmlspecialchars($chap['description'] ?? 'Découvrez les leçons et exercices de ce chapitre.') ?>
                            </p>
                            <div style="font-size:0.8rem; opacity:0.85; margin-top:10px;">
                                <?php if ($chap['nb_cours'] > 0): ?>
                                    📚 <?= $chap['nb_cours'] ?> cours &nbsp;
                                <?php endif; ?>
                                <?php if ($chap['nb_exercices'] > 0): ?>
                                    ✏️ <?= $chap['nb_exercices'] ?> exercices &nbsp;
                                <?php endif; ?>
                                <?php if ($chap['nb_quiz'] > 0): ?>
                                    🧪 <?= $chap['nb_quiz'] ?> quiz
                                <?php endif; ?>
                                <?php if ($chap['nb_cours'] == 0 && $chap['nb_exercices'] == 0 && $chap['nb_quiz'] == 0): ?>
                                    <em>Contenu bientôt disponible</em>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<footer>
    <p>© 2026 Dashboard Élève - Smart Tounsi</p>
</footer>

</body>
</html>