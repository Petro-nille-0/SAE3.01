<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Connexion – UMLAB</title>
    <link rel="stylesheet" href="Participant/global.css">
    <link rel="stylesheet" href="Participant/styleguide.css">
    <link rel="stylesheet" href="Participant/css/connexion.css">
    <style>
        /* L'adresse de l'image du fichier CSS est relative à ce fichier : on la corrige ici */
        .photo { background-image: url("Participant/image/batiment-umlab.jpg"); }
    </style>
</head>

<body data-collection-1-mode="<?= htmlspecialchars($theme) ?>">

  <div class="connexion">

    <main class="panneau">
      <div class="logo">
        <img src="Participant/image/justelelogonoir.png" alt="">
        <h1>UMLAB</h1>
      </div>

      <form class="formulaire" method="post" action="index.php?page=connexion">
        <?php if ($succes !== ''): ?>
          <p class="succes" role="status"><?= htmlspecialchars($succes) ?></p>
        <?php endif; ?>
        <?php if ($erreur !== ''): ?>
          <p class="erreur" role="alert"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <label class="sr-only" for="identifiant">Identifiant</label>
        <input id="identifiant" type="text" name="identifiant" placeholder="Courriel ou identifiant"
               autocomplete="username" value="<?= htmlspecialchars($identifiant) ?>" required>

        <label class="sr-only" for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" type="password" name="mot_de_passe" placeholder="Mot de passe"
               autocomplete="current-password" required>

        <button class="bouton" type="submit">Se connecter</button>
        <a class="bouton bouton-secondaire" href="index.php?page=inscription">Créer un compte</a>
        <a class="oublie" href="Admin/public/index.php?page=mot-de-passe-oublie">Mot de passe oublié ?</a>
      </form>
    </main>

    <div class="photo" role="img" aria-label="Bâtiment du laboratoire"></div>

  </div>
</body>

</html>
