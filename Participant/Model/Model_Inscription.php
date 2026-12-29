<?php
require_once __DIR__ . '/Model_BDD.php';

// Créneaux à venir d'une expérience, avec places prises et inscription de l'utilisateur
function getCreneaux(PDO $conn, string $idExp, string $idUtilisateur): array {
    $stmt = $conn->prepare(
        "SELECT c.id_creneau, c.date_creneau, c.heure_debut, c.heure_fin, c.nb_places,
                (SELECT COUNT(*) FROM inscription i
                  WHERE i.id_creneau = c.id_creneau
                    AND i.statut_inscription IN ('validee', 'en_attente')) AS inscrits,
                (SELECT i.statut_inscription FROM inscription i
                  WHERE i.id_creneau = c.id_creneau AND i.id_utilisateur = ?) AS mon_statut
         FROM creneau c
         WHERE c.id_exp = ?
           AND COALESCE(c.est_annule, 'NON') <> 'OUI'
           AND c.date_validation_creneau IS NOT NULL
           AND TIMESTAMP(c.date_creneau, c.heure_debut) > NOW()
         ORDER BY c.date_creneau, c.heure_debut"
    );
    $stmt->execute([$idUtilisateur, $idExp]);
    return $stmt->fetchAll();
}

function getCreneau(PDO $conn, string $idCreneau, string $idExp): ?array {
    $stmt = $conn->prepare(
        'SELECT id_creneau, date_creneau, heure_debut, heure_fin
         FROM creneau WHERE id_creneau = ? AND id_exp = ?'
    );
    $stmt->execute([$idCreneau, $idExp]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

// Conditions de l'expérience (statut, âge, genre, consentement) : message d'erreur ou null
function verifierEligibilite(array $exp, array $profil, bool $consentement): ?string {
    if ($exp['statut_exp'] === 'terminee') {
        return 'Cette expérience est terminée.';
    }
    if (!empty($profil['date_naissance'])) {
        $age = (new DateTimeImmutable($profil['date_naissance']))->diff(new DateTimeImmutable('today'))->y;
        if ($exp['age_min'] !== null && $age < (int) $exp['age_min']) {
            return 'Cette expérience est réservée aux personnes de ' . $exp['age_min'] . ' ans ou plus.';
        }
        if ($exp['age_max'] !== null && $age > (int) $exp['age_max']) {
            return 'Cette expérience est réservée aux personnes de ' . $exp['age_max'] . ' ans ou moins.';
        }
    }
    if (!empty($exp['genre_requis']) && $exp['genre_requis'] !== $profil['genre']) {
        return 'Votre profil ne correspond pas aux critères de cette expérience.';
    }
    if ($exp['consentement_requis'] === 'OUI' && !$consentement) {
        return 'Vous devez donner votre consentement pour participer à cette expérience.';
    }
    return null;
}

// Identifiant au format de la base : I01, I02… (verrou pour éviter deux identifiants identiques)
function prochainIdInscription(PDO $conn): string {
    $dernier = $conn->query(
        'SELECT id_inscription FROM inscription
         ORDER BY LENGTH(id_inscription) DESC, id_inscription DESC LIMIT 1 FOR UPDATE'
    )->fetchColumn();

    if ($dernier !== false && preg_match('/^(\D*)(\d+)$/', (string) $dernier, $m)) {
        return $m[1] . str_pad((string) ((int) $m[2] + 1), strlen($m[2]), '0', STR_PAD_LEFT);
    }
    return 'I01';
}

// Inscrit l'utilisateur. Renvoie un message d'erreur, ou null si l'inscription a réussi.
function inscrireCreneau(PDO $conn, string $idCreneau, array $exp, string $idUtilisateur,
                         string $statut, bool $consentement): ?string {
    $conn->beginTransaction();
    $refuser = function (string $message) use ($conn): string {
        $conn->rollBack();
        return $message;
    };

    try {
        // Verrou sur le créneau : deux inscriptions simultanées ne peuvent pas dépasser le nombre de places
        $stmt = $conn->prepare(
            'SELECT nb_places, date_creneau, heure_debut, est_annule
             FROM creneau WHERE id_creneau = ? AND id_exp = ? FOR UPDATE'
        );
        $stmt->execute([$idCreneau, $exp['id_exp']]);
        $c = $stmt->fetch();

        if ($c === false) {
            return $refuser('Créneau introuvable.');
        }
        if (($c['est_annule'] ?? 'NON') === 'OUI') {
            return $refuser('Ce créneau a été annulé.');
        }
        if (strtotime($c['date_creneau'] . ' ' . $c['heure_debut']) <= time()) {
            return $refuser('Ce créneau est déjà passé.');
        }

        $stmt = $conn->prepare('SELECT COUNT(*) FROM inscription WHERE id_creneau = ? AND id_utilisateur = ?');
        $stmt->execute([$idCreneau, $idUtilisateur]);
        if ((int) $stmt->fetchColumn() > 0) {
            return $refuser('Vous avez déjà une inscription pour ce créneau.');
        }

        // Nombre de sessions prévues pour l'expérience
        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM inscription i
             JOIN creneau c ON c.id_creneau = i.id_creneau
             WHERE c.id_exp = ? AND i.id_utilisateur = ?
               AND i.statut_inscription IN ('validee', 'en_attente')"
        );
        $stmt->execute([$exp['id_exp'], $idUtilisateur]);
        if ((int) $stmt->fetchColumn() >= max(1, (int) $exp['nb_sessions'])) {
            return $refuser('Vous avez déjà réservé toutes les sessions de cette expérience (' . (int) $exp['nb_sessions'] . ').');
        }

        $stmt = $conn->prepare(
            "SELECT COUNT(*) FROM inscription
             WHERE id_creneau = ? AND statut_inscription IN ('validee', 'en_attente')"
        );
        $stmt->execute([$idCreneau]);
        if ((int) $stmt->fetchColumn() >= (int) $c['nb_places']) {
            return $refuser('Ce créneau est complet.');
        }

        $stmt = $conn->prepare(
            'INSERT INTO inscription (id_inscription, date_inscription, statut_inscription,
                                      consentement_exp_donne, id_creneau, id_utilisateur)
             VALUES (?, CURDATE(), ?, ?, ?, ?)'
        );
        $stmt->execute([
            prochainIdInscription($conn), $statut, $consentement ? 'OUI' : 'NON',
            $idCreneau, $idUtilisateur,
        ]);
        $conn->commit();
        return null;
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }
}

