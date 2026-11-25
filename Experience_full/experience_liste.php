<?php
include __DIR__ . "/../controller.php";

//A changer par la requete sql
$projets = [
    ['id' => 1, 'nom' => 'Expérience 1', 'porteur' => '[User]',   'date' => 'xx/xx/xxxx', 'membres' => 'XX', 'statut' => 'En cours'],
    ['id' => 2, 'nom' => 'Expérience 2', 'porteur' => '[User 3]', 'date' => 'xx/xx/xxxx', 'membres' => 'XX', 'statut' => 'En cours'],
    ['id' => 3, 'nom' => 'Expérience 3', 'porteur' => '[User 3]', 'date' => 'xx/xx/xxxx', 'membres' => 'XX', 'statut' => 'Archivé'],
    ['id' => 4, 'nom' => 'Expérience 4', 'porteur' => '[User 4]', 'date' => 'xx/xx/xxxx', 'membres' => 'XX', 'statut' => 'En cours'],
    ['id' => 5, 'nom' => 'Expérience 5', 'porteur' => '[User 5]', 'date' => 'xx/xx/xxxx', 'membres' => 'XX', 'statut' => 'En cours'],
];

// Recherche et filtres
$recherche = trim($_GET['q'] ?? '');
$enCours   = isset($_GET['en_cours']);
$archives  = isset($_GET['archives']);
$porteur   = isset($_GET['porteur']);
$membre    = isset($_GET['membre']);

$projets = array_filter($projets, function ($p) use ($recherche, $enCours, $archives) {
    if ($recherche !== '' && stripos($p['nom'], $recherche) === false) {
        return false;
    }
    if ($enCours && !$archives) return $p['statut'] === 'En cours';
    if ($archives && !$enCours) return $p['statut'] === 'Archivé';
    return true;
});
// "porteur" et "membre" : à brancher

function coche($actif) { return $actif ? 'checked' : ''; }
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Liste des projets</title>
    <link rel="stylesheet" href="../global.css">
    <link rel="stylesheet" href="../styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode="<?= htmlspecialchars($Theme ?? 'mode-clair') ?>">
  <div class="experience-liste">

    <aside class="sidebar">
      <div class="logo">
        <image class="justelelogonoir" src="../image/justelelogonoir.png" alt="">
        <div class="nom-logo">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="../accueil/accueil.php">
          <img src="../image/heroicons-rectangle-group.svg" alt=""><span>Tableau de bord</span>
        </a>
        <a class="menu-item" href="../profil/profil.php">
          <img src="../image/icon-park-outline-avatar.svg" alt=""><span>Mon profil</span>
        </a>
        <a class="menu-item" href="../notification/notification.php">
          <img src="../image/f7-doc.svg" alt=""><span>Notifications</span>
        </a>
      </nav>
    </aside>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="accueil/accueil.php">Tableau de bord</a>
          <img class="chevron" src="../image/vector.svg" alt="">
          <span class="projet-courant">Listes des projets</span>
        </div>
        <img class="tabler-sun-moon" src="../image/tabler-sun-moon.svg" alt="Changer de thème">
      </div>

      <form class="formulaire" method="get" action="">
        <input class="recherche" type="search" name="q" placeholder="Rechercher un Projet"
               value="<?= htmlspecialchars($recherche) ?>">

        <div class="colonnes">
          <section class="carte liste">
            <h1>Listes des projets accessibles :</h1>

            <?php if (empty($projets)): ?>
              <p class="vide">Aucun projet trouvé.</p>
            <?php endif; ?>

            <?php foreach ($projets as $p): ?>
              <a class="projet" href="../Projet/projet_participant.php?id=<?= (int) $p['id'] ?>">
                <h2><?= htmlspecialchars($p['nom']) ?></h2>
                <p>Porteur de Projet : <?= htmlspecialchars($p['porteur']) ?>
                   Date de création : <?= htmlspecialchars($p['date']) ?>,
                   nombres de membres dans le projet : <?= htmlspecialchars($p['membres']) ?>,
                   Statut : “<?= htmlspecialchars($p['statut']) ?>”</p>
              </a>
            <?php endforeach; ?>
          </section>

          <aside class="carte filtre">
            <h2>Filtre :</h2>
            <label class="option">
              <input type="checkbox" name="porteur" onchange="this.form.submit()" <?= coche($porteur) ?>>
              <span>Projets avec rétribution</span>
            </label>
            <label class="option">
              <input type="checkbox" name="membre" onchange="this.form.submit()" <?= coche($membre) ?>>
              <span>Projets dont je suis déjà participant</span>
            </label>
            <label class="option">
              <input type="checkbox" name="en_cours" onchange="this.form.submit()" <?= coche($enCours) ?>>
              <span>Projets en cours</span>
            </label>
            <label class="option">
              <input type="checkbox" name="archives" onchange="this.form.submit()" <?= coche($archives) ?>>
              <span>Projets Archivés</span>
            </label>
          </aside>
        </div>
      </form>
    </main>

  </div>
</body>

</html>