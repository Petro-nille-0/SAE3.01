<?php
include __DIR__ . "/../controller.php";

// Données d'exemple : à remplacer par une requête SQL
$notifications = [
    [
        'emetteur'    => 'Système',
        'titre'       => 'Livrable en attente',
        'texte'       => 'Un de vos livrables est en cours d’évaluation par votre responsable d’équipe',
        'categories'  => ['systeme'],
    ],
    [
        'emetteur'    => 'Système',
        'titre'       => 'La Tâche, “Tâche 1” (Expérience 1) est en retard',
        'texte'       => 'Une de vos tâches liées à l’Expérience 1 est en retard de [Insérer le nombre de jours de retards]',
        'categories'  => ['systeme', 'retard'],
    ],
    [
        'emetteur'    => 'Système',
        'titre'       => 'Votre participation au projet 2 a été approuvé !',
        'texte'       => 'Votre participation à ce projet a été approuvé',
        'categories'  => ['systeme', 'participation'],
    ],
];

// Recherche et filtres
$recherche = trim($_GET['q'] ?? '');
$filtres = [
    'retard'    => isset($_GET['retard']),
    'systeme'   => isset($_GET['systeme']),
    'participation' => isset($_GET['participation'])
];
$filtresActifs = array_keys(array_filter($filtres));

$notifications = array_filter($notifications, function ($n) use ($recherche, $filtresActifs) {
    if ($recherche !== '' && stripos($n['titre'] . ' ' . $n['texte'], $recherche) === false) {
        return false;
    }
    // Si des filtres sont cochés, on garde les notifications de l'une de ces catégories
    if ($filtresActifs && !array_intersect($n['categories'], $filtresActifs)) {
        return false;
    }
    return true;
});

function coche($actif) { return $actif ? 'checked' : ''; }
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Notifications</title>
    <link rel="stylesheet" href="../global.css">
    <link rel="stylesheet" href="../styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode="<?= htmlspecialchars($Theme ?? 'mode-clair') ?>">

  <div class="notifications-page">

    <aside class="sidebar">
      <div class="logo">
        <img class="justelelogonoir" src="../image/justelelogonoir-1.png" alt="">
        <div class="nom-logo">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="../index.php?page=accueileil">
          <img src="../image/heroicons-rectangle-group.svg" alt=""><span>Tableau de bord</span>
        </a>
        <a class="menu-item" href="../Profil/profil.php">
          <img src="../image/icon-park-outline-avatar.svg" alt=""><span>Mon profil</span>
        </a>
        <a class="menu-item" href="notification.php">
          <img src="../image/f7-doc.svg" alt=""><span>Notifications</span>
        </a>
      </nav>
    </aside>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="../index.php?page=accueil">Tableau de bord</a>
          <img class="chevron" src="../image/vector.svg" alt="">
          <span class="page-courante">Notifications</span>
        </div>
        <button class="Theme" type="button" aria-label="Changer de thème">
          <img class="tabler-sun-moon" src="../image/tabler-sun-moon.svg" alt="">
        </button>
      </div>

      <form class="formulaire" method="get" action="">
        <input class="recherche" type="search" name="q" placeholder="Rechercher un Projet"
               value="<?= htmlspecialchars($recherche) ?>">

        <div class="colonnes">
          <section class="carte liste">
            <h1>Notifications et messages reçus</h1>

            <?php foreach ($notifications as $n): ?>
              <a class="notification" href="#">
                <h2>[<?= htmlspecialchars($n['emetteur']) ?>] <?= htmlspecialchars($n['titre']) ?></h2>
                <p><?= htmlspecialchars($n['texte']) ?></p>
              </a>
            <?php endforeach; ?>

            <p class="fin">Vous n’avez pas d’autres messages</p>
          </section>

          <aside class="carte filtre">
            <h2>Filtre :</h2>
            <label class="option">
              <input type="checkbox" name="retard" onchange="this.form.submit()" <?= coche($filtres['retard']) ?>>
              <span>Retard</span>
            </label>
            <label class="option">
              <input type="checkbox" name="systeme" onchange="this.form.submit()" <?= coche($filtres['systeme']) ?>>
              <span>Système</span>
            </label>
            <label class="option">
              <input type="checkbox" name="participation" onchange="this.form.submit()" <?= coche($filtres['participation']) ?>>
              <span>Participations</span>
            </label>
          </aside>
        </div>
      </form>
    </main>

  </div>
</body>

</html>