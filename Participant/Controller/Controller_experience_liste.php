<?php
require_once __DIR__ . '/../Model/Model_Experimentation.php';

$recherche   = trim($_GET['q'] ?? '');
$enCours     = isset($_GET['en_cours']);
$archives    = isset($_GET['archives']);
$retribution = isset($_GET['retribution']);
$membre      = isset($_GET['membre']); // "dont je suis déjà participant" : à brancher

$statuts      = ['en_cours' => 'En cours', 'planifiee' => 'Planifiée', 'terminee' => 'Terminée'];
$retributions = ['bon_achat' => 'Bon d’achat', 'virement' => 'Virement', 'aucune' => 'Aucune'];

$projets = [];
foreach (getExperimentations(connect(), $recherche, $enCours, $archives, $retribution) as $e) {
    $projets[] = [
        'url'         => 'index.php?page=projet&id=' . urlencode($e['id_exp']),
        'titre'       => $e['titre_exp'],
        'date'        => $e['date_creation_exp'] ? date('d/m/Y', strtotime($e['date_creation_exp'])) : '—',
        'statut'      => $statuts[$e['statut_exp']] ?? (string) $e['statut_exp'],
        'retribution' => $retributions[$e['type_retribution']] ?? 'Aucune',
    ];
}

require __DIR__ . '/../View/View_experience_liste.php';