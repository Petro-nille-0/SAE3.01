<?php
declare(strict_types=1);

// Amorçage de l'application, chargé au début de chaque point d'entrée (public/*.php).
// À inclure depuis la portée globale : les variables $img, $theme, $projet… sont partagées
// avec les contrôleurs et les vues.

const APP_DIR         = __DIR__;
const CONTROLLERS_DIR = APP_DIR . '/controllers';
const VIEWS_DIR       = APP_DIR . '/views';
define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');

require_once APP_DIR . '/config/config.php';

// Les messages « flash » (confirmation / erreur après une action) passent par la session.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Infrastructure
require_once APP_DIR . '/core/database.php';
require_once APP_DIR . '/core/http.php';
require_once APP_DIR . '/core/helpers.php';

// Modèles
foreach (['equipe', 'experimentation', 'creneau', 'inscription', 'retribution', 'document', 'message',
          'statistique', 'utilisateur', 'notification'] as $modele) {
    require_once APP_DIR . '/models/' . $modele . '.php';
}

// Aides de vue (gabarit et composants)
require_once VIEWS_DIR . '/layout.php';
require_once VIEWS_DIR . '/composants.php';

// Contexte de la requête : thème et expérimentation courante
require_once APP_DIR . '/core/contexte.php';
