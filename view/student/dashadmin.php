<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') { 
    header("Location: login.php"); 
    exit; 
}

include("../../controller/traitement.php"); 
include("../../config/database.php");

$Users = getAllUsers($cnx);
$stats = getStats($cnx);
$allClasses = $cnx->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_OBJ);

$stmtTaux = $cnx->query("SELECT AVG(score) as moyenne FROM results");
$resTaux = $stmtTaux->fetch(PDO::FETCH_OBJ);
$tauxGlobal = ($resTaux && $resTaux->moyenne) ? round(($resTaux->moyenne / 50) * 100) : 0;

$sqlTopMat = "SELECT m.nom as nom, COUNT(ch.id) as total 
              FROM matieres m 
              LEFT JOIN chapitres ch ON m.id = ch.matiere_id 
              GROUP BY m.id, m.nom 
              ORDER BY total DESC 
              LIMIT 1";
try {
    $stmtMatTop = $cnx->query($sqlTopMat);
    $resMatTop = $stmtMatTop->fetch(PDO::FETCH_OBJ);
    $matiereTop = ($resMatTop && $resMatTop->total > 0) ? $resMatTop->nom : "Aucune donnée";
} catch (Exception $e) { $matiereTop = "Erreur SQL"; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Tounsi</title>
    <link rel="stylesheet" href="style2.css"> 
    <link rel="stylesheet" href="admin.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="dashboard">
    <aside class="sidebar shadow-sm">
        <div class="logo-container text-center py-3">
            <div style="width: 120px; height: 120px; border-radius: 50%; border: 3px solid #ff8f5e; overflow: hidden; display: flex; align-items: center; justify-content: center; background-color: white; margin: 0 auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <img src="mascot.jpeg" alt="Smart Tounsi Logo" style="width: 100%; height: 100%; object-fit: contain; padding: 15px; transform: scale(1.1);">
            </div>
            <h1 style="color:#FF8A65; font-weight:800; font-size:24px;">Smart <span>Tounsi</span></h1>
            <p class="text-muted small ms-1">ADMINISTRATION</p>
        </div>
        <hr>
        <nav>
            <button class="active" onclick="showSection('dashboard', this)">📊 Vue Générale</button>
            <button onclick="showSection('users', this)">👥 Utilisateurs</button>
            <button onclick="showSection('matieres', this)">📚 Matières</button>
            <button onclick="showSection('stats', this)">📈 Statistiques</button>
        </nav>
        <div class="mt-auto">
            <a href="logout.php" class="btn btn-outline-danger w-100" style="border-radius:15px;">Déconnexion</a>
        </div>
    </aside>

    <main class="content">

        <!-- Dashboard Section -->
        <section id="dashboard" class="section">
            <h1 class="title">Vue Générale</h1>
            <div class="welcome-text mb-4">
                Bienvenue <?= htmlspecialchars($_SESSION['nom'] ?? 'Admin') ?> 👋
            </div>
            <div class="row g-3">
                <div class="col-md-3"><div class="card glass-card p-3 shadow-sm text-center"><h5>Total Users</h5><p class="h3 fw-bold"><?= $stats['total'] ?></p></div></div>
                <div class="col-md-3"><div class="card glass-card p-3 shadow-sm text-center"><h5>Élèves</h5><p class="h3 fw-bold text-primary"><?= $stats['eleves'] ?></p></div></div>
                <div class="col-md-3"><div class="card glass-card p-3 shadow-sm text-center"><h5>Enseignants</h5><p class="h3 fw-bold text-success"><?= $stats['enseignants'] ?></p></div></div>
                <div class="col-md-3"><div class="card glass-card p-3 shadow-sm text-center"><h5>Matières</h5><p class="h3 fw-bold text-warning"><?= $stats['matieres'] ?></p></div></div>
            </div>

            <h3 class="mt-5 mb-3">🏆 Classement (Top XP)</h3>
            <div class="table-container glass-card shadow-sm p-4">
                <table class="table table-hover">
                    <thead>
                        <tr><th>Nom de l'élève</th><th class="text-end">Score XP</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $top3 = getTop3($cnx);
                        foreach($top3 as $u): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($u->nom) ?></td>
                            <td class="text-end text-success fw-bold"><?= $u->xp ?> XP</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($top3)): ?>
                            <tr><td colspan="2" class="text-center text-muted">Aucune donnée disponible</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Users Section -->
        <section id="users" class="section" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="title">Gestion des Utilisateurs</h1>
                <div class="d-flex gap-2">
                    <input type="text" id="searchUser" placeholder="🔍 Rechercher..." class="form-control" style="border-radius: 20px; width: 250px;">
                    <select id="roleFilter" class="form-select" style="border-radius: 20px; width: 150px;">
                        <option value="all">Tous les rôles</option>
                        <option value="eleve">Élèves</option>
                        <option value="enseignant">Enseignants</option>
                    </select>
                </div>
                <button class="btn-main-action" data-bs-toggle="modal" data-bs-target="#modalAddUser">+ Ajouter</button>
            </div>

            <div class="table-container glass-card shadow-sm">
                <table class="table mb-0" id="userTable">
                    <thead class="table-light">
                        <tr><th class="ps-4">NOM</th><th>EMAIL</th><th>RÔLE</th><th class="text-center">ACTION</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($Users as $u): ?>
                        <tr class="user-row" data-role="<?= htmlspecialchars($u->role ?? '') ?>">
                            <td class="ps-4 fw-bold user-name"><?= htmlspecialchars($u->nom) ?></td>
                            <td><?= htmlspecialchars($u->email) ?></td>
                            <td><span class="badge bg-light text-dark"><?= htmlspecialchars($u->role ?? 'N/A') ?></span></td>
                            <td class="text-center">
                                <a href="edit_user.php?id=<?= $u->id ?>" class="text-primary me-2">📝</a>
                                <a href="../../controller/delete.php?type=user&id=<?= $u->id ?>" 
                                   class="text-danger" 
                                   onclick="return confirm('Voulez-vous supprimer cet utilisateur ?')">❌</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Matières Section -->
        <section id="matieres" class="section" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="title">Gestion des Matières</h1>
                <div class="d-flex gap-2">
                    <input type="text" id="searchMatiere" 
                           placeholder="🔍 Rechercher une matière..." 
                           class="form-control" 
                           style="border-radius: 20px; width: 300px;">
                    
                    <select id="niveauFilter" class="form-select" style="border-radius:20px; width: 170px;">
                        <option value="all">Tous les niveaux</option>
                        <?php foreach($allClasses as $cl): ?>
                            <option value="<?= htmlspecialchars($cl->nom_classe) ?>"><?= htmlspecialchars($cl->nom_classe) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn-main-action" data-bs-toggle="modal" data-bs-target="#modalAddMatiere">+ Nouvelle Matière</button>
            </div>
            
            <div class="row" id="matiereContainer">
                <?php
                $matReq = $cnx->query("SELECT m.*, c.nom_classe FROM matieres m LEFT JOIN classes c ON m.class_id = c.id");
                while($m = $matReq->fetch(PDO::FETCH_OBJ)): ?>
                <div class="col-md-4 mb-3 matiere-item" 
                     data-niveau="<?= htmlspecialchars($m->nom_classe) ?>" 
                     data-nom="<?= htmlspecialchars($m->nom) ?>">
                    <div class="card p-4 shadow-sm border-0 glass-card h-100">
                        <div class="d-flex justify-content-between">
                            <span class="fw-bold h5">📚 <?= htmlspecialchars($m->nom) ?></span>
                            <span class="badge bg-primary rounded-pill"><?= htmlspecialchars($m->nom_classe) ?></span>
                        </div>
                        <div class="mt-4 text-end">
                            <a href="../../controller/traitement.php?action=deleteMatiere&id=<?= $m->id ?>" 
                               class="btn btn-sm btn-outline-danger" 
                               onclick="return confirm('Supprimer cette matière ?')">Supprimer</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </section>

        <!-- Stats Section -->
        <section id="stats" class="section" style="display:none;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="title">📊 Analyses Avancées</h1>
            <p class="text-muted mb-0">
                Consultez vos performances générales.
            </p>
        </div>
    </div>

    <div class="row g-4">

        <!-- Taux global -->
        <div class="col-lg-6">
            <div class="card stats-card h-100">
                <div class="card-body text-center">

                    <div class="stats-icon mb-3">
                        🎯
                    </div>

                    <h6 class="text-uppercase text-muted">
                        Taux de réussite global
                    </h6>

                    <h1 class="display-3 fw-bold text-success">
                        <?= $tauxGlobal ?>%
                    </h1>

                    <div class="progress mt-4" style="height:12px;">
                        <div class="progress-bar bg-success"
                             style="width:<?= $tauxGlobal ?>%">
                        </div>
                    </div>

                    <small class="text-muted">
                        Progression générale de tous les quiz.
                    </small>

                </div>
            </div>
        </div>

        <!-- Matière Top -->
        <div class="col-lg-6">
            <div class="card stats-card h-100">
                <div class="card-body text-center">

                    <div class="stats-icon mb-3">
                        🏆
                    </div>

                    <h6 class="text-uppercase text-muted">
                        Matière la plus performante
                    </h6>

                    <h3 class="fw-bold text-warning mt-3">
                        <?= htmlspecialchars($matiereTop) ?>
                    </h3>

                    <div class="mt-4">
                        <span class="badge bg-warning text-dark fs-6 px-4 py-2">
                            ⭐ Meilleure matière
                        </span>
                    </div>

                    <p class="text-muted mt-3">
                        Continuez vos efforts pour maintenir ce niveau.
                    </p>

                </div>
            </div>
        </div>

    </div>

    <!-- Cartes supplémentaires -->
    <div class="row g-4 mt-2">

        <div class="col-md-4">
            <div class="card mini-stat text-center">
                <div class="card-body">
                    <h2>📚</h2>
                    <h5><?= $nbCours ?? 0 ?></h5>
                    <p class="text-muted mb-0">Cours suivis</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mini-stat text-center">
                <div class="card-body">
                    <h2>📝</h2>
                    <h5><?= $nbQuiz ?? 0 ?></h5>
                    <p class="text-muted mb-0">Quiz réalisés</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mini-stat text-center">
                <div class="card-body">
                    <h2>🔥</h2>
                    <h5><?= $xp ?? 0 ?></h5>
                    <p class="text-muted mb-0">XP gagnés</p>
                </div>
            </div>
        </div>

    </div>
