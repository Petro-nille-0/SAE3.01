<?php
declare(strict_types=1);

// Modèle « Message » : messages envoyés aux participants (tables message_exp + destinataire_message).

const OBJET_MAX     = 100; // message_exp.objet

/**
 * Enregistre un message pour des participants (table message_exp + destinataire_message).
 * Renvoie le nombre de destinataires.
 */
function envoyer_message(string $idExp, string $idAuteur, string $objet, string $contenu, array $destinataires): int
{
    $destinataires = array_values(array_unique($destinataires));
    if (!$destinataires) {
        return 0;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $idMessage = inserer_avec_id('message_exp', 'id_message', 'MSG', [
            'id_exp'         => $idExp,
            'id_utilisateur' => $idAuteur,
            'objet'          => mb_substr($objet, 0, OBJET_MAX),
            'contenu'        => $contenu,
            'date_envoi'     => date('Y-m-d H:i:s'),
        ]);
        $ins = $pdo->prepare("INSERT INTO destinataire_message (id_message, id_utilisateur, lu) VALUES (?, ?, 'NON')");
        foreach ($destinataires as $idUti) {
            $ins->execute([$idMessage, $idUti]);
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

/** Participants à joindre selon l'audience choisie (voir AUDIENCES). */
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
    $st = db()->prepare(
        'SELECT m.*, u.nom_utilisateur, u.prenom_utilisateur,
                (SELECT COUNT(*) FROM destinataire_message d WHERE d.id_message = m.id_message) AS nb_destinataires
         FROM message_exp m
         LEFT JOIN utilisateur u ON u.id_utilisateur = m.id_utilisateur
         WHERE m.id_exp = ?
         ORDER BY m.date_envoi DESC, m.id_message DESC'
    );
    $st->execute([$idExp]);
    return $st->fetchAll();
}
