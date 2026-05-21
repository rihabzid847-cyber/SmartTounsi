<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once("../../config/database.php");
$check = $cnx->prepare("SELECT placement_done FROM users WHERE id = ?");
$check->execute([$_SESSION['user_id']]);
$u = $check->fetch(PDO::FETCH_ASSOC);
if ($u && $u['placement_done'] == 1) {
    header("Location: dashboard.php");
    exit();
}

require_once("../../controller/placement_traitement.php");

$class_id  = $_SESSION['class_id'] ?? null;
$questions = $class_id ? getPlacementQuestions($cnx, $class_id) : [];

$nom_classe = '';
if ($class_id) {
    $stmtC = $cnx->prepare("SELECT nom_classe FROM classes WHERE id = ?");
    $stmtC->execute([$class_id]);
    $cl = $stmtC->fetch(PDO::FETCH_ASSOC);
    $nom_classe = $cl['nom_classe'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Placement - Smart Tounsi</title>
    <link rel="stylesheet" href="style1.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body style="background: linear-gradient(135deg, #fff8f5 0%, #ffeee5 100%); min-height:100vh;">

<div class="container py-5" style="max-width:750px;">

    <div class="text-center mb-5">
        <h1 style="color:#FF8A65; font-weight:800;">🎯 Test de Placement</h1>
        <p class="text-muted fs-5">Classe : <strong><?= htmlspecialchars($nom_classe) ?></strong></p>
        <p class="text-muted">Ce test détermine votre niveau initial (Débutant / Intermédiaire / Avancé) et votre XP de départ.</p>
        <div class="d-flex justify-content-center gap-4 mt-3">
            <span class="badge" style="background:#e8f5e9; color:#2e7d32; padding:10px 20px; border-radius:20px;">🌱 Débutant = 500 XP</span>
            <span class="badge" style="background:#e3f2fd; color:#1565c0; padding:10px 20px; border-radius:20px;">🌿 Intermédiaire = 1000 XP</span>
            <span class="badge" style="background:#fce4ec; color:#c62828; padding:10px 20px; border-radius:20px;">🚀 Avancé = 1500 XP</span>
        </div>
    </div>

    <?php if (empty($questions)): ?>
        <div class="text-center py-5">
            <i class="bi bi-exclamation-circle" style="font-size:4rem; color:#FF8A65;"></i>
            <p class="mt-3 text-muted fs-5">Aucune question de placement disponible pour votre classe.</p>
            <p class="text-muted small">L'administrateur doit ajouter des questions pour la classe : <strong><?= htmlspecialchars($nom_classe) ?></strong></p>
            <form action="../../controller/placement_traitement.php" method="POST">
                <input type="hidden" name="placement_submit" value="1">
                <button type="submit" class="btn mt-3" style="background:#FF8A65; color:white; border-radius:20px; padding:12px 40px;">
                    Passer le test et accéder au dashboard
                </button>
            </form>
        </div>
    <?php else: ?>

        <div id="progress-bar-container" class="mb-4">
            <div class="d-flex justify-content-between small text-muted mb-1">
                <span>Question <span id="current-q">1</span> / <?= count($questions) ?></span>
                <span><span id="progress-pct">0</span>%</span>
            </div>
            <div class="progress" style="height:8px; border-radius:10px;">
                <div class="progress-bar" id="progress-bar" role="progressbar" style="width:0%; background:#FF8A65;"></div>
            </div>
        </div>

        <form action="../../controller/placement_traitement.php" method="POST" id="placement-form">
            <input type="hidden" name="placement_submit" value="1">

            <?php foreach ($questions as $index => $q): ?>
            <div class="question-block card shadow-sm border-0 p-4 mb-3"
                 id="q-block-<?= $index ?>"
                 style="border-radius:20px; display: <?= $index === 0 ? 'block' : 'none' ?>;">

                <h5 class="fw-bold mb-4">
                    <span style="color:#FF8A65;"><?= $index + 1 ?>.</span>
                    <?= htmlspecialchars($q['question']) ?>
                </h5>

                <?php
                $choices = [
                    'A' => $q['choix1'],
                    'B' => $q['choix2'],
                    'C' => $q['choix3']
                ];
                foreach ($choices as $letter => $choice):
                    if (empty($choice)) continue;
                ?>
                <label class="option-label d-flex align-items-center p-3 mb-2 rounded-3 border"
                       style="cursor:pointer; transition:all 0.2s;"
                       onmouseover="this.style.borderColor='#FF8A65'"
                       onmouseout="this.style.borderColor=''">
                    <input type="radio" name="ans[<?= $q['id'] ?>]" value="<?= htmlspecialchars($choice) ?>"
                           required class="me-3" style="accent-color:#FF8A65;">
                    <strong style="color:#FF8A65; margin-right:10px;"><?= $letter ?>.</strong>
                    <?= htmlspecialchars($choice) ?>
                </label>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between mt-4">
                    <?php if ($index > 0): ?>
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            onclick="gotoQuestion(<?= $index - 1 ?>, <?= count($questions) ?>)">← Précédent</button>
                    <?php else: ?>
                    <div></div>
                    <?php endif; ?>

                    <?php if ($index < count($questions) - 1): ?>
                    <button type="button" class="btn rounded-pill px-4 fw-bold"
                            style="background:#FF8A65; color:white; border:none;"
                            onclick="nextQuestion(<?= $index ?>, <?= $q['id'] ?>, <?= count($questions) ?>)">
                        Suivant →
                    </button>
                    <?php else: ?>
                    <button type="submit" class="btn rounded-pill px-5 fw-bold"
                            style="background:#FF8A65; color:white; border:none;">
                        Terminer le test ✅
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </form>

    <?php endif; ?>
</div>

<script>
    const totalQ = <?= count($questions) ?>;

    function gotoQuestion(index, total) {
        document.querySelectorAll('.question-block').forEach(b => b.style.display = 'none');
        document.getElementById('q-block-' + index).style.display = 'block';
        document.getElementById('current-q').textContent = index + 1;
        const pct = Math.round((index / total) * 100);
        document.getElementById('progress-pct').textContent = pct;
        document.getElementById('progress-bar').style.width = pct + '%';
    }

    function nextQuestion(currentIndex, q_id, total) {
        const selected = document.querySelector(`input[name="ans[${q_id}]"]:checked`);
        if (!selected) {
            alert('Veuillez choisir une réponse !');
            return;
        }
        gotoQuestion(currentIndex + 1, total);
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>