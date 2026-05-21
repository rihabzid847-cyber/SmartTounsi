<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../../config/database.php");
include("../../controller/cours_traitement.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php"); 
    exit;
}

$id_enseignant = $_SESSION['user_id']; 

$msg = $_GET['msg'] ?? '';
$successAdd    = ($msg == 'added');
$successDelete = ($msg == 'deleted');

$matieres = getMatieres($cnx);

$Cours = getAllCours($cnx, $id_enseignant);

$grouped = [];
foreach ($Cours as $c) { 
    $mName = $c['nom_matiere'] ?? 'Autre';
    $grouped[$mName][] = $c; 
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes Cours — Smart Tounsi</title>
    <link rel="stylesheet" href="style3.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css">
    <style>
        .upload-zone{border:2px dashed #ffb380;border-radius:12px;padding:20px;text-align:center;cursor:pointer;background:#fff8f5;transition:all 0.3s;}
        .upload-zone:hover{border-color:#ff8f5e;background:#fff3e0;}
        .upload-zone input[type="file"]{display:none;}
        .file-name{font-size:13px;color:#ff8f5e;font-weight:600;margin-top:8px;}
        .sidebar-menu ul li a.active { background: #fff3e0; color: #ff8f5e; border-radius: 8px; }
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
                padding: 15px; /* زيادة المساحة باش القلم يصغار ويبعد على الحواف */
                transform: scale(1.1);">
</div>
    
    <hr>
    <div class="sidebar-menu">
      <ul>
        <li><a href="dashprof.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="manage_courses.php" class="active"><i class="fas fa-book"></i> Mes cours
            <span class="badge bg-warning text-dark ms-1"><?= count($Cours) ?></span>
        </a></li>
        <li><a href="manage_exercices.php"><i class="fas fa-pen"></i> Exercices</a></li>
        <li><a href="message.php"><i class="fas fa-comments"></i> Messages</a></li>
      </ul>
    </div>
  </aside>

  <main class="p-4">
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <?php if($successAdd): ?>
        <div class="toast show bg-success text-white"><div class="d-flex"><div class="toast-body">✅ Cours ajouté !</div></div></div>
        <?php endif; ?>
        <?php if($successDelete): ?>
        <div class="toast show bg-danger text-white"><div class="d-flex"><div class="toast-body">🗑️ Cours supprimé</div></div></div>
        <?php endif; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📚 Gestion des Cours</h2>
        <button class="btn btn-warning fw-bold" data-bs-toggle="modal" data-bs-target="#addModal">+ Nouveau Cours</button>
    </div>

    <?php if(empty($grouped)): ?>
        <div class="text-center py-5">
            <img src="../../assets/empty.png" width="150" class="mb-3" style="opacity:0.5">
            <p class="text-muted">Vous n'avez pas encore publié de cours.</p>
        </div>
    <?php else: ?>
        <?php foreach($grouped as $matiere => $liste): ?>
        <h4 class="mt-4 mb-3" style="color:#ff8f5e">📍 <?= htmlspecialchars($matiere) ?></h4>
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Titre</th>
                            <th>Niveau</th>
                            <th>Fichiers</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($liste as $cours): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($cours['titre']) ?></td>
                            <td><span class="badge rounded-pill bg-light text-dark border"><?= htmlspecialchars($cours['niveau']) ?></span></td>
                            <td>
    <?php if(!empty($cours['pdf_path'])): ?>
        <a href="../../uploads/cours/<?= $cours['pdf_path'] ?>" target="_blank">
            <i class="fas fa-file-pdf text-danger me-2" title="PDF"></i>
        </a>
    <?php endif; ?>
    
    <?php if(!empty($cours['video_url'])): ?>
        <a href="<?= htmlspecialchars($cours['video_url']) ?>" target="_blank">
            <i class="fas fa-video text-primary" title="Vidéo"></i>
        </a>
    <?php endif; ?>
</td>
                            
                            <td>
                                <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $cours['id'] ?>">
    <i class="fas fa-edit"></i>
</button>
                                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $cours['id'] ?>"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>

<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
      
      <form action="../../controller/cours_traitement.php" method="POST" enctype="multipart/form-data">
        
        <div class="modal-header border-0 bg-light" style="border-radius: 20px 20px 0 0; padding: 20px;">
          <h5 class="fw-bold mb-0" style="color: var(--txt);">🆕 Nouveau Cours</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body" style="padding: 25px;">
            <input type="hidden" name="action" value="add">
            
            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: var(--txt2);">Titre du cours</label>
                <input type="text" name="titre" class="form-control" placeholder="Ex: Les bases de l'intégrale" required style="border-radius: 12px; padding: 10px; border: 1px solid var(--bor);">
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: var(--txt2);">Matière</label>
                <select name="id_matiere" class="form-select" required style="border-radius: 12px; padding: 10px; border: 1px solid var(--bor);">
                    <option value="">-- Sélectionner la matière --</option>
                    <?php foreach($matieres as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom_matiere'] ?? $m['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: var(--txt2);">Chapitre</label>
                <select name="chapitre_id" class="form-select" required style="border-radius: 12px; padding: 10px; border: 1px solid var(--bor);">
                    <option value="">-- Sélectionner le chapitre --</option>
                    <?php 
                    foreach($matieres as $m): 
                        $chaps = getChapitresByMatiere($cnx, $m['id']); 
                        if(!empty($chaps)):
                    ?>
                        <optgroup label="📂 <?= htmlspecialchars($m['nom_matiere'] ?? $m['nom']) ?>">
                            <?php foreach($chaps as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: var(--txt2);">Niveau (Classe)</label>
                <select name="niveau" class="form-select" required style="border-radius: 12px; padding: 10px; border: 1px solid var(--bor);">
                    <option value="">-- Sélectionner la classe --</option>
                    <?php
                    try {
                        $stmt_classes = $cnx->query("SELECT nom_classe FROM classes ORDER BY nom_classe ASC");
                        while ($row = $stmt_classes->fetch(PDO::FETCH_ASSOC)) {
                            echo '<option value="'.htmlspecialchars($row['nom_classe']).'">'.htmlspecialchars($row['nom_classe']).'</option>';
                        }
                    } catch (PDOException $e) {
                        echo '<option value="Bac info">Bac info</option>';
                        echo '<option value="3ème année info">3ème année info</option>';
                    }
                    ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: var(--txt2);">Lien Vidéo (YouTube)</label>
                <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=..." style="border-radius: 12px; padding: 10px; border: 1px solid var(--bor);">
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold" style="color: var(--txt2);">Document (PDF)</label>
                <div class="input-group">
                    <input type="file" name="fichier_pdf" class="form-control" accept=".pdf" style="border-radius: 12px; padding: 10px; border: 1px solid var(--bor);">
                </div>
                <small class="text-muted" style="font-size: 10px;">Format autorisé : PDF uniquement.</small>
            </div>
        </div>

        <div class="modal-footer border-0" style="padding: 0 25px 25px 25px;">
          <button type="submit" class="btn fw-bold w-100" 
        style="border-radius: 15px; padding: 12px; background-color: #ff8f5e; border: none; color: white;">
    🚀 Publier le cours
</button>
        </div>

      </form>
    </div>
  </div>
</div>

<?php foreach($Cours as $cours): ?>
<div class="modal fade" id="deleteModal<?= $cours['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content text-center p-3">
            <div class="mb-3"><i class="fas fa-exclamation-triangle text-danger fa-3x"></i></div>
            <p>Voulez-vous vraiment supprimer ce cours ?</p>
            <div class="d-flex gap-2">
                <button class="btn btn-light w-100" data-bs-dismiss="modal">Non</button>
                <a href="../../controller/delete_cours.php?idc=<?= $cours['id'] ?>" class="btn btn-danger w-100">Oui</a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php foreach($Cours as $cours): ?>
<div class="modal fade" id="editModal<?= $cours['id'] ?>" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="../../controller/update_cours.php" method="POST" enctype="multipart/form-data">
        <div class="modal-header border-0">
          <h5 class="fw-bold">📝 Modifier le cours</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-start">
            <input type="hidden" name="idc" value="<?= $cours['id'] ?>">

            <div class="mb-3">
                <label class="form-label small fw-bold">Titre du cours</label>
                <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($cours['titre']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">Matière</label>
                <select name="id_matiere" class="form-select">
                    <?php foreach($matieres as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= ($m['id'] == $cours['id_matiere']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['nom_matiere']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">Niveau</label>
                <select name="niveau" class="form-select">
                    <option <?= ($cours['niveau'] == 'Bac info') ? 'selected' : '' ?>>Bac info</option>
                    <option <?= ($cours['niveau'] == 'Bac Sc') ? 'selected' : '' ?>>Bac Sc</option>
                    <option <?= ($cours['niveau'] == '3ème année info') ? 'selected' : '' ?>>3ème année info</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">URL Vidéo (Optionnel)</label>
                <input type="text" name="video_url" class="form-control" value="<?= htmlspecialchars($cours['video_url'] ?? '') ?>">
            </div>
            
            <p class="text-muted small italic">Note: Pour changer le PDF, veuillez supprimer le cours et le recréer.</p>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-success w-50 fw-bold">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="deleteModal<?= $cours['id'] ?>" tabindex="-1">
    </div>
<?php endforeach; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    setTimeout(() => { 
        document.querySelectorAll('.toast').forEach(t => t.remove()); 
    }, 4000);
</script>
</body>
</html>