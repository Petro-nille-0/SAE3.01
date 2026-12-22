<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$urlPage = lien_projet('planning.php', $idExp);

$erreurs = [];
$saisie = ['date' => '', 'heure_debut' => '', 'heure_fin' => '', 'places' => '1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');
    try {
        if ($action === 'ajout_creneau') {
            foreach ($saisie as $cle => $_) {
                $saisie[$cle] = post_texte($cle);
            }
            [$erreurs, $d] = valider_creneau($exp);
            if (!$erreurs) {
                ajouter_creneau($idExp, $d, USER_ID_COURANT);
                flash('ok', 'Créneau ajouté : ' . jour_fr($d['date']) . ' de ' . heure_fr($d['debut']) . ' à ' . heure_fr($d['fin']) . '.');
                rediriger($urlPage);
            }
        } elseif (in_array($action, ['modif_creneau', 'suppr_creneau', 'annuler_creneau', 'rouvrir_creneau'], true)) {
            $creneau = creneau_par_id(post_id('id_creneau'), $idExp);
            if ($creneau === null) {
                flash('erreur', 'Créneau introuvable.');
                rediriger($urlPage);
            }
            if ($action === 'modif_creneau') {
                [$errs, $d] = valider_creneau($exp);
                $message = $errs ? implode(' ', $errs) : modifier_creneau($creneau, $d);
                if ($message !== null) {
                    flash('erreur', 'Modification impossible : ' . $message);
                } else {
                    flash('ok', 'Créneau modifié.');
                }
            } elseif ($action === 'suppr_creneau') {
                $message = supprimer_creneau($creneau);
                $message !== null ? flash('erreur', $message) : flash('ok', 'Créneau supprimé.');
            } elseif ($action === 'annuler_creneau') {
                $n = annuler_creneau($creneau, USER_ID_COURANT);
                flash('ok', 'Créneau annulé.' . ($n > 0 ? ' ' . $n . ' participant(s) prévenu(s).' : ''));
            } else {
                rouvrir_creneau($creneau);
                flash('ok', 'Créneau rouvert. Les inscriptions annulées ne sont pas rétablies automatiquement.');
            }
            rediriger($urlPage);
        }
    } catch (Throwable $ex) {
        $erreurs[] = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.';
    }
}

$creneaux = creneaux_charges($idExp);
$aujourdhui = date('Y-m-d');
$nbActifs = count(array_filter($creneaux, static fn(array $c): bool => $c['est_annule'] !== 'OUI'));

require VIEWS_DIR . '/pages/planning.php';
