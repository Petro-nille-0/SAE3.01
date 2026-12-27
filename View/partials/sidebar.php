<aside class="sidebar">
  <div class="logo">
    <img class="justelelogonoir" src="image/justelelogonoir.png" alt="">
    <div class="nom-logo">UMLAB</div>
  </div>
  <nav class="menu">
    <a class="menu-item" href="index.php?page=accueil">
      <img src="image/heroicons-rectangle-group.svg" alt=""><span>Tableau de bord</span>
    </a>
    <a class="menu-item" href="index.php?page=profil">
        <img src="image/icon-park-outline--avatar.svg" alt=""><span>Mon profil</span>
    </a>
    <a class="menu-item" href="index.php?page=notifications">
      <img src="image/akar-icons--bell.svg" alt=""><span>Notifications</span>
      <?php if (!empty($nbNonLues)): ?>
        <span class="badge"><?= (int) $nbNonLues ?></span>
      <?php endif; ?>
    </a>
  </nav>
</aside>