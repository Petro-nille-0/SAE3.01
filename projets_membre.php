<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];

// ----- Données de l'expérimentation -----
$creneaux = creneaux_charges($idExp);
$inscriptions = inscriptions_charges($idExp);
$aujourdhui = date('Y-m-d');

// Créneaux regroupés par jour (pour le calendrier)
$parJour = [];
foreach ($creneaux as $c) {
    $parJour[$c['date_creneau']][] = $c;
}

// ----- Calendrier -----
$moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$mois = null;
if (isset($_GET['mois']) && is_string($_GET['mois']) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $_GET['mois'])) {
    $mois = $_GET['mois'];
}
if ($mois === null) { // par défaut : mois du prochain créneau, sinon du dernier, sinon le mois courant
    $mois = date('Y-m');
    $prochains = array_filter($creneaux, static fn(array $c): bool => $c['date_creneau'] >= $aujourdhui);
    if ($prochains) {
        $mois = substr((string) reset($prochains)['date_creneau'], 0, 7);
    } elseif ($creneaux) {
        $mois = substr((string) end($creneaux)['date_creneau'], 0, 7);
    }
}
$premier = new DateTimeImmutable($mois . '-01');
$decalage = (int) $premier->format('N') - 1;
$debutGrille = $premier->modify("-{$decalage} days");
$nbSemaines = (int) ceil(($decalage + (int) $premier->format('t')) / 7);
$jours = [];
for ($i = 0; $i < $nbSemaines * 7; $i++) {
    $d = $debutGrille->modify("+{$i} days");
    $jours[] = [
        'date'     => $d->format('Y-m-d'),
        'num'      => (int) $d->format('j'),
        'dansMois' => $d->format('Y-m') === $premier->format('Y-m'),
    ];
}
$titreMois = $moisFr[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y');
$moisPrec = $premier->modify('-1 month')->format('Y-m');
$moisSuiv = $premier->modify('+1 month')->format('Y-m');
$semaine = ['lundi' => 'lun.', 'mardi' => 'mar.', 'mercredi' => 'mer.', 'jeudi' => 'jeu.', 'vendredi' => 'ven.', 'samedi' => 'sam.', 'dimanche' => 'dim.'];

// ----- Livrables : le plus récent document de l'expérimentation -----
$importes = ressources_chargees($idExp);
$dernier = $importes ? ressource_vers_ligne(end($importes)) : null;

// ----- Alertes -----
$alertes = [];
$enAttente = count(array_filter($inscriptions, static fn(array $i): bool => $i['statut_inscription'] === 'en_attente'));
if ($enAttente > 0) {
    $alertes[] = ['nom' => $enAttente . ' inscription' . ($enAttente > 1 ? 's' : '') . ' en attente', 'message' => 'À valider ou à refuser.', 'page' => 'inscriptions.php', 'lien' => 'Gérer les inscriptions'];
}
$aRenseigner = count(array_filter($inscriptions, static fn(array $i): bool => $i['statut_inscription'] === 'validee' && $i['est_present'] === null && $i['date_creneau'] < $aujourdhui && $i['est_annule'] !== 'OUI'));
if ($aRenseigner > 0) {
    $alertes[] = ['nom' => $aRenseigner . ' participation' . ($aRenseigner > 1 ? 's' : '') . ' à renseigner', 'message' => 'Des sessions sont passées sans présence validée.', 'page' => 'suivi.php', 'lien' => 'Ouvrir le suivi'];
}
$sansCreneau = !$creneaux;
if ($sansCreneau) {
    $alertes[] = ['nom' => 'Aucun créneau planifié', 'message' => 'Les participants ne peuvent pas encore s’inscrire.', 'page' => 'planning.php', 'lien' => 'Ouvrir le planning'];
}

// ----- Prochains créneaux -----
$aVenir = array_slice(array_values(array_filter($creneaux, static fn(array $c): bool => $c['date_creneau'] >= $aujourdhui && $c['est_annule'] !== 'OUI')), 0, 4);

$urlAccueil = lien_projet('projets_membre.php', $idExp);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= e($projet['titre']) ?> – Tableau de bord</title>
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
            <div class="text-wrapper-11"><a class="nav-lien" href="<?= e($urlAccueil) ?>">Tableau de bord</a></div>
            <div class="chevron-right"><img class="vector" src="img/image.svg" alt="" /></div>
            <div class="text-wrapper-11"><a class="nav-lien" href="experimentations.php">Listes des projets</a></div>
            <div class="chevron-right"><img class="vector" src="img/vector.svg" alt="" /></div>
            <a href="<?= e(lien_projet('experimentation_membre.php', $idExp)) ?>">
                <p class="projet"><span class="span"><?= e($projet['titre']) ?></span></p>
            </a>
        </div>

        <main class="contenu-projet">
            <div class="entete-projet">
                <div class="text-wrapper"><?= e($projet['titre']) ?> <?= badge(libelle_statut($exp['statut_exp'] ?? null)) ?></div>
                <a class="group-8 nav-lien" href="<?= e(lien_projet('experimentation_membre.php', $idExp)) ?>">
                    <p class="texte-3">Accéder aux informations du projet</p>
                </a>
            </div>

            <?php onglets_experimentation('tableau'); ?>
            <?php flash_afficher(); ?>

            <div class="colonnes-projet">
                <!--Colonne gauche : calendrier-->
                <section class="colonne-calendrier">
                    <div class="titre-calendrier">
                        <div class="text-wrapper-2">Calendrier du projet :</div>
                        <img class="akar-icons-info" src="img/akar-icons-info.svg" alt="" />
                    </div>
                    <div class="element">
                        <div class="navigation-mois">
                            <a class="nav-lien" href="<?= e($urlAccueil . '&mois=' . $moisPrec) ?>" aria-label="Mois précédent">‹ Précédent</a>
                            <div class="title"><?= e($titreMois) ?></div>
                            <a class="nav-lien" href="<?= e($urlAccueil . '&mois=' . $moisSuiv) ?>" aria-label="Mois suivant">Suivant ›</a>
                        </div>
                        <?php foreach ($semaine as $classe => $libelle): ?>
                        <div class="<?= e($classe) ?>"><?= e($libelle) ?></div>
                        <?php endforeach; ?>
                        <?php foreach ($jours as $j): ?>
                        <div class="jour<?= $j['dansMois'] ? '' : ' jour-hors-mois' ?><?= $j['date'] === $aujourdhui ? ' jour-aujourdhui' : '' ?>">
                            <span class="num"><?= (int) $j['num'] ?></span>
                            <?php foreach ($parJour[$j['date']] ?? [] as $c): ?>
                            <a class="evt<?= $c['est_annule'] === 'OUI' ? ' evt-annule' : '' ?>" href="<?= e(lien_projet('planning.php', $idExp)) ?>"
                               title="<?= e(heure_fr($c['heure_debut']) . ' – ' . heure_fr($c['heure_fin']) . ' · ' . $c['nb_validees'] . '/' . $c['nb_places'] . ' places') ?>">
                                <?= e(heure_fr($c['heure_debut'])) ?> · <?= (int) $c['nb_validees'] ?>/<?= (int) $c['nb_places'] ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="legende">Chaque créneau indique son heure de début et ses places validées / disponibles.</div>
                </section>

                <!--Colonne droite : cartes-->
                <section class="colonne-cartes">
                    <div class="group">
                        <div class="group-2">
                            <div class="text-wrapper-3">Livrables du projet récents</div>
                            <a class="texte-wrapper nav-lien" href="<?= e(lien_projet('experimentation_membre.php', $idExp)) ?>#ressources">
                                <p class="texte">Accéder à tous les livrables</p>
                            </a>
                        </div>
                        <div class="group-3">
                            <?php if ($dernier): ?>
                            <div class="text-wrapper-4"><a class="nav-lien" href="<?= e($dernier['url']) ?>" target="_blank" rel="noopener"><?= e($dernier['nom']) ?></a></div>
                            <div class="text-wrapper-5"><?= e($dernier['desc']) ?></div>
                            <?php else: ?>
                            <div class="text-wrapper-5">Aucun document associé pour le moment.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="group">
                        <div class="text-wrapper-3">Alertes</div>
                        <?php foreach ($alertes as $a): ?>
                        <div class="group-4">
                            <div class="text-wrapper-6"><?= e($a['nom']) ?></div>
                            <p class="p"><?= e($a['message']) ?></p>
                            <a class="lien-alerte nav-lien" href="<?= e(lien_projet($a['page'], $idExp)) ?>"><?= e($a['lien']) ?> ›</a>
                        </div>
                        <?php endforeach; ?>
                        <?php if (!$alertes): ?>
                        <div class="group-3"><div class="text-wrapper-5">Aucune alerte : tout est à jour.</div></div>
                        <?php endif; ?>
                    </div>

                    <div class="group-wrapper">
                        <p class="text-wrapper-7">Prochains créneaux</p>
                        <?php foreach ($aVenir as $c): ?>
                        <div class="group-7">
                            <div class="text-wrapper-8"><?= e(jour_fr($c['date_creneau'])) ?> · <?= e(heure_fr($c['heure_debut'])) ?> – <?= e(heure_fr($c['heure_fin'])) ?></div>
                            <p class="text-wrapper-9"><?= (int) $c['nb_validees'] ?> / <?= (int) $c['nb_places'] ?> place(s) validée(s)<?= (int) $c['nb_attente'] > 0 ? ' · ' . (int) $c['nb_attente'] . ' en attente' : '' ?></p>
                        </div>
                        <?php endforeach; ?>
                        <?php if (!$aVenir): ?>
                        <div class="group-7"><p class="text-wrapper-9">Aucun créneau à venir.</p></div>
                        <?php endif; ?>
                        <a class="div-wrapper nav-lien" href="<?= e(lien_projet('planning.php', $idExp)) ?>">
                            <p class="texte-2">Accéder au planning</p>
                        </a>
                    </div>
                </section>
            </div>
        </main>
    </div>
</body>

</html>
