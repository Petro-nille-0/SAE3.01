<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$urlPage = lien_projet('suivi.php', $idExp);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');
    try {
        if ($action === 'suivi') {
            $message = enregistrer_suivi(post_id('id_inscription'), $idExp, post_texte('present'), post_texte('incident'));
            $message !== null ? flash('erreur', $message) : flash('ok', 'Suivi enregistré.');
        } elseif ($action === 'annuler_inscription') {
            $message = changer_statut_inscription(post_id('id_inscription'), $idExp, 'annulee');
            $message !== null ? flash('erreur', $message) : flash('ok', 'Inscription annulée ; le participant est prévenu.');
        }
    } catch (Throwable $ex) {
        flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.');
    }
    rediriger($urlPage);
}

$validees = array_values(array_filter(inscriptions_charges($idExp), static fn(array $i): bool => $i['statut_inscription'] === 'validee'));
$presents = $absents = $aRenseigner = $incidents = 0;
foreach ($validees as $i) {
    if ($i['est_present'] === 'OUI') {
        $presents++;
    } elseif ($i['est_present'] === 'NON') {
        $absents++;
    } else {
        $aRenseigner++;
    }
    if (($i['commentaire_incident'] ?? '') !== '') {
        $incidents++;
    }
}
$aujourdhui = date('Y-m-d');

require VIEWS_DIR . '/pages/suivi.php';
