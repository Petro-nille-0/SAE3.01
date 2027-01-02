<?php function coche(bool $actif): string { return $actif ? 'checked' : ''; } ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Notifications</title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="Participant/css/notification.css">
</head>

<body data-collection-1-mode="<?= $theme ?>">

  <div class="notifications-page">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="index.php?page=accueil">Tableau de bord</a>
          <img class="chevron" src="image/vector.svg" alt="">
          <span class="page-courante">Notifications</span>
        </div>
       <?php include __DIR__ . '/partials/theme_button.php'; ?>
      </div>

      <form id="filtres" method="get" action="index.php">
        <input type="hidden" name="page" value="notifications">
      </form>

      <input class="recherche" type="search" name="q" form="filtres"
             placeholder="Rechercher une notification" value="<?= htmlspecialchars($recherche) ?>">

      <div class="colonnes">
        <section class="carte liste">
          <h1>Notifications et messages reçus</h1>

          <?php if ($nbNonLues > 0): ?>
            <form method="post" action="index.php?page=notifications">
              <button class="tout-lire" type="submit" name="tout_lire" value="1">
                Tout marquer comme lu (<?= (int) $nbNonLues ?>)
              </button>
            </form>
          <?php endif; ?>

          <?php if (empty($notifications)): ?>
            <p class="vide">Aucune notification.</p>
          <?php endif; ?>

          <?php foreach ($notifications as $n): ?>
            <article class="notification <?= $n['lue'] ? '' : 'non-lue' ?>">
              <h2>
                [<?= htmlspecialchars($n['emetteur']) ?>] <?= htmlspecialchars($n['titre']) ?>
                <?php if ($n['retard']): ?><span class="tag-retard">Retard</span><?php endif; ?>
              </h2>
              <p><?= htmlspecialchars($n['message']) ?></p>
              <p class="meta">Reçue le <?= htmlspecialchars($n['date']) ?></p>

              <div class="actions">
                <?php if ($n['lien']): ?>
                  <a class="lien" href="<?= htmlspecialchars($n['lien']) ?>">Ouvrir</a>
                <?php endif; ?>
                <?php if (!$n['lue']): ?>
                  <form method="post" action="index.php?page=notifications">
                    <button class="lire" type="submit" name="lire" value="<?= $n['id'] ?>">Marquer comme lue</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>

          <p class="fin">Vous n’avez pas d’autres messages</p>
        </section>

        <aside class="carte filtre">
          <h2>Filtre :</h2>
          <label class="option">
            <input type="checkbox" name="retard" form="filtres" onchange="this.form.submit()" <?= coche($filtres['retard']) ?>>
            <span>Retard</span>
          </label>
          <label class="option">
            <input type="checkbox" name="directeur" form="filtres" onchange="this.form.submit()" <?= coche($filtres['directeur']) ?>>
            <span>Directeur de Laboratoire</span>
          </label>
          <label class="option">
            <input type="checkbox" name="systeme" form="filtres" onchange="this.form.submit()" <?= coche($filtres['systeme']) ?>>
            <span>Système</span>
          </label>
          <label class="option">
            <input type="checkbox" name="chercheur" form="filtres" onchange="this.form.submit()" <?= coche($filtres['chercheur']) ?>>
            <span>Enseignant-chercheur</span>
          </label>
          <label class="option">
            <input type="checkbox" name="admin" form="filtres" onchange="this.form.submit()" <?= coche($filtres['admin']) ?>>
            <span>Administrateur</span>
          </label>
        </aside>
      </div>
    </main>

  </div>
</body>

</html>