<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}

include("../../config/database.php");

if (!isset($_GET['id'])) {
    header("Location: dashadmin.php");
    exit();
}

$id = $_GET['id'];
$res = $cnx->prepare("SELECT * FROM users WHERE id = ?");
$res->execute([$id]);
$u = $res->fetch(PDO::FETCH_OBJ);

if (!$u) {
    die("Utilisateur non trouvé.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Utilisateur — Smart Tounsi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css">
    <style>
        :root { --c-primary: #ff8f5e; --c-secondary: #ffb380; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .edit-card { border-radius: 20px; border: none; overflow: hidden; }
        .btn-primary { background-color: var(--c-primary); border: none; font-weight: 600; padding: 12px; }
        .btn-primary:hover { background-color: #e67e50; }
        .form-label { font-weight: 600; color: #555; }
        .header-edit { background: linear-gradient(45deg, var(--c-primary), #ffb380); color: white; padding: 30px; text-align: center; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">

    <div class="container" style="max-width: 550px;">
        <div class="card edit-card shadow-lg">
            <div class="header-edit">
                <i class="fas fa-user-edit fa-3x mb-3"></i>
                <h3 class="mb-0">Modifier l'utilisateur</h3>
                <p class="small mb-0 opacity-75">ID de l'utilisateur : #<?= $u->id ?></p>
            </div>
            
            <div class="card-body p-4 p-md-5">
                <form action="../../controller/update.php?action=update_user" method="POST">
                    <input type="hidden" name="id" value="<?= $u->id ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" name="nom" class="form-control form-control-lg fs-6" value="<?= htmlspecialchars($u->nom) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" class="form-control form-control-lg fs-6" value="<?= htmlspecialchars($u->prenom) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control form-control-lg fs-6" value="<?= htmlspecialchars($u->email) ?>" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Rôle sur la plateforme</label>
                        <select name="role" class="form-select form-select-lg fs-6">
                            <option value="eleve" <?= $u->role == 'eleve' ? 'selected' : '' ?>>👨‍🎓 Élève</option>
                            <option value="enseignant" <?= $u->role == 'enseignant' ? 'selected' : '' ?>>👨‍🏫 Enseignant</option>
                            <option value="admin" <?= $u->role == 'admin' ? 'selected' : '' ?>>🛠️ Administrateur</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 shadow-sm mb-3">
                        <i class="fas fa-save me-2"></i> Enregistrer les modifications
                    </button>
                    
                    <a href="dashadmin.php" class="btn btn-outline-secondary w-100 border-0">
                        <i class="fas fa-times me-1"></i> Annuler
                    </a>
                </form>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <small class="text-muted">Smart Tounsi Admin Panel © 2026</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>