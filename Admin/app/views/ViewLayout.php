<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titre) ?> – Administrateur · <?= h($nomApp) ?></title>
<?php foreach ($css as $feuille): ?>
  <link rel="stylesheet" href="<?= h(asset('css/' . $feuille)) ?>?v=<?= time() ?>">
<?php endforeach; ?>
<?php if ($actif !== 'dashboard'): ?>
  <link rel="stylesheet" href="<?= h(asset('css/haut-droite.css')) ?>?v=<?= time() ?>">
<?php endif; ?>
</head>
<?php
try { $nbNotifs = Notification::nonLues((string) Auth::idCourant()); } catch (Throwable $e) { $nbNotifs = 0; }
?>
<body class="<?= h($theme) ?>">
  <div class="page">

    <aside class="sidebar">
      <div class="logo">
        <img src="<?= h(asset('image/logo_LEMANS_UNIVERSITE_Noir.png')) ?>" alt="Logo <?= h($nomApp) ?>">
        <span><?= h($nomApp) ?></span>
      </div>
      <nav class="menu" aria-label="Menu principal">
        <a class="menu-item" href="<?= h(url('tableau-de-bord')) ?>"<?= $actif === 'dashboard' ? ' aria-current="page"' : '' ?>>
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="9" width="13" height="10" rx="1"/><rect x="22" y="9" width="14" height="7" rx="1"/><rect x="5" y="23" width="13" height="8" rx="1"/><rect x="22" y="20" width="14" height="11" rx="1"/></svg></span>
          <span class="txt">Tableau de bord</span>
        </a>
        <a class="menu-item" href="#">
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="20.5" cy="13" r="6.5"/><path d="M7 36c0-8 6-13 13.500-13S34 28 34 36z"/></svg></span>
          <span class="txt">Mon profil</span>
        </a>
        <a class="menu-item" href="<?= h(url('notifications')) ?>"<?= $actif === 'notifications' ? ' aria-current="page"' : '' ?>>
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M9 4h16l8 8v25H9z"/><path d="M25 4v8h8"/></svg></span>
          <span class="txt">Notifications<?php if ($nbNotifs > 0): ?> <span title="Messages non lus" style="margin-left:6px;padding:0 7px;border-radius:10px;background:#cf4a1e;color:#fff;font-size:.8em"><?= (int) $nbNotifs ?></span><?php endif; ?></span>
        </a>
        <a class="menu-item" href="<?= h(url('deconnexion')) ?>">
          <span class="ico"><svg viewBox="0 0 41 41" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M16 6H7v29h9"/><path d="M15 20.500h19M27 13l7 7.500-7 7.500"/></svg></span>
          <span class="txt">Déconnexion</span>
        </a>
      </nav>
    </aside>

    <main class="<?= h($mainClass) ?>">
<?= $contenu ?>
    </main>

  </div>
<?= $scripts ?? '' ?>
</body>
</html>
