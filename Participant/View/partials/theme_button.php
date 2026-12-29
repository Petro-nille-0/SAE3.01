<?php
$retour = 'index.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
?>
<form class="theme-form" method="post" action="index.php?page=theme">
  <input type="hidden" name="retour" value="<?= htmlspecialchars($retour) ?>">
  <button class="Theme" type="submit"
          aria-label="<?= $theme === 'mode-sombre' ? 'Passer au thème clair' : 'Passer au thème sombre' ?>">
    <img class="tabler-sun-moon" src="image/tabler--sun-moon.svg" alt="">
  </button>
</form>