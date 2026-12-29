<?php
declare(strict_types=1);

/** Journaux d'activité : consultation filtrée et export CSV. */
final class JournalController extends Controller
{
    public function index(): void
    {
        $this->admin();
        [$where, $params, $f] = Journal::filtres($_GET);
        $page = max(1, (int) $this->get('p', '1'));
        $erreurTable = false;
        $lignes = []; $acteurs = []; $total = 0; $nbPages = 1;

        try {
            $total = Journal::compter($where, $params);
            $nbPages = max(1, (int) ceil($total / Journal::PAR_PAGE));
            $page = min($page, $nbPages);
            $lignes = Journal::lister($where, $params, $page);
            $acteurs = Journal::acteurs();
        } catch (PDOException $e) {
            error_log('JournalController : ' . $e->getMessage());
            $erreurTable = true;
        }
        // Les filtres actifs sont repassés à l'export CSV
        $exportParams = array_filter($f, static fn($v) => $v !== '');

        $this->vue('ViewJournaux', compact('f', 'lignes', 'acteurs', 'total', 'page', 'nbPages', 'erreurTable', 'exportParams'), [
            'titre' => 'Journaux d’activité',
            'css' => ['style.css', 'pages.css', 'admin-ajouts.css'],
        ]);
    }

    public function exporter(): void
    {
        $this->admin();
        [$where, $params] = Journal::filtres($_GET);
        try {
            $st = Journal::exporter($where, $params);
        } catch (PDOException $e) {
            error_log('Export journaux : ' . $e->getMessage());
            http_response_code(500);
            exit('Export impossible : la table JOURNAL est-elle créée ? (voir sql/admin.sql)');
        }
        Journal::ecrire('acces', 'Export CSV des journaux d’activité');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="journaux-activite-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM UTF-8 : accents corrects dans Excel
        fputcsv($out, ['Date', 'Acteur', 'Adresse IP', 'Début', 'Fin', 'Action', 'Résultat'], ';', '"', '');
        while ($l = $st->fetch()) {
            $debut = strtotime((string) $l['date_debut']);
            $fin = $l['date_fin'] ? strtotime((string) $l['date_fin']) : null;
            fputcsv($out, [
                date('d/m/Y', $debut),
                csv_sur(acteur_affiche($l['prenom_utilisateur'], $l['nom_utilisateur'], $l['id_utilisateur'])),
                csv_sur($l['adresse_ip']),
                date('H:i', $debut),
                $fin ? date('H:i', $fin) : '—',
                csv_sur($l['action_journal']),
                $l['resultat'] === 'succes' ? 'Succès' : 'Échec',
            ], ';', '"', '');
        }
        fclose($out);
        exit;
    }
}
