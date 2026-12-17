<?php
require_once __DIR__ . '/../Model/Model_Experimentation.php';

$exp = getExperimentation(connect(), $_GET['id'] ?? '');
if ($exp === null) {
    header('Location: index.php?page=experiences');
    exit;
}

$statuts      = ['en_cours' => 'En cours', 'planifiee' => 'Planifiée', 'terminee' => 'Terminée'];
$retributions = ['bon_achat' => 'Bon d’achat', 'virement' => 'Virement', 'aucune' => 'Aucune'];

function dateFr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '—'; }

// Durée et nombre de sessions
$duree = '';
if ($exp['duree_session_min']) {
    [$h, $m] = array_map('intval', explode(':', $exp['duree_session_min']));
    $min = $h * 60 + $m;
    $duree = ($min >= 60 && $min % 60 === 0) ? ($min / 60) . ' h' : $min . ' min';
}
$nb = (int) $exp['nb_sessions'];

$projet = [
    'titre'       => $exp['titre_exp'],
    'description' => $exp['description_exp'] ?? '',
    'periode'     => 'Du ' . dateFr($exp['date_debut_exp']) . ' au ' . dateFr($exp['date_fin_exp']),
    'sessions'    => $nb . ' session' . ($nb > 1 ? 's' : '') . ($duree ? ' de ' . $duree : ''),
    'statut'      => $statuts[$exp['statut_exp']] ?? (string) $exp['statut_exp'],
    'retribution' => $retributions[$exp['type_retribution']] ?? 'Aucune',
    'termine'     => $exp['statut_exp'] === 'terminee',
];

$livrables = []; // à brancher quand la table des livrables sera connue

// Calendrier : mois affiché (?mois=2025-10), par défaut le mois de début de l'expérience
$debutExp   = $exp['date_debut_exp'];
$finExp     = $exp['date_fin_exp'];
$moisDefaut = $debutExp ? substr($debutExp, 0, 7) : date('Y-m');
$moisParam  = $_GET['mois'] ?? $moisDefaut;
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $moisParam)) {
    $moisParam = $moisDefaut;
}
$noms = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin',
         'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

$premier   = new DateTimeImmutable($moisParam . '-01');
$titreMois = $noms[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y');
$lienMois  = fn(string $mois): string =>
    'index.php?page=projet&id=' . urlencode($exp['id_exp']) . '&mois=' . $mois;
$urlPrecedent = $lienMois($premier->modify('-1 month')->format('Y-m'));
$urlSuivant   = $lienMois($premier->modify('+1 month')->format('Y-m'));

$debut      = $premier->modify('-' . ((int) $premier->format('N') - 1) . ' days');
$aujourdhui = date('Y-m-d');

$jours = [];
for ($i = 0; $i < 42; $i++) {
    $d   = $debut->modify("+$i days");
    $iso = $d->format('Y-m-d');
    $dansMois = $d->format('Y-m') === $moisParam;

    $classes = ['jour'];
    if ((int) $d->format('N') >= 6) $classes[] = 'weekend';
    if (!$dansMois)                 $classes[] = 'hors-mois';
    if ($iso === $aujourdhui)       $classes[] = 'aujourdhui';
    if ($dansMois && $debutExp && $finExp && $iso >= $debutExp && $iso <= $finExp) {
        $classes[] = 'periode';
    }
    $jours[] = ['num' => $d->format('j'), 'classes' => implode(' ', $classes)];
}

require __DIR__ . '/../View/View_projet.php';