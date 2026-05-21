<?php
session_start();

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

require_once(__DIR__ . "/../../config/database.php");
require_once(__DIR__ . "/../../controller/userController.php");

$userCtrl = new UserController($cnx);
$error    = "";

try {
    $stmt    = $cnx->query("SELECT * FROM classes ORDER BY id ASC");
    $classes = $stmt->fetchAll(PDO::FETCH_OBJ);
} catch (PDOException $e) {
    $classes = [];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $res = $userCtrl->register(
        trim($_POST['nom']),
        trim($_POST['prenom']),
        trim($_POST['email']),
        $_POST['password'],
        (int)$_POST['class_id']
    );

    if ($res === true) {
        $stmt    = $cnx->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([trim($_POST['email'])]);
        $newUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($newUser) {
            session_regenerate_id(true);
            $_SESSION['user']     = $newUser['email'];
            $_SESSION['user_id']  = $newUser['id'];
            $_SESSION['role']     = $newUser['role'];
            $_SESSION['nom']      = $newUser['nom'];
            $_SESSION['class_id'] = $newUser['class_id'];
            $_SESSION['niveau']   = $newUser['niveau'];

            header("Location: placement_test.php");
            exit();
        }
    } else {
        $error = is_string($res) ? $res : "Erreur lors de l'inscription.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Smart Tounsi</title>
    <link rel="stylesheet" href="style1.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #f4f7f6;">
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
<div style="max-width:500px; margin:50px auto; background:white; padding:30px; border-radius:20px;" class="shadow-lg">
    <h2 class="text-center mb-4" style="color: #FF8A65;">Inscription </h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="row mb-3">
            <div class="col">
                <input type="text" name="nom" class="form-control" placeholder="Nom" required>
            </div>
            <div class="col">
                <input type="text" name="prenom" class="form-control" placeholder="Prénom" required>
            </div>
        </div>
        <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
        <input type="password" name="password" class="form-control mb-3" placeholder="Mot de passe (min 6 caractères)" minlength="6" required>

        <select name="class_id" class="form-select mb-4" required>
            <option value="" disabled selected>Choisir votre classe</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= $c->id ?>"><?= htmlspecialchars($c->nom_classe) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn w-100 fw-bold py-3" style="background:#FF8A65; color:white; border:none; border-radius:10px;">
            S'inscrire et faire le test de placement 🎯
        </button>
    </form>

    <p class="text-center mt-3 text-muted small">
        Déjà inscrit ? <a href="login.php" style="color:#FF8A65;">Connexion</a>
    </p>
</div>

</body>
</html>