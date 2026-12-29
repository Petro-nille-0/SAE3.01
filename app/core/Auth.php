<?php
declare(strict_types=1);

/** Session et droits d'accès. Le rôle est revérifié en base à chaque requête (un admin rétrogradé perd l'accès aussitôt). */
final class Auth
{
    private static ?array $cache = null;

    public static function idCourant(): ?string
    {
        return !empty($_SESSION['id_utilisateur']) ? (string) $_SESSION['id_utilisateur'] : null;
    }

    /** Administrateur actif connecté, ou null. */
    public static function admin(): ?array
    {
        $id = self::idCourant();
        if ($id === null) {
            return null;
        }
        if (self::$cache === null) {
            $u = Utilisateur::trouver($id);
            self::$cache = ($u && strtolower((string) $u['role_utilisateur']) === strtolower(ROLE_ADMIN) && est_actif((string) $u['compte_actif'])) ? $u : [];
        }
        return self::$cache ?: null;
    }

    /** Réserve une page aux administrateurs (sinon redirection vers la connexion). */
    public static function exigerAdmin(): array
    {
        $u = self::admin();
        if ($u === null) {
            if (self::idCourant() !== null) {
                Journal::ecrire('acces', 'Accès refusé à ' . (string) ($_GET['page'] ?? '?') . ' (droits insuffisants)', false);
            }
            rediriger('connexion');
        }
        return $u;
    }

    public static function ouvrirSession(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['id_utilisateur'] = (string) $u['id_utilisateur'];
        $_SESSION['role'] = strtolower((string) $u['role_utilisateur']);
        // Compatibilité avec les pages des autres modules (participant…), qui lisent la session par courriel et prénom
        $_SESSION['email'] = (string) $u['email_utilisateur'];
        $_SESSION['prenom'] = (string) $u['prenom_utilisateur'];
        $_SESSION['id_journal_session'] = Journal::ecrire('connexion', 'Session ouverte', true, (string) $u['id_utilisateur']);
    }

    public static function fermerSession(): void
    {
        if (self::idCourant() !== null) {
            Journal::terminer((int) ($_SESSION['id_journal_session'] ?? 0));
            Journal::ecrire('connexion', 'Déconnexion');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
