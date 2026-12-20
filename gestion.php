<?php
declare(strict_types=1);

// =====================================================================
// Logique métier : expérimentations, planning, inscriptions, suivi,
// rétributions, messages et statistiques (tables du fichier test.sql
// + migration.sql). Toutes les requêtes sont préparées.
// =====================================================================

const EXP_TITRE_MAX = 50;  // titre_exp : varchar(50)
const EXP_DESC_MAX  = 50;  // description_exp : varchar(50) (voir migration.sql pour l'agrandir)
const INCIDENT_MAX  = 50;  // inscription.commentaire_incident : varchar(50)
const OBJET_MAX     = 100; // message_exp.objet

const EXP_STATUTS = [
    'planifiee' => 'Planifiée',
    'en_cours'  => 'En cours',
    'terminee'  => 'Terminée',
    'archivee'  => 'Archivée',
];
const EXP_TYPES_RETRIBUTION = [
    'aucune'    => 'Aucune rétribution',
    'bon_achat' => 'Bon d’achat',
    'virement'  => 'Virement',
    'credits'   => 'Crédits',
];
const INSCRIPTION_STATUTS = [
    'en_attente' => 'En attente',
    'validee'    => 'Validée',
    'refusee'    => 'Refusée',
    'annulee'    => 'Annulée',
];

// ---------------------------------------------------------------------
// Affichage de petites étiquettes
// ---------------------------------------------------------------------

function libelle_statut(?string $statut): string
{
    return EXP_STATUTS[$statut ?? ''] ?? (($statut ?? '') !== '' ? $statut : '—');
}

/** Étiquette HTML (variantes : ok, attente, ko, info). */
function badge(string $texte, string $variante = ''): string
{
    return '<span class="badge' . ($variante !== '' ? ' badge-' . $variante : '') . '">' . e($texte) . '</span>';
}

function badge_inscription(?string $statut): string
{
    $variantes = ['validee' => 'ok', 'en_attente' => 'attente', 'refusee' => 'ko', 'annulee' => 'ko'];
    return badge(INSCRIPTION_STATUTS[$statut ?? ''] ?? (string) $statut, $variantes[$statut ?? ''] ?? '');
}

/** Statut « naturel » d'une expérimentation d'après ses dates. */
function statut_selon_dates(?string $debut, ?string $fin): string
{
    $auj = date('Y-m-d');
    if ($fin !== null && $fin !== '' && $fin < $auj) {
        return 'terminee';
    }
    if ($debut !== null && $debut !== '' && $debut <= $auj) {
        return 'en_cours';
    }
    return 'planifiee';
}

// ---------------------------------------------------------------------
// Validation de saisies
// ---------------------------------------------------------------------

/** Date AAAA-MM-JJ valide ou null. */
function date_valide(string $v): ?string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return $v;
}

/** Heure HH:MM (ou HH:MM:SS) → HH:MM:00, ou null. */
function heure_valide(string $v): ?string
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $v, $m)) {
        return null;
    }
    return $m[1] . ':' . $m[2] . ':00';
}

// ---------------------------------------------------------------------
// Équipes et accès
// ---------------------------------------------------------------------

/** Équipes dont l'utilisateur est membre (table composer_). */
function equipes_utilisateur(string $idUti): array
{
    $st = db()->prepare(
        'SELECT eq.id_equipe, eq.nom_equipe, eq.id_labo
         FROM composer_ c JOIN equipe eq ON eq.id_equipe = c.id_equipe
         WHERE c.id_utilisateur = ? ORDER BY eq.id_equipe'
    );
    $st->execute([$idUti]);
    return $st->fetchAll();
}

/** Un chercheur gère les expérimentations de ses équipes (et celles qui n'ont pas encore d'équipe). */
function acces_experimentation(array $exp, string $idUti): bool
{
    $equipe = $exp['id_equipe'] ?? null;
    if ($equipe === null || $equipe === '') {
        return true;
    }
    foreach (equipes_utilisateur($idUti) as $eq) {
        if ($eq['id_equipe'] === $equipe) {
            return true;
        }
    }
    return false;
}

