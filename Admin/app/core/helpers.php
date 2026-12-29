<?php
declare(strict_types=1);
// Petites fonctions utilitaires disponibles partout (contrôleurs, vues).

/** Échappement HTML : à utiliser pour tout texte affiché dans une vue. */
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------- URLs
/** Dossier public de l'application vu du navigateur (ex. /SAE3.01/public) — aucune URL n'est écrite en dur. */
function base_url(): string
{
    return rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
}

/** URL d'une page (route) : url('utilisateurs', ['id' => 'U05']). */
function url(string $page = '', array $params = []): string
{
    $q = array_filter(['page' => $page] + $params, static fn($v) => $v !== null && $v !== '');
    return base_url() . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

/** URL d'un fichier statique de public/ : asset('css/style.css'). */
function asset(string $chemin): string
{
    return base_url() . '/' . ltrim($chemin, '/');
}

/** URL de la page courante avec ses paramètres GET, modifiés par $extra (null supprime un paramètre). */
function url_courante(array $extra = []): string
{
    $q = array_filter(array_merge($_GET, $extra), static fn($v) => $v !== null && $v !== '');
    return base_url() . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function rediriger(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

// ---------------------------------------------------------------- valeurs métier
function est_actif(?string $v): bool
{
    return in_array(strtolower((string) $v), ['oui', 'o', '1', 'actif', 'true', 'vrai'], true);
}

function libelle_role(?string $r): string
{
    if ($r === null || $r === '') {
        return '—';
    }
    foreach (ROLES_LIBELLES as $cle => $lib) {
        if (strtolower($cle) === strtolower($r)) {
            return $lib;
        }
    }
    return $r;
}

function est_anonymise(?string $email): bool
{
    return str_ends_with(strtolower((string) $email), '@' . DOMAINE_ANONYME);
}

function date_fr(?string $d): string
{
    return ($d && strtotime($d)) ? date('d/m/Y', strtotime($d)) : '—';
}

function nb(int $n): string
{
    return number_format($n, 0, ',', "\u{00A0}");
}

function acteur_affiche(?string $prenom, ?string $nom, ?string $id): string
{
    $n = trim((string) $prenom . ' ' . (string) $nom);
    if ($n !== '') {
        return $n;
    }
    return ($id !== null && $id !== '') ? $id : 'Système';
}

function csv_sur(?string $v): string
{
    $v = (string) $v;
    // neutralise l'injection de formules dans Excel / LibreOffice
    return ($v !== '' && strpos('=+-@' . "\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

// ---------------------------------------------------------------- CSRF et messages flash
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_verifier(): void
{
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Requête invalide.');
    }
}

function flash(string $type, string $texte): void
{
    $_SESSION['flash'] = ['type' => $type, 'texte' => $texte];
}

function flash_afficher(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $classe = $f['type'] === 'ok' ? 'ok' : 'erreur';
    return '<div class="message ' . $classe . '" role="status">' . h($f['texte']) . '</div>';
}

// ---------------------------------------------------------------- vues
/** Rend un morceau de vue réutilisable (app/views/<nom>.php) et retourne le HTML. */
function partial(string $nom, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $nom . '.php';
    return (string) ob_get_clean();
}
