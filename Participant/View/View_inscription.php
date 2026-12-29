<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Créer un compte – UMLAB</title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="Participant/css/connexion.css">
</head>

<body data-collection-1-mode="<?= $theme ?>">

  <div class="connexion">

    <main class="panneau panneau-inscription">
      <div class="logo">
        <img src="image/justelelogonoir.png" alt="">
        <h1>UMLAB</h1>
        <h2 class="sous-titre">Créer un compte</h2>
      </div>

      <form class="formulaire formulaire-inscription" method="post" action="">
        <?php if ($erreur !== ''): ?>
          <p class="erreur" role="alert"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <label class="sr-only" for="nom">Nom</label>
        <input id="nom" type="text" name="nom" placeholder="Nom" autocomplete="family-name"
               value="<?= htmlspecialchars($v['nom']) ?>" required>

        <label class="sr-only" for="prenom">Prénom</label>
        <input id="prenom" type="text" name="prenom" placeholder="Prénom" autocomplete="given-name"
               value="<?= htmlspecialchars($v['prenom']) ?>" required>

        <label class="sr-only" for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" placeholder="Adresse e-mail" autocomplete="email"
               value="<?= htmlspecialchars($v['email']) ?>" required>

        <label class="etiquette" for="date_naissance">Date de naissance</label>
        <input id="date_naissance" type="date" name="date_naissance" autocomplete="bday"
               value="<?= htmlspecialchars($v['date_naissance']) ?>" required>

        <label class="etiquette" for="genre">Genre</label>
        <select id="genre" name="genre" required>
          <option value="" disabled <?= $v['genre'] === '' ? 'selected' : '' ?>>Choisir…</option>
          <?php foreach (['F' => 'Femme', 'M' => 'Homme', 'A' => 'Autre'] as $code => $libelle): ?>
            <option value="<?= $code ?>" <?= $v['genre'] === $code ? 'selected' : '' ?>><?= $libelle ?></option>
          <?php endforeach; ?>
        </select>

        <label class="sr-only" for="contraintes">Contraintes spécifiques</label>
        <textarea id="contraintes" name="contraintes"
                  placeholder="Contraintes spécifiques (facultatif)"><?= htmlspecialchars($v['contraintes']) ?></textarea>

        <label class="sr-only" for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" type="password" name="mot_de_passe" placeholder="Mot de passe (8 caractères min.)"
               autocomplete="new-password" minlength="8" required>

        <label class="sr-only" for="mot_de_passe2">Confirmer le mot de passe</label>
        <input id="mot_de_passe2" type="password" name="mot_de_passe2" placeholder="Confirmer le mot de passe"
               autocomplete="new-password" minlength="8" required>

        <label class="consentement">
          <input type="checkbox" name="consentement" <?= $consentement ? 'checked' : '' ?> required>
          <span>J’accepte que mes données personnelles soient traitées dans le cadre des expérimentations (RGPD).</span>
        </label>

        <button class="bouton" type="submit">Créer mon compte</button>
        <a class="oublie" href="index.php?page=connexion">← Retour à la connexion</a>
      </form>
    </main>

    <div class="photo" role="img" aria-label="Bâtiment du laboratoire"></div>

  </div>
</body>

</html>