<?php
declare(strict_types=1);

// Mode débogage : affiche les erreurs PHP à l'écran
const DEBUG = true;
if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Europe/Paris');

// Les messages « flash » (confirmation / erreur après une action) passent par la session.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

//Base de données
const DB_HOST = 'localhost';
const DB_NAME = 'test';
const DB_USER = 'root';
const DB_PASS = '';

// Utilisateur connecté : à remplacer par le système de connexion (id_utilisateur du chercheur)
const USER_ID_COURANT = 'U01';

/** Connexion PDO unique (créée à la première utilisation). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

//Ressources (table document)
const RESSOURCES_DIR  = __DIR__ . '/uploads/ressources';
const RESSOURCES_WEB  = 'uploads/ressources/'; // préfixe stocké dans document.chemin_fichier
const RESSOURCES_MAX  = 10 * 1024 * 1024; // 10 Mo (limité aussi par upload_max_filesize dans php.ini)
const RESSOURCES_EXT  = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg'];
const DOCUMENT_MAX    = 50; // taille des colonnes varchar(50) de la table document
const DOCUMENT_TYPES  = [   // type_document => libellé
    'protocole'     => 'Protocole expérimental',
    'questionnaire' => 'Questionnaire',
    'consentement'  => 'Fiche de consentement',
    'notice'        => 'Notice d’information',
    'administratif' => 'Document administratif',
];

/** Raccourcit un texte à $max caractères (en gardant l'extension s'il s'agit d'un nom de fichier). */
function tronquer(string $texte, int $max = DOCUMENT_MAX, string $ext = ''): string
{
    $suffixe = $ext !== '' ? '.' . $ext : '';
    if (mb_strlen($texte) <= $max) {
        return $texte;
    }
    return mb_substr($texte, 0, $max - mb_strlen($suffixe)) . $suffixe;
}

/** Lit les documents d'une expérimentation (du plus ancien au plus récent). */
function ressources_chargees(string $idExp): array
{
    $st = db()->prepare(
        'SELECT id_document, titre_document, type_document, nom_fichier, chemin_fichier, date_ajout_document
         FROM document
         WHERE id_exp = ?
         ORDER BY CAST(SUBSTRING(id_document, 2) AS UNSIGNED), id_document'
    );
    $st->execute([$idExp]);
    return $st->fetchAll();
}

/** Convertit une ligne de la table document en ligne affichable. */
function ressource_vers_ligne(array $r): array
{
    $nom  = (string) ($r['nom_fichier'] ?? '');
    $type = (string) ($r['type_document'] ?? '');
    $ext  = strtoupper(pathinfo($nom, PATHINFO_EXTENSION));
    $libelle = DOCUMENT_TYPES[$type] ?? ($type === 'ressource' || $type === '' ? 'Fichier' . ($ext !== '' ? ' ' . $ext : '') : ucfirst($type));

    $dateBrute = (string) ($r['date_ajout_document'] ?? '');
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $dateBrute);

    return [
        'nom'  => $nom !== '' ? $nom : (string) ($r['titre_document'] ?? ''),
        'desc' => $libelle . ' · ajouté le ' . ($date ? $date->format('d/m/Y') : $dateBrute),
        'url'  => (string) ($r['chemin_fichier'] ?? ''),
        'id'   => (string) ($r['id_document'] ?? ''), // id_document : sert à la suppression
    ];
}

/** Ajoute un document en base et renvoie la ligne insérée (identifiants D01, D02…). */
function ajouter_document(string $titre, string $type, string $nom, string $chemin, string $idExp, string $idUti): array
{
    $ligne = [
        'titre_document'      => $titre,
        'type_document'       => $type,
        'nom_fichier'         => $nom,
        'chemin_fichier'      => $chemin,
        'date_ajout_document' => date('Y-m-d'),
        'id_exp'              => $idExp,
        'id_utilisateur'      => $idUti,
    ];
    $id = inserer_avec_id('document', 'id_document', 'D', $ligne);
    return ['id_document' => $id] + $ligne;
}

/** Retire du disque un fichier importé par la page (les chemins externes ne sont pas touchés). */
function supprimer_fichier_ressource(string $chemin): void
{
    if (str_starts_with($chemin, RESSOURCES_WEB)) {
        $fichier = RESSOURCES_DIR . '/' . basename($chemin);
        if (is_file($fichier)) {
            @unlink($fichier);
        }
    }
}

/** Supprime un document (ligne en base + fichier s'il a été importé). Renvoie false s'il n'existe pas. */
function supprimer_document(string $id, string $idExp): bool
{
    $pdo = db();
    $st = $pdo->prepare('SELECT chemin_fichier FROM document WHERE id_document = ? AND id_exp = ?');
    $st->execute([$id, $idExp]);
    $chemin = $st->fetchColumn();
    if ($chemin === false) {
        return false;
    }

    $pdo->prepare('DELETE FROM document WHERE id_document = ? AND id_exp = ?')->execute([$id, $idExp]);
    supprimer_fichier_ressource((string) $chemin);
    return true;
}

/**
 * Insère une ligne avec un identifiant du type PREFIXE + numéro (EXP01, C13, D11…).
 * En cas de collision (deux ajouts simultanés), on recalcule et on réessaie.
 * Renvoie l'identifiant créé. Les noms de table et de colonne sont fournis par le code, jamais par l'utilisateur.
 */
