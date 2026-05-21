<?php
// controller/generate_ai_quiz_gemini.php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Non connecté']);
    exit();
}

require_once(__DIR__ . "/../config/database.php");

$GEMINI_API_KEY = 'AIzaSyDuasSUK8t5-9DPqn_x9JDzblNrklt3Hxs';

$cours_id = (int)($_GET['cours_id'] ?? 0);
if (!$cours_id) {
    echo json_encode(['error' => 'cours_id manquant']);
    exit();
}

// Récupérer le cours
$stmt = $cnx->prepare("SELECT titre, contenu FROM cours WHERE id = ?");
$stmt->execute([$cours_id]);
$cours = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cours) {
    echo json_encode(['error' => 'Cours introuvable']);
    exit();
}

$contenu = trim($cours['contenu'] ?? $cours['titre']);
$niveau  = $_GET['niveau'] ?? 'debutant';

$prompt = "Tu es un bon professeur tunisien. Génère **exactement 5 questions QCM** en français pour ce cours.

Titre : " . $cours['titre'] . "
Niveau : " . $niveau . "

Contenu :
" . substr($contenu, 0, 2500) . "

Réponds **uniquement** avec un tableau JSON valide comme ceci, sans aucun texte avant ou après :
[{\"question\":\"\",\"choix1\":\"\",\"choix2\":\"\",\"choix3\":\"\",\"bonne_reponse\":\"\"}]";

$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent?key=" . $GEMINI_API_KEY;$payload = [
    "contents" => [
        [
            "parts" => [
                ["text" => $prompt]
            ]
        ]
    ],
    "generationConfig" => [
        "temperature" => 0.7,
        "maxOutputTokens" => 1200
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    echo json_encode(['error' => 'Erreur Gemini API (HTTP ' . $http_code . ')']);
    exit();
}

$data = json_decode($response, true);
$text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

// Nettoyage du JSON
$text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text));

$questions = json_decode($text, true);

if (!is_array($questions)) {
    echo json_encode(['error' => 'L\'IA n\'a pas retourné un format valide']);
    exit();
}

echo json_encode([
    'success'   => true,
    'questions' => $questions
]);
?>