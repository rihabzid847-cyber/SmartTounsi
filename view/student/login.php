<?php 
session_start(); 

// حماية: منع الدخول المزدوج
if (isset($_SESSION['user'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: dashadmin.php");
    } else {
        header("Location: dashboard.php");
    }
    exit(); 
}

require_once(__DIR__ . "/../../config/database.php"); 
require_once(__DIR__ . "/../../controller/userController.php");

$userCtrl = new UserController($cnx);
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $userCtrl->login($_POST['email'], $_POST['password']);
    
    if ($user) {
        session_regenerate_id(true);
        $_SESSION['user'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['nom'] = $user['nom']; 
        $_SESSION['user_id'] = $user['id'];

        if ($user['role'] === 'admin') {
        header("Location: dashadmin.php");
    } elseif ($user['role'] === 'enseignant') {
        header("Location: dashprof.php"); // التوجيه لصفحة الأستاذ
    } else {
        header("Location: dashboard.php"); // التوجيه للتلميذ
    }
        exit(); 
    } else {
        $error = "❌ Email ou mot de passe incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Smart Tounsi</title>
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
                padding: 15px; /* زيادة المساحة باش القلم يصغار ويبعد على الحواف */
                transform: scale(1.1);">
</div>
<div class="quiz-container shadow-lg" style="max-width: 450px; margin: 100px auto; background: white; padding: 30px; border-radius: 20px;">
    <h2 class="text-center mb-4" style="color: #FF8A65;">Connexion 🔐</h2>
    
    <?php if($error): ?>
        <div class="alert alert-danger text-center small">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="exemple@mail.com" required>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Mot de passe</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary w-100" style="background: #FF8A65; border: none; padding: 12px; font-weight: bold;">
            Se connecter
        </button>
    </form>

    <div class="text-center mt-4">
        <p class="small text-muted">Vous n'avez pas de compte ? 
            <a href="signup.php" style="color: #FF8A65; text-decoration: none; font-weight: bold;">Créer un compte</a>
        </p>
    </div>
</div>

</body>
</html>