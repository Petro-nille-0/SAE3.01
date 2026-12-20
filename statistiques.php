<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$s = statistiques_experimentation($idExp);

/** Affiche une série de barres : libellé => effectif. */
function barres_repartition(array $serie, int $total): void
{
    foreach ($serie as $libelle => $n) {
        $pct = $total > 0 ? $n * 100 / $total : 0;
        echo '<div class="stat-ligne"><span>', e((string) $libelle), '</span>', barre($pct),
             '<span class="valeur-stat">', (int) $n, '</span></div>';
    }
}

page_debut($projet['titre'] . ' – Statistiques', 'Statistiques', 'stats');
?>
            <div class="indicateurs">
                <div class="div-7"><div class="text-wrapper-8"><?= $s['inscriptions'] ?></div><div class="sessions-r-alis-es">inscription(s) au total</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $s['validees'] ?> / <?= $s['places'] ?></div><div class="sessions-r-alis-es">places validées<?= $s['taux_remplissage'] !== null ? ' (' . $s['taux_remplissage'] . ' %)' : '' ?></div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $s['taux_participation'] !== null ? $s['taux_participation'] . ' %' : '—' ?></div><div class="sessions-r-alis-es">taux de participation</div></div>
                <div class="div-7"><div class="text-wrapper-8"><?= $s['incidents'] ?></div><div class="sessions-r-alis-es">incident(s)</div></div>
            </div>

            <div class="colonnes">
                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Inscriptions</div>
                        <?php barres_repartition([
                            'Validées' => $s['validees'], 'En attente' => $s['en_attente'], 'Refusées' => $s['refusees'], 'Annulées' => $s['annulees'],
                        ], $s['inscriptions']); ?>
                        <div class="text-wrapper-4"><?= $s['creneaux'] ?> créneau(x) dont <?= $s['creneaux_annules'] ?> annulé(s) · <?= $s['places'] ?> place(s) offertes sur les créneaux actifs.</div>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Participation effective</div>
                        <?php barres_repartition(['Présents' => $s['presents'], 'Absents' => $s['absents'], 'À renseigner' => $s['a_renseigner']], $s['validees']); ?>
                        <div class="text-wrapper-4">Calculée sur les inscriptions validées.</div>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Rétributions</div>
                        <?php if (($exp['type_retribution'] ?? 'aucune') === 'aucune' || ($exp['type_retribution'] ?? '') === ''): ?>
                        <div class="text-wrapper-4">Cette expérimentation n’est pas rétribuée.</div>
                        <?php else: ?>
                        <?php barres_repartition(['Attribuées' => $s['attribuees'], 'Envoyées' => $s['envoyees']], $s['presents']); ?>
                        <div class="text-wrapper-4">Montant attribué : <?= e(rtrim(rtrim(number_format($s['montant_total'], 2, ',', ' '), '0'), ',')) ?> · modalité : <?= e(EXP_TYPES_RETRIBUTION[$exp['type_retribution']] ?? (string) $exp['type_retribution']) ?>.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Profil des participants</div>
                        <div class="text-wrapper-4"><?= $s['participants'] ?> participant(s) avec une inscription validée<?= $s['age_moyen'] !== null ? ' · âge moyen : ' . str_replace('.', ',', (string) $s['age_moyen']) . ' ans' : '' ?>.</div>

                        <div class="text-wrapper-5">Âge</div>
                        <?php barres_repartition($s['ages'], $s['participants']); ?>

                        <div class="text-wrapper-5">Genre</div>
                        <?php barres_repartition($s['genres'], $s['participants']); ?>

                        <div class="text-wrapper-5">Langues parlées</div>
                        <?php if ($s['langues']): ?>
                        <?php barres_repartition($s['langues'], $s['participants']); ?>
                        <?php else: ?>
                        <div class="text-wrapper-4">Aucune langue renseignée.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
<?php page_fin();
