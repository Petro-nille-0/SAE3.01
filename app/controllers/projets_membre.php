<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];

// ----- Données de l'expérimentation -----
$creneaux = creneaux_charges($idExp);
$inscriptions = inscriptions_charges($idExp);
$aujourdhui = date('Y-m-d');

// Créneaux regroupés par jour (pour le calendrier)
$parJour = [];
foreach ($creneaux as $c) {
    $parJour[$c['date_creneau']][] = $c;
}

// ----- Calendrier -----
$moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$mois = null;
if (isset($_GET['mois']) && is_string($_GET['mois']) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $_GET['mois'])) {
    $mois = $_GET['mois'];
}
if ($mois === null) { // par défaut : mois du prochain créneau, sinon du dernier, sinon le mois courant
    $mois = date('Y-m');
    $prochains = array_filter($creneaux, static fn(array $c): bool => $c['date_creneau'] >= $aujourdhui);
    if ($prochains) {
        $mois = substr((string) reset($prochains)['date_creneau'], 0, 7);
    } elseif ($creneaux) {
        $mois = substr((string) end($creneaux)['date_creneau'], 0, 7);
    }
}
$premier = new DateTimeImmutable($mois . '-01');
$decalage = (int) $premier->format('N') - 1;
$debutGrille = $premier->modify("-{$decalage} days");
$nbSemaines = (int) ceil(($decalage + (int) $premier->format('t')) / 7);
$jours = [];
for ($i = 0; $i < $nbSemaines * 7; $i++) {
    $d = $debutGrille->modify("+{$i} days");
    $jours[] = [
        'date'     => $d->format('Y-m-d'),
        'num'      => (int) $d->format('j'),
        'dansMois' => $d->format('Y-m') === $premier->format('Y-m'),
    ];
}
$titreMois = $moisFr[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y');
$moisPrec = $premier->modify('-1 month')->format('Y-m');
$moisSuiv = $premier->modify('+1 month')->format('Y-m');
$semaine = ['lundi' => 'lun.', 'mardi' => 'mar.', 'mercredi' => 'mer.', 'jeudi' => 'jeu.', 'vendredi' => 'ven.', 'samedi' => 'sam.', 'dimanche' => 'dim.'];

// ----- Livrables : le plus récent document de l'expérimentation -----
$importes = ressources_chargees($idExp);
$dernier = $importes ? ressource_vers_ligne(end($importes)) : null;

// ----- Alertes -----
$alertes = [];
$enAttente = count(array_filter($inscriptions, static fn(array $i): bool => $i['statut_inscription'] === 'en_attente'));
if ($enAttente > 0) {
    $alertes[] = ['nom' => $enAttente . ' inscription' . ($enAttente > 1 ? 's' : '') . ' en attente', 'message' => 'À valider ou à refuser.', 'page' => 'inscriptions.php', 'lien' => 'Gérer les inscriptions'];
}
$aRenseigner = count(array_filter($inscriptions, static fn(array $i): bool => $i['statut_inscription'] === 'validee' && $i['est_present'] === null && $i['date_creneau'] < $aujourdhui && $i['est_annule'] !== 'OUI'));
if ($aRenseigner > 0) {
    $alertes[] = ['nom' => $aRenseigner . ' participation' . ($aRenseigner > 1 ? 's' : '') . ' à renseigner', 'message' => 'Des sessions sont passées sans présence validée.', 'page' => 'suivi.php', 'lien' => 'Ouvrir le suivi'];
}
$sansCreneau = !$creneaux;
if ($sansCreneau) {
    $alertes[] = ['nom' => 'Aucun créneau planifié', 'message' => 'Les participants ne peuvent pas encore s’inscrire.', 'page' => 'planning.php', 'lien' => 'Ouvrir le planning'];
}

// ----- Prochains créneaux -----
$aVenir = array_slice(array_values(array_filter($creneaux, static fn(array $c): bool => $c['date_creneau'] >= $aujourdhui && $c['est_annule'] !== 'OUI')), 0, 4);

$urlAccueil = lien_projet('projets_membre.php', $idExp);

require VIEWS_DIR . '/pages/projets_membre.php';
