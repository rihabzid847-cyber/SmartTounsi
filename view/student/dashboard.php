<?php
session_start();

if (!isset($_SESSION['user'])) {
    if (!defined('TEST_MODE')) {
        header("Location: login.php");
        exit();
    }
}
if ($_SESSION['role'] === 'admin') {
    header("Location: dashadmin.php");
    exit();
}
if ($_SESSION['role'] === 'enseignant') {
    header("Location: dashprof.php");
    exit();
}

require_once(__DIR__ . "/../../config/database.php");
require_once(__DIR__ . "/../../controller/traitement.php");

$user_id = $_SESSION['user_id'];

$check = $cnx->prepare("SELECT placement_done, class_id FROM users WHERE id = ?");
$check->execute([$user_id]);
$check_data = $check->fetch(PDO::FETCH_ASSOC);

if ($check_data && $check_data['placement_done'] == 0) {
    header("Location: placement_test.php");
    exit();
}

$user      = getUserById($cnx, $user_id);
$class_id  = $user->class_id;
$niveau    = $user->niveau;

$matieres_stmt = $cnx->prepare("
    SELECT m.*, COUNT(ch.id) as nb_chapitres
    FROM matieres m
    LEFT JOIN chapitres ch ON ch.matiere_id = m.id
    WHERE m.class_id = ?
    GROUP BY m.id
");
$matieres_stmt->execute([$class_id]);
$matieres = $matieres_stmt->fetchAll(PDO::FETCH_ASSOC);

$top3     = getTop3($cnx);
$nc       = countNotifNonLues($cnx, $user_id);

$msg_nl = $cnx->prepare("SELECT COUNT(*) FROM messages WHERE destinataire = ? AND lu = 0");
$msg_nl->execute([$user_id]);
$messages_non_lus = $msg_nl->fetchColumn();

$stmt_notif = $cnx->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt_notif->execute([$user_id]);
$notifications = $stmt_notif->fetchAll(PDO::FETCH_ASSOC);
$notif_count = getNombreNonLues($cnx, $user_id);

// Chapitres vus (au moins un cours vu dans le chapitre)
$stmt_vus = $cnx->prepare("
    SELECT COUNT(DISTINCT ch.id) as chapitres_vus
    FROM cours_vus cv
    INNER JOIN cours c ON cv.cours_id = c.id
    INNER JOIN chapitres ch ON c.chapitre_id = ch.id
    WHERE cv.user_id = ?
      AND cv.vu_le IS NOT NULL
");
$stmt_vus->execute([$user_id]);
$chapitres_vus = (int)$stmt_vus->fetchColumn();

$xp_max = ($niveau === 'debutant') ? 1000 : (($niveau === 'moyen') ? 1500 : 9999);
$xp_min = ($niveau === 'debutant') ? 500  : (($niveau === 'moyen') ? 1000  : 1500);
$xp_relative = $user->xp - $xp_min;
$total_needed = $xp_max - $xp_min;
$xp_pct = min(100, max(0, round(($xp_relative / $total_needed) * 100)));

function countNotifNonLues($cnx, $user_id) {
    $s = $cnx->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
    $s->execute([$user_id]);
    return $s->fetchColumn();
}

$placement_msg = '';
if (isset($_GET['placement']) && $_GET['placement'] === 'done') {
    $niv_labels = ['debutant' => '🌱 Débutant', 'moyen' => '🌿 Intermédiaire', 'avance' => '🚀 Avancé'];
    $placement_msg = "Test de placement terminé ! Votre niveau : <strong>" . ($niv_labels[$user->niveau] ?? $user->niveau) . "</strong> | XP initial : <strong>{$user->xp} XP</strong>";
}

function getClassMatiere($nom) {
    $n = strtolower($nom);
    if (str_contains($n, 'math'))  return 'math';
    if (str_contains($n, 'phys'))  return 'phys';
    if (str_contains($n, 'info'))  return 'info';
    if (str_contains($n, 'angl'))  return 'anglais';
    if (str_contains($n, 'fran'))  return 'francais';
    if (str_contains($n, 'sci') || str_contains($n, 'bio') || str_contains($n, 'chim')) return 'science';
    return 'default';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard — Smart Tounsi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="tsw">
    <button class="tbtn" data-t="light"   onclick="setT('light',this)">☀️</button>
    <button class="tbtn" data-t="dark"    onclick="setT('dark',this)">🌑</button>
    <button class="tbtn" data-t="ocean"   onclick="setT('ocean',this)">🌊</button>
    <button class="tbtn" data-t="planets" onclick="setT('planets',this)">🪐</button>
    <button class="tbtn" data-t="forest"  onclick="setT('forest',this)">🌿</button>
</div>

<div class="db">
  <aside class="sb">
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
                padding: 15px; 
                transform: scale(1.1);">
</div>
        <h1 class="mt-2" style="font-size: 1.5rem;">Smart Tounsi</h1>
    </div>
    <div class="avatar"><?= strtoupper(substr($user->nom, 0, 2)) ?></div>
    <p class="sb-name"><?= htmlspecialchars($user->nom) ?></p>
    <span class="sb-level">
        <?php
        $niv_icons = ['debutant' => '🌱 Débutant', 'moyen' => '🌿 Intermédiaire', 'avance' => '🚀 Avancé'];
        echo $niv_icons[$user->niveau] ?? ucfirst($user->niveau);
        ?>
    </span>

    <div class="xpc">
        <div class="xpv"><?= number_format($user->xp) ?> XP</div>
        <div class="xpbar">
            <div class="xpfill" style="width:<?= $xp_pct ?>%"></div>
        </div>
        <span><?= $xp_pct ?>% vers <?= ($niveau === 'avance') ? 'niveau max' : 'niveau suivant' ?></span>
    </div>

    <div class="t3">
        <h2>🏆 Top 3</h2>
        <ol>
            <?php foreach ($top3 as $u): ?>
            <li>
                <span><?= htmlspecialchars($u->nom) ?></span>
                <span class="xp"><?= $u->xp ?> XP</span>
            </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <nav class="snav">
        <a href="dashboard.php" class="cur">🏠 Accueil</a>
        <a href="profil.php">👤 Profil</a>
        <a href="progression.php">📊 Progression</a>
        <a href="messagerie.php">
            💬 Messages
            <?php if ($messages_non_lus > 0): ?>
                <span class="nbadge"><?= $messages_non_lus ?></span>
            <?php endif; ?>
        </a>
        <a href="#" data-bs-toggle="modal" data-bs-target="#notifModal">
            🔔 Notifications
            <?php if ($notif_count > 0): ?>
                <span class="nbadge"><?= $notif_count ?></span>
            <?php endif; ?>
        </a>
        <a href="#" data-bs-toggle="modal" data-bs-target="#settingsModal">⚙️ Paramètres</a>
        <div class="mt-auto pt-3">
            <a href="logout.php" class="btn btn-outline-danger w-100" style="border-radius:15px;">Déconnexion</a>
        </div>
    </nav>
  </aside>

  <main class="ct">

    <?php if ($placement_msg): ?>
    <div class="alert" style="background:#fff3e0; border-left:4px solid #FF8A65; border-radius:10px; margin-bottom:20px;">
        🎯 <?= $placement_msg ?>
    </div>
    <?php endif; ?>

    <h1 class="ptitle">Mes matières — Niveau : <span style="color:#FF8A65;"><?= $niv_icons[$user->niveau] ?? $user->niveau ?></span></h1>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card text-center p-3 border-0 shadow-sm" style="border-radius:15px;">
                <div class="fw-bold" style="color:#FF8A65; font-size:1.8rem;"><?= $user->xp ?></div>
                <small class="text-muted">Points XP</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center p-3 border-0 shadow-sm" style="border-radius:15px;">
                <div class="fw-bold" style="color:#43a047; font-size:1.8rem;"><?= count($matieres) ?></div>
                <small class="text-muted">Matières</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center p-3 border-0 shadow-sm" style="border-radius:15px;">
                <div class="fw-bold" style="color:#1976d2; font-size:1.8rem;"><?= $chapitres_vus ?></div>
                <small class="text-muted">Chapitres vus</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center p-3 border-0 shadow-sm" style="border-radius:15px;">
                <div class="fw-bold" style="color:#ef6c00; font-size:1.8rem;"><?= $xp_pct ?>%</div>
                <small class="text-muted">Progression niveau</small>
            </div>
        </div>
    </div>

    <div class="cgrid" id="grid">
    <?php if (empty($matieres)): ?>
        <div class="col-12 text-center py-5">
            <p class="text-muted">Aucune matière disponible pour votre classe.</p>
        </div>
    <?php else: ?>
        <?php foreach ($matieres as $m): ?>
            <a href="chapitres.php?id=<?= $m['id'] ?>" class="clink" data-nom="<?= strtolower($m['nom']) ?>">
                <div class="card">
                    <img src="<?= htmlspecialchars($m['image']) ?>" 
                         alt="<?= htmlspecialchars($m['nom']) ?>" 
                         onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'">
                    
                    <div class="cfoot <?= getClassMatiere($m['nom']) ?>">
                        <?= htmlspecialchars($m['nom']) ?>
                        <?php if ($m['nb_chapitres'] > 0): ?>
                            <span class="badge bg-white text-dark ms-1" style="font-size:0.7rem;"><?= $m['nb_chapitres'] ?> ch.</span>
                        <?php endif; ?>
                    </div>
                </div> </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

  </main>
</div>

<div class="modal fade" id="notifModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:20px; border:none;">
      <div class="modal-header" style="background:#20247b; color:white;">
        <h5 class="modal-title">🔔 Mes Notifications</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0" style="max-height:400px; overflow-y:auto;">
        <div class="list-group list-group-flush">
          <?php if (empty($notifications)): ?>
            <div class="p-4 text-center text-muted">Aucune notification.</div>
          <?php else: ?>
            <?php foreach ($notifications as $n): ?>
            <div class="list-group-item p-3 <?= $n['lu'] == 0 ? 'bg-light' : '' ?>"
                 style="border-left:5px solid <?= $n['type'] == 'xp' ? '#ff8c42' : ($n['type'] == 'niveau' ? '#43a047' : '#20247b') ?>;">
                <div class="d-flex justify-content-between">
                    <span class="small fw-bold"><?= htmlspecialchars($n['message']) ?></span>
                    <?php if ($n['lu'] == 0): ?><span style="height:8px;width:8px;background:#ff4757;border-radius:50%;display:inline-block;"></span><?php endif; ?>
                </div>
                <small class="text-muted"><?= date('d/m H:i', strtotime($n['created_at'])) ?></small>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="modal-footer border-0">
        <a href="../../controller/mark_notifs.php" class="btn btn-sm btn-outline-secondary rounded-pill">Tout marquer comme lu</a>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:20px;">
      <div class="modal-header" style="background:#ff8c42; color:white; border-radius:20px 20px 0 0;">
        <h5 class="modal-title">⚙️ Paramètres des Notifications</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form action="../../controller/update_settings.php" method="POST">
        <div class="modal-body p-4">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="notif_xp" id="xpNotif" value="1" checked>
                <label class="form-check-label fw-bold" for="xpNotif">Gain de XP 📈</label>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="notif_messages" id="msgNotif" value="1" checked>
                <label class="form-check-label fw-bold" for="msgNotif">Nouveaux Messages 💬</label>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="notif_niveau" id="lvlNotif" value="1" checked>
                <label class="form-check-label fw-bold" for="lvlNotif">Changement de Niveau 🏆</label>
            </div>
        </div>
        <div class="modal-footer border-0">
            <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn text-white rounded-pill px-4" style="background:#ff8c42;">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function setT(theme, btn) {
    if (theme === 'light') {
        document.documentElement.removeAttribute('data-theme');
    } else {
        document.documentElement.setAttribute('data-theme', theme);
    }

    localStorage.setItem('st_theme', theme);

    document.querySelectorAll('.tbtn').forEach(b => b.classList.remove('on'));
    if (btn) btn.classList.add('on');
}

document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('st_theme') || 'light';
    if (savedTheme !== 'light') {
        document.documentElement.setAttribute('data-theme', savedTheme);
    }
    const activeBtn = document.querySelector(`.tbtn[data-t="${savedTheme}"]`);
    if (activeBtn) activeBtn.classList.add('on');
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/theme-persist.js"></script>
</body>
</html>