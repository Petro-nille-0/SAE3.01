<?php
include __DIR__ . "/../controller.php";

// Données d'exemple : à remplacer par ta requête SQL
$projet = [
    'nom'         => 'Expérience 1',
    'description' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
];
$livrables = [
    ['nom' => 'Livrable.pdf', 'description' => 'Description du livrable'],
];
$creneaux = ['2027-01-22']; // jours avec un créneau disponible

// Calendrier : mois affiché (?mois=2027-01), 6 semaines de 7 jours
$moisParam = $_GET['mois'] ?? '2027-01';
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $moisParam)) {
    $moisParam = '2027-01';
}
$noms = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin',
         'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

$premier   = new DateTimeImmutable($moisParam . '-01');
$titreMois = $noms[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y');
$debut     = $premier->modify('-' . ((int) $premier->format('N') - 1) . ' days');
$aujourdhui = date('Y-m-d');

$jours = [];
for ($i = 0; $i < 42; $i++) {
    $d   = $debut->modify("+$i days");
    $iso = $d->format('Y-m-d');
    $classes = ['jour'];
    if ((int) $d->format('N') >= 6)                 $classes[] = 'weekend';
    if ($d->format('Y-m') !== $moisParam)           $classes[] = 'hors-mois';
    if ($iso === $aujourdhui)                       $classes[] = 'aujourdhui';
    if (in_array($iso, $creneaux, true))            $classes[] = 'creneau';
    $jours[] = ['num' => $d->format('j'), 'classes' => implode(' ', $classes)];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= htmlspecialchars($projet['nom']) ?></title>
    <link rel="stylesheet" href="../global.css">
    <link rel="stylesheet" href="../styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode="<?= htmlspecialchars($Theme ?? 'mode-clair') ?>">
  <div class="projet-page">

    <aside class="sidebar">
      <div class="logo">
        <img class="justelelogonoir" src="../image/justelelogonoir-1.png" alt="">
        <div class="nom-logo">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="../accueil/accueil.php">
          <img src="../image/heroicons-rectangle-group.svg" alt=""><span>Tableau de bord</span>
        </a>
        <a class="menu-item" href="../Profil/profil.php">
          <img src="../image/icon-park-outline-avatar.svg" alt=""><span>Mon profil</span>
        </a>
        <a class="menu-item" href="../Notification/notification.php">
          <img src="../image/f7-doc.svg" alt=""><span>Notifications</span>
        </a>
      </nav>
    </aside>

    <main class="contenu">
      <div class="entete-haut">
        <div class="fil-dariane">
          <a class="section" href="../accueil/accueil.php">Tableau de bord</a>
          <img class="chevron" src="../image/vector.svg" alt="">
          <a class="section" href="../Experience_full/experience_liste.php">Listes des projets</a>
          <img class="chevron" src="../image/vector.svg" alt="">
          <span class="page-courante"><?= htmlspecialchars($projet['nom']) ?></span>
        </div>
        <button class="Theme" type="button" aria-label="Changer de thème">
          <img class="tabler-sun-moon" src="../image/tabler-sun-moon.svg" alt="">
        </button>
      </div>

      <h1 class="titre"><?= htmlspecialchars($projet['nom']) ?></h1>

      <div class="colonnes">

        <section class="colonne-calendrier">
          <h2>Calendrier du projets :</h2>

          <div class="carte carte-calendrier">
            <button class="info" type="button" aria-label="Informations">i</button>

            <div class="calendrier">
              <div class="calendrier-titre"><?= htmlspecialchars($titreMois) ?></div>
              <div class="grille jours-semaine">
                <span>lun.</span><span>mar.</span><span>mer.</span><span>jeu.</span>
                <span>ven.</span><span class="weekend">sam.</span><span class="weekend">dim.</span>
              </div>
              <div class="grille">
                <?php foreach ($jours as $j): ?>
                  <span class="<?= $j['classes'] ?>"><?= $j['num'] ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <a class="bouton" href="#">S’inscrire à un créneau</a>
        </section>

        <div class="colonne-droite">
          <section class="carte">
            <div class="encadre">
              <h3>Description de l’expérimentation :</h3>
              <p><?= htmlspecialchars($projet['description']) ?></p>
            </div>
          </section>

          <section class="carte">
            <h2 class="titre-carte">Livrables public</h2>
            <?php foreach ($livrables as $l): ?>
              <a class="livrable" href="#">
                <h3><?= htmlspecialchars($l['nom']) ?></h3>
                <p><?= htmlspecialchars($l['description']) ?></p>
              </a>
            <?php endforeach; ?>
          </section>
        </div>

      </div>
    </main>

  </div>
</body>

</html>