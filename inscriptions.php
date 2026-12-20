<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];

$filtre = isset($_GET['statut']) && is_string($_GET['statut']) ? $_GET['statut'] : '';
$urlPage = lien_projet('inscriptions.php', $idExp) . ($filtre !== '' ? '&statut=' . rawurlencode($filtre) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');
    try {
        if ($action === 'statut_inscription') {
            $nouveau = post_texte('statut');
            $message = changer_statut_inscription(post_id('id_inscription'), $idExp, $nouveau);
            $message !== null
                ? flash('erreur', $message)
                : flash('ok', 'Inscription ' . mb_strtolower(INSCRIPTION_STATUTS[$nouveau]) . '.');
        } elseif ($action === 'valider_tout') {
            $ok = 0;
            $echecs = [];
            foreach (inscriptions_charges($idExp) as $i) {
                if ($i['statut_inscription'] !== 'en_attente') {
                    continue;
                }
                $message = changer_statut_inscription((string) $i['id_inscription'], $idExp, 'validee');
                $message === null ? $ok++ : $echecs[] = $message;
            }
            flash('ok', $ok . ' inscription(s) validée(s).');
            foreach ($echecs as $message) {
                flash('erreur', $message);
            }
        }
    } catch (Throwable $ex) {
        flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.');
    }
    rediriger($urlPage);
}

$toutes = inscriptions_charges($idExp);
$compte = array_fill_keys(array_keys(INSCRIPTION_STATUTS), 0);
foreach ($toutes as $i) {
    $compte[$i['statut_inscription']] = ($compte[$i['statut_inscription']] ?? 0) + 1;
}
if (!isset(INSCRIPTION_STATUTS[$filtre]) && $filtre !== 'toutes') {
    $filtre = $compte['en_attente'] > 0 ? 'en_attente' : 'toutes';
}
$affichees = $filtre === 'toutes' ? $toutes : array_values(array_filter($toutes, static fn(array $i): bool => $i['statut_inscription'] === $filtre));

page_debut($projet['titre'] . ' – Inscriptions', 'Inscriptions', 'inscriptions');
$base = lien_projet('inscriptions.php', $idExp);
?>
            <div class="div-3">
                <div class="text-wrapper-3">Inscriptions des participants</div>
                <div class="text-wrapper-4">
                    <?= ($exp['inscription_avec_validation'] ?? 'OUI') === 'NON'
                        ? 'Cette expérimentation n’exige pas de validation : vous pouvez néanmoins refuser ou annuler une inscription.'
                        : 'Chaque inscription doit être validée ou refusée. Valider tient compte du nombre de places du créneau ; le participant est prévenu par un message.' ?>
                </div>

                <div class="filtres">
                    <a class="filtre<?= $filtre === 'toutes' ? ' filtre-actif' : '' ?>" href="<?= e($base . '&statut=toutes') ?>">Toutes (<?= count($toutes) ?>)</a>
                    <?php foreach (INSCRIPTION_STATUTS as $cle => $libelle): ?>
                    <a class="filtre<?= $filtre === $cle ? ' filtre-actif' : '' ?>" href="<?= e($base . '&statut=' . $cle) ?>"><?= e($libelle) ?> (<?= (int) $compte[$cle] ?>)</a>
                    <?php endforeach; ?>
                </div>

                <?php if ($compte['en_attente'] > 0): ?>
                <div class="div"><?php bouton_action('Valider toutes les inscriptions en attente (' . $compte['en_attente'] . ')', ['action' => 'valider_tout'], 'div-wrapper-3', 'Valider toutes les inscriptions en attente, dans la limite des places disponibles ?', $urlPage); ?></div>
                <?php endif; ?>

                <?php if (!$affichees): ?>
                <div class="text-wrapper-4">Aucune inscription dans cette catégorie.</div>
                <?php endif; ?>

                <?php foreach ($affichees as $i):
                    $id = (string) $i['id_inscription'];
                    $statut = (string) $i['statut_inscription'];
                    $ecarts = in_array($statut, ['en_attente', 'validee'], true) ? ecarts_restrictions($exp, $i) : [];
                    $age = age_depuis($i['date_naissance']);
                ?>
                <div class="div-6<?= in_array($statut, ['refusee', 'annulee'], true) ? ' inactif' : '' ?>">
                    <div class="texte">
                        <div class="text-wrapper-7"><?= e(nom_participant($i)) ?></div>
                        <div class="detail">
                            <?= badge_inscription($statut) ?>
                            <?= $i['est_annule'] === 'OUI' ? badge('Créneau annulé', 'ko') : '' ?>
                            <?php foreach ($ecarts as $ecart): ?><?= badge($ecart, 'attente') ?><?php endforeach; ?>
                        </div>
                        <div class="text-wrapper-4">
                            Créneau : <?= e(jour_fr($i['date_creneau'])) ?> · <?= e(heure_fr($i['heure_debut'])) ?> – <?= e(heure_fr($i['heure_fin'])) ?>
                            · inscrit le <?= e(date_fr($i['date_inscription'])) ?>
                        </div>
                        <div class="text-wrapper-4">
                            <?= e((string) $i['email_utilisateur']) ?>
                            <?= $age !== null ? ' · ' . $age . ' ans' : '' ?>
                            <?= ($i['genre'] ?? '') !== '' ? ' · ' . e($i['genre'] === 'F' ? 'Femme' : ($i['genre'] === 'M' ? 'Homme' : (string) $i['genre'])) : '' ?>
                            · consentement : <?= e((string) ($i['consentement_exp_donne'] ?: 'non renseigné')) ?>
                            <?= ($i['contraintes_specifiques'] ?? '') !== '' ? ' · contrainte : ' . e($i['contraintes_specifiques']) : '' ?>
                        </div>
                    </div>
                    <div class="actions">
                        <?php
                        if ($statut !== 'validee') {
                            bouton_action('Valider', ['action' => 'statut_inscription', 'id_inscription' => $id, 'statut' => 'validee'], 'div-wrapper-2', null, $urlPage);
                        }
                        if ($statut !== 'refusee') {
                            bouton_action('Refuser', ['action' => 'statut_inscription', 'id_inscription' => $id, 'statut' => 'refusee'], 'div-wrapper-3',
                                'Refuser l’inscription de ' . nom_participant($i) . ' ? Le participant sera prévenu.', $urlPage);
                        }
                        if (in_array($statut, ['refusee', 'annulee'], true)) {
                            bouton_action('Remettre en attente', ['action' => 'statut_inscription', 'id_inscription' => $id, 'statut' => 'en_attente'], 'div-wrapper-2', null, $urlPage);
                        }
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
<?php page_fin();
