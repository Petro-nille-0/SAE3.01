<!DOCTYPE html>
<?php

include "../controller.php";
/*$host = 'localhost';
$dbname = 'sae';
$username = 'etu';
$password = 'Jamy67'; // Vide par défaut sur XAMPP/WAMP en local
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo 'Connexion réussie';
} catch (PDOException $e) {
    die('Erreur de connexion : ' . $e->getMessage());
}*/


?>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <link rel="stylesheet" href="../globals.css">
    <link rel="stylesheet" href="../styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode="<?= $Theme ?>">
  <div class="tableau-de-bord">

    <aside class="sidebar">
      <div class="logo">
        <img class="justelelogonoir" src="../image/justelelogonoir.png" alt="">
        <div class="text-wrapper-12">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="accueil.php">
          <img src="image/heroicons-rectangle-group.svg" alt=""><span>Tableau de bord</span>
        </a>
        <a class="menu-item" href="../profil/profil.php">
          <img src="image/icon-park-outline--avatar.svg" alt=""><span>Mon profil</span>
        </a>
        <a class="menu-item" href="../notification/notification.php">
          <img src="image/f7-doc.svg" alt=""><span>Notifications</span>
        </a>
      </nav>
    </aside>

    <main class="contenu">
      <div class="fil-dariane"><a href="accueil.php"><span class="section">Tableau de bord</span></a></div>

      <header class="entete">
        <h1 class="text-wrapper">Bienvenue <?php echo(session_name())?></h1>
        <button class="Theme">
          <!-- ton svg actuel, avec width="3em" height="3em" -->
        </button>
      </header>

      <div class="colonnes">
        <section class="carte">
          <h2>Projets récents :</h2>
          <div class="item">
            <h3>Expérience 1</h3>
            <p>Porteur de Projet : [User 2] – Date de création : xx/xx/xxxx</p>
          </div>
          <div class="item">
            <h3>Expérience 2</h3>
            <p>Porteur de Projet : [User 2] – Date de création : xx/xx/xxxx</p>
          </div>
          <a class="bouton" href="../Experience_full/experience_liste.php">Toutes les expériences</a>
        </section>

        <div class="colonne-droite">
          <section class="carte">
            <h2>Notifications non-lues récentes</h2>
            <div class="item">
              <h3>Validation du livrable, “Livrable.txt”</h3>
              <p>Le responsable du laboratoire, [User2] a validé votre livrable pour le projet “Expérience 1”</p>
            </div>
            <div class="item">
              <h3>Retard pour le projet, “Expérience 2”</h3>
              <p>Vous avez du retard sur la tâche “Tache 1”, liée au projet “Expérience 2”</p>
            </div>
            <a class="bouton" href="../notification/notification.php">Accéder aux notifications</a>
          </section>

          <section class="carte">
            <h2>Livrables en attente de validation</h2>
            <div class="item">
              <h3>Statut du livrable “Livrable1.pdf” : <span class="statut">En cours de consultation</span></h3>
              <p>Le responsable du laboratoire, [User 2], a ouvert votre livrable pour le projet “Expérience 1”</p>
            </div>
            <a class="bouton" href="#">Accéder à l’historique des livrables</a>
          </section>
        </div>
      </div>
    </main>

  </div>
</body>
</html>