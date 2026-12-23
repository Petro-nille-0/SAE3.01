<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <link rel="stylesheet" href="../global.css">
    <link rel="stylesheet" href="../styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>
  <div class="profil">

    <aside class="sidebar">
      <div class="logo">
        <img class="justelelogonoir" src="../image/justelelogonoir.png" alt="">
        <div class="text-wrapper-5">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="../index.php?page=accueileil">
          <img src="../image/heroicons-rectangle-group.svg" alt=""><span>Tableau de bord</span>
        </a>
        <a class="menu-item" href="profil.php">
          <img src="../image/icon-park-outline--avatar.svg" alt=""><span>Mon profil</span>
        </a>
        <a class="menu-item" href="../notification/notification.php">
          <img src="../image/f7-doc.svg" alt=""><span>Notifications</span>
        </a>
      </nav>
    </aside>

    <main class="contenu">
      <div class="fil-dariane">
        <a href="../index.php?page=accueil">
         <span class="section">Tableau de bord</span>
        </a>
        <img class="vector" src="../image/vector.svg" alt="">
        <span class="projet">Profil</span>
      </div>

      <header class="entete">
        <h1 class="text-wrapper">Profil :</h1>
        <img class="tabler-sun-moon" src="../image/tabler--sun-moon.svg" alt="">
      </header>

      <div class="colonnes">
        <section class="carte">
          <h2>Information de Profil :</h2>
          <img class="avatar" src="img/mask-group.png" alt="Avatar">
          <p class="infos">
            Nom d’utilisateur : [USER]<br><br>
            Adresse Mail Universitaire : USER@mail.com<br><br>
            Adresse Mail de contact : <em>Vide</em>
          </p>
        </section>

        <section class="carte carte-parametres">
          <h2 class="titre">Paramètres du profil</h2>

          <a class="param" href="#">
            <img src="img/icon-park-outline-avatar-2.svg" alt="">
            <span>Changer l’Avatar de Profil</span>
          </a>
          <a class="param" href="#">
            <img src="img/ant-design-mail-outlined.svg" alt="">
            <span>Renseigner/modifier l’adresse mail de contact</span>
          </a>
          <a class="param" href="#">
            <img src="img/akar-icons-key.svg" alt="">
            <span>Modifier le mot de passe</span>
          </a>

          <div class="actions-du">
            <button class="bouton annuler">Annuler</button>
            <button class="bouton enregistrer">Enregistrer les modifications</button>
          </div>
          <p class="indication">Les changements ne seront appliqués qu’après enregistrement.</p>
        </section>
      </div>
    </main>

  </div>
</body>
</html>