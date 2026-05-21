<?php 
session_start();
$path = file_exists(__DIR__ . "/../config/database.php") ? __DIR__ . "/../config/database.php" : __DIR__ . "/../../config/database.php";
if(file_exists($path)) require_once($path);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Tounsi | Apprendre en s'amusant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style1.css">
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <div style="width: 50px; 
                        height: 50px; 
                        border-radius: 50%; 
                        border: 2px solid #ff8f5e; 
                        overflow: hidden; 
                        display: flex; 
                        align-items: center; 
                        justify-content: center; 
                        background-color: white;
                        margin-right: 12px; 
                        box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                        
                <img src="mascot.jpeg" 
                     alt="Smart Tounsi Logo" 
                     style="width: 100%; 
                            height: 100%; 
                            object-fit: contain; 
                            padding: 5px; 
                            transform: scale(1.1);">
            </div>
            
            <h1 class="m-0" style="font-size: 1.5rem;">Smart <span style="color: #ff8f5e;">Tounsi</span></h1>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link" href="#">Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="#pourquoi">Pourquoi Nous?</a></li>
                <li class="nav-item"><a class="nav-link" href="#propos">À Propos</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                <li class="nav-item ms-lg-3"><a href="login.php" class="btn-login-outline">Connexion</a></li>
                <li class="nav-item"><a href="signup.php" class="btn-main-action">S'inscrire</a></li>
            </ul>
        </div>
    </div>
</nav>
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                
                <h1 class="main-title">Prêt pour ton <span>prochain examen ?</span></h1>
                <p class="subtitle-text">Rejoins la plus grande communauté d'étudiants en Tunisie. Révise, teste tes connaissances et progresse chaque jour.</p>
                <div class="hero-btns mt-4">
                    <a href="signup.php" class="btn-main-action btn-lg shadow">Démarrer maintenant</a>
                    <a href="#pourquoi" class="btn-link-secondary ms-3">En savoir plus <i class="bi bi-chevron-down"></i></a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="hero-illustration">
                    <img src="photo.png" alt="Students" class="img-fluid rounded-custom shadow-lg">
                </div>
            </div>
        </div>
    </div>
</section>

<section id="pourquoi" class="section-padding">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Pourquoi choisir <span>Smart Tounsi</span> ?</h2>
            <div class="title-underline"></div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card-modern">
                    <div class="icon-circle shadow-sm"><i class="bi bi-rocket-takeoff"></i></div>
                    <h4>Apprentissage Rapide</h4>
                    <p>Nos algorithmes identifient tes points faibles et te proposent les exercices parfaits pour t'améliorer rapidement.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card-modern active">
                    <div class="icon-circle shadow-sm"><i class="bi bi-trophy"></i></div>
                    <h4>Système de Points</h4>
                    <p>Gagne de l'XP à chaque test réussi, monte en niveau et compare tes résultats avec tes amis dans toute la Tunisie.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card-modern">
                    <div class="icon-circle shadow-sm"><i class="bi bi-book"></i></div>
                    <h4>100% Conforme</h4>
                    <p>Tous nos contenus sont rédigés par des enseignants tunisiens et respectent scrupuleusement le programme officiel.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="propos" class="section-padding-bottom">
    <div class="container">
        <div class="about-glass shadow-sm">
            <div class="row align-items-center">
                <div class="col-lg-5 p-5">
                    <h2 class="mb-4">À Propos de la <span>Plateforme</span></h2>
                    <p>Smart Tounsi est une initiative éducative digitale visant à démocratiser l'accès aux ressources pédagogiques de qualité en Tunisie. Que tu sois en 1ème année ou en BAC, nous t'accompagnons vers la réussite.</p>
                    <ul class="list-unstyled mt-4">
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Quiz interactifs illimités</li>
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Statistiques de performance détaillées</li>
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Accessible 24/7 sur PC et Mobile</li>
                    </ul>
                </div>
                <div class="col-lg-7 p-0 d-none d-lg-block">
                    <img src="photo2.png" alt="Students" class="img-fluid rounded-custom shadow-lg">
                </div>
            </div>
        </div>
    </div>
</section>

<section id="contact" class="section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="contact-card-modern shadow-lg">
                    <div class="row g-0">
                        <div class="col-md-5 p-5 bg-primary-gradient text-white">
                            <h3>Contactez-nous</h3>
                            <p class="mb-5 mt-3">Une question ? Une idée ? Notre équipe est à votre écoute pour améliorer votre expérience.</p>
                            <div class="d-flex align-items-center mb-3">
                                <i class="bi bi-geo-alt me-3"></i> <span>Tunis, Centre Urbain Nord</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-envelope me-3"></i> <span>support@smart-tounsi.tn</span>
                            </div>
                        </div>
                        <div class="col-md-7 p-5 bg-white">
                            <form>
                                <div class="mb-3">
                                    <input type="text" class="form-control-modern" placeholder="Nom complet">
                                </div>
                                <div class="mb-3">
                                    <input type="email" class="form-control-modern" placeholder="Email">
                                </div>
                                <div class="mb-3">
                                    <textarea class="form-control-modern" rows="4" placeholder="Votre message"></textarea>
                                </div>
                                <button type="button" class="btn-main-action w-100 py-3">Envoyer le message</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="py-4 text-center">
    <p class="text-muted small">&copy; 2026 Smart Tounsi. Fièrement développé pour l'éducation tunisienne.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>