// ---------------------------------------------------------------------
// Expérimentations
// ---------------------------------------------------------------------

const EXP_SELECT = 'SELECT x.*, eq.nom_equipe, lab.nom_labo, m.nom_modele
    FROM experimentation x
    LEFT JOIN equipe eq ON eq.id_equipe = x.id_equipe
    LEFT JOIN laboratoire_ lab ON lab.id_labo = eq.id_labo
    LEFT JOIN modele_experimentation m ON m.id_modele = x.id_modele';

/** Expérimentations du chercheur, de la plus récente à la plus ancienne. */
function experimentations_chargees(string $idUti): array
{
    $st = db()->prepare(
        EXP_SELECT . '
         WHERE x.id_equipe IS NULL OR x.id_equipe IN (SELECT id_equipe FROM composer_ WHERE id_utilisateur = ?)
         ORDER BY CAST(SUBSTRING(x.id_exp, 4) AS UNSIGNED) DESC, x.id_exp DESC'
    );
    $st->execute([$idUti]);
    return $st->fetchAll();
}

/** Une expérimentation par son identifiant (null si elle n'existe pas). */
function experimentation_par_id(string $id): ?array
{
    $st = db()->prepare(EXP_SELECT . ' WHERE x.id_exp = ?');
    $st->execute([$id]);
    $ligne = $st->fetch();
    return $ligne === false ? null : $ligne;
}

/** Expérimentation si elle existe ET si le chercheur courant y a accès, sinon null. */
function experimentation_accessible(string $id): ?array
{
    $exp = experimentation_par_id($id);
    return $exp !== null && acces_experimentation($exp, USER_ID_COURANT) ? $exp : null;
}

function modeles_charges(): array
{
    return db()->query('SELECT * FROM modele_experimentation ORDER BY id_modele')->fetchAll();
}

/**
 * Crée une expérimentation à partir d'un modèle (durée et nombre de sessions par défaut du modèle).
 * Renvoie l'identifiant créé (EXP11, EXP12…).
 */
function ajouter_experimentation(string $titre, string $description, string $idModele, ?string $idEquipe, ?string $debut, ?string $fin): string
{
    $st = db()->prepare('SELECT duree_session_defaut, nb_session_defaut FROM modele_experimentation WHERE id_modele = ?');
    $st->execute([$idModele]);
    $modele = $st->fetch();
    if (!$modele) {
        throw new RuntimeException('Modèle d’expérimentation inconnu.');
    }

    return inserer_avec_id('experimentation', 'id_exp', 'EXP', [
        'titre_exp'                   => $titre,
        'description_exp'             => $description !== '' ? $description : null,
        'statut_exp'                  => statut_selon_dates($debut, $fin),
        'date_creation_exp'           => date('Y-m-d'),
        'date_debut_exp'              => $debut,
        'date_fin_exp'                => $fin,
        'duree_session_min'           => $modele['duree_session_defaut'],
        'nb_sessions'                 => $modele['nb_session_defaut'],
        'inscription_avec_validation' => 'OUI',
        'type_retribution'            => 'aucune',
        'montant_retribution_prevu'   => '0',
        'consentement_requis'         => 'OUI',
        'id_modele'                   => $idModele,
        'id_equipe'                   => $idEquipe,
    ]);
}

/** Paramètres généraux : titre, description, dates, durée, sessions, rétribution, inscription. */
function maj_parametres(string $idExp, array $d): void
{
    db()->prepare(
        'UPDATE experimentation
         SET titre_exp = ?, description_exp = ?, statut_exp = ?, date_debut_exp = ?, date_fin_exp = ?,
             duree_session_min = ?, nb_sessions = ?, inscription_avec_validation = ?,
             type_retribution = ?, montant_retribution_prevu = ?
         WHERE id_exp = ?'
    )->execute([
        $d['titre'], $d['description'], $d['statut'], $d['debut'], $d['fin'],
        $d['duree'], $d['nb_sessions'], $d['inscription'],
        $d['type_retribution'], $d['montant'], $idExp,
    ]);
}

