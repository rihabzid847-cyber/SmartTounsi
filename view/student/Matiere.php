<?php
include("../../config/database.php");

if(!isset($_GET['id'])){
    die("❌ Matière introuvable");
}

$id = intval($_GET['id']);

$req = "SELECT * FROM chapitres WHERE matiere_id = $id";
$res = $cnx->query($req);
$chapitres = $res->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Chapitres</title>

    <link rel="stylesheet" href="chapitres.css">
</head>

<body>

<div class="container">

    <h1 class="title">📚 Liste des chapitres</h1>

    <div class="cards">

        <?php if(!empty($chapitres)): ?>

            <?php foreach($chapitres as $c): ?>

                <div class="card">
                    <h3><?= $c['titre'] ?></h3>
                </div>

            <?php endforeach; ?>

        <?php else: ?>
            <p>Aucun chapitre disponible</p>
        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back">⬅ Retour</a>

</div>

</body>
</html>