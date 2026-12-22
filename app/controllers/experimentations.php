<?php
declare(strict_types=1);

$equipes = equipes_utilisateur(USER_ID_COURANT);
$modeles = modeles_charges();
$saisie  = ['titre' => '', 'description' => '', 'id_modele' => '', 'id_equipe' => $equipes[0]['id_equipe'] ?? '', 'date_debut' => '', 'date_fin' => ''];
$erreurs = [];
$afficheArchives = isset($_GET['archives']) && $_GET['archives'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');

    // ----- Création à partir d'un modèle -----
    if ($action === 'creer_exp') {
        foreach ($saisie as $cle => $_) {
            $saisie[$cle] = post_texte($cle);
        }
        if ($saisie['titre'] === '') {
            $erreurs[] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($saisie['titre']) > EXP_TITRE_MAX) {
            $erreurs[] = 'Le titre ne doit pas dépasser ' . EXP_TITRE_MAX . ' caractères.';
        }
        if (mb_strlen($saisie['description']) > EXP_DESC_MAX) {
            $erreurs[] = 'La description ne doit pas dépasser ' . EXP_DESC_MAX . ' caractères.';
        }
        if (!in_array($saisie['id_modele'], array_column($modeles, 'id_modele'), true)) {
            $erreurs[] = 'Choisissez un modèle d’expérimentation.';
        }
        $idEquipe = null;
        if ($equipes) {
            if (!in_array($saisie['id_equipe'], array_column($equipes, 'id_equipe'), true)) {
                $erreurs[] = 'Choisissez une équipe.';
            } else {
                $idEquipe = $saisie['id_equipe'];
            }
        }
        $debut = $saisie['date_debut'] !== '' ? date_valide($saisie['date_debut']) : null;
        $fin   = $saisie['date_fin'] !== '' ? date_valide($saisie['date_fin']) : null;
        if ($saisie['date_debut'] !== '' && $debut === null) {
            $erreurs[] = 'La date de début n’est pas valide.';
        }
        if ($saisie['date_fin'] !== '' && $fin === null) {
            $erreurs[] = 'La date de fin n’est pas valide.';
        }
        if ($debut !== null && $fin !== null && $fin < $debut) {
            $erreurs[] = 'La date de fin doit être après la date de début.';
        }

        if (!$erreurs) {
            try {
                $nouvelle = ajouter_experimentation($saisie['titre'], $saisie['description'], $saisie['id_modele'], $idEquipe, $debut, $fin);
                flash('ok', 'L’expérimentation « ' . $saisie['titre'] . ' » a été créée. Complétez ses paramètres ci-dessous.');
                rediriger(lien_projet('experimentation_membre.php', $nouvelle));
            } catch (Throwable $ex) {
                $erreurs[] = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible d’enregistrer l’expérimentation.';
            }
        }
    }

    // ----- Archivage / restauration / suppression -----
    if (in_array($action, ['archiver', 'desarchiver', 'supprimer'], true)) {
        $exp = experimentation_accessible(post_id('id'));
        if ($exp === null) {
            flash('erreur', 'Expérimentation introuvable.');
        } else {
            try {
                if ($action === 'supprimer') {
                    supprimer_experimentation((string) $exp['id_exp']);
                    flash('ok', 'L’expérimentation « ' . $exp['titre_exp'] . ' » a été supprimée.');
                } else {
                    archiver_experimentation($exp, $action === 'archiver');
                    flash('ok', 'L’expérimentation « ' . $exp['titre_exp'] . ($action === 'archiver' ? ' » a été archivée.' : ' » a été restaurée.'));
                }
            } catch (Throwable $ex) {
                flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.');
            }
        }
        rediriger('experimentations.php' . ($afficheArchives ? '?archives=1' : ''));
    }
}

// ----- Liste -----
$actives = [];
$archivees = [];
$erreurListe = null;
try {
    foreach (experimentations_chargees(USER_ID_COURANT) as $x) {
        if ($x['statut_exp'] === 'archivee') {
            $archivees[] = $x;
        } else {
            $actives[] = $x;
        }
    }
} catch (Throwable $ex) {
    $erreurListe = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger les expérimentations.';
}
$affichees = $afficheArchives ? $archivees : $actives;
$compteurs = [];
try {
    $compteurs = compteurs_experimentations(array_column($affichees, 'id_exp'));
} catch (Throwable $ex) {
    $compteurs = [];
}

// Aperçu des valeurs du modèle choisi
$infosModeles = [];
foreach ($modeles as $m) {
    $infosModeles[$m['id_modele']] = ($m['description_modele'] ? $m['description_modele'] . ' — ' : '')
        . 'Durée par défaut : ' . duree_minutes($m['duree_session_defaut']) . ', ' . $m['nb_session_defaut'] . ' session(s).';
}

require VIEWS_DIR . '/pages/experimentations.php';
