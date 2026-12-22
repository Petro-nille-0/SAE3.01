<?php
declare(strict_types=1);

const APP_DIR         = __DIR__;
const CONTROLLERS_DIR = APP_DIR . '/controllers';
const VIEWS_DIR       = APP_DIR . '/views';
define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');

require_once APP_DIR . '/config/config.php';

// Les messages de confirmation / erreur passent par la session.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once APP_DIR . '/core/database.php';
require_once APP_DIR . '/core/http.php';
require_once APP_DIR . '/core/helpers.php';

foreach (['equipe', 'experimentation', 'creneau', 'inscription', 'retribution', 'document', 'message',
          'statistique', 'utilisateur', 'notification'] as $modele) {
    require_once APP_DIR . '/models/' . $modele . '.php';
}

require_once VIEWS_DIR . '/layout.php';
require_once VIEWS_DIR . '/composants.php';

require_once APP_DIR . '/core/contexte.php';
