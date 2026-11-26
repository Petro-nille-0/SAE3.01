<?php
// Variables attendues (définies par chaque page avant l'inclusion) :
// $titre, $css (tableau de feuilles de style), $mainClass, $actif ('dashboard' pour le tableau de bord)
require_once __DIR__ . '/theme-logic.php';
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$titre     = $titre     ?? 'Administration';
$css       = $css       ?? ['/SAE3.01-1/Css/style.css'];
$mainClass = $mainClass ?? 'contenu';
$actif     = $actif     ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> – Administrateur · UMLAB</title>
<?php foreach ($css as $feuille): ?>
  <link rel="stylesheet" href="<?= e($feuille) ?>">
<?php endforeach; ?>
</head>
<body class="<?= htmlspecialchars($theme) ?>">
  <div class="page">

    <aside class="sidebar">
      <div class="logo">
        <img src="/SAE3.01-1/Image/logo_LEMANS_UNIVERSITE_Noir.png" alt="Logo UMLAB">
        <span>UMLAB</span>
      </div>
      <nav class="menu" aria-label="Menu principal">
        <a class="menu-item" href="TableauDeBord.php"<?= $actif === 'dashboard' ? ' aria-current="page"' : '' ?>>
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="9" width="13" height="10" rx="1"/><rect x="22" y="9" width="14" height="7" rx="1"/><rect x="5" y="23" width="13" height="8" rx="1"/><rect x="22" y="20" width="14" height="11" rx="1"/></svg></span>
          <span class="txt">Tableau de bord</span>
        </a>
        <a class="menu-item" href="#">
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="20.5" cy="13" r="6.5"/><path d="M7 36c0-8 6-13 13.500-13S34 28 34 36z"/></svg></span>
          <span class="txt">Mon profil</span>
        </a>
        <a class="menu-item" href="#">
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M9 4h16l8 8v25H9z"/><path d="M25 4v8h8"/></svg></span>
          <span class="txt">Notifications</span>
        </a>
      </nav>
    </aside>

    <main class="<?= e($mainClass) ?>">
