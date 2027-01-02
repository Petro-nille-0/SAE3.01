<?php
declare(strict_types=1);

function notifications_chercheur(string $idUti): array
{
    $exps = array_values(array_filter(experimentations_chargees($idUti), static fn(array $x): bool => $x['statut_exp'] !== 'archivee'));
    if (!$exps) {
        return [];
    }
    $pdo = db();
    $ids = array_column($exps, 'id_exp');
    $marques = implode(', ', array_fill(0, count($ids), '?'));
    $auj = date('Y-m-d');
    $dans7 = date('Y-m-d', strtotime('+7 days'));

    $compter = static function (string $conditions, array $params) use ($pdo, $marques, $ids): array {
        $st = $pdo->prepare(
            "SELECT c.id_exp, COUNT(*) FROM inscription i JOIN creneau c ON c.id_creneau = i.id_creneau
             WHERE c.id_exp IN ($marques) AND $conditions GROUP BY c.id_exp"
        );
        $st->execute([...$ids, ...$params]);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    };
    $attente  = $compter("i.statut_inscription = 'en_attente' AND c.est_annule <> 'OUI'", []);
    $presence = $compter("i.statut_inscription = 'validee' AND i.est_present IS NULL AND c.date_creneau < ? AND c.est_annule <> 'OUI'", [$auj]);
    $retrib   = $compter("i.statut_inscription = 'validee' AND i.est_present = 'OUI' AND i.id_retribution IN (SELECT id_retribution FROM retribution WHERE date_attribution IS NULL)", []);

    $st = $pdo->prepare(
        "SELECT id_exp, COUNT(*) AS n, MIN(date_creneau) AS premier FROM creneau
         WHERE id_exp IN ($marques) AND date_creneau BETWEEN ? AND ? AND est_annule <> 'OUI' GROUP BY id_exp"
    );
    $st->execute([...$ids, $auj, $dans7]);
    $proches = [];
    foreach ($st->fetchAll() as $l) {
        $proches[$l['id_exp']] = $l;
    }

    $pluriel = static fn(int $n, string $mot): string => $n . ' ' . $mot . ($n > 1 ? 's' : '');
    $notifs = ['attente' => [], 'presence' => [], 'retrib' => [], 'proches' => [], 'terminees' => []];
    foreach ($exps as $x) {
        $id = (string) $x['id_exp'];
        $t = (string) $x['titre_exp'];
        if (($attente[$id] ?? 0) > 0) {
            $n = (int) $attente[$id];
            $notifs['attente'][] = ['titre' => $t, 'message' => $pluriel($n, 'inscription') . ' en attente de validation.', 'url' => lien_projet('inscriptions.php', $id), 'action' => true];
        }
        if (($presence[$id] ?? 0) > 0) {
            $n = (int) $presence[$id];
            $notifs['presence'][] = ['titre' => $t, 'message' => $pluriel($n, 'participation') . ' à renseigner pour des sessions passées.', 'url' => lien_projet('suivi.php', $id), 'action' => true];
        }
        if (($retrib[$id] ?? 0) > 0 && !in_array((string) ($x['type_retribution'] ?? 'aucune'), ['', 'aucune'], true)) {
            $n = (int) $retrib[$id];
            $notifs['retrib'][] = ['titre' => $t, 'message' => $pluriel($n, 'rétribution') . ' à attribuer.', 'url' => lien_projet('retributions.php', $id), 'action' => true];
        }
        if (isset($proches[$id])) {
            $n = (int) $proches[$id]['n'];
            $notifs['proches'][] = ['titre' => $t, 'message' => $pluriel($n, 'créneau') . ' dans les 7 jours (premier le ' . date_fr($proches[$id]['premier']) . ').', 'url' => lien_projet('planning.php', $id), 'action' => false];
        }
        $fin = (string) ($x['date_fin_exp'] ?? '');
        if ($x['statut_exp'] === 'terminee' || ($fin !== '' && $fin < $auj)) {
            $notifs['terminees'][] = ['titre' => $t, 'message' => 'Expérimentation terminée : pensez à la clôturer et à l’archiver.', 'url' => lien_projet('experimentation_membre.php', $id) . '#archivage', 'action' => true];
        }
    }
    return array_merge(...array_values($notifs));
}

/**
 * Messages stockés dans la table « notification » (commune aux trois espaces) :
 * envoyés par un administrateur ou par le système (ex. inscription d'un participant).
 */
const EMETTEURS_NOTIFICATION = [
    'systeme'   => 'Système',
    'directeur' => 'Directeur de laboratoire',
    'chercheur' => 'Enseignant-chercheur',
    'admin'     => 'Administrateur',
];

/** Enregistre une notification pour un utilisateur. $lien est relatif à l'espace du destinataire. */
function creer_notification(string $idDest, string $emetteur, string $titre, string $message, ?string $lien = null, ?string $idExpediteur = null, ?string $date = null): void
{
    $couper = static fn(string $t, int $max): string => mb_strlen($t) > $max ? mb_substr($t, 0, $max - 1) . '…' : $t;
    $st = db()->prepare(
        'INSERT INTO notification (id_utilisateur, id_expediteur, emetteur, est_retard, titre, message, lien, date_creation)
         VALUES (?, ?, ?, 0, ?, ?, ?, COALESCE(?, CURRENT_TIMESTAMP))'
    );
    $st->execute([$idDest, $idExpediteur, $emetteur, $couper($titre, 150), $couper($message, 500), $lien, $date]);
}

/** Messages reçus par l'utilisateur : non lus d'abord, puis du plus récent au plus ancien. */
function notifications_recues(string $idUti, int $limite = 50): array
{
    $st = db()->prepare(
        'SELECT n.*, s.prenom_utilisateur AS exp_prenom, s.nom_utilisateur AS exp_nom
         FROM notification n
         LEFT JOIN utilisateur s ON s.id_utilisateur = n.id_expediteur
         WHERE n.id_utilisateur = ?
         ORDER BY n.lue ASC, n.date_creation DESC, n.id_notification DESC
         LIMIT ' . max(1, $limite)
    );
    $st->execute([$idUti]);
    return $st->fetchAll();
}

function compter_messages_non_lus(string $idUti): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND lue = 0');
    $st->execute([$idUti]);
    return (int) $st->fetchColumn();
}

function marquer_notification_lue(int $id, string $idUti): void
{
    // « AND id_utilisateur » : on ne peut marquer que ses propres messages
    $st = db()->prepare('UPDATE notification SET lue = 1 WHERE id_notification = ? AND id_utilisateur = ?');
    $st->execute([$id, $idUti]);
}

function marquer_notifications_lues(string $idUti): void
{
    $st = db()->prepare('UPDATE notification SET lue = 1 WHERE id_utilisateur = ? AND lue = 0');
    $st->execute([$idUti]);
}

function compter_notifications(): int
{
    static $n = null;
    if ($n === null) {
        $n = 0;
        try {
            $n += count(array_filter(notifications_chercheur(USER_ID_COURANT), static fn(array $x): bool => $x['action']));
        } catch (Throwable $t) {
        }
        try {
            $n += compter_messages_non_lus(USER_ID_COURANT);
        } catch (Throwable $t) {
        }
    }
    return $n;
}