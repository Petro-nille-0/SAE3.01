<?php
declare(strict_types=1);

require __DIR__ . '/commun.php';

/* ------------------------------------------------------------------
 * Page « Projet » – vue Membre de l’équipe (calendrier, livrables, tâches)
 * Les données ci-dessous sont des valeurs de démonstration : remplacez-les
 * par vos requêtes SQL (PDO) ou votre modèle.
 * ------------------------------------------------------------------ */

// --- Calendrier : mois affiché (?mois=2027-02), janvier 2027 par défaut ---
$moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$annee = 2027;
$mois = 1;
if (isset($_GET['mois']) && is_string($_GET['mois']) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $_GET['mois'], $m)) {
    $annee = (int) $m[1];
    $mois = (int) $m[2];
}
$premier = new DateTimeImmutable(sprintf('%04d-%02d-01', $annee, $mois));
$decalage = (int) $premier->format('N') - 1;               // 0 = le mois commence un lundi
$debutGrille = $premier->modify("-{$decalage} days");
$jours = [];
for ($i = 0; $i < 42; $i++) {                              // 6 semaines affichées
    $d = $debutGrille->modify("+{$i} days");
    $jours[] = [
        'num'      => (int) $d->format('j'),
        'dansMois' => $d->format('Y-m') === $premier->format('Y-m'),
    ];
}
$titreMois = $moisFr[$mois - 1] . ' ' . $annee;

// --- Livrables : le plus récent fichier importé sur la page « Expérience » ---
$importes = ressources_chargees();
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

// Ordre et classes CSS des jours de la semaine
$semaine = ['lundi' => 'lun.', 'mardi' => 'mar.', 'mercredi' => 'mer.', 'jeudi' => 'jeu.', 'vendredi' => 'ven.', 'samedi' => 'sam.', 'dimanche' => 'dim.'];

$menu = [
    ['label' => 'Tableau de bord', 'img' => $img['dashboard'],     'url' => 'projets_membre.php', 'classe' => 'texte-4', 'ligne' => 'img/line-2-3.svg'],
    ['label' => 'Mon profil',      'img' => $img['profil'],        'url' => '#',           'classe' => 'texte-4', 'ligne' => 'img/line-2-2.svg'],
    ['label' => 'Notifications',   'img' => $img['notifications'], 'url' => '#',           'classe' => 'texte-5', 'ligne' => 'img/line-2.svg'],
];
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
    <?php if (!is_file(__DIR__ . '/style-projets.css')): ?>
    <p style="position:fixed;top:0;left:0;right:0;z-index:9999;margin:0;padding:10px 14px;background:#fff3cd;color:#000;font:15px Arial,sans-serif">
        Fichier <strong>style-projets.css</strong> introuvable dans <?= e(__DIR__) ?> : renommez le CSS exporté de la page projets
        (l’ancien « style.css ») en <strong>style-projets.css</strong>.
    </p>
    <?php endif; ?>
    <div class="page-projets-membre">
        <div class="rectangle"></div>
        <div class="text-wrapper"><?= e($projet['titre']) ?></div>
        <div class="div"></div>
        <div class="text-wrapper-2">Calendrier du projet :</div>
        <div class="group">
            <div class="group-2">
                <div class="rectangle-2"></div>
                <div class="text-wrapper-3">Livrables du projet récents</div>
                <a class="texte-wrapper nav-lien" href="experimentation_membre.php#ressources">
                    <p class="texte">Accéder à tous les livrables</p>
                </a>
            </div>
            <div class="group-3">
                <div class="rectangle-3"></div>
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
                <div class="rectangle-3"></div>
                <div class="rectangle-3"></div>
                <div class="text-wrapper-6"><?= e($alerte['nom']) ?></div>
                <p class="p"><?= e($alerte['message']) ?></p>
            </div>
        </div>
        <div class="group-wrapper">
            <div class="group-5">
                <div class="rectangle-4"></div>
                <p class="text-wrapper-7">Liste des tâches à réaliser</p>
            </div>
        </div>
        <a class="div-wrapper nav-lien" href="#">
            <p class="texte-2">Accéder à l’onglet des tâches</p>
        </a>
        <a class="nav-lien" href="?theme=<?= e($themeAutre) ?>" title="Changer de thème"><img class="clair-sombre" src="<?= e($img['theme']) ?>" alt="mode clair/sombre"/></a>
        <div class="ellipse"></div>
        <div class="group-6">
            <div class="group-7">
                <div class="rectangle-3"></div>
                <div class="text-wrapper-8"><?= e($tache['titre']) ?> :</div>
                <p class="text-wrapper-9">La tâche “<?= e($tache['titre']) ?>”, est <?= e($tache['statut']) ?></p>
            </div>
            <p class="text-wrapper-10">Concerne le membre : <?= e($tache['membre']) ?></p>
        </div>
        <div class="ellipse"></div>

        <!-- Calendrier généré : les classes jour, jour-2 … jour-42 correspondent au CSS exporté -->
        <div class="element">
            <div class="cell"></div>
            <div class="title"><?= e($titreMois) ?></div>
            <?php foreach ($semaine as $classe => $libelle): ?>
            <div class="<?= e($classe) ?>"><?= e($libelle) ?></div>
            <?php endforeach; ?>
            <div class="cell-2"></div>
            <?php foreach ($jours as $i => $j): ?>
            <div class="<?= $i === 0 ? 'jour' : 'jour-' . ($i + 1) ?><?= $j['dansMois'] ? '' : ' jour-hors-mois' ?>"><?= (int) $j['num'] ?></div>
            <?php endforeach; ?>
        </div>

        <img class="akar-icons-info" src="img/akar-icons-info.svg" alt="" />
        <div class="fil-dariane">
            <div class="text-wrapper-11"><a class="nav-lien" href="projets_membre.php">Tableau de bord</a></div>
            <div class="chevron-right"><img class="vector" src="img/image.svg" alt="" /></div>
            <div class="text-wrapper-11"><a class="nav-lien" href="projets_membre.php">Listes des projets</a></div>
            <div class="chevron-right"><img class="vector" src="img/vector.svg" alt="" /></div>
            <a href="experimentation_membre.php">
                <p class="projet"><span class="span">Expérience</span>
                    <span class="text-wrapper-12">&nbsp;</span>
                    <span class="span">1</span>
                </p>
            </a>
        </div>
        <a class="group-8 nav-lien" href="experimentation_membre.php">
            <p class="texte-3">Accéder aux informations du projets</p>
        </a>

        <!-- Barre latérale -->
        <div class="group-variant">
            <div class="text-wrapper-13">UMLAB</div>
            <img class="justelelogonoir" src="<?= e($img['logo']) ?>" alt="Logo" />
        </div>
        <div class="group-9">
            <?php foreach ($menu as $item): ?>
            <div class="group-10">
                <div class="group-11">
                    <div class="<?= e($item['classe']) ?>"><a class="nav-lien" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></div>
                    <img class="line" src="<?= e($item['ligne']) ?>" alt="" />
                </div>
                <img class="img" src="<?= e($item['img']) ?>" alt="" />
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>