function langues_charges(): array
{
    return db()->query('SELECT id_langue, libelle_langue FROM langue ORDER BY libelle_langue')->fetchAll();
}

/** Identifiants des langues exigées par l'expérimentation (table employer). */
function langues_experimentation(string $idExp): array
{
    $st = db()->prepare('SELECT id_langue FROM employer WHERE id_exp = ?');
    $st->execute([$idExp]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/** Restrictions de participation : âge, genre, lunettes, consentement et langues. */
function maj_restrictions(string $idExp, array $d, array $langues): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'UPDATE experimentation
             SET age_min = ?, age_max = ?, genre_requis = ?, lunettes_requis = ?, consentement_requis = ?
             WHERE id_exp = ?'
        )->execute([$d['age_min'], $d['age_max'], $d['genre'], $d['lunettes'], $d['consentement'], $idExp]);

        $pdo->prepare('DELETE FROM employer WHERE id_exp = ?')->execute([$idExp]);
        $ins = $pdo->prepare('INSERT INTO employer (id_langue, id_exp) VALUES (?, ?)');
        foreach ($langues as $idLangue) {
            $ins->execute([$idLangue, $idExp]);
        }
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
}

function changer_statut_experimentation(string $idExp, string $statut): void
{
    db()->prepare('UPDATE experimentation SET statut_exp = ? WHERE id_exp = ?')->execute([$statut, $idExp]);
}

/** Archive une expérimentation, ou la restaure avec le statut déduit de ses dates. */
function archiver_experimentation(array $exp, bool $archiver): void
{
    $statut = $archiver ? 'archivee' : statut_selon_dates($exp['date_debut_exp'] ?? null, $exp['date_fin_exp'] ?? null);
    changer_statut_experimentation((string) $exp['id_exp'], $statut);
}

/** Supprime définitivement une expérimentation et tout ce qui en dépend (créneaux, inscriptions, documents…). */
function supprimer_experimentation(string $idExp): void
{
    $pdo = db();
    $documents = ressources_chargees($idExp);

    $pdo->beginTransaction();
    try {
        $creneaux = 'SELECT id_creneau FROM creneau WHERE id_exp = ?';

        $st = $pdo->prepare('SELECT DISTINCT id_retribution FROM inscription WHERE id_creneau IN (' . $creneaux . ')');
        $st->execute([$idExp]);
        $retributions = $st->fetchAll(PDO::FETCH_COLUMN);

        $pdo->prepare('DELETE FROM inscription WHERE id_creneau IN (' . $creneaux . ')')->execute([$idExp]);
        $del = $pdo->prepare('DELETE FROM retribution WHERE id_retribution = ?');
        foreach ($retributions as $idRetribution) {
            $del->execute([$idRetribution]);
        }
        $pdo->prepare('DELETE FROM utiliser WHERE id_creneau IN (' . $creneaux . ')')->execute([$idExp]);
        $pdo->prepare('DELETE FROM creneau WHERE id_exp = ?')->execute([$idExp]);
        $pdo->prepare('DELETE FROM destinataire_message WHERE id_message IN (SELECT id_message FROM message_exp WHERE id_exp = ?)')->execute([$idExp]);
        $pdo->prepare('DELETE FROM message_exp WHERE id_exp = ?')->execute([$idExp]);
        $pdo->prepare('DELETE FROM document WHERE id_exp = ?')->execute([$idExp]);
        $pdo->prepare('DELETE FROM employer WHERE id_exp = ?')->execute([$idExp]);
        $pdo->prepare('DELETE FROM participer WHERE id_exp = ?')->execute([$idExp]);
        $pdo->prepare('DELETE FROM experimentation WHERE id_exp = ?')->execute([$idExp]);
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }

    foreach ($documents as $doc) {
        supprimer_fichier_ressource((string) $doc['chemin_fichier']);
    }
}

