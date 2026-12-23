<?php function coche(bool $actif): string { return $actif ? 'checked' : ''; } ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Liste des projets</title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="css/experience_liste.css">
</head>

<body>
  <script src="theme.js"></script>

  <div class="experience-liste">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="index.php?page=accueileil">Tableau de bord</a>
          <img class="chevron" src="image/vector.svg" alt="">
          <span class="projet-courant">Listes des projets</span>
        </div>
        <button class="Theme" type="button" aria-label="Changer de thème">
          <img class="tabler-sun-moon" src="image/tabler-sun-moon.svg" alt="">
        </button>
      </div>

      <form class="formulaire" method="get" action="index.php">
        <input type="hidden" name="page" value="experiences">
        <input class="recherche" type="search" name="q" placeholder="Rechercher un Projet"
               value="<?= htmlspecialchars($recherche) ?>">

        <div class="colonnes">
          <section class="carte liste">
            <h1>Listes des projets accessibles :</h1>

            <?php if (empty($projets)): ?>
              <p class="vide">Aucun projet trouvé.</p>
            <?php endif; ?>

            <?php foreach ($projets as $p): ?>
              <a class="projet" href="<?= htmlspecialchars($p['url']) ?>">
                <h2><?= htmlspecialchars($p['titre']) ?></h2>
                <p>Date de création : <?= htmlspecialchars($p['date']) ?>,
                   Statut : “<?= htmlspecialchars($p['statut']) ?>”,
                   Rétribution : <?= htmlspecialchars($p['retribution']) ?></p>
              </a>
            <?php endforeach; ?>
          </section>

          <aside class="carte filtre">
            <h2>Filtre :</h2>
            <label class="option">
              <input type="checkbox" name="retribution" onchange="this.form.submit()" <?= coche($retribution) ?>>
              <span>Projets avec rétribution</span>
            </label>
            <label class="option">
              <input type="checkbox" name="membre" onchange="this.form.submit()" <?= coche($membre) ?>>
              <span>Projets dont je suis déjà participant</span>
            </label>
            <label class="option">
              <input type="checkbox" name="en_cours" onchange="this.form.submit()" <?= coche($enCours) ?>>
              <span>Projets en cours</span>
            </label>
            <label class="option">
              <input type="checkbox" name="archives" onchange="this.form.submit()" <?= coche($archives) ?>>
              <span>Projets Archivés</span>
            </label>
          </aside>
        </div>
      </form>
    </main>

  </div>
</body>

</html>