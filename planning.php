<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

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

page_debut($projet['titre'] . ' – Planning', 'Planning', 'planning');
?>
            <div class="colonnes">
                <div class="div-2 colonne-large">
                    <div class="div-3">
                        <div class="text-wrapper-3">Créneaux (<?= count($creneaux) ?>)</div>
                        <div class="text-wrapper-4"><?= $nbActifs ?> actif<?= $nbActifs > 1 ? 's' : '' ?>. Un créneau annulé prévient automatiquement les participants inscrits.</div>

                        <?php if (!$creneaux): ?>
                        <div class="text-wrapper-4">Aucun créneau pour le moment. Ajoutez le premier avec le formulaire.</div>
                        <?php endif; ?>

                        <?php foreach ($creneaux as $c):
                            $annule = $c['est_annule'] === 'OUI';
                            $passe = $c['date_creneau'] < $aujourdhui;
                            $complet = (int) $c['nb_validees'] >= (int) $c['nb_places'];
                            $id = (string) $c['id_creneau'];
                        ?>
                        <div class="div-6<?= $annule ? ' inactif' : '' ?>">
                            <div class="texte">
                                <div class="text-wrapper-7"><?= e(jour_fr($c['date_creneau'])) ?> · <?= e(heure_fr($c['heure_debut'])) ?> – <?= e(heure_fr($c['heure_fin'])) ?></div>
                                <div class="detail">
                                    <?= $annule ? badge('Annulé', 'ko') : ($passe ? badge('Passé', 'info') : badge('À venir')) ?>
                                    <?= !$annule && $complet ? badge('Complet', 'attente') : '' ?>
                                    <span class="text-wrapper-4"><?= (int) $c['nb_validees'] ?> / <?= (int) $c['nb_places'] ?> place(s) validée(s)<?= (int) $c['nb_attente'] > 0 ? ' · ' . (int) $c['nb_attente'] . ' en attente' : '' ?></span>
                                </div>
                            </div>
                            <div class="actions">
                                <?php
                                if ($annule) {
                                    bouton_action('Rouvrir', ['action' => 'rouvrir_creneau', 'id_creneau' => $id], 'div-wrapper-2', null, $urlPage);
                                } else {
                                    bouton_action('Annuler', ['action' => 'annuler_creneau', 'id_creneau' => $id], 'div-wrapper-2',
                                        'Annuler ce créneau ? Les inscriptions en attente ou validées seront annulées et les participants prévenus.', $urlPage);
                                }
                                bouton_action('Supprimer', ['action' => 'suppr_creneau', 'id_creneau' => $id], 'div-wrapper-3',
                                    'Supprimer ce créneau ? Cette action est irréversible.', $urlPage);
                                ?>
                            </div>
                            <details class="edition">
                                <summary class="div-wrapper-2 petit"><span class="text-wrapper-2">Modifier</span></summary>
                                <form class="edition-corps" method="post" action="<?= e($urlPage) ?>">
                                    <input type="hidden" name="action" value="modif_creneau">
                                    <input type="hidden" name="id_creneau" value="<?= e($id) ?>">
                                    <div class="controles">
                                        <?php
                                        champ_formulaire('date', 'Date', (string) $c['date_creneau'], ['type' => 'date', 'requis' => true, 'id' => 'date-' . $id]);
                                        champ_formulaire('heure_debut', 'Début', heure_fr($c['heure_debut']), ['type' => 'time', 'requis' => true, 'id' => 'debut-' . $id]);
                                        champ_formulaire('heure_fin', 'Fin', heure_fr($c['heure_fin']), ['type' => 'time', 'requis' => true, 'id' => 'fin-' . $id]);
                                        champ_formulaire('places', 'Places', (string) $c['nb_places'], ['type' => 'number', 'requis' => true, 'min' => max(1, (int) $c['nb_validees']), 'maxval' => 999, 'id' => 'places-' . $id]);
                                        ?>
                                    </div>
                                    <div class="div"><button type="submit" class="div-wrapper-3 bouton-submit petit"><span class="text-wrapper-2">Enregistrer</span></button></div>
                                </form>
                            </details>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <form class="div-2" id="nouveau" method="post" action="<?= e($urlPage) ?>#nouveau">
                    <div class="div-3">
                        <div class="text-wrapper-3">Nouveau créneau</div>
                        <div class="text-wrapper-4">
                            Période de l’expérimentation :
                            <?= $exp['date_debut_exp'] ? e(date_fr($exp['date_debut_exp'])) : '…' ?> – <?= $exp['date_fin_exp'] ? e(date_fr($exp['date_fin_exp'])) : '…' ?>
                            · sessions de <?= e(duree_minutes($exp['duree_session_min'] ?? null) ?: '—') ?>
                        </div>
                        <?php foreach ($erreurs as $erreur): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreur) ?></div>
                        <?php endforeach; ?>
                        <input type="hidden" name="action" value="ajout_creneau">
                        <?php champ_formulaire('date', 'Date', $saisie['date'], ['type' => 'date', 'requis' => true]); ?>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('heure_debut', 'Heure de début', $saisie['heure_debut'], ['type' => 'time', 'requis' => true]);
                            champ_formulaire('heure_fin', 'Heure de fin', $saisie['heure_fin'], ['type' => 'time', 'requis' => true]);
                            ?>
                        </div>
                        <?php champ_formulaire('places', 'Nombre de places', $saisie['places'], ['type' => 'number', 'requis' => true, 'min' => 1, 'maxval' => 999]); ?>
                        <div class="div">
                            <button type="submit" class="div-wrapper-3 bouton-submit"><span class="text-wrapper-2">Ajouter le créneau</span></button>
                        </div>
                    </div>
                </form>
            </div>
<?php page_fin();
