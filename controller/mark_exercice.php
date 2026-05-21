<?php
/**
 * mark_exercice.php
 * ─────────────────────────────────────────────────────────────────
 * Appelé en AJAX depuis lecons.php quand l'élève clique "Voir Solution"
 *
 * Table exercice_tentatives :
 *   PK composite (user_id, exercice_id) — PAS de colonne id auto-increment
 *   Colonnes : user_id | exercice_id | correcte | xp_donne | fait_le
 * ─────────────────────────────────────────────────────────────────
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once("../config/database.php");
require_once("../controller/traitement.php");

header('Content-Type: application/json');

$user_id     = (int)($_SESSION['user_id'] ?? 0);
$exercice_id = (int)($_POST['exercice_id'] ?? 0);

if (!$user_id || !$exercice_id) {
    echo json_encode(['xp' => 0, 'premier' => false, 'error' => 'params manquants']);
    exit();
}

/* ── 1. Vérifier si déjà fait (PK composite) ── */
$check = $cnx->prepare("
    SELECT xp_donne FROM exercice_tentatives
    WHERE user_id = ? AND exercice_id = ?
");
$check->execute([$user_id, $exercice_id]);
$deja = $check->fetch(PDO::FETCH_ASSOC);

if ($deja) {
    /* Déjà fait — renvoyer les infos sans rien modifier */
    echo json_encode([
        'xp'           => 0,
        'premier'      => false,
        'xp_historique' => (int)$deja['xp_donne'],
        'niveau_change' => false,
        'niveau_apres'  => '',
    ]);
    exit();
}

/* ── 2. Première fois → INSERT + addXP ── */
try {
    /* INSERT avec les 4 colonnes exactes de ta table */
    $ins = $cnx->prepare("
        INSERT INTO exercice_tentatives (user_id, exercice_id, correcte, xp_donne)
        VALUES (?, ?, 1, 100)
    ");
    $ins->execute([$user_id, $exercice_id]);

} catch (PDOException $e) {
    /* Si doublon (race condition) — ne pas bloquer */
    echo json_encode(['xp' => 0, 'premier' => false, 'error' => $e->getMessage()]);
    exit();
}

/* ── 3. Ajouter 100 XP (avec recalcul niveau automatique) ── */
$result = addXP($cnx, $user_id, 100, 'exercice', $exercice_id);

/* ── 4. Réponse JSON ── */
echo json_encode([
    'xp'            => 100,
    'premier'       => true,
    'xp_apres'      => $result['xp_apres']      ?? 0,
    'niveau_avant'  => $result['niveau_avant']   ?? '',
    'niveau_apres'  => $result['niveau_apres']   ?? '',
    'niveau_change' => $result['niveau_change']  ?? false,
]);
exit();
?>