<?php
declare(strict_types=1);

$utilisateur = utilisateur_courant();
$equipes = [];
$experimentations = [];
$erreur = null;
try {
    $equipes = db()->prepare(
        'SELECT eq.id_equipe, eq.nom_equipe, lab.nom_labo, lab.sigle_labo
         FROM composer_ c
         JOIN equipe eq ON eq.id_equipe = c.id_equipe
         LEFT JOIN laboratoire_ lab ON lab.id_labo = eq.id_labo
         WHERE c.id_utilisateur = ? ORDER BY eq.id_equipe'
    );
    $equipes->execute([USER_ID_COURANT]);
    $equipes = $equipes->fetchAll();
    $experimentations = experimentations_chargees(USER_ID_COURANT);
} catch (Throwable $ex) {
    $erreur = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger le profil.';
}

// Expérimentations par équipe et par statut
$parEquipe = [];
$actives = 0;
$archivees = 0;
foreach ($experimentations as $x) {
    $x['statut_exp'] === 'archivee' ? $archivees++ : $actives++;
    $parEquipe[(string) $x['id_equipe']][] = $x;
}

require VIEWS_DIR . '/pages/profil.php';