</section>

    </main>
</div>

<!-- ====================== MODALS ====================== -->

<!-- Modal Ajouter Utilisateur -->
<div class="modal fade" id="modalAddUser" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content glass-card p-2">
      <form action="../../controller/traitement.php?action=add_user" method="POST">
        <div class="modal-header border-0">
          <h5 class="modal-title fw-bold">Nouveau Compte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <input type="text" name="nom" class="form-control" placeholder="Nom" required>
                </div>
                <div class="col-md-6 mb-3">
                    <input type="text" name="prenom" class="form-control" placeholder="Prénom" required>
                </div>
            </div>

            <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="Mot de passe" required>

            <label class="form-label small ms-1">Classe / Niveau</label>
            <select name="class_id" class="form-select mb-3" required>
                <option value="" disabled selected>Choisir une classe...</option>
                <?php foreach($allClasses as $cl): ?>
                    <option value="<?= $cl->id ?>"><?= htmlspecialchars($cl->nom_classe) ?></option>
                <?php endforeach; ?>
            </select>
            
            <label class="form-label small ms-1">Rôle</label>
            <select name="role" class="form-select mb-3">
                <option value="eleve">Élève</option>
                <option value="enseignant">Enseignant</option>
                <option value="admin">Administrateur</option>
            </select>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn-main-action w-100">Créer l'utilisateur</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Ajouter Matière -->
