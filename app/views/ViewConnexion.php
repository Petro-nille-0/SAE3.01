<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Connexion – <?= h($nomApp) ?></title>
    <link rel="stylesheet" href="<?= h(asset('css/global.css')) ?>">
    <link rel="stylesheet" href="<?= h(asset('css/styleguide.css')) ?>">
    <link rel="stylesheet" href="<?= h(asset('css/connexion.css')) ?>">
</head>

<body>

  <div class="connexion">

    <main class="panneau">
      <div class="logo">
        <img src="<?= h(asset('image/justelelogonoir.png')) ?>" alt="">
        <h1><?= h($nomApp) ?></h1>
      </div>

      <form class="formulaire" method="post" action="">
        <?= csrf_champ() ?>
        <?php if ($erreur !== ''): ?>
          <p class="erreur" role="alert"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <label class="sr-only" for="identifiant">Identifiant</label>
        <input id="identifiant" type="text" name="identifiant" placeholder="Identifiant"
               autocomplete="username" value="<?= htmlspecialchars($identifiant) ?>" required>

        <label class="sr-only" for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" type="password" name="mot_de_passe" placeholder="Mot de passe"
               autocomplete="current-password" required>

        <button class="bouton" type="submit">Se connecter</button>

        <a class="oublie" href="<?= h(url('mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a>
      </form>
    </main>

    <div class="photo" role="img" aria-label="Bâtiment du laboratoire"></div>

  </div>
</body>

</html>
