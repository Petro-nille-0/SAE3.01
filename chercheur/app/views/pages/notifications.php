<?php
declare(strict_types=1);

page_debut('Notifications', 'Notifications');
?>
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre">Notifications</div>
                    <?php if ($aTraiter): ?>
                    <div class="div-wrapper"><div class="text-wrapper"><?= count($aTraiter) ?> à traiter</div></div>
                    <?php endif; ?>
                </div>
                <p class="informations">Ce qui demande votre attention sur vos expérimentations non archivées.</p>
            </div>

            <?php if ($erreur): ?>
            <div class="div-6"><div class="texte"><div class="text-wrapper-7 message-erreur"><?= e($erreur) ?></div></div></div>
            <?php endif; ?>

            <div class="div-3">
                <div class="text-wrapper-3">Messages reçus (<?= $nbNonLus ?> non lu<?= $nbNonLus > 1 ? 's' : '' ?>)</div>
                <?php if (!$messages): ?>
                <div class="text-wrapper-4">Aucun message pour le moment.</div>
                <?php endif; ?>
                <?php if ($nbNonLus > 0): ?>
                <form class="en-ligne" method="post" action="notifications.php">
                    <input type="hidden" name="action" value="tout_lire">
                    <button type="submit" class="div-wrapper-2 petit bouton-submit"><span class="text-wrapper-2">Tout marquer comme lu</span></button>
                </form>
                <?php endif; ?>
                <?php foreach ($messages as $m):
                    $de = EMETTEURS_NOTIFICATION[$m['emetteur']] ?? (string) $m['emetteur'];
                    $auteur = trim((string) $m['exp_prenom'] . ' ' . (string) $m['exp_nom']);
                ?>
                <div class="div-6<?= $m['lue'] ? '' : ' message-non-lu' ?>"><div class="texte">
                    <div class="text-wrapper-7">[<?= e($de) ?>] <?= e($m['titre']) ?></div>
                    <div class="text-wrapper-4"><?= e($m['message']) ?></div>
                    <div class="text-wrapper-4 meta-message"><?= $auteur !== '' ? 'De ' . e($auteur) . ' · ' : '' ?>Reçu le <?= e(date('d/m/Y à H:i', strtotime((string) $m['date_creation']))) ?></div>
                </div><div class="actions">
                    <?php if ($m['lien']): bouton_lien('Ouvrir', (string) $m['lien'], 'div-wrapper-2'); endif; ?>
                    <?php if (!$m['lue']): ?>
                    <form class="en-ligne" method="post" action="notifications.php">
                        <input type="hidden" name="action" value="lire">
                        <input type="hidden" name="id" value="<?= (int) $m['id_notification'] ?>">
                        <button type="submit" class="div-wrapper-2 petit bouton-submit"><span class="text-wrapper-2">Marquer comme lu</span></button>
                    </form>
                    <?php endif; ?>
                </div></div>
                <?php endforeach; ?>
            </div>

            <div class="div-3">
                <div class="text-wrapper-3">À traiter (<?= count($aTraiter) ?>)</div>
                <?php if (!$aTraiter): ?>
                <div class="text-wrapper-4">Rien à traiter : tout est à jour.</div>
                <?php endif; ?>
                <?php afficher_notifications($aTraiter, 'Ouvrir'); ?>
            </div>

            <div class="div-3">
                <div class="text-wrapper-3">À venir (<?= count($infos) ?>)</div>
                <?php if (!$infos): ?>
                <div class="text-wrapper-4">Aucun créneau dans les 7 prochains jours.</div>
                <?php endif; ?>
                <?php afficher_notifications($infos, 'Voir le planning'); ?>
            </div>
<?php page_fin();
