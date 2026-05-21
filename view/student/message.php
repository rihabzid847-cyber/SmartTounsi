<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'enseignant') {
    header("Location: ../../login.php");
    exit();
}

require_once("../../config/database.php");
require_once("../../controller/message_traitement.php");

$user_id = $_SESSION['user_id'];

$Messages = getAllMessages($cnx, $user_id);

$eleve_id = (int)($_GET['to'] ?? 0);
if ($eleve_id) {
    marquerLus($cnx, $eleve_id, $user_id);
    $stmt = require_once("../../config/database.php"); 
}

$conversation = [];
if ($eleve_id) {
    $stmt_conv = $cnx->prepare("
        SELECT m.*, u.nom, u.prenom
        FROM messages m
        JOIN users u ON m.expediteur = u.id
        WHERE (m.expediteur = :uid AND m.destinataire = :eid)
           OR (m.expediteur = :eid2 AND m.destinataire = :uid2)
        ORDER BY m.created_at ASC
    ");
    $stmt_conv->execute(['uid' => $user_id, 'eid' => $eleve_id, 'eid2' => $eleve_id, 'uid2' => $user_id]);
    $conversation = $stmt_conv->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages — Smart Tounsi</title>
    <link rel="stylesheet" href="style3.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css">
    <style>
        .msg-bubble-out { background:#ff8f5e; color:white; border-radius:18px 18px 0 18px; padding:10px 15px; max-width:70%; margin-left:auto; margin-bottom:10px; }
        .msg-bubble-in  { background:#f0f0f0; color:#333;   border-radius:18px 18px 18px 0; padding:10px 15px; max-width:70%; margin-right:auto; margin-bottom:10px; }
        .msg-time       { font-size:0.7rem; opacity:0.6; margin-top:3px; }
        .eleve-item     { cursor:pointer; border-radius:10px; transition:background 0.2s; }
        .eleve-item:hover, .eleve-item.active { background:#fff3e0; }
        #chat-box       { height:400px; overflow-y:auto; padding:15px; }
    </style>
</head>
<body>
<div class="dashprof">
  <aside>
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
    <h1>🎓 Smart Tounsi</h1>
    <div class="sidebar-menu">
      <ul>
        <li><a href="dashprof.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="manage_courses.php"><i class="fas fa-book"></i> Mes cours</a></li>
        <li><a href="manage_exercices.php"><i class="fas fa-pen"></i> Exercices</a></li>
        <li><a href="student_performance.php"><i class="fas fa-users"></i> Élèves</a></li>
        <li><a href="message.php" class="active"><i class="fas fa-comments"></i> Messages
            <span class="badge bg-danger ms-1"><?= count($Messages) ?></span>
        </a></li>
      </ul>
    </div>
    <hr>
    <div class="mt-auto">
        <a href="logout.php" class="btn btn-outline-danger w-100" style="border-radius:15px;">Déconnexion</a>
    </div>
  </aside>

  <main class="p-4">

    <?php if (isset($_GET['reponse']) && $_GET['reponse'] === 'ok'): ?>
    <div class="alert alert-success">✅ Réponse envoyée avec succès !</div>
    <?php endif; ?>

    <h2 class="fw-bold mb-4">💬 Messages des élèves</h2>

    <div class="row g-3" style="height:540px;">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius:15px; overflow:hidden;">
                <div class="card-header fw-bold" style="background:#ff8f5e; color:white;">Conversations</div>
                <div class="card-body p-2" style="overflow-y:auto;">
                    <?php if (empty($Messages)): ?>
                        <p class="text-muted small text-center p-3">Aucun message reçu.</p>
                    <?php else: ?>
                        <?php
                        $seen_exp = [];
                        foreach ($Messages as $msg):
                            if (in_array($msg->expediteur, $seen_exp)) continue;
                            $seen_exp[] = $msg->expediteur;
                        ?>
                        <a href="message.php?to=<?= $msg->expediteur ?>"
                           class="d-flex align-items-center p-2 mb-1 text-decoration-none text-dark eleve-item <?= ($eleve_id == $msg->expediteur) ? 'active' : '' ?>">
                            <div style="width:40px; height:40px; background:#ff8f5e; color:white; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:0.9rem; flex-shrink:0;">
                                <?= strtoupper(substr($msg->prenom, 0, 1) . substr($msg->nom, 0, 1)) ?>
                            </div>
                            <div class="ms-2">
                                <div class="fw-bold small"><?= htmlspecialchars($msg->prenom . ' ' . $msg->nom) ?></div>
                                <div class="text-muted text-truncate" style="font-size:0.72rem; max-width:150px;">
                                    <?= htmlspecialchars(substr($msg->message, 0, 40)) ?>...
                                </div>
                            </div>
                            <?php if (!$msg->reponse): ?>
                                <span class="ms-auto badge bg-danger" style="font-size:0.6rem;">Nouveau</span>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100 d-flex flex-column" style="border-radius:15px; overflow:hidden;">

                <div class="card-header" style="background:#ff8f5e; color:white;">
                    <?php if ($eleve_id):
                        $eleve_msg = null;
                        foreach ($Messages as $m) { if ($m->expediteur == $eleve_id) { $eleve_msg = $m; break; } }
                    ?>
                        <span class="fw-bold">
                            <?= htmlspecialchars(($eleve_msg->prenom ?? '') . ' ' . ($eleve_msg->nom ?? '')) ?>
                        </span>
                    <?php else: ?>
                        <span>Sélectionnez une conversation</span>
                    <?php endif; ?>
                </div>

                <div id="chat-box" class="flex-grow-1 bg-light">
                    <?php if (empty($conversation)): ?>
                        <div class="text-center text-muted mt-5">Sélectionnez une conversation.</div>
                    <?php else: ?>
                        <?php foreach ($conversation as $cmsg): ?>
                        <?php $is_mine = ($cmsg['expediteur'] == $user_id); ?>
                        <div class="d-flex <?= $is_mine ? 'justify-content-end' : 'justify-content-start' ?>">
                            <div class="<?= $is_mine ? 'msg-bubble-out' : 'msg-bubble-in' ?>">
                                <div><?= nl2br(htmlspecialchars($cmsg['message'])) ?></div>
                                <div class="msg-time"><?= date('d/m H:i', strtotime($cmsg['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($eleve_id): ?>
                <form action="../../controller/repondre_message.php" method="POST" class="p-3 bg-white border-top">
                    <?php
                    $last_msg_id = null;
                    foreach (array_reverse($conversation) as $cm) {
                        if ($cm['expediteur'] == $eleve_id) { $last_msg_id = $cm['id']; break; }
                    }
                    ?>
                    <input type="hidden" name="idm" value="<?= $last_msg_id ?>">
                    <input type="hidden" name="dest_id" value="<?= $eleve_id ?>">
                    <div class="d-flex gap-2">
                        <input type="text" name="reponse" class="form-control"
                               placeholder="Votre réponse..." required style="border-radius:20px;">
                        <button type="submit" class="btn fw-bold"
                                style="background:#ff8f5e; color:white; border-radius:20px; padding:8px 20px;">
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

    if (window.history.replaceState) {
        const url = new URL(window.location);
        url.searchParams.delete('reponse');
        window.history.replaceState({}, document.title, url.toString());
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>