<?php declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= e($projet['titre']) ?> – Tableau de bord</title>
    <link rel="stylesheet" href="css/globals.css">
    <link rel="stylesheet" href="css/styleguide.css">
    <link rel="stylesheet" href="css/style-projets.css?v=<?= (int) @filemtime(PUBLIC_DIR . '/css/style-projets.css') ?>">
    <link rel="stylesheet" href="css/navigation.css?v=<?= (int) @filemtime(PUBLIC_DIR . '/css/navigation.css') ?>">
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
