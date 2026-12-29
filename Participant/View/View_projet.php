<!DOCTYPE html>
<html lang="fr">

<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title><?= htmlspecialchars($projet['titre']) ?></title>
  <link rel="stylesheet" href="global.css">
  <link rel="stylesheet" href="styleguide.css">
  <link rel="stylesheet" href="Participant/css/projet.css">
</head>

<body data-collection-1-mode="<?= $theme ?>">

  <div class="projet-page">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="index.php?page=accueil">Tableau de bord</a>
          <img class="chevron" src="image/vector.svg" alt="">
          <a class="section" href="index.php?page=experiences">Listes des projets</a>
          <img class="chevron" src="image/vector.svg" alt="">
          <span class="page-courante"><?= htmlspecialchars($projet['titre']) ?></span>
        </div>
        <?php include __DIR__ . '/partials/theme_button.php'; ?>
      </div>

      <h1 class="titre"><?= htmlspecialchars($projet['titre']) ?></h1>

      <div class="colonnes">

        <section class="colonne-calendrier">
          <h2>Calendrier du projets :</h2>

          <div class="carte carte-calendrier">
            <button class="info" type="button" aria-label="Informations">i</button>

            <div class="calendrier">
              <div class="calendrier-titre">
                <a href="<?= htmlspecialchars($urlPrecedent) ?>" aria-label="Mois précédent">‹</a>
                <span><?= htmlspecialchars($titreMois) ?></span>
                <a href="<?= htmlspecialchars($urlSuivant) ?>" aria-label="Mois suivant">›</a>
              </div>
              <div class="grille jours-semaine">
                <span>lun.</span><span>mar.</span><span>mer.</span><span>jeu.</span>
                <span>ven.</span><span class="weekend">sam.</span><span class="weekend">dim.</span>
              </div>
              <div class="grille">
                <?php foreach ($jours as $j): ?>
                  <span class="<?= $j['classes'] ?>"><?= $j['num'] ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <section class="carte" id="creneaux">
            <h2 class="titre-carte">Créneaux disponibles</h2>

            <?php if ($flash): ?>
              <p class="<?= $flash['type'] === 'succes' ? 'succes' : 'erreur' ?>"
                role="<?= $flash['type'] === 'succes' ? 'status' : 'alert' ?>">
                <?= htmlspecialchars($flash['texte']) ?>
              </p>
            <?php endif; ?>

            <?php if ($projet['termine']): ?>
              <p class="vide">Cette expérience est terminée.</p>
            <?php elseif (empty($creneaux)): ?>
              <p class="vide">Aucun créneau disponible pour le moment.</p>
            <?php endif; ?>

            <?php foreach ($creneaux as $c): ?>
              <div class="ligne-creneau">
                <div class="infos-creneau">
                  <strong><?= $c['date'] ?></strong> · <?= htmlspecialchars($c['heure']) ?><br>
                  <small><?= $c['places'] > 0 ? $c['places'] . ' place' . ($c['places'] > 1 ? 's' : '') . ' restante' . ($c['places'] > 1 ? 's' : '') : 'Complet' ?></small>
                </div>

                <?php if ($c['mon_statut'] === 'validee' || $c['mon_statut'] === 'en_attente'): ?>
                  <span class="etat"><?= $c['mon_statut'] === 'validee' ? 'Inscrit' : 'En attente de validation' ?></span>
                  <form method="post" action="<?= htmlspecialchars($urlProjet) ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="desinscrire">
                    <input type="hidden" name="creneau" value="<?= htmlspecialchars($c['id']) ?>">
                    <button class="btn-creneau secondaire" type="submit">Se désinscrire</button>
                  </form>
                <?php elseif ($c['mon_statut'] === 'refusee'): ?>
                  <span class="etat">Inscription refusée</span>
                <?php elseif ($c['places'] > 0 && !$projet['termine']): ?>
                  <form class="form-inscription" method="post" action="<?= htmlspecialchars($urlProjet) ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="inscrire">
                    <input type="hidden" name="creneau" value="<?= htmlspecialchars($c['id']) ?>">
                    <?php if ($consentementRequis): ?>
                      <label class="consent">
                        <input type="checkbox" name="consentement" required> Je consens à participer
                      </label>
                    <?php endif; ?>
                    <button class="btn-creneau" type="submit">S’inscrire</button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </section>
        </section>

        <div class="colonne-droite">
          <section class="carte">
            <div class="encadre">
              <h3>Description de l’expérimentation :</h3>
              <p><?= htmlspecialchars($projet['description']) ?></p>
              <p class="details">
                <?= htmlspecialchars($projet['periode']) ?>
                · <?= htmlspecialchars($projet['sessions']) ?>
                · Statut : <?= htmlspecialchars($projet['statut']) ?>
                · Rétribution : <?= htmlspecialchars($projet['retribution']) ?>
              </p>
            </div>
          </section>

          <section class="carte">
            <h2 class="titre-carte">Livrables public</h2>
            <?php if (empty($livrables)): ?>
              <p class="vide">Aucun livrable pour le moment.</p>
            <?php else : foreach ($livrables as $l): ?>
              <a class="livrable" href="<?= htmlspecialchars($l['url']) ?>">
                <h3><?= htmlspecialchars($l['titre']) ?></h3>
                <p><?= htmlspecialchars($l['description']) ?></p>
                <span class="telecharger">⬇ Télécharger<?= $l['format'] ? ' (' . htmlspecialchars($l['format']) . ')' : '' ?></span>
              </a>
            <?php endforeach; ?>
                        <?php endif; ?>

          </section>
        </div>

      </div>
    </main>

  </div>
</body>

</html>