function inserer_avec_id(string $table, string $colId, string $prefixe, array $donnees, int $largeur = 2): string
{
    $pdo = db();
    $debut = strlen($prefixe) + 1;
    $sqlId = "SELECT COALESCE(MAX(CAST(SUBSTRING($colId, $debut) AS UNSIGNED)), 0) + 1 FROM $table";
    $colonnes = implode(', ', array_merge([$colId], array_keys($donnees)));
    $marques = implode(', ', array_fill(0, count($donnees) + 1, '?'));
    $ins = $pdo->prepare("INSERT INTO $table ($colonnes) VALUES ($marques)");

    for ($essai = 0; $essai < 5; $essai++) {
        $id = $prefixe . str_pad((string) (int) $pdo->query($sqlId)->fetchColumn(), $largeur, '0', STR_PAD_LEFT);
        try {
            $ins->execute([$id, ...array_values($donnees)]);
            return $id;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1062) { // 1062 = clé primaire déjà prise
                throw $e;
            }
        }
    }
    throw new RuntimeException('Impossible de générer un identifiant pour ' . $table . '.');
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

/** Redirige vers une page puis arrête le script. */
function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Enregistre un message affiché sur la prochaine page ($type : 'ok' ou 'erreur'). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Affiche (une seule fois) les messages enregistrés par flash(). */
function flash_afficher(): void
{
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $erreur = $f['type'] === 'erreur';
        echo '<div class="div-6 flash" role="', $erreur ? 'alert' : 'status', '"><div class="texte"><div class="text-wrapper-7 ',
             $erreur ? 'message-erreur' : 'message-ok', '">', e($f['message']), '</div></div></div>';
    }
    unset($_SESSION['flash']);
}

/** Valeur texte d'un champ de formulaire (nettoyée des espaces), '' si absente. */
function post_texte(string $cle): string
{
    return isset($_POST[$cle]) && is_string($_POST[$cle]) ? trim($_POST[$cle]) : '';
}

/** Identifiant (EXP01, C03…) reçu en POST ; '' s'il a un format invalide. */
function post_id(string $cle): string
{
    $v = post_texte($cle);
    return preg_match('/^[A-Za-z0-9_-]{1,50}$/', $v) ? $v : '';
}

/** Date SQL (Y-m-d) → jj/mm/aaaa ; chaîne vide si absente. */
function date_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    return $d ? $d->format('d/m/Y') : $date;
}

/** Date SQL → « lun. 12/01/2027 ». */
function jour_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    if (!$d) {
        return $date;
    }
    $jours = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
    return $jours[(int) $d->format('N') - 1] . ' ' . $d->format('d/m/Y');
}

/** Heure SQL (09:00:00) → 09:00. */
function heure_fr(?string $heure): string
{
    return $heure === null || $heure === '' ? '' : substr($heure, 0, 5);
}

/** Durée d'une session en minutes (colonne TIME, ex. 00:45:00) → nombre de minutes, null si vide. */
function duree_en_minutes(?string $time): ?int
{
    if ($time === null || !preg_match('/^(\d+):(\d{2})/', $time, $m)) {
        return null;
    }
    return (int) $m[1] * 60 + (int) $m[2];
}

/** 45 → 00:45:00 (format TIME). */
function minutes_en_time(int $minutes): string
{
    return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
}

/** Durée d'une session, lisible : « 45 min » ou « 1 h 30 ». */
function duree_minutes(?string $time): string
{
    $m = duree_en_minutes($time);
    if ($m === null) {
        return '';
    }
    return $m >= 60 && $m % 60 === 0 ? intdiv($m, 60) . ' h'
        : ($m > 60 ? intdiv($m, 60) . ' h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : $m . ' min');
}

/** Adresse d'une page liée à une expérimentation (ex. : planning.php?id=EXP02). */
function lien_projet(string $page, string $idExp): string
{
    return $page . '?id=' . rawurlencode($idExp);
}

/** Adresse de la page courante avec le thème demandé (garde les autres paramètres, dont id). */
function url_theme(string $theme): string
{
    return '?' . http_build_query(['theme' => $theme] + $_GET);
}

// Fonctions métier (expérimentations, planning, inscriptions…) et mise en page commune
require_once __DIR__ . '/gestion.php';
require_once __DIR__ . '/layout.php';

// --- Images communes (chemins relatifs au dossier du projet) ---
$img = [
    'theme'         => 'ACHANGER',
    'logo'          => 'ACHANGER',
    'dashboard'     => 'ACHANGER',
    'projets'       => 'ACHANGER',
    'profil'        => 'ACHANGER',
    'notifications' => 'ACHANGER',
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

// --- Expérimentation courante (choisie par ?id=EXPxx) ---
// Reste null sur les pages sans id (liste) ; les pages d'une expérimentation appellent exiger_projet().
$projet = null;
if (isset($_GET['id']) && is_string($_GET['id'])) {
    $ligne = null;
    try {
        $ligne = experimentation_accessible($_GET['id']);
    } catch (Throwable $ex) {
        if (DEBUG) {
            throw $ex;
        }
    }
    if ($ligne === null) {
        flash('erreur', 'Expérimentation introuvable ou accès refusé.');
        rediriger('experimentations.php');
    }
    $projet = ['id' => (string) $ligne['id_exp'], 'titre' => (string) $ligne['titre_exp'], 'donnees' => $ligne];
}

/** Renvoie l'expérimentation courante, ou retourne à la liste si aucun id n'a été donné. */
function exiger_projet(): array
{
    global $projet;
    if ($projet === null) {
        rediriger('experimentations.php');
    }
    $_SESSION['derniere_exp'] = $projet['id']; // sert au lien « Tableau de bord » du menu
    return $projet;
}
