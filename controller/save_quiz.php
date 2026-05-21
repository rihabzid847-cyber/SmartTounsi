<?php
/**
 * save_quiz.php - Version améliorée
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non connecté']);
    exit();
}

require_once(__DIR__ . "/../config/database.php");

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!$input || empty($input['questions']) || !isset($input['chapitre_id'])) {
    echo json_encode(['success' => false, 'error' => 'Données incomplètes']);
    exit();
}

$chapitre_id = (int)$input['chapitre_id'];
$niveau      = trim($input['niveau'] ?? 'debutant');
$questions   = $input['questions'];

// Validation niveau
if (!in_array($niveau, ['debutant', 'moyen', 'avance'])) {
    $niveau = 'debutant';
}

// Vérifier si quiz existe déjà
$check = $cnx->prepare("SELECT COUNT(*) FROM quiz WHERE chapitre_id = ? AND niveau = ?");
$check->execute([$chapitre_id, $niveau]);
if ($check->fetchColumn() >= 5) {
    echo json_encode([
        'success' => true,
        'saved'   => 0,
        'info'    => 'Des quiz existent déjà pour ce chapitre et ce niveau.'
    ]);
    exit();
}

// Insertion
$stmt = $cnx->prepare("
    INSERT INTO quiz (question, choix1, choix2, choix3, bonne_reponse, chapitre_id, niveau)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$saved = 0;

foreach ($questions as $q) {
    if (empty($q['question']) || empty($q['choix1']) || empty($q['bonne_reponse'])) {
        continue;
    }

    try {
        $stmt->execute([
            trim($q['question']),
            trim($q['choix1']),
            trim($q['choix2'] ?? ''),
            trim($q['choix3'] ?? ''),
            trim($q['bonne_reponse']),
            $chapitre_id,
            $niveau
        ]);
        $saved++;
    } catch (PDOException $e) {
        // On ignore silencieusement les erreurs par question
    }
}

echo json_encode([
    'success' => true,
    'saved'   => $saved,
    'info'    => $saved > 0 ? '' : 'Aucune question valide à sauvegarder'
]);
?>