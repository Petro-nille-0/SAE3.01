<?php
declare(strict_types=1);

/** Tableau de bord de l'administrateur : indicateurs, raccourcis, activité récente. */
final class TableauDeBordController extends Controller
{
    public function index(): void
    {
        $admin = $this->admin();
        $prenom = (string) ($admin['prenom_utilisateur'] ?? '') !== '' ? (string) $admin['prenom_utilisateur'] : 'Administrateur';

        $d = [
            'comptes' => 0, 'nouveaux' => 0, 'exp_en_cours' => 0, 'labos' => 0,
            'inactifs' => 0, 'a_archiver' => 0, 'pct_consent' => 0,
            'actifs_30min' => null, 'echecs_24h' => null,
        ];
        $recent = null;   // null = journal indisponible
        $erreurBdd = false;

        try {
            $d = array_merge($d, Statistique::generales(), Statistique::conformite());
        } catch (PDOException $e) {
            error_log('Tableau de bord : ' . $e->getMessage());
            $erreurBdd = true;
        }

        // Données issues du journal (la table peut ne pas exister encore)
        try {
            $d['actifs_30min'] = Journal::utilisateursActifs(30);
            $d['echecs_24h'] = Journal::echecsConnexion24h();
            $recent = Journal::recents(5);
        } catch (PDOException $e) {
            error_log('Tableau de bord (journal) : ' . $e->getMessage());
        }

        $this->vue('ViewTableauDeBord', compact('prenom', 'd', 'recent', 'erreurBdd'), [
            'titre' => 'Tableau de bord',
            'css' => ['style.css', 'admin-ajouts.css'],
            'actif' => 'dashboard',
        ]);
    }
}
