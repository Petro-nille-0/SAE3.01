<?php
require_once __DIR__ . '/Model_BDD.php';

// Appelée uniquement par le code serveur (événements système, directeur…), jamais par un formulaire participant
function creerNotification(PDO $conn, string $idUtilisateur, string $emetteur, string $titre,
                           string $message, bool $retard = false, ?string $lien = null): void {
    $stmt = $conn->prepare(
        'INSERT INTO notification (id_utilisateur, emetteur, est_retard, titre, message, lien)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$idUtilisateur, $emetteur, (int) $retard, $titre, $message, $lien]);
}

function compterNonLues(PDO $conn, string $idUtilisateur): int {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND lue = 0');
    $stmt->execute([$idUtilisateur]);
    return (int) $stmt->fetchColumn();
}

// Options : recherche, retard, directeur, systeme (filtres, en "ou"), non_lues, limite
function getNotifications(PDO $conn, string $idUtilisateur, array $o = []): array {
    $sql    = 'SELECT * FROM notification WHERE id_utilisateur = ?';
    $params = [$idUtilisateur];

    if (!empty($o['non_lues'])) {
        $sql .= ' AND lue = 0';
    }

    if (($o['recherche'] ?? '') !== '') {
        $like    = '%' . $o['recherche'] . '%';
        $sql    .= ' AND (titre LIKE ? OR message LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }

    $cond = [];
    if (!empty($o['retard']))    $cond[] = 'est_retard = 1';
    if (!empty($o['directeur'])) $cond[] = "emetteur = 'directeur'";
    if (!empty($o['systeme']))   $cond[] = "emetteur = 'systeme'";
    if ($cond) {
        $sql .= ' AND (' . implode(' OR ', $cond) . ')';
    }

    $sql .= ' ORDER BY date_creation DESC LIMIT ' . max(1, (int) ($o['limite'] ?? 50));

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function marquerLue(PDO $conn, int $idNotification, string $idUtilisateur): void {
    // Le "AND id_utilisateur" empêche de toucher à la notification de quelqu'un d'autre
    $stmt = $conn->prepare('UPDATE notification SET lue = 1 WHERE id_notification = ? AND id_utilisateur = ?');
    $stmt->execute([$idNotification, $idUtilisateur]);
}

function marquerToutesLues(PDO $conn, string $idUtilisateur): void {
    $stmt = $conn->prepare('UPDATE notification SET lue = 1 WHERE id_utilisateur = ? AND lue = 0');
    $stmt->execute([$idUtilisateur]);
}