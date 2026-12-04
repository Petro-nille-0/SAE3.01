<?php
declare(strict_types=1);

// Mode débogage : affiche les erreurs PHP à l'écran
const DEBUG = true;
if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Europe/Paris');

//Base de données
const DB_HOST = 'localhost';
const DB_NAME = 'test';
const DB_USER = 'root';
const DB_PASS = '';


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

//Ressources (table DOCUMENT)
const RESSOURCES_DIR  = __DIR__ . '/uploads/ressources';
const RESSOURCES_WEB  = 'uploads/ressources/'; // préfixe stocké dans DOCUMENT.chemin_fichier
const RESSOURCES_MAX  = 10 * 1024 * 1024; // 10 Mo (limité aussi par upload_max_filesize dans php.ini)
const RESSOURCES_EXT  = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg'];
const DOCUMENT_MAX    = 50; // taille des colonnes varchar(50) de la table DOCUMENT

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
         FROM DOCUMENT
         WHERE id_exp = ?
         ORDER BY CAST(SUBSTRING(id_document, 2) AS UNSIGNED), id_document'
    );
    $st->execute([$idExp]);
    return $st->fetchAll();
}

/** Convertit une ligne de la table DOCUMENT en ligne affichable. */
function ressource_vers_ligne(array $r): array
{
    $nom  = (string) ($r['nom_fichier'] ?? '');
    $type = (string) ($r['type_document'] ?? '');
    $ext  = strtoupper(pathinfo($nom, PATHINFO_EXTENSION));
    $libelle = $type === 'ressource' ? 'Fichier' . ($ext !== '' ? ' ' . $ext : '') : ucfirst($type);

    $dateBrute = (string) ($r['date_ajout_document'] ?? '');
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $dateBrute);

    return [
        'nom'  => $nom !== '' ? $nom : (string) ($r['titre_document'] ?? ''),
        'desc' => $libelle . ' · ajouté le ' . ($date ? $date->format('d/m/Y') : $dateBrute),
        'url'  => (string) ($r['chemin_fichier'] ?? ''),
        'id'   => (string) ($r['id_document'] ?? ''), // id_document : sert à la suppression
    ];
}

/**
 * Ajoute un document en base et renvoie la ligne insérée.
 * L'identifiant est du type D01, D02… (comme les données existantes) ; en cas de
 * collision (deux ajouts simultanés), on recalcule et on réessaie.
 */
function ajouter_document(string $titre, string $type, string $nom, string $chemin, string $idExp, string $idUti): array
{
    $pdo = db();
    $sqlId = 'SELECT COALESCE(MAX(CAST(SUBSTRING(id_document, 2) AS UNSIGNED)), 0) + 1 FROM DOCUMENT';
    $ins = $pdo->prepare(
        'INSERT INTO DOCUMENT (id_document, titre_document, type_document, nom_fichier, chemin_fichier, date_ajout_document, id_exp, id_utilisateur)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    for ($essai = 0; $essai < 5; $essai++) {
        $id = 'D' . str_pad((string) (int) $pdo->query($sqlId)->fetchColumn(), 2, '0', STR_PAD_LEFT);
        $ligne = [
            'id_document'         => $id,
            'titre_document'      => $titre,
            'type_document'       => $type,
            'nom_fichier'         => $nom,
            'chemin_fichier'      => $chemin,
            'date_ajout_document' => date('Y-m-d'),
            'id_exp'              => $idExp,
            'id_utilisateur'      => $idUti,
        ];
        try {
            $ins->execute(array_values($ligne));
            return $ligne;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1062) { // 1062 = clé primaire déjà prise
                throw $e;
            }
        }
    }
    throw new RuntimeException('Impossible de générer un identifiant de document.');
}

