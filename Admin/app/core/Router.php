<?php
declare(strict_types=1);

/** Contrôleur frontal : ?page=<route> -> Contrôleur::méthode (table dans app/config/routes.php). */
final class Router
{
    public static function lancer(): void
    {
        $routes = require APP . '/config/routes.php';
        $page = $_GET['page'] ?? '';
        if ($page === '') {
            rediriger(Auth::admin() !== null ? 'tableau-de-bord' : 'connexion');
        }
        if (!is_string($page) || !isset($routes[$page])) {
            http_response_code(404);
            exit('Page introuvable.');
        }
        [$classe, $methode] = $routes[$page];
        (new $classe())->$methode();
    }
}
