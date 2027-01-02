<?php
declare(strict_types=1);

//Marquer des messages reçus comme lus (en POST : ces actions modifient la base)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post_texte('action') === 'tout_lire') {
            marquer_notifications_lues(USER_ID_COURANT);
        } elseif (post_texte('action') === 'lire') {
            marquer_notification_lue((int) post_texte('id'), USER_ID_COURANT);
        }
    } catch (Throwable $ex) {
        flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Action impossible pour le moment.');
    }
    rediriger('notifications.php');
}

$notifications = [];
$erreur = null;
try {
    $notifications = notifications_chercheur(USER_ID_COURANT);
} catch (Throwable $ex) {
    $erreur = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger les notifications.';
}
$messages = [];
try {
    $messages = notifications_recues(USER_ID_COURANT);
} catch (Throwable $ex) {
    $erreur ??= DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger les messages.';
}
$nbNonLus = count(array_filter($messages, static fn(array $m): bool => !$m['lue']));
$aTraiter = array_filter($notifications, static fn(array $n): bool => $n['action']);
$infos = array_filter($notifications, static fn(array $n): bool => !$n['action']);

//Affiche une liste de notifications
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
