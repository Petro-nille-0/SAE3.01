<?php
$theme = ($_COOKIE['theme'] ?? '') === 'mode-sombre' ? 'mode-sombre' : 'mode-clair';

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

const ESPACES = [
    'participant' => 'index.php?page=accueil',
    'chercheur'   => 'chercheur/public/index.php',
    'admin'       => 'Admin/public/index.php?page=tableau-de-bord',
];

$routes = [
    'connexion'      => 'Connexion/Controller_connexion.php',
    'inscription'    => 'Participant/Controller/Controller_inscription.php',
    'accueil'        => 'Participant/Controller/Controller_accueil.php',
    'experiences'    => 'Participant/Controller/Controller_experience_liste.php',
    'projet'         => 'Participant/Controller/Controller_projet.php',
    'notifications'  => 'Participant/Controller/Controller_notifications.php',
    'profil'         => 'Participant/Controller/Controller_profil.php',
    'telechargement' => 'Participant/Controller/Controller_telechargement.php',
    'theme'          => 'Participant/Controller/Controller_theme.php',
];
$pagesPubliques = ['connexion', 'inscription', 'theme'];

$page = $_GET['page'] ?? 'accueil';
if (!is_string($page)) {
    $page = '';
}
$role = (string) ($_SESSION['role'] ?? '');

if ($page === 'deconnexion') {
    require_once __DIR__ . '/Admin/app/core/bootstrap.php';
    Auth::fermerSession();
    header('Location: index.php?page=connexion');
    exit;
}

if ($page === 'espace' || $page === 'admin') {
    header('Location: ' . (ESPACES[$role] ?? 'index.php?page=connexion'));
    exit;
}

if (!isset($routes[$page])) {
    http_response_code(404);
    exit('Page introuvable');
}

if (!in_array($page, $pagesPubliques, true)) {
    if ($role === '') {
        header('Location: index.php?page=connexion');
        exit;
    }
    if ($role !== 'participant') {
        header('Location: ' . (ESPACES[$role] ?? 'index.php?page=connexion'));
        exit;
    }
    if (empty($_SESSION['id'])) {
        header('Location: index.php?page=connexion');
        exit;
    }
}

$nbNonLues = 0;
if ($role === 'participant' && !empty($_SESSION['id'])) {
    require_once __DIR__ . '/Participant/Model/Model_Notifications.php';
    $nbNonLues = compterNonLues(connect(), $_SESSION['id']);
}

require __DIR__ . '/' . $routes[$page];