// ---------------------------------------------------------------------
// Planning : créneaux
// ---------------------------------------------------------------------

/** Créneaux d'une expérimentation, avec le nombre d'inscriptions validées / en attente. */
function creneaux_charges(string $idExp): array
{
    $st = db()->prepare(
        "SELECT c.*,
            (SELECT COUNT(*) FROM inscription i WHERE i.id_creneau = c.id_creneau AND i.statut_inscription = 'validee') AS nb_validees,
            (SELECT COUNT(*) FROM inscription i WHERE i.id_creneau = c.id_creneau AND i.statut_inscription = 'en_attente') AS nb_attente
         FROM creneau c
         WHERE c.id_exp = ?
         ORDER BY c.date_creneau, c.heure_debut"
    );
    $st->execute([$idExp]);
    return $st->fetchAll();
}

function creneau_par_id(string $id, string $idExp): ?array
{
    foreach (creneaux_charges($idExp) as $c) {
        if ($c['id_creneau'] === $id) {
            return $c;
        }
    }
    return null;
}

/**
 * Vérifie les champs d'un créneau (date, heure_debut, heure_fin, places).
 * Renvoie [erreurs, données nettoyées].
 */
function valider_creneau(array $exp): array
{
    $erreurs = [];
    $date  = date_valide(post_texte('date'));
    $debut = heure_valide(post_texte('heure_debut'));
    $fin   = heure_valide(post_texte('heure_fin'));
    $places = filter_var(post_texte('places'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);

    if ($date === null) {
        $erreurs[] = 'La date du créneau n’est pas valide.';
    } else {
        $dDebut = (string) ($exp['date_debut_exp'] ?? '');
        $dFin = (string) ($exp['date_fin_exp'] ?? '');
        if (($dDebut !== '' && $date < $dDebut) || ($dFin !== '' && $date > $dFin)) {
            $erreurs[] = 'La date doit être comprise entre le début et la fin de l’expérimentation (' . date_fr($dDebut) . ' – ' . date_fr($dFin) . ').';
        }
    }
    if ($debut === null || $fin === null) {
        $erreurs[] = 'Les heures de début et de fin sont obligatoires.';
    } elseif ($fin <= $debut) {
        $erreurs[] = 'L’heure de fin doit être après l’heure de début.';
    }
    if ($places === false) {
        $erreurs[] = 'Le nombre de places doit être un entier entre 1 et 999.';
    }
    return [$erreurs, ['date' => $date, 'debut' => $debut, 'fin' => $fin, 'places' => $places === false ? 1 : $places]];
}

function ajouter_creneau(string $idExp, array $d, string $idUti): string
{
    return inserer_avec_id('creneau', 'id_creneau', 'C', [
        'date_creneau'            => $d['date'],
        'heure_debut'             => $d['debut'],
        'heure_fin'               => $d['fin'],
        'nb_places'               => $d['places'],
        'est_annule'              => 'NON',
        'date_validation_creneau' => date('Y-m-d'),
        'id_utilisateur'          => $idUti,
        'id_exp'                  => $idExp,
    ]);
}

/** Modifie un créneau ; renvoie un message d'erreur ou null. */
function modifier_creneau(array $creneau, array $d): ?string
{
    if ($d['places'] < (int) $creneau['nb_validees']) {
        return 'Ce créneau compte déjà ' . $creneau['nb_validees'] . ' inscription(s) validée(s) : le nombre de places ne peut pas être inférieur.';
    }
    db()->prepare('UPDATE creneau SET date_creneau = ?, heure_debut = ?, heure_fin = ?, nb_places = ? WHERE id_creneau = ? AND id_exp = ?')
        ->execute([$d['date'], $d['debut'], $d['fin'], $d['places'], $creneau['id_creneau'], $creneau['id_exp']]);
    return null;
}

/** Supprime un créneau sans inscription ; renvoie un message d'erreur ou null. */
function supprimer_creneau(array $creneau): ?string
{
    $pdo = db();
    $st = $pdo->prepare('SELECT COUNT(*) FROM inscription WHERE id_creneau = ?');
    $st->execute([$creneau['id_creneau']]);
    if ((int) $st->fetchColumn() > 0) {
        return 'Ce créneau a des inscriptions : annulez-le plutôt que de le supprimer.';
    }
    $pdo->prepare('DELETE FROM utiliser WHERE id_creneau = ?')->execute([$creneau['id_creneau']]);
    $pdo->prepare('DELETE FROM creneau WHERE id_creneau = ? AND id_exp = ?')->execute([$creneau['id_creneau'], $creneau['id_exp']]);
    return null;
}

/**
 * Annule un créneau : les inscriptions en attente ou validées passent à « annulée »
 * et les participants concernés sont prévenus. Renvoie le nombre de participants prévenus.
 */
function annuler_creneau(array $creneau, string $idUti): int
{
    $pdo = db();
    $st = $pdo->prepare("SELECT id_utilisateur FROM inscription WHERE id_creneau = ? AND statut_inscription IN ('validee', 'en_attente')");
    $st->execute([$creneau['id_creneau']]);
    $participants = $st->fetchAll(PDO::FETCH_COLUMN);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE creneau SET est_annule = 'OUI' WHERE id_creneau = ?")->execute([$creneau['id_creneau']]);
        $pdo->prepare("UPDATE inscription SET statut_inscription = 'annulee' WHERE id_creneau = ? AND statut_inscription IN ('validee', 'en_attente')")
            ->execute([$creneau['id_creneau']]);
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }

    return envoyer_message(
        (string) $creneau['id_exp'], $idUti, 'Créneau annulé',
        'Le créneau du ' . jour_fr($creneau['date_creneau']) . ' de ' . heure_fr($creneau['heure_debut']) . ' à ' . heure_fr($creneau['heure_fin'])
        . ' est annulé. Votre inscription à ce créneau est annulée.',
        $participants
    );
}

