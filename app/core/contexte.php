<?php
declare(strict_types=1);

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

function exiger_projet(): array
{
    global $projet;
    if ($projet === null) {
        rediriger('experimentations.php');
    }
    $_SESSION['derniere_exp'] = $projet['id'];
    return $projet;
}
