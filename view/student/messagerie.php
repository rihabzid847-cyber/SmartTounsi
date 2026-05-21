<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once("../../config/database.php");
require_once("../../controller/traitement.php");
require_once("../../controller/message_traitement.php");

$user_id  = $_SESSION['user_id'];
$user     = getUserById($cnx, $user_id);
$class_id = $user->class_id;

$prof_id = (int)($_GET['id'] ?? 0);

$profs = getProfsByClassId($cnx, $class_id);

if (!$prof_id && !empty($profs)) {
    $prof_id = $profs[0]['id'];
}

$conversation = [];
if ($prof_id) {
    $conversation = getConversation($cnx, $user_id, $prof_id);
    marquerLus($cnx, $prof_id, $user_id);
}

$prof_nom = '';
foreach ($profs as $p) {
    if ($p['id'] == $prof_id) {
        $prof_nom = $p['prenom'] . ' ' . $p['nom'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Messagerie - Smart Tounsi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
    <style>
        .msg-bubble-out { background:#FF8A65; color:white; border-radius:18px 18px 0 18px; padding:10px 15px; max-width:70%; margin-left:auto; margin-bottom:10px; }
        .msg-bubble-in  { background:#f0f0f0; color:#333;   border-radius:18px 18px 18px 0; padding:10px 15px; max-width:70%; margin-right:auto; margin-bottom:10px; }
        .msg-time       { font-size:0.7rem; opacity:0.6; margin-top:3px; }
        .prof-item      { cursor:pointer; border-radius:10px; transition:background 0.2s; }
        .prof-item:hover, .prof-item.active { background:#fff3e0; }
        #chat-box       { height:420px; overflow-y:auto; padding:15px; }
    </style>
    <script>
    (function () {
        const savedTheme = localStorage.getItem('st_theme') || 'light';
        if (savedTheme !== 'light') {
            document.documentElement.setAttribute('data-theme', savedTheme);
        }
    })();
</script>
</head>
<body>

<div class="db">
  <aside class="sb">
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

        <h1 style="color:#FF8A65; font-weight:800; font-size:24px;">Smart <span>Tounsi</span></h1>
    <div class="avatar"><?= strtoupper(substr($user->nom, 0, 2)) ?></div>
    <p class="sb-name"><?= htmlspecialchars($user->nom) ?></p>
    <nav class="snav">
        <a href="dashboard.php">🏠 Accueil</a>
        <a href="profil.php">👤 Profil</a>
        <a href="progression.php">📊 Progression</a>
        <a href="messagerie.php" class="cur">💬 Messages</a>
        <div class="mt-auto pt-3">
            <a href="logout.php" class="btn btn-outline-danger w-100" style="border-radius:15px;">Déconnexion</a>
        </div>
    </nav>
  </aside>

  <main class="ct" style="padding:20px;">
    <h1 class="ptitle">💬 Messagerie</h1>

    <?php if (isset($_GET['sent'])): ?>
    <div class="alert" style="background:#e8f5e9; border-left:4px solid #43a047; border-radius:10px; margin-bottom:15px;">
        ✅ Message envoyé avec succès !
    </div>
    <?php endif; ?>

    <div class="row g-3" style="height:520px;">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius:15px; overflow:hidden;">
                <div class="card-header fw-bold" style="background:#FF8A65; color:white;">
                    Vos Professeurs
                </div>
                <div class="card-body p-2" style="overflow-y:auto;">
                    <?php if (empty($profs)): ?>
                        <p class="text-muted small text-center p-3">
                            Aucun professeur disponible pour votre classe.
                        </p>
                    <?php else: ?>
                    <?php foreach ($profs as $p): ?>
                    <a href="messagerie.php?id=<?= $p['id'] ?>"
                       class="d-flex align-items-center p-2 mb-1 text-decoration-none text-dark prof-item <?= ($p['id'] == $prof_id) ? 'active' : '' ?>">
                        <div style="width:40px; height:40px; background:#FF8A65; color:white; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:0.9rem; flex-shrink:0;">
                            <?= strtoupper(substr($p['prenom'], 0, 1) . substr($p['nom'], 0, 1)) ?>
                        </div>
                        <div class="ms-2">
                            <div class="fw-bold small"><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></div>
                            <div class="text-muted" style="font-size:0.7rem;">📚 <?= htmlspecialchars($p['matiere_nom'] ?? '') ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100 d-flex flex-column" style="border-radius:15px; overflow:hidden;">

                <div class="card-header d-flex align-items-center" style="background:#FF8A65; color:white;">
                    <?php if ($prof_nom): ?>
                        <div style="width:35px; height:35px; background:rgba(255,255,255,0.3); border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:0.8rem; flex-shrink:0;">
                            <?= strtoupper(substr($prof_nom, 0, 2)) ?>
                        </div>
                        <span class="fw-bold ms-2"><?= htmlspecialchars($prof_nom) ?></span>
                    <?php else: ?>
                        <span>Sélectionnez un professeur</span>
                    <?php endif; ?>
                </div>

                <div id="chat-box" class="flex-grow-1 bg-light">
                    <?php if (empty($conversation)): ?>
                        <div class="text-center text-muted mt-5">
                            <?= $prof_nom ? 'Aucun message. Commencez la conversation !' : 'Sélectionnez un prof pour voir la conversation.' ?>
                        </div>
                    <?php else: ?>
                    <?php foreach ($conversation as $msg): ?>
                        <?php $is_mine = ($msg['expediteur'] == $user_id); ?>
                        <div class="d-flex <?= $is_mine ? 'justify-content-end' : 'justify-content-start' ?>">
                            <div class="<?= $is_mine ? 'msg-bubble-out' : 'msg-bubble-in' ?>">
                                <div><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                                <!-- Réponse du prof inline -->
                                <?php if (!$is_mine && !empty($msg['reponse'])): ?>
                                <div style="margin-top:8px; padding-top:8px; border-top:1px solid rgba(0,0,0,0.1); font-size:0.85rem;">
                                    <em>↩ <?= nl2br(htmlspecialchars($msg['reponse'])) ?></em>
                                </div>
                                <?php endif; ?>
                                <div class="msg-time text-end"><?= date('d/m H:i', strtotime($msg['created_at'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($prof_id): ?>
                <form action="../../controller/send_msg.php" method="POST" class="p-3 bg-white border-top">
                    <input type="hidden" name="destinataire" value="<?= $prof_id ?>">
                    <div class="d-flex gap-2">
                        <input type="text" name="message" class="form-control"
                               placeholder="Écrivez votre message..." required
                               style="border-radius:20px;">
                        <button type="submit" class="btn fw-bold"
                                style="background:#FF8A65; color:white; border-radius:20px; padding:8px 20px;">
                            Envoyer
                        </button>
                    </div>
                </form>
                <?php endif; ?>

            </div>
        </div>
    </div>
  </main>
</div>

<script>
    const chatBox = document.getElementById('chat-box');
    if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/theme-persist.js"></script>
</body>
</html>