function rouvrir_creneau(array $creneau): void
{
    db()->prepare("UPDATE creneau SET est_annule = 'NON' WHERE id_creneau = ?")->execute([$creneau['id_creneau']]);
}

// ---------------------------------------------------------------------
// Inscriptions
// ---------------------------------------------------------------------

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

// ---------------------------------------------------------------------
// Suivi du déroulement (présence, incidents)
// ---------------------------------------------------------------------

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

// ---------------------------------------------------------------------
// Rétributions
// ---------------------------------------------------------------------

/** Attribue la rétribution prévue à un participant présent. Renvoie un message d'erreur ou null. */
function attribuer_retribution(string $id, array $exp): ?string
{
    $type = (string) ($exp['type_retribution'] ?? 'aucune');
    if ($type === '' || $type === 'aucune') {
        return 'Cette expérimentation n’est pas rétribuée.';
    }
    $ins = inscription_par_id($id, (string) $exp['id_exp']);
    if ($ins === null || $ins['statut_inscription'] !== 'validee' || $ins['est_present'] !== 'OUI') {
        return 'La participation effective doit d’abord être validée dans l’onglet Suivi.';
    }
    if (($ins['date_attribution'] ?? '') !== '' && $ins['date_attribution'] !== null) {
        return nom_participant($ins) . ' : rétribution déjà attribuée.';
    }
    $coupon = $type === 'bon_achat' ? 'COUPON-' . strtoupper(bin2hex(random_bytes(4))) : null;
    db()->prepare('UPDATE retribution SET montant_verse = ?, code_coupon = ?, date_attribution = ? WHERE id_retribution = ?')
        ->execute([(string) ($exp['montant_retribution_prevu'] ?? '0'), $coupon, date('Y-m-d'), $ins['id_retribution']]);
    return null;
}

