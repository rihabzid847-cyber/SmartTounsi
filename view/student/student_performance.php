<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include("../../config/database.php");

$req = "SELECT u.id, u.nom, u.prenom, u.email, u.xp, u.niveau as niveau_xp, u.avatar,
               c.nom_classe as niveau_scolaire
        FROM users u
        LEFT JOIN classes c ON u.class_id = c.id
        WHERE u.role = 'eleve'
        ORDER BY c.nom_classe ASC, u.xp DESC";

try {
    $res    = $cnx->query($req);
    $rows   = $res->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("<div class='alert alert-danger'>erreur " . $e->getMessage() . "</div>");
}

$Eleves = [];
$grouped = [];

foreach ($rows as $row) {
    $niv = !empty($row['niveau_scolaire']) ? $row['niveau_scolaire'] : 'Non assigné';
    $grouped[$niv][] = $row;
    $Eleves[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Performance Élèves — Smart Tounsi</title>
    <link rel="stylesheet" href="style3.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css">
    <style>
        .btn-return {
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            background-color: #ffffff;
            color: #ff8f5e;
            border: 2px solid #ff8f5e;
            border-radius: 12px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .btn-return:hover {
            background-color: #ff8f5e;
            color: #ffffff;
            transform: translateX(-5px);
            box-shadow: 0 4px 15px rgba(255, 143, 94, 0.3);
        }

        .btn-return i {
            margin-right: 10px;
        }

        .card { border-radius: 15px; border: none; }
        .badge-xp { font-size: 0.85rem; padding: 6px 12px; border-radius: 20px; text-transform: capitalize; }
        .rank-number { width: 40px; height: 40px; line-height: 40px; background: #f8f9fa; border-radius: 50%; display: inline-block; font-weight: bold; }
        .title-section { color: #ff8f5e; border-left: 5px solid #ff8f5e; padding-left: 15px; margin: 30px 0 20px 0; }
    </style>
</head>
<body>
<div class="dashprof">
  <main class="p-4" style="margin-left: 250px;">
    
    <a href="dashprof.php" class="btn-return">
        <i class="fas fa-arrow-left"></i> Retour au Dashboard
    </a>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">👨‍🎓 Performance des élèves</h2>
        <div class="text-muted">Total: <strong><?= count($Eleves) ?></strong> élèves</div>
    </div>

    <?php if(empty($Eleves)): ?>
        <p class="text-center py-5 text-muted">Aucun élève trouvé.</p>
    <?php else: ?>
        <?php foreach($grouped as $nom_classe => $liste): ?>
        <h4 class="title-section"><?= htmlspecialchars($nom_classe) ?></h4>
        <div class="card shadow-sm mb-5">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Rang</th>
                            <th class="text-start ps-4">Élève</th>
                            <th>Niveau XP</th>
                            <th>Score XP</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank=0; foreach($liste as $eleve): $rank++; 
                            $status = strtolower($eleve['niveau_xp'] ?? 'debutant');
                            $color = ($status == 'avance') ? 'success' : (($status == 'intermediaire') ? 'warning' : 'danger');
                        ?>
                        <tr>
                            <td><span class="rank-number"><?= $rank ?></span></td>
                            <td class="text-start ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($eleve['prenom'].' '.$eleve['nom']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($eleve['email']) ?></small>
                            </td>
                            <td><span class="badge bg-<?= $color ?>-subtle text-<?= $color ?> border border-<?= $color ?> badge-xp"><?= $eleve['niveau_xp'] ?: 'Débutant' ?></span></td>
                            <td><strong class="text-warning"><i class="fas fa-star me-1"></i><?= $eleve['xp'] ?></strong></td>
                            <td>
                                <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#viewModal<?= $eleve['id'] ?>">
                                    <i class="fas fa-eye text-warning"></i> Profil
                                </button>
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

<?php foreach($Eleves as $eleve): ?>
<div class="modal fade" id="viewModal<?= $eleve['id'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
      <div class="modal-header border-0 pb-0"><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body text-center pb-4">
        <div class="mb-3"><i class="fas fa-user-circle fa-5x text-warning"></i></div>
        <h4 class="fw-bold"><?= htmlspecialchars($eleve['prenom'].' '.$eleve['nom']) ?></h4>
        <div class="row g-2 my-3">
            <div class="col-6"><div class="p-2 bg-light rounded">Classe: <b><?= $eleve['niveau_scolaire'] ?></b></div></div>
            <div class="col-6"><div class="p-2 bg-light rounded">Score: <b><?= $eleve['xp'] ?> XP</b></div></div>
        </div>
        <div class="alert alert-info py-2">Statut: <b><?= $eleve['niveau_xp'] ?></b></div>
      </div>
      
    </div>
  </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>