/** Supprime un document (ligne en base + fichier s'il a été importé). Renvoie false s'il n'existe pas. */
function supprimer_document(string $id, string $idExp): bool
{
    $pdo = db();
    $st = $pdo->prepare('SELECT chemin_fichier FROM DOCUMENT WHERE id_document = ? AND id_exp = ?');
    $st->execute([$id, $idExp]);
    $chemin = $st->fetchColumn();
    if ($chemin === false) {
        return false;
    }

    $pdo->prepare('DELETE FROM DOCUMENT WHERE id_document = ? AND id_exp = ?')->execute([$id, $idExp]);

    // On ne touche au disque que pour les fichiers importés par la page
    $chemin = (string) $chemin;
    if (str_starts_with($chemin, RESSOURCES_WEB)) {
        $fichier = RESSOURCES_DIR . '/' . basename($chemin);
        if (is_file($fichier)) {
            @unlink($fichier);
        }
    }
    return true;
}

// Expérimentations (table EXPERIMENTATION)
const EXP_COLONNES = 'id_exp, titre_exp, description_exp, statut_exp, date_debut_exp, date_fin_exp, date_creation_exp,
    age_min, age_max, genre_requis, consentement_requis, duree_session_min, nb_sessions,
    inscription_avec_validation, montant_retribution_prevu, type_retribution';
const EXP_TITRE_MAX     = 50;   // longueur max du titre (à ajuster selon la colonne titre_exp)
const EXP_STATUT_DEFAUT = 'En préparation';
const EXP_MODELE_DEFAUT = 'M01'; // id_modele (obligatoire) utilisé si aucune expérimentation n'existe encore

/** Convertit une date SQL (Y-m-d) en jj/mm/aaaa ; chaîne vide si absente. */
function date_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    return $d ? $d->format('d/m/Y') : $date;
}

/** Liste des expérimentations, de la plus récente à la plus ancienne. */
function experimentations_chargees(): array
{
    return db()->query(
        'SELECT ' . EXP_COLONNES . '
         FROM EXPERIMENTATION
         ORDER BY CAST(SUBSTRING(id_exp, 4) AS UNSIGNED) DESC, id_exp DESC'
    )->fetchAll();
}

/** Une expérimentation par son identifiant (null si elle n'existe pas). */
function experimentation_par_id(string $id): ?array
{
    $st = db()->prepare('SELECT ' . EXP_COLONNES . ' FROM EXPERIMENTATION WHERE id_exp = ?');
    $st->execute([$id]);
    $ligne = $st->fetch();
    return $ligne === false ? null : $ligne;
}

/** Durée d'une session en minutes (la colonne duree_session_min est un TIME, ex. 00:45:00) → « 45 min ». */
function duree_minutes(?string $time): string
{
    if ($time === null || !preg_match('/^(\d+):(\d{2})/', $time, $m)) {
        return '';
    }
    return ((int) $m[1] * 60 + (int) $m[2]) . ' min';
}

/** id_modele à donner à une nouvelle expérimentation : celui de la plus récente, sinon la valeur par défaut. */
function modele_par_defaut(): string
{
    $m = db()->query(
        'SELECT id_modele FROM EXPERIMENTATION
         ORDER BY CAST(SUBSTRING(id_exp, 4) AS UNSIGNED) DESC, id_exp DESC LIMIT 1'
    )->fetchColumn();
    return $m !== false && $m !== null && $m !== '' ? (string) $m : EXP_MODELE_DEFAUT;
}

/**
 * Crée une expérimentation et renvoie la ligne insérée.
 * L'identifiant est du type EXP01, EXP02… ; en cas de collision on recalcule et on réessaie.
 */
