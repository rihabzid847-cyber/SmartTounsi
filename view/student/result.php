<?php 
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}
require_once(__DIR__ . "/../../config/database.php");

$score = $_GET['score'] ?? 0;
$email = $_SESSION['user'];

// حفظ النتيجة في قاعدة البيانات
$stmt = $cnx->prepare("INSERT INTO results (user_email, score) VALUES (?, ?)");
$stmt->execute([$email, $score]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style1.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container text-center mt-5">
    <div class="card p-5 shadow-lg border-0" style="border-radius: 20px;">
        <h2 class="mb-4">Ton Résultat 🏆</h2>
        <div class="display-1 fw-bold mb-3" style="color: #FF8A65;"><?= $score ?></div>
        <p class="lead">Félicitations ! Ta performance a été enregistrée.</p>
        <a href="dashboard.php" class="btn btn-primary mt-4" style="background: #FF8A65; border: none; padding: 12px 40px;">Accéder au Dashboard</a>
    </div>
</div>

</body>
</html>