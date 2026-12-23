<?php
include __DIR__ . "/../controller.php";
$conn = connect();

// Expérience demandée (?id=EXP01), sinon retour à la liste
$projet = getExperimentationDetail($conn, $_GET['id'] ?? '');
if ($projet === null) {
    header('Location: ../Experience_full/experience_liste.php');
    exit;
}
$idUrl = urlencode($projet['id_exp']);

$statuts      = ['en_cours' => 'En cours', 'planifiee' => 'Planifiée', 'terminee' => 'Terminée'];
$retributions = ['bon_achat' => 'Bon d’achat', 'virement' => 'Virement', 'aucune' => 'Aucune'];

function dateFr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '—'; }

// Durée et nombre de sessions
$duree = '';
if ($projet['duree_session_min']) {
    [$h, $m] = array_map('intval', explode(':', $projet['duree_session_min']));
    $minutes = $h * 60 + $m;
    $duree = ($minutes >= 60 && $minutes % 60 === 0) ? ($minutes / 60) . ' h' : $minutes . ' min';
}
$nb = (int) $projet['nb_sessions'];
$sessions = $nb . ' session' . ($nb > 1 ? 's' : '') . ($duree ? ' de ' . $duree : '');

$livrables = []; // à brancher quand la table des livrables sera connue

// Calendrier : mois affiché (?mois=2025-10), par défaut le mois de début de l'expérience
$debutExp   = $projet['date_debut_exp'];
$finExp     = $projet['date_fin_exp'];
$moisDefaut = $debutExp ? substr($debutExp, 0, 7) : date('Y-m');
$moisParam  = $_GET['mois'] ?? $moisDefaut;
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $moisParam)) {
    $moisParam = $moisDefaut;
}
$noms = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin',
         'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

$premier    = new DateTimeImmutable($moisParam . '-01');
$titreMois  = $noms[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y');
$precedent  = $premier->modify('-1 month')->format('Y-m');
$suivant    = $premier->modify('+1 month')->format('Y-m');
$debut      = $premier->modify('-' . ((int) $premier->format('N') - 1) . ' days');
$aujourdhui = date('Y-m-d');

$jours = [];
for ($i = 0; $i < 42; $i++) {
    $d   = $debut->modify("+$i days");
    $iso = $d->format('Y-m-d');
    $dansMois = $d->format('Y-m') === $moisParam;

    $classes = ['jour'];
    if ((int) $d->format('N') >= 6) $classes[] = 'weekend';
    if (!$dansMois)                 $classes[] = 'hors-mois';
    if ($iso === $aujourdhui)       $classes[] = 'aujourdhui';
    if ($dansMois && $debutExp && $finExp && $iso >= $debutExp && $iso <= $finExp) {
        $classes[] = 'periode';
    }
    $jours[] = ['num' => $d->format('j'), 'classes' => implode(' ', $classes)];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= htmlspecialchars($projet['titre_exp']) ?></title>
    <link rel="stylesheet" href="../global.css">
    <link rel="stylesheet" href="../styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode="<?= htmlspecialchars($Theme ?? 'mode-clair') ?>">
  <script src="../theme.js"></script>

  <div class="projet-page">

    <aside class="sidebar">
      <div class="logo">
        <img class="justelelogonoir" src="../image/justelelogonoir.png" alt="">
        <div class="nom-logo">UMLAB</div>
      </div>
      <nav class="menu">
        <a class="menu-item" href="../index.php?page=accueileileil">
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
          <a class="section" href="../index.php?page=accueileileileil">Tableau de bord</a>
          <img class="chevron" src="../image/vector.svg" alt="">
          <a class="section" href="../Experience_full/experience_liste.php">Listes des projets</a>
          <img class="chevron" src="../image/vector.svg" alt="">
          <span class="page-courante"><?= htmlspecialchars($projet['titre_exp']) ?></span>
        </div>
        <button class="Theme" type="button" aria-label="Changer de thème">
          <img class="tabler-sun-moon" src="../image/tabler-sun-moon.svg" alt="">
        </button>
      </div>

      <h1 class="titre"><?= htmlspecialchars($projet['titre_exp']) ?></h1>

      <div class="colonnes">

        <section class="colonne-calendrier">
          <h2>Calendrier du projets :</h2>

          <div class="carte carte-calendrier">
            <button class="info" type="button" aria-label="Informations">i</button>

            <div class="calendrier">
              <div class="calendrier-titre">
                <a href="?id=<?= $idUrl ?>&amp;mois=<?= $precedent ?>" aria-label="Mois précédent">‹</a>
                <span><?= htmlspecialchars($titreMois) ?></span>
                <a href="?id=<?= $idUrl ?>&amp;mois=<?= $suivant ?>" aria-label="Mois suivant">›</a>
              </div>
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

          <?php if ($projet['statut_exp'] !== 'terminee'): ?>
            <a class="bouton" href="#">S’inscrire à un créneau</a>
          <?php endif; ?>
        </section>

        <div class="colonne-droite">
          <section class="carte">
            <div class="encadre">
              <h3>Description de l’expérimentation :</h3>
              <p><?= htmlspecialchars($projet['description_exp'] ?? '') ?></p>
              <p class="details">
                Du <?= dateFr($projet['date_debut_exp']) ?> au <?= dateFr($projet['date_fin_exp']) ?>
                · <?= htmlspecialchars($sessions) ?>
                · Statut : <?= htmlspecialchars($statuts[$projet['statut_exp']] ?? (string) $projet['statut_exp']) ?>
                · Rétribution : <?= htmlspecialchars($retributions[$projet['type_retribution']] ?? 'Aucune') ?>
              </p>
            </div>
          </section>

          <section class="carte">
            <h2 class="titre-carte">Livrables public</h2>
            <?php if (empty($livrables)): ?>
              <p class="vide">Aucun livrable pour le moment.</p>
            <?php endif; ?>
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