/** Déclenche l'envoi d'une rétribution attribuée (le participant est notifié). */
function envoyer_retribution(string $id, array $exp): ?string
{
    $ins = inscription_par_id($id, (string) $exp['id_exp']);
    if ($ins === null || ($ins['date_attribution'] ?? '') === '' || $ins['date_attribution'] === null) {
        return 'La rétribution doit d’abord être attribuée.';
    }
    if (($ins['date_envoi'] ?? '') !== '' && $ins['date_envoi'] !== null) {
        return nom_participant($ins) . ' : rétribution déjà envoyée.';
    }
    db()->prepare('UPDATE retribution SET date_envoi = ? WHERE id_retribution = ?')->execute([date('Y-m-d'), $ins['id_retribution']]);

    $texte = 'Votre rétribution pour « ' . $exp['titre_exp'] . ' » est envoyée (' . (EXP_TYPES_RETRIBUTION[$exp['type_retribution']] ?? $exp['type_retribution']);
    if ((string) $ins['montant_verse'] !== '' && (string) $ins['montant_verse'] !== '0') {
        $texte .= ', ' . $ins['montant_verse'];
    }
    $texte .= ').';
    if (($ins['code_coupon'] ?? '') !== '' && $ins['code_coupon'] !== null) {
        $texte .= ' Code du bon d’achat : ' . $ins['code_coupon'] . '.';
    }
    envoyer_message((string) $exp['id_exp'], USER_ID_COURANT, 'Rétribution envoyée', $texte, [$ins['id_utilisateur']]);
    return null;
}

// ---------------------------------------------------------------------
// Messages et notifications
// ---------------------------------------------------------------------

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

// ---------------------------------------------------------------------
// Statistiques
// ---------------------------------------------------------------------

