<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include("../../config/database.php");
include("../../controller/exercice_traitement.php");

$successAdd    = (isset($_GET['add']) && $_GET['add'] == 'ok');
$successDelete = (isset($_GET['delete']) && $_GET['delete'] == 'ok');
$successModif  = (isset($_GET['modif']) && $_GET['modif'] == 'ok');

$id_enseignant = $_SESSION['user_id'] ?? 1; 

$all_classes = $cnx->query("SELECT * FROM classes ORDER BY nom_classe ASC")->fetchAll(PDO::FETCH_ASSOC);
$all_matieres = $cnx->query("SELECT id, nom FROM matieres ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_exo') {
    $fichier_pdf = ""; 
    if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] == 0) {
        $nom = "exo_" . time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['fichier_pdf']['name']);
        $dir = '../uploads/'; 
        if (!is_dir($dir)) { mkdir($dir, 0777, true); }
        if (move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], $dir . $nom)) {
            $fichier_pdf = $nom;
        }
    }

    $data = [
        'titre'       => $_POST['titre'],
        'question'    => $_POST['question'],
        'reponse'     => $_POST['reponse'],
        'chapitre_id' => $_POST['chapitre_id'], 
        'niveau'      => $_POST['niveau'],
        'difficulte'  => $_POST['difficulte']
    ];

    if (addExercice($cnx, $data, $id_enseignant)) {
        header('Location: manage_exercices.php?add=ok');
        exit();
    }
}

$Exercices = getAllExercices($cnx, $id_enseignant);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exercices — Smart Tounsi</title>
    <link rel="stylesheet" href="style3.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css">
    <style>
        .upload-zone{border:2px dashed #ffb380;border-radius:12px;padding:20px;text-align:center;cursor:pointer;background:#fff8f5;transition:all 0.3s;}
        .upload-zone:hover{border-color:#ff8f5e;background:#fff3e0;}
        .upload-zone input[type="file"]{display:none;}
        .badge-facile { background-color: #d1e7dd !important; color: #0f5132 !important; }
        .badge-moyen { background-color: #fff3cd !important; color: #856404 !important; }
        .badge-difficile { background-color: #f8d7da !important; color: #842029 !important; }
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
        <li><a href="dashprof.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="manage_courses.php"><i class="fas fa-book"></i> Mes cours</a></li>
        <li><a href="manage_exercices.php" class="active"><i class="fas fa-pen"></i> Exercices
            <span class="badge bg-warning text-dark ms-2"><?= count($Exercices) ?></span>
        </a></li>
        <li><a href="message.php"><i class="fas fa-comments"></i> Messages</a></li>
      </ul>
    </div>
  </aside>

  <main class="p-4">
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1055;">
        <?php if($successAdd): ?><div class="toast show bg-success text-white"><div class="toast-body">✅ Ajouté avec succès</div></div><?php endif; ?>
        <?php if($successDelete): ?><div class="toast show bg-danger text-white"><div class="toast-body">🗑️ Supprimé avec succès</div></div><?php endif; ?>
        <?php if($successModif): ?><div class="toast show bg-info text-white"><div class="toast-body">✏️ Modifié avec succès</div></div><?php endif; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>✏️ Gestion des Exercices</h2>
        <button type="button" class="btn btn-warning fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            + Nouveau Exercice
        </button>
    </div>

    <?php if(empty($Exercices)): ?>
        <p class="text-center text-muted py-5">Aucun exercice disponible.</p>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 text-center align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Titre</th>
                            <th>Matière</th>
                            <th>Niveau</th>
                            <th>Difficulté</th>
                            <th>PDF</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($Exercices as $exo): ?>
                        <tr>
                            <td class="fw-bold text-start ps-4"><?= htmlspecialchars($exo['titre']) ?></td>
                            <td><?= htmlspecialchars($exo['nom_matiere'] ?? 'N/A') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($exo['niveau']) ?></span></td>
                            <td><span class="badge badge-<?= strtolower($exo['difficulte']) ?>"><?= $exo['difficulte'] ?></span></td>
                            <td>
                                <?php if(!empty($exo['fichier'])): ?>
                                    <a href="../uploads/<?= $exo['fichier'] ?>" target="_blank" class="btn btn-sm btn-light text-danger border"><i class="fas fa-file-pdf"></i></a>
                                <?php else: ?> - <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-success me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $exo['id'] ?>"><i class="fas fa-edit"></i></button>
                                <a href="../../controller/delete_exercice.php?ide=<?= $exo['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer cet exercice ?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>

                        <div class="modal fade" id="editModal<?= $exo['id'] ?>" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                              <form action="../../controller/update_exercice.php" method="POST">
                                <div class="modal-header">
                                  <h5 class="fw-bold">✏️ Modifier l'exercice</h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <input type="hidden" name="ide" value="<?= $exo['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Titre</label>
                                        <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($exo['titre']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Niveau</label>
                                        <select name="niveau" class="form-select">
                                            <?php foreach($all_classes as $classe): ?>
                                                <option value="<?= $classe['nom_classe'] ?>" <?= ($exo['niveau'] == $classe['nom_classe']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($classe['nom_classe']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Difficulté</label>
                                        <select name="difficulte" class="form-select">
                                            <option value="Facile" <?= $exo['difficulte'] == 'Facile' ? 'selected' : '' ?>>Facile</option>
                                            <option value="Moyen" <?= $exo['difficulte'] == 'Moyen' ? 'selected' : '' ?>>Moyen</option>
                                            <option value="Difficile" <?= $exo['difficulte'] == 'Difficile' ? 'selected' : '' ?>>Difficile</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer border-0">
                                  <button type="submit" class="btn btn-success w-100 fw-bold">Enregistrer</button>
                                </div>
                              </form>
                            </div>
                          </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
  </main>
</div>

<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered"> <div class="modal-content">
      <form action="manage_exercices.php" method="POST"> <div class="modal-header">
          <h5 class="fw-bold" id="addModalLabel">🆕 Nouvel Exercice</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body text-start">
            <input type="hidden" name="action" value="add_exo">
            
            <div class="mb-3">
                <label class="form-label fw-bold small">Titre de l'exercice</label>
                <input type="text" name="titre" class="form-control" placeholder="Ex: Série Algebre..." required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold small">Matière / Chapitre</label>
                    <select name="chapitre_id" class="form-select" required>
                        <option value="" disabled selected>Choisir le chapitre</option>
                        <?php foreach($all_matieres as $matiere): ?>
                            <option value="<?= $matiere['id'] ?>"><?= htmlspecialchars($matiere['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold small">Niveau</label>
                    <select name="niveau" class="form-select" required>
                        <?php foreach($all_classes as $classe): ?>
                            <option value="<?= htmlspecialchars($classe['nom_classe']) ?>"><?= htmlspecialchars($classe['nom_classe']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold small">Difficulté</label>
                    <select name="difficulte" class="form-select">
                        <option value="Facile">Facile</option>
                        <option value="Moyen" selected>Moyen</option>
                        <option value="Difficile">Difficile</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Énoncé de l'exercice (Question)</label>
                <textarea name="question" class="form-control" rows="4" placeholder="exercice..." required></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small">Correction (Réponse)</label>
                <textarea name="reponse" class="form-control" rows="3" placeholder="correction..."></textarea>
            </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-warning w-100 fw-bold shadow-sm">Ajouter l'exercice</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    setTimeout(() => {
        document.querySelectorAll('.toast').forEach(t => t.classList.remove('show'));
    }, 3000);
</script>
</body>
</html>