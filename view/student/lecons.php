<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once("../../config/database.php");
require_once("../../controller/traitement.php");

$chapitre_id = (int)($_GET['chapitre_id'] ?? 0);
$user_id     = $_SESSION['user_id'];

if (!$chapitre_id) { header("Location: dashboard.php"); exit(); }

// Toujours recharger depuis DB pour avoir XP/niveau frais
$user   = getUserById($cnx, $user_id);
$niveau = $user->niveau;

// Infos chapitre + matière
$stmt_chap = $cnx->prepare("
    SELECT c.*, m.nom as matiere_nom, m.id as matiere_id
    FROM chapitres c JOIN matieres m ON c.matiere_id = m.id
    WHERE c.id = ?
");
$stmt_chap->execute([$chapitre_id]);
$chapitre = $stmt_chap->fetch(PDO::FETCH_ASSOC);
if (!$chapitre) { header("Location: dashboard.php"); exit(); }

// Progression
$prog_check = $cnx->prepare("SELECT id FROM progression WHERE user_id = ? AND chapitre_id = ?");
$prog_check->execute([$user_id, $chapitre_id]);
if (!$prog_check->fetch()) {
    $cnx->prepare("INSERT INTO progression (user_id, chapitre_id, completed) VALUES (?, ?, 0)")
        ->execute([$user_id, $chapitre_id]);
}

// COURS filtrés par niveau
$stmt_cours = $cnx->prepare("
    SELECT c.*, COALESCE(cv.vu_le, NULL) as vu_le
    FROM cours c
    LEFT JOIN cours_vus cv ON c.id = cv.cours_id AND cv.user_id = :uid
    WHERE c.chapitre_id = :cid
      AND (c.niveau = :niv OR c.niveau IS NULL OR c.niveau = '')
    ORDER BY c.id ASC
");
$stmt_cours->execute(['uid' => $user_id, 'cid' => $chapitre_id, 'niv' => $niveau]);
$les_cours = $stmt_cours->fetchAll(PDO::FETCH_ASSOC);

// EXERCICES filtrés par niveau
$stmt_ex = $cnx->prepare("
    SELECT e.*, et.correcte, et.xp_donne
    FROM exercices e
    LEFT JOIN exercice_tentatives et ON e.id = et.exercice_id AND et.user_id = :uid
    WHERE e.chapitre_id = :cid
      AND (e.niveau = :niv OR e.niveau IS NULL OR e.niveau = '')
    ORDER BY e.id ASC
");
$stmt_ex->execute(['uid' => $user_id, 'cid' => $chapitre_id, 'niv' => $niveau]);
$exercices = $stmt_ex->fetchAll(PDO::FETCH_ASSOC);

// QUIZ filtrés par niveau
$stmt_quiz = $cnx->prepare("
    SELECT q.*, qt.correcte, qt.xp_donne
    FROM quiz q
    LEFT JOIN quiz_tentatives qt ON q.id = qt.quiz_id AND qt.user_id = :uid
    WHERE q.chapitre_id = :cid
      AND (q.niveau = :niv OR q.niveau IS NULL OR q.niveau = '')
    ORDER BY q.id ASC
");
$stmt_quiz->execute(['uid' => $user_id, 'cid' => $chapitre_id, 'niv' => $niveau]);
$quizzes = $stmt_quiz->fetchAll(PDO::FETCH_ASSOC);

// Premier cours pour l'IA (celui avec contenu ou pdf)
$first_cours_id = 0;
foreach ($les_cours as $c) {
    if (!empty($c['contenu']) || !empty($c['pdf_path'])) {
        $first_cours_id = $c['id'];
        break;
    }
}
if (!$first_cours_id && !empty($les_cours)) {
    $first_cours_id = $les_cours[0]['id'];
}

// Feedback messages depuis la table feedback_messages
$feedback_by_type = ['excellent' => [], 'bien' => [], 'moyen' => [], 'encouragement' => []];
try {
    $fb = $cnx->query("SELECT type, message FROM feedback_messages ORDER BY id ASC");
    foreach ($fb->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($feedback_by_type[$row['type']])) {
            $feedback_by_type[$row['type']][] = $row['message'];
        }
    }
} catch (Exception $e) {}
$feedback_json = json_encode($feedback_by_type, JSON_UNESCAPED_UNICODE);
$niv_icons = ['debutant' => '🌱 Débutant', 'moyen' => '🌿 Intermédiaire', 'avance' => '🚀 Avancé'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($chapitre['titre']) ?> | Smart Tounsi</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="lecons.css">
    <script>
    /* ── Thème immédiat ── */
    (function(){
        var t = localStorage.getItem('st_theme') || 'light';
        if (t !== 'light') document.documentElement.setAttribute('data-theme', t);
    })();
    </script>
    <style>
    /* Toast Feedback */
    .fb-toast {
        position: fixed; bottom: 28px; right: 28px; z-index: 9999;
        min-width: 270px; max-width: 360px;
        padding: 15px 20px; border-radius: 18px;
        font-weight: 600; font-size: 0.92rem;
        box-shadow: 0 8px 28px rgba(0,0,0,0.18);
        display: none;
    }
    .fb-toast.show { display: block; animation: fbSlide .35s ease; }
    @keyframes fbSlide {
        from { opacity:0; transform:translateY(18px); }
        to   { opacity:1; transform:translateY(0); }
    }
    .fb-toast.excellent    { background:linear-gradient(135deg,#2e7d32,#66bb6a); color:#fff; }
    .fb-toast.bien         { background:linear-gradient(135deg,#1565c0,#42a5f5); color:#fff; }
    .fb-toast.moyen        { background:linear-gradient(135deg,#e65100,#ffa726); color:#fff; }
    .fb-toast.encouragement{ background:linear-gradient(135deg,#6a1b9a,#ba68c8); color:#fff; }

    /* XP Banner */
    .xp-pop {
        position: fixed; top: 75px; right: 18px; z-index: 9998;
        background: linear-gradient(135deg,#2e7d32,#43a047);
        color: #fff; padding: 11px 22px; border-radius: 18px;
        font-weight: 800; font-size: 1.05rem;
        box-shadow: 0 5px 22px rgba(67,160,71,.4);
        display: none; animation: xpPop .45s cubic-bezier(.175,.885,.32,1.275);
    }
    @keyframes xpPop {
        from { opacity:0; transform:scale(.5) translateY(-18px); }
        to   { opacity:1; transform:scale(1) translateY(0); }
    }

    /* Niveau Overlay */
    .niv-overlay {
        position: fixed; inset: 0;
        background: rgba(0,0,0,.55); z-index: 10000;
        display: none; align-items: center; justify-content: center;
    }
    .niv-overlay.on { display: flex; }
    .niv-card {
        background: linear-gradient(135deg,#f06292,#e91e63);
        color:#fff; padding:40px 50px; border-radius:24px;
        text-align:center; box-shadow:0 20px 55px rgba(0,0,0,.3);
        animation: xpPop .5s cubic-bezier(.175,.885,.32,1.275);
    }

    /* Live XP */
    #live-xp { transition:color .3s,transform .3s; display:inline-block; }
    #live-xp.bump { transform:scale(1.4); color:#ff8c42; }

    /* AI Loading Modal */
    .ai-bar {
        height: 5px; border-radius: 3px;
        background: linear-gradient(90deg,#667eea,#764ba2);
        animation: aiLoad 2.5s ease-in-out infinite;
    }
    @keyframes aiLoad {
        0%  { width:8%;  }
        50% { width:82%; }
        100%{ width:96%; }
    }
    </style>
</head>
<body>

<!-- Toast Feedback -->
<div id="fbToast" class="fb-toast"></div>

<!-- XP Banner -->
<div id="xpPop" class="xp-pop">⚡ +<span id="xpAmt">0</span> XP !</div>

<!-- Niveau Overlay -->
<div id="nivOverlay" class="niv-overlay">
    <div class="niv-card">
        <div style="font-size:3.5rem;">🎉</div>
        <h2 class="fw-bold mt-2 mb-1">Nouveau niveau !</h2>
        <h3 id="nivLabel" class="mb-3"></h3>
        <p class="opacity-75 mb-4">Continue comme ça !</p>
        <button class="btn btn-light rounded-pill px-5 fw-bold" onclick="closeNiv()">Continuer 🚀</button>
    </div>
</div>

<!-- AI Loading Modal -->
<div class="modal fade" id="aiModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-body text-center p-5">
                <div style="font-size:3rem;" class="mb-3">🤖</div>
                <h5 class="fw-bold mb-1">Génération en cours...</h5>
                <p class="text-muted small mb-3" id="aiStatus">Lecture du cours...</p>
                <div class="bg-light rounded-3" style="overflow:hidden;height:5px;">
                    <div class="ai-bar"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg fixed-top shadow-sm">
    <div class="container-fluid px-4">
        <div style="width:42px;height:42px;border-radius:50%;border:2px solid #ff8f5e;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#fff;margin-right:10px;flex-shrink:0;">
            <img src="mascot.jpeg" alt="Logo" style="width:100%;height:100%;object-fit:contain;padding:5px;">
        </div>
        <span class="fw-bold fs-5 me-auto">
            <span style="color:#007bff;">Smart</span><span style="color:#ff8f5e;">Tounsi</span>
        </span>
        <div class="d-flex align-items-center gap-2">
            <span id="niv-badge" class="badge" style="background:#fff3e0;color:#FF8A65;padding:7px 14px;border-radius:18px;">
                <?= $niv_icons[$niveau] ?? $niveau ?>
            </span>
            <span class="badge" style="background:#e8f5e9;color:#43a047;padding:7px 14px;border-radius:18px;">
                ⚡ <span id="live-xp"><?= number_format($user->xp) ?></span> XP
            </span>
            <a href="chapitres.php?id=<?= $chapitre['matiere_id'] ?>"
               class="btn btn-sm btn-light border rounded-pill">
                <i class="fas fa-arrow-left"></i> Chapitres
            </a>
        </div>
    </div>
</nav>

<div class="container" style="margin-top:120px;">

    <!-- Alerte résultat IA -->
    <div id="aiAlert" class="mb-4" style="display:none;"></div>

    <div class="hero text-center mb-5">
        <p class="text-muted small"><?= htmlspecialchars($chapitre['matiere_nom']) ?></p>
        <h1 class="display-5 fw-bold"><?= htmlspecialchars($chapitre['titre']) ?></h1>
        <p class="lead text-muted">Contenu adapté à votre niveau • Apprenez et gagnez de l'XP !</p>
        <div class="d-flex justify-content-center gap-2 mt-3 flex-wrap">
            <span class="badge" style="background:#e8f5e9;color:#2e7d32;padding:7px 14px;border-radius:14px;">📚 Cours +50 XP</span>
            <span class="badge" style="background:#e3f2fd;color:#1565c0;padding:7px 14px;border-radius:14px;">✏️ Exercice +100 XP</span>
            <span class="badge" style="background:#fce4ec;color:#c62828;padding:7px 14px;border-radius:14px;">🧪 Quiz +75/100/150 XP</span>
            <span class="badge" style="background:#ede7f6;color:#4527a0;padding:7px 14px;border-radius:14px;">🤖 Quiz IA disponible</span>
        </div>
    </div>

    <div class="row g-4 d-flex align-items-stretch">

        <!-- ═══ COURS ═══ -->
        <div class="col-md-4">
            <div class="glass-card h-100 p-4 shadow-sm">
                <h5 class="card-header-custom text-primary border-primary">
                    <i class="fas fa-book-open"></i> Supports de cours
                </h5>
                <div class="list-group list-group-flush mt-3">
                    <?php if (empty($les_cours)): ?>
                        <p class="text-muted small text-center mt-3">Aucun cours pour votre niveau.</p>
                    <?php else: ?>
                    <?php foreach ($les_cours as $c): ?>
                    <div class="list-group-item bg-white mb-2 rounded-3 p-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-bold text-dark">
                                <?= htmlspecialchars($c['titre']) ?>
                                <?php if ($c['vu_le']): ?>
                                    <span class="badge bg-success ms-1" style="font-size:.55rem;">✓ Vu</span>
                                <?php endif; ?>
                            </span>
                            <div class="btn-group">
                                <?php if (!empty($c['video_url'])): ?>
                                <a href="../../controller/mark_cours.php?id=<?= $c['id'] ?>&redirect=<?= urlencode($c['video_url']) ?>"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-danger border-0"
                                   onclick="onCours(<?= $c['id'] ?>,<?= $c['vu_le']?'true':'false' ?>)">
                                    <i class="fab fa-youtube"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (!empty($c['pdf_path'])): ?>
                                <a href="../../controller/mark_cours.php?id=<?= $c['id'] ?>&redirect=<?= urlencode($c['pdf_path']) ?>"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-info border-0"
                                   onclick="onCours(<?= $c['id'] ?>,<?= $c['vu_le']?'true':'false' ?>)">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ EXERCICES ═══ -->
        <div class="col-md-4">
            <div class="glass-card h-100 p-4 shadow-sm">
                <h5 class="card-header-custom text-success border-success">
                    <i class="fas fa-pencil-alt"></i> Exercices
                </h5>
                <div class="list-group list-group-flush mt-3">
                    <?php if (empty($exercices)): ?>
                        <p class="text-muted small text-center mt-3">Aucun exercice pour votre niveau.</p>
                    <?php else: ?>
                    <?php foreach ($exercices as $idx => $ex):
                        $deja      = !empty($ex['correcte']);
                        $lvlClass  = $ex['niveau']=='avance' ? 'bg-danger' : ($ex['niveau']=='moyen' ? 'bg-warning text-dark' : 'bg-success');
                    ?>
                    <button type="button"
                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center bg-white mb-2 rounded-3 p-3 border"
                            data-bs-toggle="modal" data-bs-target="#mEx<?= $ex['id'] ?>">
                        <div class="d-flex flex-column">
                            <span class="fw-bold"><?= $deja?'✅ ':'' ?>Exercice <?= $idx+1 ?></span>
                            <span class="badge <?= $lvlClass ?> mt-1" style="width:fit-content;font-size:.58rem;">
                                <?= strtoupper($ex['niveau']??'') ?>
                            </span>
                        </div>
                        <?php if ($ex['xp_donne'] > 0): ?>
                            <span class="badge rounded-pill bg-light text-success border border-success">+<?= $ex['xp_donne'] ?> XP ✓</span>
                        <?php else: ?>
                            <span class="badge rounded-pill" style="background:#e8f5e9;color:#2e7d32;">+100 XP</span>
                        <?php endif; ?>
                    </button>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ QUIZ ═══ -->
        <div class="col-md-4">
            <div class="glass-card h-100 p-4 shadow-sm d-flex flex-column">
                <h5 class="card-header-custom text-warning border-warning">
                    <i class="fas fa-vial"></i> Quiz Interactifs
                </h5>

                <!-- Quiz déjà existants -->
                <?php if (!empty($quizzes)): ?>
                <div class="list-group list-group-flush mt-3 flex-grow-1">
                    <?php foreach ($quizzes as $idx => $q): ?>
                    <button type="button"
                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center bg-white mb-2 rounded-3 p-3 border"
                            data-bs-toggle="modal" data-bs-target="#mQ<?= $q['id'] ?>">
                        <div class="d-flex flex-column text-start">
                            <span class="fw-bold"><?= $q['correcte']?'⭐ ':'' ?>Quiz <?= $idx+1 ?></span>
                            <small class="text-muted"><?= ucfirst($q['niveau']??'') ?></small>
                        </div>
                        <div>
                            <?php if ($q['correcte']): ?>
                                <span class="text-warning small"><i class="fas fa-trophy"></i> +<?= $q['xp_donne'] ?> XP</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Lancer</span>
                            <?php endif; ?>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center mt-4 flex-grow-1">
                    <div style="font-size:2.5rem;" class="mb-2">🤖</div>
                    <p class="text-muted small">Aucun quiz disponible.</p>
                    <p class="text-muted" style="font-size:.78rem;">
                        Cliquez sur <strong>Générer Quiz IA</strong> pour créer des questions depuis le contenu du cours !
                    </p>
                </div>
                <?php endif; ?>

                <!-- Bouton Générer Quiz IA -->
                <div class="mt-3 pt-2 border-top">
                    <?php if ($first_cours_id > 0): ?>
                    <button class="btn btn-warning w-100 fw-bold text-white rounded-3"
                            onclick="lancerQuizIA(<?= $first_cours_id ?>, <?= $chapitre_id ?>, '<?= $niveau ?>')">
                        🤖 Générer Quiz IA
                    </button>
                    <p class="text-muted text-center mt-1" style="font-size:.72rem;">
                        Questions générées depuis le contenu du cours
                    </p>
                    <?php else: ?>
                    <button class="btn btn-secondary w-100 fw-bold rounded-3" disabled>
                        🤖 Générer Quiz IA (pas de cours)
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div><!-- /container -->

<!-- ═══ MODALS EXERCICES ═══ -->
<?php foreach ($exercices as $idx => $ex): ?>
<?php $deja = !empty($ex['correcte']); ?>
<div class="modal fade" id="mEx<?= $ex['id'] ?>" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:28px;">
            <div class="modal-header border-0 pb-0 d-flex align-items-center">
                <h5 class="modal-title fw-bold text-success">📝 Exercice <?= $idx+1 ?></h5>
                <?php if ($deja): ?>
                    <span class="badge bg-success ms-2" style="font-size:.65rem;">✅ +100 XP déjà gagné</span>
                <?php endif; ?>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <?php if (!empty($ex['question'])): ?>
                <div class="p-3 mb-4 rounded-4 bg-light border-start border-4 border-success">
                    <p class="mb-0"><?= nl2br(htmlspecialchars($ex['question'])) ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($ex['fichier'])): ?>
                <a href="../../uploads/exercices/<?= htmlspecialchars($ex['fichier']) ?>"
                   target="_blank" class="btn btn-outline-danger w-100 mb-3 rounded-pill">
                    <i class="fas fa-file-pdf me-2"></i>Télécharger l'énoncé PDF
                </a>
                <?php endif; ?>

                <?php if (!empty($ex['reponse'])): ?>
                <button class="btn <?= $deja ? 'btn-secondary' : 'btn-success' ?> w-100 py-3 fw-bold rounded-pill mb-3"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#cEx<?= $ex['id'] ?>"
                        data-ex-id="<?= $ex['id'] ?>"
                        data-deja="<?= $deja?'1':'0' ?>"
                        onclick="onSolution(this)">
                    <i class="fas fa-eye me-2"></i>
                    <?= $deja ? 'Revoir la Solution' : 'Voir la Solution (+100 XP)' ?>
                </button>
                <div class="collapse" id="cEx<?= $ex['id'] ?>">
                    <div class="p-3 bg-white border rounded-4 shadow-sm">
                        <h6 class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i>Réponse :</h6>
                        <p class="mb-0" style="line-height:1.8;"><?= nl2br(htmlspecialchars($ex['reponse'])) ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <div id="fb-ex-<?= $ex['id'] ?>" class="mt-3"></div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- ═══ MODALS QUIZ ═══ -->
<?php foreach ($quizzes as $idx => $q): ?>
<div class="modal fade" id="mQ<?= $q['id'] ?>" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:28px;">
            <div class="modal-body text-center p-5">
                <div style="font-size:3.5rem;" class="mb-3">🚀</div>
                <h2 class="fw-bold mb-2">Prêt pour le Quiz ?</h2>
                <p class="text-muted mb-4">Niveau : <strong><?= ucfirst($q['niveau']??$niveau) ?></strong></p>
                <div class="d-flex gap-2 justify-content-center">
                    <button class="btn btn-light px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Pas encore</button>
                    <a href="take_quiz.php?id=<?= $q['id'] ?>"
                       class="btn btn-warning px-5 py-2 text-white fw-bold rounded-pill">GO ! 🎯</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<footer class="mt-5 text-center text-muted p-5">
    <p>Smart Tounsi Platform © 2026</p>
</footer>

<script>
/* ════════════════════════════════════
   FEEDBACK
════════════════════════════════════ */
const FB = <?= $feedback_json ?>;
function fbRand(type) {
    const a = FB[type] || FB['encouragement'] || [];
    return a.length ? a[Math.floor(Math.random()*a.length)] : '';
}
function showFB(type) {
    const t = document.getElementById('fbToast');
    const msg = fbRand(type);
    if (!msg) return;
    t.textContent = msg;
    t.className = 'fb-toast ' + type + ' show';
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 4000);
}

/* ════════════════════════════════════
   XP
════════════════════════════════════ */
function showXP(xp) {
    const b = document.getElementById('xpPop');
    document.getElementById('xpAmt').textContent = xp;
    b.style.display = 'block';
    clearTimeout(b._t);
    b._t = setTimeout(() => { b.style.display = 'none'; }, 3000);
}
function bumpXP(gain) {
    const el = document.getElementById('live-xp');
    if (!el) return;
    const cur = parseInt(el.textContent.replace(/\D/g,'')) || 0;
    el.textContent = (cur + gain).toLocaleString('fr-FR');
    el.classList.add('bump');
    setTimeout(() => el.classList.remove('bump'), 600);
}

/* ════════════════════════════════════
   NIVEAU
════════════════════════════════════ */
const NLABELS = { moyen:'🌿 Intermédiaire', avance:'🚀 Avancé' };
function showNiv(niv) {
    document.getElementById('nivLabel').textContent = NLABELS[niv] || niv;
    document.getElementById('nivOverlay').classList.add('on');
}
function closeNiv() {
    document.getElementById('nivOverlay').classList.remove('on');
    location.reload();
}

/* ════════════════════════════════════
   COURS CLICK
════════════════════════════════════ */
function onCours(id, dejaVu) {
    showFB(dejaVu ? 'bien' : 'encouragement');
}

/* ════════════════════════════════════
   EXERCICE — VOIR SOLUTION
════════════════════════════════════ */
function onSolution(btn) {
    const exId = btn.getAttribute('data-ex-id');
    const deja = btn.getAttribute('data-deja') === '1';

    if (deja) { showFB('bien'); return; }

    /* Appel AJAX mark_exercice.php */
    fetch('../../controller/mark_exercice.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'exercice_id=' + exId
    })
    .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(d => {
        if (d.premier && d.xp > 0) {
            showXP(d.xp);
            bumpXP(d.xp);
            showFB('excellent');

            /* Mettre à jour le bouton */
            btn.innerHTML = '<i class="fas fa-check me-2"></i>Solution vue ✅ (+100 XP)';
            btn.setAttribute('data-deja','1');
            btn.classList.replace('btn-success','btn-secondary');

            /* Message dans le modal */
            const fbDiv = document.getElementById('fb-ex-' + exId);
            if (fbDiv) {
                fbDiv.innerHTML = '<div class="alert alert-success rounded-4 py-2 text-center fw-bold">🎉 +' + d.xp + ' XP ajouté à votre compte !</div>';
            }

            /* Passage de niveau */
            if (d.niveau_change) {
                setTimeout(() => showNiv(d.niveau_apres), 1200);
            }
        } else {
            showFB('bien');
        }
    })
    .catch(err => {
        console.error('mark_exercice error:', err);
        showFB('encouragement');
    });
}

/* ════════════════════════════════════
   🤖 GÉNÉRATION QUIZ IA (Version corrigée)
════════════════════════════════════ */
async function lancerQuizIA(coursId, chapitreId, niveau) {
    const aiModal = new bootstrap.Modal(document.getElementById('aiModal'));
    aiModal.show();
    setAiStatus('Lecture du cours...');

    try {
        // 1. Appel au nouveau fichier qui récupère le contenu + appelle Claude côté serveur
        // Remplace l'ancien fetch par celui-ci :
        const res1 = await fetch(`../../controller/generate_ai_quiz_gemini.php?cours_id=${coursId}`);
        
        if (!res1.ok) throw new Error('Erreur serveur (lecture cours) : ' + res1.status);
        
        const data = await res1.json();
        
        if (data.error) throw new Error(data.error);

        setAiStatus('Génération des questions par IA...');

        // 2. Sauvegarde des questions via ton fichier existant
        const res2 = await fetch('../../controller/save_quiz.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                questions:   data.questions,
                chapitre_id: chapitreId,
                niveau:      niveau
            })
        });

        if (!res2.ok) throw new Error('Erreur sauvegarde : ' + res2.status);

        const saveData = await res2.json();

        aiModal.hide();

        if (saveData.success) {
            if (saveData.saved > 0) {
                showAlert('success', 
                    `🤖 <strong>${saveData.saved} questions</strong> générées avec succès par l'IA !`);
                setTimeout(() => location.reload(), 1700);
            } else {
                showAlert('info', saveData.info || 'Quiz déjà disponibles pour ce chapitre.');
            }
        } else {
            throw new Error(saveData.error || 'Erreur lors de la sauvegarde');
        }

    } catch (err) {
        aiModal.hide();
        showAlert('danger', '❌ <strong>Erreur :</strong> ' + err.message);
        console.error('Quiz IA Error:', err);
    }
}
function setAiStatus(msg) {
    const el = document.getElementById('aiStatus');
    if (el) el.textContent = msg;
}

function showAlert(type, msg) {
    const div = document.getElementById('aiAlert');
    div.innerHTML = '<div class="alert alert-' + type + ' rounded-4 shadow-sm">' + msg + '</div>';
    div.style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>