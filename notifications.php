<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

$notifications = [];
$erreur = null;
try {
    $notifications = notifications_chercheur(USER_ID_COURANT);
} catch (Throwable $ex) {
    $erreur = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger les notifications.';
}
$aTraiter = array_filter($notifications, static fn(array $n): bool => $n['action']);
$infos = array_filter($notifications, static fn(array $n): bool => !$n['action']);

/** Affiche une liste de notifications sous forme de lignes cliquables. */
function afficher_notifications(array $liste, string $boutonLibelle): void
{
    foreach ($liste as $n) {
        echo '<div class="div-6"><div class="texte"><div class="text-wrapper-7">', e($n['titre']), '</div>',
             '<div class="text-wrapper-4">', e($n['message']), '</div></div><div class="actions">';
        bouton_lien($boutonLibelle, $n['url'], 'div-wrapper-2');
        echo '</div></div>';
    }
}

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
