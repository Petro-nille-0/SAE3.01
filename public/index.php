<?php
declare(strict_types=1);

// Contrôleur frontal : toutes les pages passent par ici (?page=<route>), voir app/config/routes.php.
require dirname(__DIR__) . '/app/core/bootstrap.php';
Router::lancer();
