<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

//Calendrier
$moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$annee = 2027;
$mois = 1;

if (isset($_GET['mois']) && is_string($_GET['mois']) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $_GET['mois'], $m)) {
    $annee = (int) $m[1];
    $mois = (int) $m[2];
}

$premier = new DateTimeImmutable(sprintf('%04d-%02d-01', $annee, $mois));
$decalage = (int) $premier->format('N') - 1;
$debutGrille = $premier->modify("-{$decalage} days");
$jours = [];

for ($i = 0; $i < 42; $i++) {
    $d = $debutGrille->modify("+{$i} days");
    $jours[] = [
        'num'      => (int) $d->format('j'),
        'dansMois' => $d->format('Y-m') === $premier->format('Y-m'),
    ];
}
$titreMois = $moisFr[$mois - 1] . ' ' . $annee;

//Livrables : le plus récent document de l'expérimentation (table DOCUMENT)
$importes = ressources_chargees($projet['id']);
$dernier = $importes ? ressource_vers_ligne(end($importes)) : null;
$livrable = $dernier ?? ['nom' => 'Livrable.pdf', 'desc' => 'Description du livrable', 'url' => null, 'id' => ''];

$alerte = [
    'nom'     => 'Rapport_d’avancement.pdf',
    'message' => 'Vous avez du retard sur la tâche “Tache 1”, liée au projet “Expérience 2”',
];

$tache = [
    'titre'  => 'Tâche 1',
    'statut' => 'en cours de réalisation',
    'membre' => '[user]',
];

//Ordre et classes CSS des jours de la semaine
$semaine = ['lundi' => 'lun.', 'mardi' => 'mar.', 'mercredi' => 'mer.', 'jeudi' => 'jeu.', 'vendredi' => 'ven.', 'samedi' => 'sam.', 'dimanche' => 'dim.'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= e($projet['titre']) ?> – Projet</title>
    <link rel="stylesheet" href="globals.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="style-projets.css?v=<?= (int) @filemtime(__DIR__ . '/style-projets.css') ?>">
    <link rel="stylesheet" href="navigation.css?v=<?= (int) @filemtime(__DIR__ . '/navigation.css') ?>">
</head>

<body data-collection-1-mode="<?= e($theme) ?>">
    <div class="page-projets-membre">
        <?php barre_laterale($img); ?>
        <a class="bascule-theme" href="<?= e(url_theme($themeAutre)) ?>" title="Changer de thème"><img class="clair-sombre" src="<?= e($img['theme']) ?>" alt="mode clair/sombre"/></a>

        <div class="fil-dariane">
            <div class="text-wrapper-11"><a class="nav-lien" href="<?= e(lien_projet('projets_membre.php', $projet['id'])) ?>">Tableau de bord</a></div>
            <div class="chevron-right"><img class="vector" src="img/image.svg" alt="" /></div>
            <div class="text-wrapper-11"><a class="nav-lien" href="experimentations.php">Listes des projets</a></div>
            <div class="chevron-right"><img class="vector" src="img/vector.svg" alt="" /></div>
            <a href="<?= e(lien_projet('experimentation_membre.php', $projet['id'])) ?>">
                <p class="projet"><span class="span"><?= e($projet['titre']) ?></span></p>
            </a>
        </div>

        <main class="contenu-projet">
            <div class="entete-projet">
                <div class="text-wrapper"><?= e($projet['titre']) ?></div>
                <a class="group-8 nav-lien" href="<?= e(lien_projet('experimentation_membre.php', $projet['id'])) ?>">
                    <p class="texte-3">Accéder aux informations du projet</p>
                </a>
            </div>

            <div class="colonnes-projet">
                <!--Colonne gauche : calendrier-->
                <section class="colonne-calendrier">
                    <div class="titre-calendrier">
                        <div class="text-wrapper-2">Calendrier du projet :</div>
                        <img class="akar-icons-info" src="img/akar-icons-info.svg" alt="" />
                    </div>
                    <div class="element">
                        <div class="title"><?= e($titreMois) ?></div>
                        <?php foreach ($semaine as $classe => $libelle): ?>
                        <div class="<?= e($classe) ?>"><?= e($libelle) ?></div>
                        <?php endforeach; ?>
                        <?php foreach ($jours as $i => $j): ?>
                        <div class="<?= $i === 0 ? 'jour' : 'jour-' . ($i + 1) ?><?= $j['dansMois'] ? '' : ' jour-hors-mois' ?>"><?= (int) $j['num'] ?></div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!--Colonne droite : cartes-->
                <section class="colonne-cartes">
                    <div class="group">
                        <div class="group-2">
                            <div class="text-wrapper-3">Livrables du projet récents</div>
                            <a class="texte-wrapper nav-lien" href="<?= e(lien_projet('experimentation_membre.php', $projet['id'])) ?>#ressources">
                                <p class="texte">Accéder à tous les livrables</p>
                            </a>
                        </div>
                        <div class="group-3">
                            <div class="text-wrapper-4">
                                <?php if ($livrable['url']): ?>
                                <a class="nav-lien" href="<?= e($livrable['url']) ?>" target="_blank" rel="noopener"><?= e($livrable['nom']) ?></a>
                                <?php else: ?>
                                <?= e($livrable['nom']) ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-wrapper-5"><?= e($livrable['desc']) ?></div>
                        </div>
                        <div class="group-4">
                            <div class="text-wrapper-6"><?= e($alerte['nom']) ?></div>
                            <p class="p"><?= e($alerte['message']) ?></p>
                        </div>
                    </div>

                    <div class="group-wrapper">
                        <p class="text-wrapper-7">Liste des tâches à réaliser</p>
                        <a class="div-wrapper nav-lien" href="#">
                            <p class="texte-2">Accéder à l’onglet des tâches</p>
                        </a>
                    </div>

                    <div class="group-6">
                        <div class="group-7">
                            <div class="text-wrapper-8"><?= e($tache['titre']) ?> :</div>
                            <p class="text-wrapper-9">La tâche “<?= e($tache['titre']) ?>”, est <?= e($tache['statut']) ?></p>
                        </div>
                        <p class="text-wrapper-10">Concerne le membre : <?= e($tache['membre']) ?></p>
                    </div>
                </section>
            </div>
        </main>
    </div>
</body>

</html>