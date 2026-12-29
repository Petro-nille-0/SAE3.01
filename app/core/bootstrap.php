<?php
declare(strict_types=1);
// Démarrage commun : web (public/index.php) et ligne de commande (outils/*.php).

define('RACINE', dirname(__DIR__, 2));   // dossier SAE3.01
define('APP', RACINE . '/app');

// Chargement automatique : Classe -> app/{core,models,controllers}/Classe.php
spl_autoload_register(static function (string $classe): void {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $classe)) {
        return;
    }
    foreach (['core', 'models', 'controllers'] as $dossier) {
        $fichier = APP . "/$dossier/$classe.php";
        if (is_file($fichier)) {
            require_once $fichier;
            return;
        }
    }
});

require_once APP . '/config/constantes.php';
require_once APP . '/core/helpers.php';

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}
