<?php
// Logique du thème clair / sombre.
// ATTENTION : ce fichier ne doit produire AUCUNE sortie (pas de ligne vide avant <?php,
// pas de HTML), sinon setcookie() échoue ("headers already sent").

$themesValides = ['mode-clair', 'mode-sombre'];

if (
    isset($_GET['theme']) &&
    is_string($_GET['theme']) &&
    in_array($_GET['theme'], $themesValides, true)
) {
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

$themeAutre = ($theme === 'mode-sombre') ? 'mode-clair' : 'mode-sombre';
