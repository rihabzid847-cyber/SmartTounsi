<?php
session_start();
require_once("../../config/database.php");

$quiz_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 1;

$stmt = $cnx->prepare("SELECT * FROM quiz WHERE id = :id");
$stmt->execute(['id' => $quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) { die("Quiz introuvable !"); }
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Quiz: Smart Tounsi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="lecons.css">
    <style>
        body { background: #f4f7f6; font-family: 'Poppins', sans-serif; }
        .quiz-container { max-width: 700px; margin: 80px auto; background: white; padding: 40px; border-radius: 30px; shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .option-btn { border: 2px solid #eee; border-radius: 15px; padding: 15px; margin-bottom: 10px; cursor: pointer; transition: 0.3s; font-weight: 500; text-align: left; background: none; width: 100%; }
        .option-btn:hover { border-color: #20247b; background: #f8f9ff; }
        .option-btn.selected { border-color: #20247b; background: #20247b; color: white; }
        .progress { height: 8px; border-radius: 10px; margin-bottom: 30px; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top shadow-sm">
    <div class="container-fluid px-5">
        <div class="logo">📘 Smart<span>Tounsi</span></div>
        <div class="ms-auto d-flex align-items-center">
             <button class="btn-back" onclick="history.back()">← Retour</button>
            
        </div>
    </div>
</nav>
<div class="container">
    <div class="quiz-container shadow-lg">
        <div id="quiz-box">
            
            <h2 class="fw-bold mb-4"><?= htmlspecialchars($quiz['question']) ?></h2>
            
            <div class="options-list">
                <button class="option-btn" onclick="selectOption(this, '<?= addslashes($quiz['choix1']) ?>')">
                    <strong>A.</strong> <?= htmlspecialchars($quiz['choix1']) ?>
                </button>
                <button class="option-btn" onclick="selectOption(this, '<?= addslashes($quiz['choix2']) ?>')">
                    <strong>B.</strong> <?= htmlspecialchars($quiz['choix2']) ?>
                </button>
                <button class="option-btn" onclick="selectOption(this, '<?= addslashes($quiz['choix3']) ?>')">
                    <strong>C.</strong> <?= htmlspecialchars($quiz['choix3']) ?>
                </button>
            </div>

            <input type="hidden" id="selected-answer" value="">
            
            <button class="btn btn-primary w-100 py-3 mt-4 rounded-pill fw-bold" onclick="submitQuiz()">
                Valider ma réponse
            </button>
        </div>

        <div id="result-box" style="display:none;" class="text-center">
            <div id="result-icon"></div>
            <h2 id="result-title" class="fw-bold mt-3"></h2>
            <p id="result-text" class="text-muted"></p>
            <div class="p-3 mb-4 rounded bg-light">
                <span class="d-block small">Points gagnés:</span>
                <span id="xp-display" class="h3 fw-bold text-success"></span>
            </div>
            <a href="lecons.php?chapitre_id=<?= $quiz['chapitre_id'] ?>" class="btn btn-dark px-5 rounded-pill">Retour au cours</a>
        </div>
    </div>
</div>

<script>
let selectedAnswer = "";

function selectOption(btn, val) {
    document.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    selectedAnswer = val;
}

function submitQuiz() {
    if (!selectedAnswer) {
        alert("Veuillez choisir une réponse !");
        return;
    }

    fetch('../../controller/process_quiz.php', { 
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `quiz_id=<?= $quiz_id ?>&reponse=${encodeURIComponent(selectedAnswer)}`
})
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        document.getElementById('quiz-box').style.display = 'none';
        document.getElementById('result-box').style.display = 'block';
        
        const icon = document.getElementById('result-icon');
        const title = document.getElementById('result-title');
        const text = document.getElementById('result-text');
        const xpDisplay = document.getElementById('xp-display');

        if (data.is_correct == 1) {
            icon.innerHTML = '<i class="fas fa-check-circle fa-5x text-success"></i>';
            title.innerText = "Excellent !";
            title.className = "fw-bold mt-3 text-success";
            text.innerText = "Bravo ! Vous avez trouvé la bonne réponse.";
            xpDisplay.innerText = `+${data.xp} XP`;
        } else {
            icon.innerHTML = '<i class="fas fa-times-circle fa-5x text-danger"></i>';
            title.innerText = "Dommage !";
            title.className = "fw-bold mt-3 text-danger";
            text.innerHTML = `La bonne réponse était: <strong class="text-dark">${data.correct_ans}</strong>`;
            xpDisplay.innerText = "0 XP";
            xpDisplay.classList.remove('text-success');
            xpDisplay.classList.add('text-secondary');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert("Erreur: Impossible de contacter le serveur.");
    });
}
</script>
</body>
</html>