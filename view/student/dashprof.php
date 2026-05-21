<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'enseignant') {
    header("Location: ../../login.php");
    exit();
}

include_once("../../config/database.php");
include_once("../../controller/cours_traitement.php");
include_once("../../controller/exercice_traitement.php");
include_once("../../controller/message_traitement.php");

$id_enseignant = $_SESSION['user_id'];
$nom_prof = $_SESSION['nom'] ?? 'Ahmed'; 

$Cours     = getAllCours($cnx, $id_enseignant);
$Exercices = getAllExercices($cnx, $id_enseignant);
$Messages  = getAllMessages($cnx, $id_enseignant);

$reqEleves = $cnx->query("SELECT COUNT(*) FROM users WHERE role = 'eleve'");
$countEleves = $reqEleves->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Smart Tounsi</title>
    <link rel="stylesheet" href="style3.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css">
    <style>
        .stat-card {
            border-radius: 20px;
            padding: 24px 16px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            text-decoration: none;
            flex: 1;
            min-width: 150px;
        }
        .stat-card:hover { transform: translateY(-8px); filter: brightness(0.95); }
        .recent-msg-card:hover { background-color: #fcfcfc !important; }
    </style>
</head>
<body>
<div class="dashprof">
  <aside>
    <div class="logo-container text-center py-3">
        <div style="width: 120px; 
            height: 120px; 
            border-radius: 50%; 
            border: 3px solid #ff8f5e; 
            overflow: hidden; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            background-color: white;
            margin: 0 auto;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            
    <img src="mascot.jpeg" 
         alt="Smart Tounsi Logo" 
         style="width: 100%; 
                height: 100%; 
                object-fit: contain; 
                padding: 15px; 
                transform: scale(1.1);">
</div>
    <h1>🎓 Smart Tounsi</h1>
    <div class="sidebar-menu">
      <ul>
        <li><a href="dashprof.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="manage_courses.php"><i class="fas fa-book"></i> Mes cours
            <span class="badge bg-white text-warning ms-1"><?= count($Cours) ?></span>
        </a></li>
        <li><a href="manage_exercices.php"><i class="fas fa-pen"></i> Exercices
            <span class="badge bg-white text-warning ms-1"><?= count($Exercices) ?></span>
        </a></li>
        <li><a href="student_performance.php"><i class="fas fa-users"></i> Élèves</a></li>
        <li><a href="message.php"><i class="fas fa-comments"></i> Messages
            <span class="badge bg-danger ms-1"><?= count($Messages) ?></span>
        </a></li>
      </ul>
    </div>
    <hr>
    <div class="mt-auto">
            <a href="logout.php" class="btn btn-outline-danger w-100" style="border-radius:15px;">Déconnexion</a>
        </div>
  </aside>

  <main class="p-4">
    <div class="mb-5">
        <h2 class="fw-bold">Bonjour, Prof. <?= htmlspecialchars($nom_prof) ?> 👋</h2>
        <p class="text-muted">Voici un aperçu de votre plateforme aujourd'hui.</p>
    </div>

    <div class="d-flex flex-wrap gap-3 mb-5">
      <a href="student_performance.php" class="stat-card" style="background:#fce4ec;">
          <div class="fs-1 mb-2">👨‍🎓</div>
          <div class="h2 fw-bold" style="color:#d81b60;"><?= $countEleves ?></div>
          <div class="small fw-bold text-uppercase" style="color:#d81b60;">Élèves</div>
      </a>
      
      <a href="manage_courses.php" class="stat-card" style="background:#e8f5e9;">
          <div class="fs-1 mb-2">📚</div>
          <div class="h2 fw-bold" style="color:#43a047;"><?= count($Cours) ?></div>
          <div class="small fw-bold text-uppercase" style="color:#43a047;">Cours</div>
      </a>

      <a href="manage_exercices.php" class="stat-card" style="background:#e3f2fd;">
          <div class="fs-1 mb-2">✏️</div>
          <div class="h2 fw-bold" style="color:#1976d2;"><?= count($Exercices) ?></div>
          <div class="small fw-bold text-uppercase" style="color:#1976d2;">Exercices</div>
      </a>

      <a href="message.php" class="stat-card" style="background:#fff3e0;">
          <div class="fs-1 mb-2">💬</div>
          <div class="h2 fw-bold" style="color:#ef6c00;"><?= count($Messages) ?></div>
          <div class="small fw-bold text-uppercase" style="color:#ef6c00;">Messages</div>
      </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <h4 class="mb-3 fw-bold">📚 Derniers cours publiés</h4>
            <div class="card border-0 shadow-sm overflow-hidden" style="border-radius:15px;">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Titre</th>
                            <th>Matière</th>
                            <th>Niveau</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($Cours)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Aucun cours disponible</td></tr>
                        <?php else: ?>
                            <?php foreach(array_slice($Cours, 0, 5) as $c): ?>
                            <tr style="cursor:pointer;" onclick="window.location='manage_courses.php'">
                                <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($c['titre']) ?></td>
                                <td><?= htmlspecialchars($c['nom_matiere']) ?></td>
                                <td><span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($c['niveau']) ?></span></td>
                                <td class="text-muted small"><?= date('d/m/Y', strtotime($c['date_creation'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-4">
            <h4 class="mb-3 fw-bold">💬 Messages récents</h4>
            <div class="d-flex flex-column gap-3">
                <?php if(empty($Messages)): ?>
                    <p class="text-muted small text-center">Aucun message</p>
                <?php else: ?>
                    <?php foreach(array_slice($Messages, 0, 3) as $msg): ?>
                    <div class="recent-msg-card bg-white p-3 rounded-4 shadow-sm border-start border-4 border-warning" 
                         style="cursor:pointer;" onclick="window.location='message.php'">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-bold text-dark">👤 <?= htmlspecialchars($msg->nom) ?></span>
                            <span class="text-muted" style="font-size:10px;"><?= date('H:i', strtotime($msg->date_message)) ?></span>
                        </div>
                        <p class="small text-muted mb-0 text-truncate"><?= htmlspecialchars($msg->message) ?></p>
                    </div>
                    <?php endforeach; ?>
                    <a href="message.php" class="btn btn-link btn-sm text-warning fw-bold p-0">Voir tous les messages</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>