<?php
session_start();
require_once __DIR__ . '/Model/Model_Notifications.php';

$routes = [
    'connexion'     => 'Controller/Controller_connexion.php',
    'inscription'   => 'Controller/Controller_inscription.php',
    'accueil'       => 'Controller/Controller_accueil.php',
    'experiences'   => 'Controller/Controller_experience_liste.php',
    'projet'        => 'Controller/Controller_projet.php',
    'notifications' => 'Controller/Controller_notifications.php',
    'profil' => 'Controller/Controller_profil.php',
];
$pagesPubliques = ['connexion', 'inscription'];

$page = $_GET['page'] ?? 'accueil';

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