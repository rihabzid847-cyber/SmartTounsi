<?php
// controller/search_helper.php

function normalizeText($text) {
    $text = mb_strtolower($text, 'UTF-8');
    $text = str_replace(['é', 'è', 'ê', 'ë'], 'e', $text);
    $text = str_replace(['à', 'â', 'ä'], 'a', $text);
    $text = str_replace(['î', 'ï'], 'i', $text);
    $text = str_replace(['ô', 'ö'], 'o', $text);
    $text = str_replace(['ù', 'û', 'ü'], 'u', $text);
    $text = preg_replace('/[^a-z0-9\s]/u', ' ', $text);
    return trim(preg_replace('/\s+/', ' ', $text));
}

function getTerms($text) {
    $text = normalizeText($text);
    return array_filter(explode(' ', $text));
}

// Calcul de similarité simple (cosinus-like avec TF)
function searchSimilarity($query, $target) {
    $qTerms = getTerms($query);
    $tTerms = getTerms($target);
    
    if (empty($qTerms)) return 0;
    
    $score = 0;
    foreach ($qTerms as $term) {
        if (in_array($term, $tTerms)) {
            $score += 1; // présence
        } elseif (strpos($target, $term) !== false) {
            $score += 0.7; // sous-chaîne
        }
    }
    
    // Bonus si tous les termes sont présents
    if (count($qTerms) > 1 && $score >= count($qTerms)) {
        $score += 2;
    }
    
    return $score / (count($qTerms) + 0.5); // normalisation
}
?>