<?php
declare(strict_types=1);

// Configuration de l'application (à adapter selon l'environnement).

// Mode débogage : affiche les erreurs PHP à l'écran
const DEBUG = true;
if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Europe/Paris');

// Base de données
const DB_HOST = 'localhost';
const DB_NAME = 'test';
const DB_USER = 'root';
const DB_PASS = '';

// Utilisateur connecté : à remplacer par le système de connexion (id_utilisateur du chercheur)
const USER_ID_COURANT = 'U01';

// Ressources (table document) : les fichiers importés sont stockés dans public/uploads/ressources
define('RESSOURCES_DIR', PUBLIC_DIR . '/uploads/ressources');
const RESSOURCES_WEB  = 'uploads/ressources/'; // préfixe stocké dans document.chemin_fichier (relatif à public/)
const RESSOURCES_MAX  = 10 * 1024 * 1024; // 10 Mo (limité aussi par upload_max_filesize dans php.ini)
const RESSOURCES_EXT  = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg'];

// --- Images communes (chemins relatifs à public/) ---
$img = [
    'theme'         => 'ACHANGER',
    'logo'          => 'ACHANGER',
    'dashboard'     => 'ACHANGER',
    'projets'       => 'ACHANGER',
    'profil'        => 'ACHANGER',
    'notifications' => 'ACHANGER',
];
