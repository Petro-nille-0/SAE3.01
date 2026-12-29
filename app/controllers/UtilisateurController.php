<?php
declare(strict_types=1);

/** Gestion des comptes utilisateurs : liste, détail, création, modification, mot de passe, suppression. */
final class UtilisateurController extends Controller
{
    public function index(): void
    {
        $admin = $this->admin();
        $moi = (string) $admin['id_utilisateur'];

        if ($this->estPost()) {
            $this->traiter($moi);
        }

        $roles = Utilisateur::rolesConnus();
        $liste = Utilisateur::lister(
            trim($this->get('q')), $this->get('role'), $this->get('statut'), max(1, (int) $this->get('p', '1')), $roles
        );
        $utilisateurs = $liste['lignes'];
        $total = $liste['total'];
        $nbPages = $liste['nbPages'];
        $page = $liste['page'];

        // Utilisateur affiché dans le panneau de détail
        $sel = null;
        $idSel = $this->get('id');
        if ($idSel !== '') {
            $sel = Utilisateur::trouver($idSel);
        }
        if ($sel === null && $utilisateurs) {
            $sel = $utilisateurs[0];
        }
        $labos = [];
        $langSel = [];
        if ($sel !== null) {
            $labos = Utilisateur::laboratoires($sel['id_utilisateur']);
            $langSel = Langue::deUtilisateur($sel['id_utilisateur']);
        }
        $toutesLangues = Langue::toutes();
        $heritiers = Utilisateur::heritiersPossibles();
        $q = trim($this->get('q'));
        $fRole = $this->get('role');
        $fStatut = $this->get('statut');

        $this->vue('ViewUtilisateurs',
            compact('moi', 'roles', 'utilisateurs', 'total', 'nbPages', 'page', 'sel', 'labos', 'langSel', 'toutesLangues', 'heritiers', 'q', 'fRole', 'fStatut'),
            ['titre' => 'Utilisateurs', 'css' => ['utilisateurs.css', 'admin-ajouts.css']]
        );
    }

    /** Traite le formulaire envoyé (création, modification, réinitialisation, suppression) puis redirige. */
    private function traiter(string $moi): never
    {
        csrf_verifier();
        $action = $this->post('action');
        $id = trim($this->post('id'));
        try {
            if ($action === 'modifier') {
                $r = Utilisateur::modifier($id, $_POST, $moi);
                if ($r['roleModifie']) {
                    Journal::ecrire('role', 'Rôle modifié : ' . $id . ' → ' . libelle_role($r['role']));
                }
                Journal::ecrire('compte', 'Compte modifié : ' . $id . ($r['actif'] ? '' : ' (désactivé)'));
                flash('ok', 'Modifications enregistrées.');

            } elseif ($action === 'reinit_mdp') {
                $mdp = Utilisateur::reinitialiserMotDePasse($id, $moi);
                Journal::ecrire('compte', 'Mot de passe réinitialisé : ' . $id);
                flash('ok', "Mot de passe réinitialisé. Mot de passe provisoire (affiché une seule fois) : $mdp");

            } elseif ($action === 'creer') {
                $r = Utilisateur::creer($_POST);
                Journal::ecrire('compte', 'Compte créé : ' . $r['id'] . ' (' . libelle_role($r['role']) . ')');
                flash('ok', 'Compte ' . $r['id'] . ' créé. Mot de passe provisoire (affiché une seule fois, à transmettre à l’utilisateur) : ' . $r['mdp']);

            } elseif ($action === 'supprimer') {
                $u = Utilisateur::trouver($id);
                if ($u === null) {
                    throw new RuntimeException('Utilisateur introuvable.');
                }
                if ($id === $moi || Utilisateur::estAdmin($u)) {
                    throw new RuntimeException('Un compte administrateur ne peut pas être supprimé ici.');
                }
                $nomAffiche = trim($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']);
                $heritier = trim($this->post('heritier'));
                $t = Utilisateur::supprimer($id, $heritier);
                $suite = ($t['creneaux'] + $t['documents'] > 0)
                    ? ' (' . $t['creneaux'] . ' créneau(x) et ' . $t['documents'] . ' document(s) transférés à ' . $heritier . ')' : '';
                Journal::ecrire('compte', 'Compte supprimé définitivement : ' . $id . $suite);
                flash('ok', 'Le compte de ' . $nomAffiche . ' et toutes ses données ont été supprimés définitivement'
                    . ($suite !== '' ? ' ; ses créneaux et documents ont été transférés à ' . $heritier : '') . '.');

            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
        } catch (PDOException $e) {
            error_log('UtilisateurController : ' . $e->getMessage());
            if ($e->getCode() === '22001') {
                flash('erreur', 'La colonne mot_de_passe_hash est trop courte (VARCHAR(50)). Passez-la en VARCHAR(255) (voir sql/admin.sql).');
            } else {
                flash('erreur', 'Erreur de base de données : l’opération a été annulée.');
            }
        }
        header('Location: ' . url_courante());
        exit;
    }
}
