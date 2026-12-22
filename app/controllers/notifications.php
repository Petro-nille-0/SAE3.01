<?php
declare(strict_types=1);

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

require VIEWS_DIR . '/pages/notifications.php';
