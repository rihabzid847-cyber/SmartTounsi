<?php 
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

require_once(__DIR__ . "/../../config/database.php");


$email = $_SESSION['user'];
$stmtUser = $cnx->prepare("SELECT class_id FROM users WHERE email = ?");
$stmtUser->execute([$email]);
$user = $stmtUser->fetch();

if (!$user) {
    die("Erreur: Utilisateur non trouvé.");
}

$user_class = $user['class_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $score = 0;
    if(isset($_POST['ans']) && is_array($_POST['ans'])) {
        foreach($_POST['ans'] as $q_id => $user_ans) {
            $stmtCheck = $cnx->prepare("SELECT correct FROM questions WHERE id = ?");
            $stmtCheck->execute([$q_id]);
            $q_data = $stmtCheck->fetch();
            
            if($q_data && $q_data['correct'] === $user_ans) {
                $score += 10; 
            }
        }
    }
    header("Location: result.php?score=" . $score);
    exit();
}

$stmtQ = $cnx->prepare("SELECT * FROM questions WHERE class_id = ?");
$stmtQ->execute([$user_class]);
$questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Smart Tounsi - Test</title>
    <link rel="stylesheet" href="../style1.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #f4f7f6;">

<div class="quiz-container shadow-lg" style="max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 20px;">
    <h2 class="text-center mb-4" style="color: #FF8A65;">Test de Niveau 📝</h2>
    
    <?php if(empty($questions)): ?>
        <div class="alert alert-warning text-center">
            Aucune question disponible pour votre niveau actuellement.
            <br><a href="dashboard.php" class="btn btn-link">Aller au Dashboard</a>
        </div>
    <?php else: ?>
        <form method="POST">
            <?php foreach($questions as $q): ?>
                <div class="question-block mb-4 p-3 border-bottom">
                    <p class="fw-bold"><?= htmlspecialchars($q['question']) ?></p>
                    
                    <label class="d-block mb-2">
                        <input type="radio" name="ans[<?= $q['id'] ?>]" value="<?= htmlspecialchars($q['opt1']) ?>" required> 
                        <?= htmlspecialchars($q['opt1']) ?>
                    </label>
                    
                    <label class="d-block mb-2">
                        <input type="radio" name="ans[<?= $q['id'] ?>]" value="<?= htmlspecialchars($q['opt2']) ?>"> 
                        <?= htmlspecialchars($q['opt2']) ?>
                    </label>
                    
                    <?php if(!empty($q['opt3'])): ?>
                        <label class="d-block mb-2">
                            <input type="radio" name="ans[<?= $q['id'] ?>]" value="<?= htmlspecialchars($q['opt3']) ?>"> 
                            <?= htmlspecialchars($q['opt3']) ?>
                        </label>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <button type="submit" class="btn btn-primary w-100 shadow-sm" style="background: #FF8A65; border: none; padding: 12px; font-weight: bold; border-radius: 10px;">
                Valider mes réponses
            </button>
        </form>
    <?php endif; ?>
</div>

</body>
</html>