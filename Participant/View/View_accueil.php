<!DOCTYPE html>
<html lang="fr">

<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title>Tableau de bord – UMLAB</title>
  <link rel="stylesheet" href="global.css">
  <link rel="stylesheet" href="styleguide.css">
  <link rel="stylesheet" href="Participant/css/accueil.css">
</head>

<body data-collection-1-mode="<?= $theme ?>">

  <div class="tableau-de-bord">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="contenu">
      <div class="fil-dariane">
        <a href="index.php?page=accueil"><span class="section">Tableau de bord</span></a>
      </div>

      <header class="entete">
        <h1 class="text-wrapper">Bienvenue <?= htmlspecialchars($prenom) ?> !</h1>
        <div class="entete-actions">
          <form class="deconnexion-form" method="post" action="index.php?page=deconnexion">
            <button class="bouton-deconnexion" type="submit">Se déconnecter</button>
          </form>
          <?php include __DIR__ . '/partials/theme_button.php'; ?>
        </div>
      </header>

      <div class="colonnes">

        <section class="carte">
          <h2>Expériences récentes :</h2>

          <?php if (empty($experiencesRecentes)): ?>
            <p class="vide">Aucune expérience pour le moment.</p>
          <?php endif; ?>

          <?php foreach ($experiencesRecentes as $e): ?>
            <a class="item" href="<?= htmlspecialchars($e['url']) ?>">
              <h3><?= htmlspecialchars($e['titre']) ?></h3>
              <p><?= htmlspecialchars($e['description']) ?></p>
            </a>
          <?php endforeach; ?>

          <a class="bouton" href="index.php?page=experiences">Toutes les expériences</a>
        </section>

        <div class="colonne-droite">

          <section class="carte">
            <h2>Mes prochains créneaux</h2>

            <?php if (empty($mesCreneaux)): ?>
              <p class="vide">Vous n’êtes inscrit à aucun créneau à venir.</p>
              <a class="bouton" href="index.php?page=experiences">Trouver une expérience</a>
            <?php endif; ?>

            <?php foreach ($mesCreneaux as $c): ?>
              <a class="item" href="<?= htmlspecialchars($c['url']) ?>">
                <h3><?= htmlspecialchars($c['titre']) ?></h3>
                <p><?= htmlspecialchars($c['quand']) ?> · <?= htmlspecialchars($c['statut']) ?></p>
              </a>
            <?php endforeach; ?>
          </section>

          <section class="carte">
            <h2>Notifications non-lues récentes</h2>

            <?php if (empty($notifsRecentes)): ?>
              <p class="vide">Aucune nouvelle notification.</p>
            <?php endif; ?>

            <?php foreach ($notifsRecentes as $n): ?>
              <a class="item" href="<?= htmlspecialchars($n['lien'] ?: 'index.php?page=notifications') ?>">
                <h3><?= htmlspecialchars($n['titre']) ?></h3>
                <p><?= htmlspecialchars($n['message']) ?></p>
              </a>
            <?php endforeach; ?>

            <a class="bouton" href="index.php?page=notifications">Accéder aux notifications</a>
          </section>

        </div>
      </div>
    </main>

  </div>
</body>

</html>