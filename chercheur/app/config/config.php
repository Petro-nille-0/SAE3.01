<?php
declare(strict_types=1);

const DEBUG = true;
if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Europe/Paris');

//Base de données
const DB_HOST = 'localhost';
const DB_NAME = 'sae';
const DB_USER = 'root';
const DB_PASS = '';

//Utilisateur connecté : connexion commune à tous les rôles (index.php à la racine du projet).
//Accès réservé au rôle « chercheur » ; les autres sont renvoyés vers leur propre espace (ou vers la connexion).
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (($_SESSION['role'] ?? '') !== 'chercheur' || empty($_SESSION['id_utilisateur'])) {
    header('Location: ../../index.php?page=espace');
    exit;
}
define('USER_ID_COURANT', (string) $_SESSION['id_utilisateur']);

//Ressources
define('RESSOURCES_DIR', PUBLIC_DIR . '/uploads/ressources');
const RESSOURCES_WEB  = 'uploads/ressources/';
const RESSOURCES_MAX  = 10 * 1024 * 1024;
const RESSOURCES_EXT  = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg'];

//Images communes
$img = [
    'theme'         => 'ACHANGER',
    'logo'          => 'ACHANGER',
    'dashboard'     => 'ACHANGER',
    'projets'       => 'ACHANGER',
    'profil'        => 'ACHANGER',
    'notifications' => 'ACHANGER',
];
