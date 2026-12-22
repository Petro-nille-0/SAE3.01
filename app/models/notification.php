<?php
declare(strict_types=1);

// Modèle « Notification » : actions en attente pour le chercheur.

/**
 * Ce qui demande l'attention du chercheur sur ses expérimentations non archivées :
 * inscriptions à traiter, présences à renseigner, rétributions à attribuer, créneaux proches, expérimentations terminées.
 * Chaque élément : titre, message, url, action (true si une action est attendue).
 */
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

/** Nombre de notifications qui demandent une action (pastille du menu). 0 si la base est indisponible. */
function compter_notifications(): int
{
    static $n = null;
    if ($n === null) {
        try {
            $n = count(array_filter(notifications_chercheur(USER_ID_COURANT), static fn(array $x): bool => $x['action']));
        } catch (Throwable $t) {
            $n = 0;
        }
    }
    return $n;
}
