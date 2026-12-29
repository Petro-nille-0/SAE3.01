<?php
$theme = ($_COOKIE['theme'] ?? '') === 'mode-sombre' ? 'mode-sombre' : 'mode-clair';
session_start();
require_once __DIR__ . '/Participant/Model/Model_Notifications.php';

$routes = [
    'connexion'     => '/Participant/Controller/Controller_connexion.php',
    'inscription'   => '/Participant/Controller/Controller_inscription.php',
    'accueil'       => '/Participant/Controller/Controller_accueil.php',
    'experiences'   => '/Participant/Controller/Controller_experience_liste.php',
    'projet'        => '/Participant/Controller/Controller_projet.php',
    'notifications' => '/Participant/Controller/Controller_notifications.php',
    'profil' => '/Participant/Controller/Controller_profil.php',
    'telechargement' => '/Participant/Controller/Controller_telechargement.php',
    'theme' => '/Participant/Controller/Controller_theme.php',
];
$pagesPubliques = ['connexion', 'inscription', 'theme'];
$page = $_GET['page'] ?? 'accueil';

// Accès à la partie administrateur
if ($page === 'admin') {
    header('Location: Admin/public/index.php');
    exit;
}

if ($page === 'deconnexion') {
    session_destroy();
    header('Location: index.php?page=connexion');
    exit;
}
if (!isset($routes[$page])) {
    http_response_code(404);
    exit('Page introuvable');
}
if (!in_array($page, $pagesPubliques, true) && empty($_SESSION['id'])) {
    header('Location: index.php?page=connexion');
    exit;
}

// Pastille du menu : nombre de notifications non lues
$nbNonLues = empty($_SESSION['id']) ? 0 : compterNonLues(connect(), $_SESSION['id']);

require __DIR__ . '/' . $routes[$page];