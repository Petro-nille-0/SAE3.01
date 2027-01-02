<?php
require_once __DIR__ . '/Model_BDD.php';

// Appelée uniquement par le code serveur (événements système, messages d'un chercheur ou d'un admin…),
// jamais directement par un formulaire.
//  $emetteur     : 'systeme', 'directeur', 'chercheur' ou 'admin'
//  $lien         : adresse relative à l'espace du DESTINATAIRE (ex. index.php?page=projet&id=EXP01 pour un participant)
//  $idExpediteur : utilisateur à l'origine de la notification (NULL = le système)
function creerNotification(PDO $conn, string $idUtilisateur, string $emetteur, string $titre,
                           string $message, bool $retard = false, ?string $lien = null,
                           ?string $idExpediteur = null): void {
    $stmt = $conn->prepare(
        'INSERT INTO notification (id_utilisateur, id_expediteur, emetteur, est_retard, titre, message, lien)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$idUtilisateur, $idExpediteur, $emetteur, (int) $retard,
                    mb_substr($titre, 0, 150), mb_substr($message, 0, 500), $lien]);
}

// Envoie la même notification à plusieurs utilisateurs
function notifierPlusieurs(PDO $conn, array $idsUtilisateurs, string $emetteur, string $titre,
                           string $message, ?string $lien = null, ?string $idExpediteur = null): void {
    foreach (array_unique($idsUtilisateurs) as $id) {
        creerNotification($conn, (string) $id, $emetteur, $titre, $message, false, $lien, $idExpediteur);
    }
}

// Membres de l'équipe qui porte une expérimentation (ce sont eux qui la gèrent)
function idsChercheursExperience(PDO $conn, string $idExp): array {
    $stmt = $conn->prepare(
        'SELECT DISTINCT c.id_utilisateur FROM composer_ c
         JOIN experimentation e ON e.id_equipe = c.id_equipe
         WHERE e.id_exp = ?'
    );
    $stmt->execute([$idExp]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Comptes actifs d'un rôle (ex. 'admin')
function idsUtilisateursRole(PDO $conn, string $role): array {
    $stmt = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE LOWER(role_utilisateur) = ? AND compte_actif = 'OUI'");
    $stmt->execute([strtolower($role)]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function compterNonLues(PDO $conn, string $idUtilisateur): int {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND lue = 0');
    $stmt->execute([$idUtilisateur]);
    return (int) $stmt->fetchColumn();
}

// Options : recherche, retard, directeur, systeme, chercheur, admin (filtres, en "ou"), non_lues, limite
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
    if (!empty($o['chercheur'])) $cond[] = "emetteur = 'chercheur'";
    if (!empty($o['admin']))     $cond[] = "emetteur = 'admin'";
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