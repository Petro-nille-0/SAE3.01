<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

// Affiche un champ de formulaire (input ou textarea) dans la boîte .valeur
function champ_formulaire(string $nom, string $label, string $valeur, string $type = 'text', bool $requis = false, bool $multiligne = false): void
{
    $id = 'champ-' . $nom;

    echo '<div class="div-5">',
         '<label class="text-wrapper-5" for="', e($id), '">', e($label), $requis ? ' *' : '', '</label>',
         '<div class="valeur">';
    if ($multiligne) {
        echo '<textarea class="text-wrapper-6" id="', e($id), '" name="', e($nom), '" rows="4" maxlength="2000">', e($valeur), '</textarea>';
    } else {
        echo '<input class="text-wrapper-6" type="', e($type), '" id="', e($id), '" name="', e($nom), '" value="', e($valeur), '"',
             $type === 'text' ? ' maxlength="' . EXP_TITRE_MAX . '"' : '',
             $requis ? ' required' : '', '>';
    }
    echo '</div></div>';
}

// Vérifie une date saisie (AAAA-MM-JJ) ; renvoie null si elle est vide ou invalide
function date_saisie(string $valeur): ?string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valeur, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return $valeur;
}

// Création d'une expérimentation
$saisie  = ['titre' => '', 'description' => '', 'date_debut' => '', 'date_fin' => ''];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'creer_exp') {
    foreach ($saisie as $cle => $_) {
        $saisie[$cle] = is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    }

    if ($saisie['titre'] === '') {
        $erreurs[] = 'Le titre est obligatoire.';
    } elseif (mb_strlen($saisie['titre']) > EXP_TITRE_MAX) {
        $erreurs[] = 'Le titre ne doit pas dépasser ' . EXP_TITRE_MAX . ' caractères.';
    }
    if (mb_strlen($saisie['description']) > 2000) {
        $erreurs[] = 'La description ne doit pas dépasser 2000 caractères.';
    }

    $debut = $saisie['date_debut'] !== '' ? date_saisie($saisie['date_debut']) : null;
    $fin   = $saisie['date_fin'] !== '' ? date_saisie($saisie['date_fin']) : null;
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
            $nouvelle = ajouter_experimentation($saisie['titre'], $saisie['description'], $debut, $fin);
            // Redirection : évite de recréer l'expérimentation si la page est rechargée
            header('Location: experimentations.php?cree=' . rawurlencode($nouvelle['id_exp']));
            exit;
        } catch (Throwable $ex) {
            $erreurs[] = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible d’enregistrer l’expérimentation.';
        }
    }
}

// Liste des expérimentations
$experimentations = [];
$erreurListe = null;
try {
    $experimentations = experimentations_chargees();
} catch (Throwable $ex) {
    $erreurListe = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger les expérimentations.';
}

// Message de confirmation après une création
$confirmation = null;
if (isset($_GET['cree']) && is_string($_GET['cree'])) {
    foreach ($experimentations as $x) {
        if ($x['id_exp'] === $_GET['cree']) {
            $confirmation = 'L’expérimentation « ' . $x['titre_exp'] . ' » a été créée.';
            break;
        }
    }
}

$nb = count($experimentations);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Expérimentations</title>
    <link rel="stylesheet" href="globals.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="style_experimentation.css?v=<?= (int) @filemtime(__DIR__ . '/style_experimentation.css') ?>">
    <link rel="stylesheet" href="style-liste.css?v=<?= (int) @filemtime(__DIR__ . '/style-liste.css') ?>">
    <link rel="stylesheet" href="navigation.css?v=<?= (int) @filemtime(__DIR__ . '/navigation.css') ?>">
</head>