function ajouter_experimentation(string $titre, string $description, ?string $debut, ?string $fin): array
{
    $pdo = db();
    $modele = modele_par_defaut();
    $sqlId = 'SELECT COALESCE(MAX(CAST(SUBSTRING(id_exp, 4) AS UNSIGNED)), 0) + 1 FROM EXPERIMENTATION';
    $ins = $pdo->prepare(
        'INSERT INTO EXPERIMENTATION (id_exp, titre_exp, description_exp, statut_exp, date_debut_exp, date_fin_exp, date_creation_exp, id_modele)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    for ($essai = 0; $essai < 5; $essai++) {
        $id = 'EXP' . str_pad((string) (int) $pdo->query($sqlId)->fetchColumn(), 2, '0', STR_PAD_LEFT);
        $ligne = [
            'id_exp'            => $id,
            'titre_exp'         => $titre,
            'description_exp'   => $description,
            'statut_exp'        => EXP_STATUT_DEFAUT,
            'date_debut_exp'    => $debut,
            'date_fin_exp'      => $fin,
            'date_creation_exp' => date('Y-m-d'),
            'id_modele'         => $modele,
        ];
        try {
            $ins->execute(array_values($ligne));
            return $ligne;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1062) { // 1062 = clé primaire déjà prise
                throw $e;
            }
        }
    }
    throw new RuntimeException('Impossible de générer un identifiant d’expérimentation.');
}

/** Adresse d'une page liée à une expérimentation (ex. : experimentation_membre.php?id=EXP02). */
function lien_projet(string $page, string $idExp): string
{
    return $page . '?id=' . rawurlencode($idExp);
}

/** Adresse de la page courante avec le thème demandé (garde les autres paramètres, dont id). */
function url_theme(string $theme): string
{
    return '?' . http_build_query(['theme' => $theme] + $_GET);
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

/** Affiche la barre latérale (logo + menu), commune à toutes les pages. */
function barre_laterale(array $img): void
{
    // Sur une page d'expérimentation, « Tableau de bord » reste sur l'expérimentation courante
    $suffixe = isset($_GET['id']) && is_string($_GET['id']) ? '?id=' . rawurlencode($_GET['id']) : '';
    $menu = [
        ['label' => 'Tableau de bord', 'img' => $img['dashboard'],     'url' => 'projets_membre.php' . $suffixe],
        ['label' => 'Projets',         'img' => $img['projets'],       'url' => 'experimentations.php'],
        ['label' => 'Mon profil',      'img' => $img['profil'],        'url' => '#'],
        ['label' => 'Notifications',   'img' => $img['notifications'], 'url' => '#'],
    ];
    ?>
    <aside class="barre-laterale">
        <div class="marque">
            <img class="marque-logo" src="<?= e($img['logo']) ?>" alt="Logo">
            <div class="marque-nom">UMLAB</div>
        </div>
        <nav class="menu-nav" aria-label="Navigation principale">
            <?php foreach ($menu as $item): ?>
            <a class="menu-item" href="<?= e($item['url']) ?>">
                <img class="menu-icone" src="<?= e($item['img']) ?>" alt="">
                <span class="menu-libelle"><?= e($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <?php
}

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

// --- Projet courant (partagé entre les pages) ---
// ?id=EXPxx choisit l'expérimentation ; sans paramètre, on garde l'exemple EXP01.
$projet = [
    'id'      => 'EXP01', // id_exp dans la table EXPERIMENTATION
    'titre'   => 'Expérience 1',
    'donnees' => null,    // ligne de la table si l'expérimentation vient de la base
];
if (isset($_GET['id']) && is_string($_GET['id'])) {
    $trouvee = null;
    try {
        $trouvee = experimentation_par_id($_GET['id']);
    } catch (Throwable $ex) {
        if (DEBUG) {
            throw $ex;
        }
        $trouvee = false; // base indisponible : on garde l'exemple
    }
    if ($trouvee === null) { // identifiant inconnu : retour à la liste
        header('Location: experimentations.php');
        exit;
    }
    if (is_array($trouvee)) {
        $projet = ['id' => (string) $trouvee['id_exp'], 'titre' => (string) $trouvee['titre_exp'], 'donnees' => $trouvee];
    }
}