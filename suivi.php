<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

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

page_debut($projet['titre'] . ' – Suivi', 'Suivi', 'suivi');
?>
            <div class="indicateurs">
                <div class="div-7"><div class="text-wrapper-8"><?= count($validees) ?></div><div class="sessions-r-alis-es">inscriptions validées</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $presents ?></div><div class="sessions-r-alis-es">présents</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $absents ?></div><div class="sessions-r-alis-es">absents</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $aRenseigner ?></div><div class="sessions-r-alis-es">à renseigner</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $incidents ?></div><div class="sessions-r-alis-es">incident(s) signalé(s)</div></div>
            </div>

            <div class="div-3">
                <div class="text-wrapper-3">Déroulement des sessions</div>
                <div class="text-wrapper-4">
                    Validez la participation effective de chaque participant (présent ou absent) et signalez un incident si besoin.
                    Pour annuler tout un créneau, utilisez l’onglet <a class="nav-lien" href="<?= e(lien_projet('planning.php', $idExp)) ?>"><strong>Planning</strong></a>.
                </div>

                <?php if (!$validees): ?>
                <div class="text-wrapper-4">Aucune inscription validée : validez d’abord des inscriptions dans l’onglet Inscriptions.</div>
                <?php endif; ?>

                <?php foreach ($validees as $i):
                    $id = (string) $i['id_inscription'];
                    $passe = $i['date_creneau'] <= $aujourdhui;
                    $present = (string) ($i['est_present'] ?? '');
                ?>
                <form class="div-6" method="post" action="<?= e($urlPage) ?>">
                    <input type="hidden" name="action" value="suivi">
                    <input type="hidden" name="id_inscription" value="<?= e($id) ?>">
                    <div class="texte">
                        <div class="text-wrapper-7"><?= e(nom_participant($i)) ?></div>
                        <div class="detail">
                            <?= $present === 'OUI' ? badge('Présent', 'ok') : ($present === 'NON' ? badge('Absent', 'ko') : ($passe ? badge('À renseigner', 'attente') : badge('À venir', 'info'))) ?>
                            <?= ($i['commentaire_incident'] ?? '') !== '' ? badge('Incident', 'ko') : '' ?>
                            <span class="text-wrapper-4"><?= e(jour_fr($i['date_creneau'])) ?> · <?= e(heure_fr($i['heure_debut'])) ?> – <?= e(heure_fr($i['heure_fin'])) ?></span>
                        </div>
                    </div>
                    <div class="controles">
                        <?php
                        champ_formulaire('present', 'Participation', $present, ['id' => 'present-' . $id, 'options' => ['' => 'Non renseignée', 'OUI' => 'Présent', 'NON' => 'Absent']]);
                        champ_formulaire('incident', 'Incident (facultatif)', (string) ($i['commentaire_incident'] ?? ''), ['id' => 'incident-' . $id, 'max' => INCIDENT_MAX, 'placeholder' => 'Ex. : retard, problème matériel…']);
                        ?>
                    </div>
                    <div class="actions">
                        <button type="submit" class="div-wrapper-3 bouton-submit petit"><span class="text-wrapper-2">Enregistrer</span></button>
                    </div>
                </form>
                <div class="div" style="margin-top: -8px">
                    <?php bouton_action('Signaler une annulation de ' . nom_participant($i), ['action' => 'annuler_inscription', 'id_inscription' => $id], 'div-wrapper-2',
                        'Annuler l’inscription de ' . nom_participant($i) . ' ? Le participant sera prévenu.', $urlPage); ?>
                </div>
                <?php endforeach; ?>
            </div>
<?php page_fin();
