<?php
declare(strict_types=1);

/** Rôles et matrice des permissions. */
final class RoleController extends Controller
{
    public function index(): void
    {
        $this->admin();
        if ($this->estPost()) {
            $this->traiter();
        }

        $erreurBdd = false;
        $permissions = []; $accordees = [];
        $roles = Role::tous();
        try {
            $permissions = Role::permissions();
            $accordees = Role::accordees();
            $systeme = Role::systeme();
        } catch (PDOException $e) {
            error_log('RoleController : ' . $e->getMessage());
            $erreurBdd = true;
            $systeme = array_keys(ROLES_LIBELLES);
        }
        $categories = array_values(array_unique(array_column($permissions, 'categorie')));

        $this->vue('ViewRoles', compact('erreurBdd', 'permissions', 'accordees', 'roles', 'systeme', 'categories'), [
            'titre' => 'Rôles et permissions',
            'css' => ['style.css', 'roles.css', 'admin-ajouts.css'],
            'mainClass' => 'contenu roles',
        ]);
    }

    private function traiter(): never
    {
        csrf_verifier();
        $action = $this->post('action');
        try {
            if ($action === 'enregistrer') {
                $n = Role::enregistrerMatrice(is_array($_POST['perm'] ?? null) ? $_POST['perm'] : []);
                Journal::ecrire('role', "Matrice des permissions enregistrée ($n autorisations)");
                flash('ok', 'Permissions enregistrées.');

            } elseif ($action === 'creer_role') {
                $lib = trim($this->post('libelle'));
                Role::creer($lib);
                Journal::ecrire('role', 'Rôle créé : ' . $lib);
                flash('ok', 'Rôle créé. Cochez ses permissions puis enregistrez.');

            } elseif ($action === 'supprimer_role') {
                $cle = $this->post('cle_role');
                Role::supprimer($cle);
                Journal::ecrire('role', 'Rôle supprimé : ' . $cle);
                flash('ok', 'Rôle supprimé.');
            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
        } catch (PDOException $e) {
            error_log('RoleController : ' . $e->getMessage());
            flash('erreur', 'Erreur de base de données : l’opération a été annulée.');
        }
        rediriger('roles');
    }
}
