<?php
declare(strict_types=1);

// Modèle « Créneau » : planning d'une expérimentation.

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
