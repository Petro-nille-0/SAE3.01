<?php
declare(strict_types=1);

// Mode débogage : affiche les erreurs PHP à l'écran (mettre false en production).
const DEBUG = true;
if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

/* ------------------------------------------------------------------
 * Code partagé par toutes les pages (index.php, projets_membre.php).
 * À inclure tout en haut de chaque page : require __DIR__ . '/commun.php';
 * ------------------------------------------------------------------ */

date_default_timezone_set('Europe/Paris');

// --- Ressources envoyées par les utilisateurs -------------------------
const RESSOURCES_DIR  = __DIR__ . '/uploads/ressources';
const RESSOURCES_JSON = __DIR__ . '/uploads/ressources.json';
const RESSOURCES_MAX  = 10 * 1024 * 1024; // 10 Mo (limité aussi par upload_max_filesize dans php.ini)
const RESSOURCES_EXT  = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg'];

//Lit la liste des ressources déjà envoyées.
function ressources_chargees(): array
{
    if (!is_file(RESSOURCES_JSON)) {
        return [];
    }
    $data = json_decode((string) file_get_contents(RESSOURCES_JSON), true);
    return is_array($data) ? $data : [];
}

//Convertit une entrée enregistrée en ligne affichable.
function ressource_vers_ligne(array $r): array
{
    return [
        'nom'  => (string) ($r['nom'] ?? ''),
        'desc' => (string) ($r['desc'] ?? ''),
        'url'  => 'uploads/ressources/' . rawurlencode((string) ($r['stocke'] ?? '')),
        'id'   => (string) ($r['stocke'] ?? ''), // présent seulement pour les fichiers importés (supprimables)
    ];
}

//Répond en JSON et arrête le script.
function repondre_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Échappe une valeur pour l’affichage HTML. */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// --- Images communes (chemins relatifs au dossier du projet) ---
$img = [
    'theme'         => 'ACHANGER',
    'logo'          => 'img/justelelogonoir-1.png',
    'dashboard'     => 'img/heroicons-rectangle-group.svg',
    'profil'        => 'img/icon-park-outline-avatar.svg',
    'notifications' => 'img/f7-doc.svg',
];

// --- Thème clair / sombre, mémorisé dans un cookie ---
// Un lien « ?theme=mode-sombre » (ou mode-clair) change le thème sur toutes les pages.
$themesValides = ['mode-clair', 'mode-sombre'];
if (isset($_GET['theme']) && is_string($_GET['theme']) && in_array($_GET['theme'], $themesValides, true)) {
    setcookie('theme', $_GET['theme'], [
        'expires'  => time() + 60 * 60 * 24 * 365,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
    $_COOKIE['theme'] = $_GET['theme'];
}
$theme = $_COOKIE['theme'] ?? 'mode-clair';
if (!in_array($theme, $themesValides, true)) {
    $theme = 'mode-clair';
}
$themeAutre = $theme === 'mode-sombre' ? 'mode-clair' : 'mode-sombre';

// --- Projet courant (partagé entre les pages) ---
$projet = [
    'titre' => 'Expérience 1',
];