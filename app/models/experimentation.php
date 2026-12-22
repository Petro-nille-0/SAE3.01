<?php
declare(strict_types=1);

// Modèle « Expérimentation » : lecture, création, paramètres, restrictions, statut,
// archivage, suppression, droits d'accès et compteurs de la liste.

const EXP_TITRE_MAX = 50;  // titre_exp : varchar(50)

const EXP_DESC_MAX  = 50;  // description_exp : varchar(50) (voir migration.sql pour l'agrandir)

const EXP_STATUTS = [
    'planifiee' => 'Planifiée',
    'en_cours'  => 'En cours',
    'terminee'  => 'Terminée',
    'archivee'  => 'Archivée',
];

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
