<?php
declare(strict_types=1);

/** Modèles globaux d'expérimentations. */
final class ModeleController extends Controller
{
    public function index(): void
    {
        $this->admin();
        if ($this->estPost()) {
            $this->traiter();
        }

        $q = trim($this->get('q'));
        $fStatut = $this->get('statut');
        $modeles = []; $total = 0; $nbPages = 1; $page = 1; $erreurBdd = false;
        try {
            $liste = ModeleExperimentation::lister($q, $fStatut, max(1, (int) $this->get('p', '1')));
            [$modeles, $total, $nbPages, $page] = [$liste['lignes'], $liste['total'], $liste['nbPages'], $liste['page']];
        } catch (PDOException $e) {
            error_log('ModeleController : ' . $e->getMessage());
            $erreurBdd = true;
        }

        $nouveau = isset($_GET['nouveau']);
        $sel = null;
        if (!$nouveau && !$erreurBdd) {
            $idSel = $this->get('id');
            $sel = $idSel !== '' ? ModeleExperimentation::trouver($idSel) : ($modeles[0] ?? null);
        }
        $f = $sel ?? ModeleExperimentation::vide();

        $this->vue('ViewModeles', compact('q', 'fStatut', 'modeles', 'total', 'nbPages', 'page', 'erreurBdd', 'sel', 'f'), [
            'titre' => 'Modèles d’expériences',
            'css' => ['style.css', 'pages.css', 'admin-ajouts.css'],
        ]);
    }

    private function traiter(): never
    {
        csrf_verifier();
        $action = $this->post('action');
        $id = $this->post('id');
        $cible = url('modeles');
        try {
            if ($action === 'enregistrer') {
                $r = ModeleExperimentation::enregistrer($id, $_POST);
                Journal::ecrire('parametre', 'Modèle d’expérimentation ' . ($r['cree'] ? 'créé' : 'modifié') . ' : ' . $r['nom']);
                flash('ok', $r['cree'] ? 'Modèle créé.' : 'Modèle enregistré.');
                $cible = url('modeles', ['id' => $r['id']]);

            } elseif ($action === 'dupliquer') {
                $r = ModeleExperimentation::dupliquer($id);
                Journal::ecrire('parametre', 'Modèle d’expérimentation dupliqué : ' . $r['nom']);
                flash('ok', 'Modèle dupliqué (en brouillon).');
                $cible = url('modeles', ['id' => $r['id']]);

            } elseif ($action === 'archiver' || $action === 'restaurer') {
                $nom = ModeleExperimentation::changerStatut($id, $action === 'archiver' ? 'archive' : 'brouillon');
                Journal::ecrire('parametre', 'Modèle d’expérimentation ' . ($action === 'archiver' ? 'archivé' : 'restauré') . ' : ' . $nom);
                flash('ok', $action === 'archiver' ? 'Modèle archivé.' : 'Modèle restauré (en brouillon).');
                $cible = url('modeles', ['id' => $id]);

            } elseif ($action === 'supprimer') {
                $nom = ModeleExperimentation::supprimer($id);
                Journal::ecrire('parametre', 'Modèle d’expérimentation supprimé : ' . $nom);
                flash('ok', 'Modèle supprimé.');
            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
            $cible = url_courante();
        } catch (PDOException $e) {
            error_log('ModeleController : ' . $e->getMessage());
            flash('erreur', 'Erreur de base de données : l’opération a été annulée (colonne statut_modele créée ? voir sql/admin.sql).');
        }
        header('Location: ' . $cible);
        exit;
    }
}
