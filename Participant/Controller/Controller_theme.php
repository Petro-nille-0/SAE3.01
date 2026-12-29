<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau = ($_COOKIE['theme'] ?? '') === 'mode-sombre' ? 'mode-clair' : 'mode-sombre';

    setcookie('theme', $nouveau, [
        'expires'  => time() + 365 * 24 * 3600,
        'path'     => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Retour sur la page d'origine (uniquement une adresse interne de l'application)
$retour = $_POST['retour'] ?? '';
if (!preg_match('/^index\.php(\?[^\r\n]*)?$/', $retour)) {
    $retour = 'index.php';
}
header('Location: ' . $retour);
exit;