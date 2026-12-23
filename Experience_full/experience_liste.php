<?php
include __DIR__ . "/../controller.php";
$conn = connect();

// Recherche et filtres
$recherche   = trim($_GET['q'] ?? '');
$enCours     = isset($_GET['en_cours']);
$archives    = isset($_GET['archives']);
$retribution = isset($_GET['retribution']);
$membre      = isset($_GET['membre']); // "dont je suis déjà participant" : à brancher

$projets = getExperimentations($conn, $recherche, $enCours, $archives, $retribution);

$statuts      = ['en_cours' => 'En cours', 'planifiee' => 'Planifiée', 'terminee' => 'Terminée'];
$retributions = ['bon_achat' => 'Bon d’achat', 'virement' => 'Virement', 'aucune' => 'Aucune'];

function coche($actif)
{
  return $actif ? 'checked' : '';
}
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
        <img class="justelelogonoir" src="../image/justelelogonoir.png" alt="">
          <div class="nom-logo">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="../index.php?page=accueil">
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
          <a class="section" href="../index.php?page=accueil">Tableau de bord</a>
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
              <a class="projet" href="../Projet/projet_participant.php?id=<?= urlencode($p['id_exp']) ?>">
                <h2><?= htmlspecialchars($p['titre_exp']) ?></h2>
                <p>Date de création : <?= $p['date_creation_exp'] ? date('d/m/Y', strtotime($p['date_creation_exp'])) : '—' ?>,
                  Statut : “<?= htmlspecialchars($statuts[$p['statut_exp']] ?? (string) $p['statut_exp']) ?>”,
                  Rétribution : <?= htmlspecialchars($retributions[$p['type_retribution']] ?? 'Aucune') ?></p>
              </a>
            <?php endforeach; ?>
          </section>

          <aside class="carte filtre">
            <h2>Filtre :</h2>
            <label class="option">
              <input type="checkbox" name="retribution" onchange="this.form.submit()" <?= coche($retribution) ?>> <span>Projets avec rétribution</span>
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