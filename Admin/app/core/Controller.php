<?php
declare(strict_types=1);

/** Base de tous les contrôleurs : rendu des vues, droits, requêtes POST. */
abstract class Controller
{
    protected function admin(): array
    {
        return Auth::exigerAdmin();
    }

    protected function estPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /** Lit un paramètre GET texte (jamais de tableau). */
    protected function get(string $nom, string $defaut = ''): string
    {
        $v = $_GET[$nom] ?? $defaut;
        return is_string($v) ? $v : $defaut;
    }

    /** Lit un champ POST texte (jamais de tableau). */
    protected function post(string $nom, string $defaut = ''): string
    {
        $v = $_POST[$nom] ?? $defaut;
        return is_string($v) ? $v : $defaut;
    }

    /**
     * Affiche une vue dans la mise en page « admin » (menu latéral + contenu).
     * @param string $__vue      nom du fichier sous app/views, sans .php (ex. 'ViewUtilisateurs')
     * @param array  $__donnees  variables disponibles dans la vue
     * @param array  $__reglages titre, css (noms dans public/css), mainClass, actif
     *
     * Les paramètres portent des noms en « __ » pour ne jamais entrer en collision avec les variables de la vue
     * (extract() n'écrase pas une variable existante : un paramètre nommé $page masquerait la pagination).
     */
    protected function vue(string $__vue, array $__donnees = [], array $__reglages = []): void
    {
        [$theme, $themeAutre] = Theme::resoudre();
        $nomApp = Parametre::get('app.nom');
        $titre = $__reglages['titre'] ?? 'Administration';
        $css = $__reglages['css'] ?? ['style.css'];
        $mainClass = $__reglages['mainClass'] ?? 'contenu';
        $actif = $__reglages['actif'] ?? '';
        extract($__donnees, EXTR_SKIP);

        ob_start();
        require APP . '/views/' . $__vue . '.php';
        $contenu = ob_get_clean();      // une vue peut définir $scripts, repris par la mise en page
        require APP . '/views/ViewLayout.php';
    }

    /** Affiche une vue complète (son propre <html>), sans la mise en page admin : page de connexion. */
    protected function vueSeule(string $__vue, array $__donnees = []): void
    {
        [$theme, $themeAutre] = Theme::resoudre();
        $nomApp = Parametre::get('app.nom');
        extract($__donnees, EXTR_SKIP);
        require APP . '/views/' . $__vue . '.php';
    }
}
