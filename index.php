<?php
session_start();

$routes = [
    'connexion'   => 'Controller/Controller_connexion.php',
    'experiences' => 'Controller/Controller_experience_liste.php',
    'projet'      => 'Controller/Controller_projet.php',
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
// Toutes les pages sauf la connexion demandent d'être connecté
if ($page !== 'connexion' && empty($_SESSION['email'])) {
    header('Location: index.php?page=connexion');
    exit;
}

require __DIR__ . '/' . $routes[$page];