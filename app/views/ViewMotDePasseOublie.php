<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Mot de passe oublié – <?= h($nomApp) ?></title>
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

      <div class="formulaire">
        <p>Les mots de passe sont gérés par les administrateurs.<br>
           Contactez-en un : il vous fournira un mot de passe provisoire.</p>
        <a class="oublie" href="<?= h(url('connexion')) ?>">Retour à la connexion</a>
      </div>
    </main>

    <div class="photo" role="img" aria-label="Bâtiment du laboratoire"></div>

  </div>
</body>

</html>
