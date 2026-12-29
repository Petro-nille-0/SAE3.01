<?php
declare(strict_types=1);

/** Conformité RGPD : règles de conservation, anonymisation, archivage, demandes, registre. */
final class RgpdController extends Controller
{
    public function index(): void
    {
        $admin = $this->admin();
        if ($this->estPost()) {
            $this->traiter((string) $admin['id_utilisateur']);
        }

        $moisInact = Parametre::int('rgpd.inactivite_mois');
        $moisArch = Parametre::int('rgpd.archivage_mois');
        $erreurBdd = false;
        $nbInactifs = $nbArchiver = $pct = 0;
        $demandes = [];
        try {
            $nbInactifs = Rgpd::nbInactifs($moisInact);
            $nbArchiver = Rgpd::nbAArchiver($moisArch);
            $pct = Rgpd::pctConsentement();
            $demandes = Rgpd::demandesEnAttente();
        } catch (PDOException $e) {
            error_log('RgpdController : ' . $e->getMessage());
            $erreurBdd = true;
        }

        $voir = $this->get('voir');
        $liste = [];
        try {
            if ($voir === 'inactifs') {
                $liste = Rgpd::listeInactifs($moisInact, 100);
            } elseif ($voir === 'archives') {
                $liste = Rgpd::listeAArchiver($moisArch, 100);
            }
        } catch (PDOException $e) {
            error_log('RgpdController (liste) : ' . $e->getMessage());
        }

        $this->vue('ViewRgpd', compact('moisInact', 'moisArch', 'erreurBdd', 'nbInactifs', 'nbArchiver', 'pct', 'demandes', 'voir', 'liste'), [
            'titre' => 'Conformité RGPD',
            'css' => ['style.css', 'pages.css', 'admin-ajouts.css'],
        ]);
    }

    private function traiter(string $moi): never
    {
        csrf_verifier();
        $action = $this->post('action');
        try {
            if ($action === 'regles') {
                $choix = fn(string $nom, array $ok, string $def): string => in_array($this->post($nom), $ok, true) ? $this->post($nom) : $def;
                Parametre::definir('rgpd.conservation_mois', $choix('conservation', ['6', '12', '24'], '6'));
                Parametre::definir('rgpd.inactivite_mois', $choix('inactivite', ['12', '24', '36'], '24'));
                Parametre::definir('rgpd.archivage_mois', $choix('archivage', ['6', '12', '24'], '12'));
                Journal::ecrire('rgpd', 'Règles de conservation RGPD modifiées');
                flash('ok', 'Règles enregistrées.');

            } elseif ($action === 'anonymiser_inactifs') {
                $n = Rgpd::anonymiserInactifs(Parametre::int('rgpd.inactivite_mois'), $moi);
                Journal::ecrire('rgpd', "Anonymisation des comptes inactifs : $n compte(s)");
                flash('ok', "$n compte(s) anonymisé(s).");

            } elseif ($action === 'archiver') {
                $n = Rgpd::archiver(Parametre::int('rgpd.archivage_mois'));
                Journal::ecrire('rgpd', "Archivage des expérimentations terminées : $n expérimentation(s)");
                flash('ok', "$n expérimentation(s) archivée(s).");

            } elseif ($action === 'demande') {
                $r = Rgpd::traiterDemande((int) $this->post('id_demande'), $this->post('decision'), $moi);
                Journal::ecrire('rgpd', 'Demande RGPD (' . $r['type'] . ') ' . ($r['statut'] === 'traitee' ? 'traitée' : 'refusée') . ' : ' . $r['id']);
                flash('ok', 'Demande ' . ($r['statut'] === 'traitee' ? 'traitée.' : 'refusée.'));
            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
        } catch (PDOException $e) {
            error_log('RgpdController : ' . $e->getMessage());
            flash('erreur', 'Erreur de base de données : l’opération a été annulée.');
        }
        rediriger('rgpd');
    }

    /** Export CSV du registre des traitements. */
    public function registre(): void
    {
        $this->admin();
        Journal::ecrire('rgpd', 'Export du registre des traitements');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="registre-traitements-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        foreach (Rgpd::registre() as $l) {
            fputcsv($out, $l, ';', '"', '');
        }
        fclose($out);
        exit;
    }
}
