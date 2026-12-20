<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$urlPage = lien_projet('retributions.php', $idExp);
$type = (string) ($exp['type_retribution'] ?? 'aucune');
$retribue = $type !== '' && $type !== 'aucune';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');
    try {
        if (in_array($action, ['attribuer', 'envoyer'], true)) {
            $message = $action === 'attribuer' ? attribuer_retribution(post_id('id_inscription'), $exp) : envoyer_retribution(post_id('id_inscription'), $exp);
            $message !== null ? flash('erreur', $message) : flash('ok', $action === 'attribuer' ? 'Rétribution attribuée.' : 'Rétribution envoyée ; le participant est prévenu.');
        } elseif (in_array($action, ['attribuer_tout', 'envoyer_tout'], true)) {
            $ok = 0;
            foreach (inscriptions_charges($idExp) as $i) {
                if ($i['statut_inscription'] !== 'validee') {
                    continue;
                }
                $attribuee = ($i['date_attribution'] ?? '') !== '' && $i['date_attribution'] !== null;
                $envoyee = ($i['date_envoi'] ?? '') !== '' && $i['date_envoi'] !== null;
                if ($action === 'attribuer_tout' && !$attribuee && $i['est_present'] === 'OUI') {
                    attribuer_retribution((string) $i['id_inscription'], $exp) === null && $ok++;
                } elseif ($action === 'envoyer_tout' && $attribuee && !$envoyee) {
                    envoyer_retribution((string) $i['id_inscription'], $exp) === null && $ok++;
                }
            }
            flash('ok', $ok . ($action === 'attribuer_tout' ? ' rétribution(s) attribuée(s).' : ' rétribution(s) envoyée(s).'));
        }
    } catch (Throwable $ex) {
        flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.');
    }
    rediriger($urlPage);
}

$validees = array_values(array_filter(inscriptions_charges($idExp), static fn(array $i): bool => $i['statut_inscription'] === 'validee'));
$aAttribuer = $aEnvoyer = $envoyees = 0;
$lignes = [];
foreach ($validees as $i) {
    $attribuee = ($i['date_attribution'] ?? '') !== '' && $i['date_attribution'] !== null;
    $envoyee = ($i['date_envoi'] ?? '') !== '' && $i['date_envoi'] !== null;
    $i['etat'] = $envoyee ? 'envoyee' : ($attribuee ? 'attribuee' : ($i['est_present'] === 'OUI' ? 'a_attribuer' : 'non_eligible'));
    match ($i['etat']) {
        'a_attribuer' => $aAttribuer++,
        'attribuee' => $aEnvoyer++,
        'envoyee' => $envoyees++,
        default => null,
    };
    $lignes[] = $i;
}

page_debut($projet['titre'] . ' – Rétributions', 'Rétributions', 'retributions');
?>
            <?php if (!$retribue): ?>
            <div class="div-3">
                <div class="text-wrapper-3">Rétributions des participants</div>
                <div class="text-wrapper-4">Cette expérimentation n’est pas rétribuée. Choisissez une modalité (bon d’achat, virement, crédits) dans l’onglet Paramètres pour pouvoir attribuer et envoyer des rétributions.</div>
                <div class="div"><?php bouton_lien('Ouvrir les paramètres', lien_projet('experimentation_membre.php', $idExp) . '#parametres', 'div-wrapper-3'); ?></div>
            </div>
            <?php else: ?>
            <div class="indicateurs">
                <div class="div-7"><div class="text-wrapper-8"><?= $aAttribuer ?></div><div class="sessions-r-alis-es">à attribuer</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $aEnvoyer ?></div><div class="sessions-r-alis-es">à envoyer</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $envoyees ?></div><div class="sessions-r-alis-es">envoyée(s)</div></div>
            </div>

            <div class="div-3">
                <div class="text-wrapper-3">Rétributions des participants</div>
                <div class="text-wrapper-4">
                    Modalité : <?= e(EXP_TYPES_RETRIBUTION[$type] ?? $type) ?> · montant prévu : <?= e((string) ($exp['montant_retribution_prevu'] ?? '0')) ?> par participant.
                    Seuls les participants dont la présence est validée (onglet Suivi) peuvent être rétribués.
                </div>
                <div class="div">
                    <?php
                    if ($aAttribuer > 0) {
                        bouton_action('Attribuer à tous les présents (' . $aAttribuer . ')', ['action' => 'attribuer_tout'], 'div-wrapper-2', null, $urlPage);
                    }
                    if ($aEnvoyer > 0) {
                        bouton_action('Envoyer toutes les rétributions attribuées (' . $aEnvoyer . ')', ['action' => 'envoyer_tout'], 'div-wrapper-3',
                            'Envoyer les rétributions attribuées ? Chaque participant sera prévenu par un message.', $urlPage);
                    }
                    ?>
                </div>

                <?php if (!$lignes): ?>
                <div class="text-wrapper-4">Aucune inscription validée pour le moment.</div>
                <?php endif; ?>

                <?php foreach ($lignes as $i): $id = (string) $i['id_inscription']; ?>
                <div class="div-6<?= $i['etat'] === 'non_eligible' ? ' inactif' : '' ?>">
                    <div class="texte">
                        <div class="text-wrapper-7"><?= e(nom_participant($i)) ?></div>
                        <div class="detail">
                            <?= match ($i['etat']) {
                                'envoyee' => badge('Envoyée le ' . date_fr($i['date_envoi']), 'ok'),
                                'attribuee' => badge('Attribuée le ' . date_fr($i['date_attribution']), 'attente'),
                                'a_attribuer' => badge('À attribuer', 'attente'),
                                default => badge($i['est_present'] === 'NON' ? 'Absent : non rétribué' : 'Présence à valider', 'info'),
                            } ?>
                            <span class="text-wrapper-4"><?= e(jour_fr($i['date_creneau'])) ?> · <?= e(heure_fr($i['heure_debut'])) ?></span>
                        </div>
                        <?php if (in_array($i['etat'], ['attribuee', 'envoyee'], true)): ?>
                        <div class="text-wrapper-4">
                            Montant : <?= e((string) $i['montant_verse']) ?>
                            <?= ($i['code_coupon'] ?? '') !== '' ? ' · code : ' . e($i['code_coupon']) : '' ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="actions">
                        <?php
                        if ($i['etat'] === 'a_attribuer') {
                            bouton_action('Attribuer', ['action' => 'attribuer', 'id_inscription' => $id], 'div-wrapper-2', null, $urlPage);
                        } elseif ($i['etat'] === 'attribuee') {
                            bouton_action('Envoyer', ['action' => 'envoyer', 'id_inscription' => $id], 'div-wrapper-3', null, $urlPage);
                        } elseif ($i['etat'] === 'non_eligible' && $i['est_present'] !== 'NON') {
                            bouton_lien('Aller au suivi', lien_projet('suivi.php', $idExp));
                        }
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
<?php page_fin();
