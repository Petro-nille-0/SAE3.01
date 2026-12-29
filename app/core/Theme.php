<?php
declare(strict_types=1);

/** Thème clair / sombre (cookie). À appeler AVANT toute sortie HTML : setcookie() en a besoin. */
final class Theme
{
    private const VALIDES = ['mode-clair', 'mode-sombre'];

    /** @return array{0:string,1:string} [thème courant, thème proposé par le bouton] */
    public static function resoudre(): array
    {
        $demande = $_GET['theme'] ?? null;
        if (is_string($demande) && in_array($demande, self::VALIDES, true)) {
            setcookie('theme', $demande, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
            $_COOKIE['theme'] = $demande;
        }
        $theme = $_COOKIE['theme'] ?? Parametre::get('app.theme_defaut');
        if (!in_array($theme, self::VALIDES, true)) {
            $theme = 'mode-clair';
        }
        return [$theme, $theme === 'mode-sombre' ? 'mode-clair' : 'mode-sombre'];
    }
}
