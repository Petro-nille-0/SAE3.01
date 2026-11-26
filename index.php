<?php
$erreur = '';
$identifiant = '';

 include 'controller.php';
  $conn = connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse  = $_POST['mot_de_passe'] ?? '';

    if ($identifiant === '' || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } else {
        // À faire : chercher l'utilisateur en base, vérifier avec password_verify(),
        // puis session_start() et header('Location: accueil/Accueil.php'); exit;
        if (checkUser($conn, $identifiant, $motDePasse)) {
          session_name(checkName($conn, $identifiant));
          session_start();
          $_SESSION['email'] = $identifiant;
          header('Location: accueil/accueil.php');
          exit;
        }else {
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
        
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Connexion – UMLAB</title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>
  <div class="connexion">

    <main class="panneau">
      <div class="logo">
        <img src="image/justelelogonoir.png" alt="">
        <h1>UMLAB</h1>
      </div>

      <form class="formulaire" method="post" action="">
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

        <a class="oublie" href="mot_de_passe_oublie.php">Mot de passe oublié ?</a>
      </form>
    </main>

    <div class="photo" role="img" aria-label="Bâtiment du laboratoire"></div>

  </div>
</body>

</html>