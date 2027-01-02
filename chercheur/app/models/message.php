<?php
declare(strict_types=1);

const OBJET_MAX     = 100;

/** Lien commun aux notifications d'une expérimentation, relatif à l'espace des participants (index.php à la racine). */
function lien_message_experimentation(string $idExp): string
{
    return 'index.php?page=projet&id=' . rawurlencode($idExp);
}

/** Envoie un message : une ligne dans « notification » par destinataire. */
function envoyer_message(string $idExp, string $idAuteur, string $objet, string $contenu, array $destinataires): int
{
    $destinataires = array_values(array_unique($destinataires));
    if (!$destinataires) {
        return 0;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Même date pour toutes les lignes : c'est ce qui permet de les regrouper dans l'historique
        $date = (string) $pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
        $objet = mb_substr($objet, 0, OBJET_MAX);
        $lien = lien_message_experimentation($idExp);
        foreach ($destinataires as $idUti) {
            creer_notification((string) $idUti, 'chercheur', $objet, $contenu, $lien, $idAuteur, $date);
        }
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
    return count($destinataires);
}

const AUDIENCES = [
    'tous'       => 'Tous les participants (inscriptions validées ou en attente)',
    'validees'   => 'Inscriptions validées uniquement',
    'en_attente' => 'Inscriptions en attente uniquement',
];

function participants_experimentation(string $idExp, string $audience = 'tous'): array
{
    $statuts = match ($audience) {
        'validees'   => ['validee'],
        'en_attente' => ['en_attente'],
        default      => ['validee', 'en_attente'],
    };
    $marques = implode(', ', array_fill(0, count($statuts), '?'));
    $sql = "SELECT u.id_utilisateur, u.nom_utilisateur, u.prenom_utilisateur, u.email_utilisateur
            FROM utilisateur u
            WHERE u.id_utilisateur IN (
                SELECT i.id_utilisateur FROM inscription i JOIN creneau c ON c.id_creneau = i.id_creneau
                WHERE c.id_exp = ? AND i.statut_inscription IN ($marques))";
    $params = [$idExp, ...$statuts];
    if ($audience === 'tous') {
        $sql .= ' OR u.id_utilisateur IN (SELECT id_utilisateur FROM participer WHERE id_exp = ?)';
        $params[] = $idExp;
    }
    $st = db()->prepare($sql . ' ORDER BY u.nom_utilisateur, u.prenom_utilisateur');
    $st->execute($params);
    return $st->fetchAll();
}

function messages_charges(string $idExp): array
{
    // Les lignes d'un même envoi (une par destinataire) sont regroupées en un seul message
    $st = db()->prepare(
        "SELECT MIN(n.id_notification) AS id_message, n.id_expediteur AS id_utilisateur,
                n.titre AS objet, n.message AS contenu, n.date_creation AS date_envoi,
                u.nom_utilisateur, u.prenom_utilisateur, COUNT(*) AS nb_destinataires
         FROM notification n
         LEFT JOIN utilisateur u ON u.id_utilisateur = n.id_expediteur
         WHERE n.emetteur = 'chercheur' AND n.lien = ?
         GROUP BY n.id_expediteur, n.titre, n.message, n.date_creation, u.nom_utilisateur, u.prenom_utilisateur
         ORDER BY date_envoi DESC, id_message DESC"
    );
    $st->execute([lien_message_experimentation($idExp)]);
    return array_map(static fn(array $m): array => $m + ['id_exp' => $idExp], $st->fetchAll());
}