/** Chiffres clés d'une expérimentation : inscriptions, participation, rétributions, profils. */
function statistiques_experimentation(string $idExp): array
{
    $inscriptions = inscriptions_charges($idExp);
    $creneaux = creneaux_charges($idExp);

    $s = [
        'inscriptions' => count($inscriptions),
        'validees' => 0, 'en_attente' => 0, 'refusees' => 0, 'annulees' => 0,
        'creneaux' => count($creneaux), 'creneaux_annules' => 0, 'places' => 0,
        'presents' => 0, 'absents' => 0, 'a_renseigner' => 0, 'incidents' => 0,
        'attribuees' => 0, 'envoyees' => 0, 'montant_total' => 0.0,
        'age_moyen' => null, 'ages' => ['18-24 ans' => 0, '25-34 ans' => 0, '35-49 ans' => 0, '50 ans et plus' => 0, 'Âge inconnu' => 0],
        'genres' => ['Femmes' => 0, 'Hommes' => 0, 'Autre / non renseigné' => 0],
        'langues' => [],
        'participants' => 0,
    ];
    foreach ($creneaux as $c) {
        if ($c['est_annule'] === 'OUI') {
            $s['creneaux_annules']++;
        } else {
            $s['places'] += (int) $c['nb_places'];
        }
    }

    $participants = [];
    $sommeAges = 0;
    $nbAges = 0;
    foreach ($inscriptions as $i) {
        match ($i['statut_inscription']) {
            'validee' => $s['validees']++,
            'en_attente' => $s['en_attente']++,
            'refusee' => $s['refusees']++,
            'annulee' => $s['annulees']++,
            default => null,
        };
        if (($i['commentaire_incident'] ?? '') !== '' && $i['commentaire_incident'] !== null) {
            $s['incidents']++;
        }
        if ($i['statut_inscription'] !== 'validee') {
            continue;
        }
        if ($i['est_present'] === 'OUI') {
            $s['presents']++;
        } elseif ($i['est_present'] === 'NON') {
            $s['absents']++;
        } else {
            $s['a_renseigner']++;
        }
        if (($i['date_attribution'] ?? '') !== '' && $i['date_attribution'] !== null) {
            $s['attribuees']++;
            $s['montant_total'] += (float) str_replace(',', '.', (string) $i['montant_verse']);
        }
        if (($i['date_envoi'] ?? '') !== '' && $i['date_envoi'] !== null) {
            $s['envoyees']++;
        }
        $participants[$i['id_utilisateur']] = $i; // un participant n'est compté qu'une fois dans les profils
    }

    foreach ($participants as $p) {
        $age = age_depuis($p['date_naissance']);
        if ($age === null) {
            $s['ages']['Âge inconnu']++;
        } else {
            $sommeAges += $age;
            $nbAges++;
            $tranche = $age < 25 ? '18-24 ans' : ($age < 35 ? '25-34 ans' : ($age < 50 ? '35-49 ans' : '50 ans et plus'));
            $s['ages'][$tranche]++;
        }
        $s['genres'][$p['genre'] === 'F' ? 'Femmes' : ($p['genre'] === 'M' ? 'Hommes' : 'Autre / non renseigné')]++;
    }
    $s['participants'] = count($participants);
    $s['age_moyen'] = $nbAges > 0 ? round($sommeAges / $nbAges, 1) : null;

    if ($participants) {
        $marques = implode(', ', array_fill(0, count($participants), '?'));
        $st = db()->prepare(
            "SELECT l.libelle_langue, COUNT(DISTINCT p.id_utilisateur) AS n
             FROM parler p JOIN langue l ON l.id_langue = p.id_langue
             WHERE p.id_utilisateur IN ($marques)
             GROUP BY l.id_langue, l.libelle_langue ORDER BY n DESC, l.libelle_langue"
        );
        $st->execute(array_keys($participants));
        foreach ($st->fetchAll() as $ligne) {
            $s['langues'][$ligne['libelle_langue']] = (int) $ligne['n'];
        }
    }

    $s['taux_remplissage'] = $s['places'] > 0 ? round($s['validees'] * 100 / $s['places']) : null;
    $s['taux_participation'] = ($s['presents'] + $s['absents']) > 0 ? round($s['presents'] * 100 / ($s['presents'] + $s['absents'])) : null;
    return $s;
}

// ---------------------------------------------------------------------
// Profil, compteurs de la liste et notifications du chercheur
// ---------------------------------------------------------------------

/** Utilisateur connecté (le mot de passe n'est jamais lu). */
function utilisateur_courant(): ?array
{
    $st = db()->prepare(
        'SELECT id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur, role_utilisateur,
                date_creation_compte, compte_actif
         FROM utilisateur WHERE id_utilisateur = ?'
    );
    $st->execute([USER_ID_COURANT]);
    $ligne = $st->fetch();
    return $ligne === false ? null : $ligne;
}

/** Pour chaque expérimentation : nombre de créneaux et d'inscriptions en attente (id_exp => [...]). */
function compteurs_experimentations(array $ids): array
{
    $compteurs = [];
    foreach ($ids as $id) {
        $compteurs[$id] = ['creneaux' => 0, 'en_attente' => 0];
    }
    if (!$ids) {
        return $compteurs;
    }
    $marques = implode(', ', array_fill(0, count($ids), '?'));
    $st = db()->prepare(
        "SELECT c.id_exp, COUNT(DISTINCT c.id_creneau) AS nb_creneaux,
                COUNT(DISTINCT CASE WHEN i.statut_inscription = 'en_attente' THEN i.id_inscription END) AS nb_attente
         FROM creneau c LEFT JOIN inscription i ON i.id_creneau = c.id_creneau
         WHERE c.id_exp IN ($marques) GROUP BY c.id_exp"
    );
    $st->execute(array_values($ids));
    foreach ($st->fetchAll() as $l) {
        $compteurs[$l['id_exp']] = ['creneaux' => (int) $l['nb_creneaux'], 'en_attente' => (int) $l['nb_attente']];
    }
    return $compteurs;
}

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
