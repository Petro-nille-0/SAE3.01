<?php
session_start();

$routes = [
    'connexion'   => 'Controller/Controller_connexion.php',
    'inscription' => 'Controller/Controller_inscription.php',
    'experiences' => 'Controller/Controller_experience_liste.php',
    'projet'      => 'Controller/Controller_projet.php',
    'accueil'     => 'Controller/Controller_accueil.php',
];

$page = $_GET['page'] ?? 'experiences';

if ($page === 'deconnexion') {
    session_destroy();
    header('Location: index.php?page=connexion');
    exit;
}
if (!isset($routes[$page])) {
    http_response_code(404);
    exit('Page introuvable');
}
if (!in_array($page, ['connexion', 'inscription'], true) && empty($_SESSION['email'])) {
    header('Location: index.php?page=connexion');
    exit;
}

require __DIR__ . '/' . $routes[$page];