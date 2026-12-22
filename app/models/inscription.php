<?php
declare(strict_types=1);

// Modèle « Inscription » : inscriptions des participants, validation, suivi de présence et incidents.

const INCIDENT_MAX  = 50;  // inscription.commentaire_incident : varchar(50)

const INSCRIPTION_STATUTS = [
    'en_attente' => 'En attente',
    'validee'    => 'Validée',
    'refusee'    => 'Refusée',
    'annulee'    => 'Annulée',
];

const INSCRIPTION_SELECT = 'SELECT i.*, c.date_creneau, c.heure_debut, c.heure_fin, c.nb_places, c.est_annule, c.id_exp,
        u.nom_utilisateur, u.prenom_utilisateur, u.email_utilisateur, u.date_naissance, u.genre, u.contraintes_specifiques,
        r.montant_verse, r.code_coupon, r.date_attribution, r.date_envoi
    FROM inscription i
    JOIN creneau c ON c.id_creneau = i.id_creneau
    JOIN utilisateur u ON u.id_utilisateur = i.id_utilisateur
    LEFT JOIN retribution r ON r.id_retribution = i.id_retribution';

/** Inscriptions d'une expérimentation : en attente d'abord, puis par date de créneau. */
function inscriptions_charges(string $idExp): array
{
    $st = db()->prepare(
        INSCRIPTION_SELECT . "
         WHERE c.id_exp = ?
         ORDER BY FIELD(i.statut_inscription, 'en_attente', 'validee', 'refusee', 'annulee'),
                  c.date_creneau, c.heure_debut, u.nom_utilisateur, u.prenom_utilisateur"
    );
    $st->execute([$idExp]);
    return $st->fetchAll();
}

function inscription_par_id(string $id, string $idExp): ?array
{
    $st = db()->prepare(INSCRIPTION_SELECT . ' WHERE i.id_inscription = ? AND c.id_exp = ?');
    $st->execute([$id, $idExp]);
    $ligne = $st->fetch();
    return $ligne === false ? null : $ligne;
}

function compter_inscriptions_en_attente(string $idExp): int
{
    $st = db()->prepare(
        "SELECT COUNT(*) FROM inscription i JOIN creneau c ON c.id_creneau = i.id_creneau
         WHERE c.id_exp = ? AND i.statut_inscription = 'en_attente'"
    );
    $st->execute([$idExp]);
    return (int) $st->fetchColumn();
}

function nom_participant(array $ligne): string
{
    return trim(($ligne['prenom_utilisateur'] ?? '') . ' ' . ($ligne['nom_utilisateur'] ?? ''));
}

function age_depuis(?string $naissance): ?int
{
    if ($naissance === null || $naissance === '') {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($naissance, 0, 10));
    return $d ? $d->diff(new DateTimeImmutable('today'))->y : null;
}

/** Points sur lesquels un participant ne respecte pas les restrictions de l'expérimentation. */
function ecarts_restrictions(array $exp, array $ins): array
{
    $ecarts = [];
    $age = age_depuis($ins['date_naissance'] ?? null);
    if ($age !== null) {
        if (($exp['age_min'] ?? '') !== '' && $exp['age_min'] !== null && $age < (int) $exp['age_min']) {
            $ecarts[] = 'Âge ' . $age . ' ans (min. ' . $exp['age_min'] . ')';
        }
        if (($exp['age_max'] ?? '') !== '' && $exp['age_max'] !== null && $age > (int) $exp['age_max']) {
            $ecarts[] = 'Âge ' . $age . ' ans (max. ' . $exp['age_max'] . ')';
        }
    }
    $genre = (string) ($exp['genre_requis'] ?? '');
    if ($genre !== '' && ($ins['genre'] ?? '') !== $genre) {
        $ecarts[] = 'Genre non conforme';
    }
    if (($exp['consentement_requis'] ?? '') === 'OUI' && ($ins['consentement_exp_donne'] ?? '') !== 'OUI') {
        $ecarts[] = 'Consentement non donné';
    }
    return $ecarts;
}

/**
 * Valide, refuse, annule ou remet en attente une inscription.
 * Valider vérifie que le créneau n'est pas annulé ni complet. Renvoie un message d'erreur ou null.
 */
function changer_statut_inscription(string $id, string $idExp, string $nouveau): ?string
{
    if (!isset(INSCRIPTION_STATUTS[$nouveau])) {
        return 'Statut d’inscription inconnu.';
    }
    $ins = inscription_par_id($id, $idExp);
    if ($ins === null) {
        return 'Inscription introuvable.';
    }
    $pdo = db();

    if ($nouveau === 'validee') {
        if ($ins['est_annule'] === 'OUI') {
            return nom_participant($ins) . ' : le créneau du ' . jour_fr($ins['date_creneau']) . ' est annulé.';
        }
        $st = $pdo->prepare("SELECT COUNT(*) FROM inscription WHERE id_creneau = ? AND statut_inscription = 'validee' AND id_inscription <> ?");
        $st->execute([$ins['id_creneau'], $id]);
        if ((int) $st->fetchColumn() >= (int) $ins['nb_places']) {
            return nom_participant($ins) . ' : le créneau du ' . jour_fr($ins['date_creneau']) . ' ' . heure_fr($ins['heure_debut']) . ' est complet (' . $ins['nb_places'] . ' place(s)).';
        }
    }

    $pdo->prepare('UPDATE inscription SET statut_inscription = ? WHERE id_inscription = ?')->execute([$nouveau, $id]);

    if ($nouveau === 'validee') {
        $pdo->prepare('INSERT IGNORE INTO participer (id_utilisateur, id_exp) VALUES (?, ?)')->execute([$ins['id_utilisateur'], $idExp]);
    }
    $quand = 'au créneau du ' . jour_fr($ins['date_creneau']) . ' de ' . heure_fr($ins['heure_debut']) . ' à ' . heure_fr($ins['heure_fin']);
    if ($nouveau === 'validee') {
        envoyer_message($idExp, USER_ID_COURANT, 'Inscription validée', 'Votre inscription ' . $quand . ' est validée.', [$ins['id_utilisateur']]);
    } elseif ($nouveau === 'refusee') {
        envoyer_message($idExp, USER_ID_COURANT, 'Inscription refusée', 'Votre inscription ' . $quand . ' n’a pas pu être retenue.', [$ins['id_utilisateur']]);
    } elseif ($nouveau === 'annulee') {
        envoyer_message($idExp, USER_ID_COURANT, 'Inscription annulée', 'Votre inscription ' . $quand . ' a été annulée.', [$ins['id_utilisateur']]);
    }
    return null;
}

/** Enregistre la présence ('OUI', 'NON' ou '') et l'éventuel incident d'une inscription validée. */
function enregistrer_suivi(string $id, string $idExp, string $present, string $incident): ?string
{
    if (!in_array($present, ['', 'OUI', 'NON'], true)) {
        return 'Valeur de présence invalide.';
    }
    if (mb_strlen($incident) > INCIDENT_MAX) {
        return 'Le commentaire d’incident ne doit pas dépasser ' . INCIDENT_MAX . ' caractères.';
    }
    $ins = inscription_par_id($id, $idExp);
    if ($ins === null || $ins['statut_inscription'] !== 'validee') {
        return 'Seules les inscriptions validées peuvent être suivies.';
    }
    db()->prepare('UPDATE inscription SET est_present = ?, commentaire_incident = ? WHERE id_inscription = ?')
        ->execute([$present !== '' ? $present : null, $incident !== '' ? $incident : null, $id]);
    return null;
}
