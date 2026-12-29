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
