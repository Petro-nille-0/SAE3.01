<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= htmlspecialchars($projet['titre']) ?></title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="css/projet.css">
</head>

<body>
  <script src="theme.js"></script>

  <div class="projet-page">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="index.php?page=accueileileileil">Tableau de bord</a>
          <img class="chevron" src="image/vector.svg" alt="">
          <a class="section" href="index.php?page=experiences">Listes des projets</a>
          <img class="chevron" src="image/vector.svg" alt="">
          <span class="page-courante"><?= htmlspecialchars($projet['titre']) ?></span>
        </div>
        <button class="Theme" type="button" aria-label="Changer de thème">
          <img class="tabler-sun-moon" src="image/tabler-sun-moon.svg" alt="">
        </button>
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

          <?php if (!$projet['termine']): ?>
            <a class="bouton" href="#">S’inscrire à un créneau</a>
          <?php endif; ?>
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
            <?php endif; ?>
            <?php foreach ($livrables as $l): ?>
              <a class="livrable" href="#">
                <h3><?= htmlspecialchars($l['nom']) ?></h3>
                <p><?= htmlspecialchars($l['description']) ?></p>
              </a>
            <?php endforeach; ?>
          </section>
        </div>

      </div>
    </main>

  </div>
</body>

</html>