<body data-collection-1-mode="<?= e($theme) ?>">
    <div class="page-exprimentation page-liste">
        <?php barre_laterale($img); ?>
        <a class="bascule-theme" href="<?= e(url_theme($themeAutre)) ?>" title="Changer de thème"><img class="clair-sombre" src="<?= e($img['theme']) ?>" alt="mode clair/sombre"/></a>
        <div class="arborescence"><a class="nav-lien" href="projets_membre.php">Tableau de bord</a>  ›  Listes des projets</div>

        <div class="contenu">
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre">Expérimentations</div>
                </div>
                <p class="informations">
                    <?= $nb === 0 ? 'Aucune expérimentation' : $nb . ($nb > 1 ? ' expérimentations' : ' expérimentation') ?>
                </p>
                <div class="div">
                    <a href="#nouvelle" class="div-wrapper-3"><div class="text-wrapper-2">Nouvelle expérimentation</div></a>
                </div>
            </div>

            <?php if ($confirmation): ?>
            <div class="div-6" role="status">
                <div class="texte"><div class="text-wrapper-7 message-ok"><?= e($confirmation) ?></div></div>
            </div>
            <?php endif; ?>

            <div class="colonnes">
                <!--Liste-->
                <div class="div-2 colonne-liste">
                    <div class="div-3">
                        <div class="text-wrapper-3">Toutes les expérimentations</div>

                        <?php if ($erreurListe): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreurListe) ?></div>
                        <?php elseif (!$experimentations): ?>
                        <div class="text-wrapper-4">Aucune expérimentation pour le moment. Créez la première avec le formulaire.</div>
                        <?php endif; ?>

                        <?php foreach ($experimentations as $x):
                            $dates = '';
                            if (!empty($x['date_debut_exp']) && !empty($x['date_fin_exp'])) {
                                $dates = 'du ' . date_fr($x['date_debut_exp']) . ' au ' . date_fr($x['date_fin_exp']);
                            } elseif (!empty($x['date_debut_exp'])) {
                                $dates = 'à partir du ' . date_fr($x['date_debut_exp']);
                            } elseif (!empty($x['date_fin_exp'])) {
                                $dates = 'jusqu’au ' . date_fr($x['date_fin_exp']);
                            }
                            $detail = implode(' · ', array_filter([(string) ($x['statut_exp'] ?? ''), $dates]));
                            $resume = trim((string) ($x['description_exp'] ?? ''));
                        ?>
                        <div class="div-6">
                            <div class="texte">
                                <div class="text-wrapper-7"><?= e($x['titre_exp']) ?></div>
                                <?php if ($detail !== ''): ?>
                                <div class="text-wrapper-4"><?= e($detail) ?></div>
                                <?php endif; ?>
                                <?php if ($resume !== ''): ?>
                                <div class="text-wrapper-4"><?= e(mb_strimwidth($resume, 0, 120, '…')) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="actions">
                                <a href="<?= e(lien_projet('projets_membre.php', (string) $x['id_exp'])) ?>" class="div-wrapper-2"><div class="text-wrapper-2">Ouvrir</div></a>
                                <a href="<?= e(lien_projet('experimentation_membre.php', (string) $x['id_exp'])) ?>" class="div-wrapper-2"><div class="text-wrapper-2">Informations</div></a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!--Création-->
                <form class="div-2 colonne-formulaire" id="nouvelle" method="post" action="experimentations.php#nouvelle">
                    <div class="div-3">
                        <div class="text-wrapper-3">Nouvelle expérimentation</div>
                        <div class="text-wrapper-4">Les champs marqués d’une * sont obligatoires. Vous pourrez compléter les autres paramètres ensuite.</div>

                        <?php foreach ($erreurs as $erreur): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreur) ?></div>
                        <?php endforeach; ?>

                        <input type="hidden" name="action" value="creer_exp">
                        <?php
                        champ_formulaire('titre', 'Titre', $saisie['titre'], 'text', true);
                        champ_formulaire('description', 'Description', $saisie['description'], 'text', false, true);
                        ?>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('date_debut', 'Date de début', $saisie['date_debut'], 'date');
                            champ_formulaire('date_fin', 'Date de fin', $saisie['date_fin'], 'date');
                            ?>
                        </div>
                        <div class="div">
                            <button type="submit" class="div-wrapper-3 bouton-submit"><span class="text-wrapper-2">Créer l’expérimentation</span></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>