<div class="modal fade" id="modalAddMatiere" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content glass-card p-2">
      <form action="../../controller/traitement.php?action=add_matiere" method="POST">
        <div class="modal-header border-0">
          <h5 class="modal-title fw-bold">Nouvelle Matière</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <input type="text" name="nom_matiere" class="form-control mb-3" placeholder="Ex: Mathématiques" required>
            <select name="class_id" class="form-select">
                <?php foreach($allClasses as $cl): ?>
                    <option value="<?= $cl->id ?>"><?= htmlspecialchars($cl->nom_classe) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn-main-action w-100">Ajouter la matière</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Fonction de similarité intelligente
function searchSimilarity(query, target) {
    if (!query || query.trim() === '') return 1;
    
    query = query.toLowerCase().trim();
    target = target.toLowerCase();

    if (target.includes(query)) return 1.0;

    let qWords = query.split(/\s+/).filter(w => w.length > 1);
    if (qWords.length === 0) return 0;

    let score = 0;
    qWords.forEach(word => {
        if (target.includes(word)) {
            score += 1.3;
        } else if (target.indexOf(word) !== -1) {
            score += 0.6;
        }
    });

    return score / qWords.length;
}

// Filtres
function filterUsers() {
    let input = document.getElementById('searchUser').value.trim();
    let role = document.getElementById('roleFilter').value;
    let rows = document.querySelectorAll('.user-row');

    rows.forEach(row => {
        let name = row.querySelector('.user-name').innerText;
        let userRole = row.getAttribute('data-role');
        
        let matchRole = (role === 'all' || userRole === role);
        let matchName = (input === '') || (searchSimilarity(input, name) > 0.35);

        row.style.display = (matchRole && matchName) ? "" : "none";
    });
}

function filterMatieres() {
    let searchText = document.getElementById('searchMatiere').value.trim();
    let selectedLevel = document.getElementById('niveauFilter').value;
    let items = document.querySelectorAll('.matiere-item');

    items.forEach(item => {
        let matiereName = item.getAttribute('data-nom');
        let niveau = item.getAttribute('data-niveau');
        
        let matchSearch = (searchText === '') || (searchSimilarity(searchText, matiereName) > 0.4);
        let matchLevel  = (selectedLevel === 'all' || niveau === selectedLevel);

        item.style.display = (matchSearch && matchLevel) ? "block" : "none";
    });
}

function showSection(id, btn) {
    document.querySelectorAll(".section").forEach(s => s.style.display = "none");
    document.getElementById(id).style.display = "block";
    
    document.querySelectorAll("nav button").forEach(b => b.classList.remove("active"));
    btn.classList.add("active");
}

// Event Listeners
document.getElementById('searchUser').addEventListener('keyup', filterUsers);
document.getElementById('roleFilter').addEventListener('change', filterUsers);
document.getElementById('searchMatiere').addEventListener('keyup', filterMatieres);
document.getElementById('niveauFilter').addEventListener('change', filterMatieres);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<!-- nouvelle section notification -->
 <!-- Dashboard enseignant - Issue #2 -->