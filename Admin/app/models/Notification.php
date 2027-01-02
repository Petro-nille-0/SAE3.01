<?php
declare(strict_types=1);

/** Notifications : table « notification », commune aux espaces participant, chercheur et administrateur. */
final class Notification
{
    public const EMETTEURS = [
        'systeme'   => 'Système',
        'directeur' => 'Directeur de laboratoire',
        'chercheur' => 'Enseignant-chercheur',
        'admin'     => 'Administrateur',
    ];

    /** Enregistre une notification. $lien est relatif à l'espace du destinataire. */
    public static function creer(string $idDest, string $emetteur, string $titre, string $message, ?string $lien = null, ?string $idExpediteur = null, ?string $date = null): void
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO notification (id_utilisateur, id_expediteur, emetteur, est_retard, titre, message, lien, date_creation)
             VALUES (?, ?, ?, 0, ?, ?, ?, COALESCE(?, NOW()))'
        );
        $st->execute([$idDest, $idExpediteur, $emetteur, $titre, $message, $lien, $date]);
    }

    /** Envoie un message d'administrateur à plusieurs utilisateurs. Renvoie le nombre de destinataires. */
    public static function envoyer(array $idsDest, string $titre, string $message, string $idExpediteur): int
    {
        $pdo = Database::pdo();
        $idsDest = array_values(array_unique($idsDest));
        $pdo->beginTransaction();
        try {
            $maintenant = (string) $pdo->query('SELECT NOW()')->fetchColumn(); // même date pour tout l'envoi
            foreach ($idsDest as $id) {
                self::creer((string) $id, 'admin', $titre, $message, null, $idExpediteur, $maintenant);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return count($idsDest);
    }

    /** Messages reçus : non lus d'abord, puis du plus récent au plus ancien. */
    public static function recues(string $idUti, int $limite = 50): array
    {
        $st = Database::pdo()->prepare(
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

    public static function nonLues(string $idUti): int
    {
        return Database::compter('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND lue = 0', [$idUti]);
    }

    public static function marquerLue(int $id, string $idUti): void
    {
        // « AND id_utilisateur » : on ne peut marquer que ses propres messages
        Database::pdo()->prepare('UPDATE notification SET lue = 1 WHERE id_notification = ? AND id_utilisateur = ?')
            ->execute([$id, $idUti]);
    }

    public static function marquerToutesLues(string $idUti): void
    {
        Database::pdo()->prepare('UPDATE notification SET lue = 1 WHERE id_utilisateur = ? AND lue = 0')->execute([$idUti]);
    }

    /** Messages envoyés par l'administrateur, regroupés par envoi (même titre, texte et date). */
    public static function envoyees(string $idExpediteur, int $limite = 30): array
    {
        $st = Database::pdo()->prepare(
            "SELECT titre, message, date_creation, COUNT(*) AS nb, SUM(lue) AS lues
             FROM notification
             WHERE id_expediteur = ? AND emetteur = 'admin'
             GROUP BY titre, message, date_creation
             ORDER BY date_creation DESC
             LIMIT " . max(1, $limite)
        );
        $st->execute([$idExpediteur]);
        return $st->fetchAll();
    }

    /** Comptes actifs (hors comptes anonymisés) pouvant recevoir un message. */
    public static function utilisateursActifs(): array
    {
        $lignes = Database::pdo()->query(
            'SELECT id_utilisateur, prenom_utilisateur, nom_utilisateur, email_utilisateur, role_utilisateur, compte_actif
             FROM utilisateur ORDER BY nom_utilisateur, prenom_utilisateur'
        )->fetchAll();
        return array_values(array_filter($lignes, static fn(array $u): bool =>
            est_actif((string) $u['compte_actif']) && !est_anonymise((string) $u['email_utilisateur'])));
    }

    /** Identifiants des destinataires : 'tous', 'role:<rôle>' ou 'user:<identifiant>' (l'expéditeur est exclu). */
    public static function destinataires(string $portee, string $idExpediteur): array
    {
        $actifs = self::utilisateursActifs();
        $ids = [];
        foreach ($actifs as $u) {
            $id = (string) $u['id_utilisateur'];
            if ($id === $idExpediteur) {
                continue;
            }
            $role = strtolower((string) $u['role_utilisateur']);
            if ($portee === 'tous'
                || $portee === 'role:' . $role
                || $portee === 'user:' . $id) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
}
