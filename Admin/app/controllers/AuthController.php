<?php
declare(strict_types=1);

/** Connexion, déconnexion, mot de passe oublié. */
final class AuthController extends Controller
{
    private const MAX_ECHECS = 5;     // échecs autorisés par adresse IP...
    private const FENETRE_MIN = 15;   // ...sur cette fenêtre (minutes)

    public function connexion(): void
    {
        if (Auth::admin() !== null) {
            rediriger(ACCUEIL_PAR_ROLE[ROLE_ADMIN]);
        }
        $erreur = '';
        $identifiant = '';

        if ($this->estPost()) {
            csrf_verifier();
            $identifiant = trim($this->post('identifiant'));
            $mdp = $this->post('mot_de_passe');

            if (Journal::echecsConnexionRecents(Journal::adresseIp(), self::FENETRE_MIN) >= self::MAX_ECHECS) {
                $erreur = 'Trop de tentatives. Réessayez dans quelques minutes.';
                Journal::ecrire('connexion', 'Connexion bloquée (trop de tentatives)', false, null);
            } else {
                $u = Utilisateur::trouverPourConnexion($identifiant);
                // password_verify est appelé même si le compte n'existe pas (temps de réponse constant)
                $hash = $u ? (string) $u['mot_de_passe_hash'] : password_hash('x', PASSWORD_DEFAULT);
                $ok = password_verify($mdp, $hash) && $u && est_actif((string) $u['compte_actif']);

                if ($ok) {
                    $role = strtolower((string) $u['role_utilisateur']);
                    if (!isset(ACCUEIL_PAR_ROLE[$role])) {
                        $erreur = 'Votre espace n’est pas encore disponible sur cette application.';
                        Journal::ecrire('connexion', 'Connexion refusée (espace indisponible pour le rôle « ' . $role . ' »)', false, (string) $u['id_utilisateur']);
                    } else {
                        Auth::ouvrirSession($u);
                        rediriger(ACCUEIL_PAR_ROLE[$role]);
                    }
                } else {
                    $erreur = 'Identifiant ou mot de passe incorrect.';
                    Journal::ecrire('connexion', 'Tentative de connexion échouée', false, $u ? (string) $u['id_utilisateur'] : null);
                }
            }
        }
        $this->vueSeule('ViewConnexion', compact('erreur', 'identifiant'));
    }

    public function deconnexion(): void
    {
        Auth::fermerSession();
        rediriger('connexion');
    }

    public function motDePasseOublie(): void
    {
        $this->vueSeule('ViewMotDePasseOublie');
    }
}
