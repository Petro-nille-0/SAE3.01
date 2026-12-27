<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Mon profil – UMLAB</title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="css/profil.css">
</head>

<body>
  <script src="theme.js"></script>

  <div class="profil">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="contenu">
      <div class="fil-dariane">
        <a class="section" href="index.php?page=accueil">Tableau de bord</a>
        <img class="vector" src="image/vector.svg" alt="">
        <span class="projet">Profil</span>
      </div>

      <header class="entete">
        <h1 class="text-wrapper">Profil :</h1>
        <button class="Theme" type="button" aria-label="Changer de thème">
          <img class="tabler-sun-moon" src="image/tabler-sun-moon.svg" alt="">
        </button>
      </header>

      <?php if ($succes !== ''): ?>
        <p class="succes" role="status"><?= htmlspecialchars($succes) ?></p>
      <?php endif; ?>

      <div class="colonnes">

        <section class="carte">
          <h2>Information de Profil :</h2>
          <img class="avatar" src="image/icon-park-outline--avatar.svg" alt="Avatar">
          <p class="infos">
            Nom d’utilisateur : <?= htmlspecialchars($nomComplet) ?><br><br>
            Adresse Mail Universitaire : <?= htmlspecialchars($profil['email_utilisateur']) ?><br><br>
            Profession : <?= htmlspecialchars($roleLibelle) ?><br><br>
            Adresse Mail de contact :
            <?php if (!empty($profil['email_contact'])): ?>
              <?= htmlspecialchars($profil['email_contact']) ?>
            <?php else: ?>
              <em>Vide</em>
            <?php endif; ?>
          </p>
        </section>

        <section class="carte carte-parametres">
          <h2 class="titre">Paramètres du profil</h2>

          <form class="formulaire-profil" method="post" action="index.php?page=profil">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="infos">
            <h3 class="titre-form">Informations personnelles</h3>

            <?php if ($erreurInfos !== ''): ?>
              <p class="erreur" role="alert"><?= htmlspecialchars($erreurInfos) ?></p>
            <?php endif; ?>

            <label class="champ">Nom
              <input type="text" name="nom" maxlength="50" autocomplete="family-name"
                     value="<?= htmlspecialchars($v['nom']) ?>" required>
            </label>
            <label class="champ">Prénom
              <input type="text" name="prenom" maxlength="50" autocomplete="given-name"
                     value="<?= htmlspecialchars($v['prenom']) ?>" required>
            </label>
            <label class="champ">Date de naissance
              <input type="date" name="date_naissance" autocomplete="bday"
                     value="<?= htmlspecialchars($v['date_naissance']) ?>" required>
            </label>
            <label class="champ">Genre
              <select name="genre" required>
                <?php foreach ($genres as $code => $libelle): ?>
                  <option value="<?= $code ?>" <?= $v['genre'] === $code ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="champ">Adresse e-mail de contact (facultatif)
              <input type="email" name="email_contact" maxlength="100" autocomplete="email"
                     value="<?= htmlspecialchars($v['email_contact']) ?>">
            </label>
            <label class="champ">Contraintes spécifiques (facultatif)
              <textarea name="contraintes"><?= htmlspecialchars($v['contraintes']) ?></textarea>
            </label>

            <div class="actions-du">
              <a class="bouton annuler" href="index.php?page=profil">Annuler</a>
              <button class="bouton enregistrer" type="submit">Enregistrer les modifications</button>
            </div>
            <p class="indication">Les changements ne seront appliqués qu’après enregistrement.</p>
          </form>

          <form class="formulaire-profil" method="post" action="index.php?page=profil">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="mdp">
            <h3 class="titre-form">Modifier le mot de passe</h3>

            <?php if ($erreurMdp !== ''): ?>
              <p class="erreur" role="alert"><?= htmlspecialchars($erreurMdp) ?></p>
            <?php endif; ?>

            <label class="champ">Mot de passe actuel
              <input type="password" name="mdp_actuel" autocomplete="current-password" required>
            </label>
            <label class="champ">Nouveau mot de passe (8 caractères min.)
              <input type="password" name="mdp_nouveau" minlength="8" autocomplete="new-password" required>
            </label>
            <label class="champ">Confirmer le nouveau mot de passe
              <input type="password" name="mdp_confirmer" minlength="8" autocomplete="new-password" required>
            </label>

            <button class="bouton enregistrer" type="submit">Changer le mot de passe</button>
          </form>
        </section>

      </div>
    </main>

  </div>
</body>

</html>