function annulerInscription(PDO $conn, string $idCreneau, string $idUtilisateur): bool {
    $stmt = $conn->prepare(
        "DELETE i FROM inscription i
         JOIN creneau c ON c.id_creneau = i.id_creneau
         WHERE i.id_creneau = ? AND i.id_utilisateur = ?
           AND i.statut_inscription IN ('validee', 'en_attente')
           AND i.est_present IS NULL
           AND TIMESTAMP(c.date_creneau, c.heure_debut) > NOW()"
    );
    $stmt->execute([$idCreneau, $idUtilisateur]);
    return $stmt->rowCount() > 0;
}
function getMesCreneaux(PDO $conn, string $idUtilisateur, int $limite = 3): array {
    $stmt = $conn->prepare(
        "SELECT i.statut_inscription, c.id_creneau, c.date_creneau, c.heure_debut, c.heure_fin,
                e.id_exp, e.titre_exp
         FROM inscription i
         JOIN creneau c        ON c.id_creneau = i.id_creneau
         JOIN experimentation e ON e.id_exp = c.id_exp
         WHERE i.id_utilisateur = ?
           AND i.statut_inscription IN ('validee', 'en_attente')
           AND COALESCE(c.est_annule, 'NON') <> 'OUI'
           AND TIMESTAMP(c.date_creneau, c.heure_debut) > NOW()
         ORDER BY c.date_creneau, c.heure_debut
         LIMIT " . max(1, $limite)
    );
    $stmt->execute([$idUtilisateur]);
    return $stmt->fetchAll();
}