      <nav class="fil" aria-label="Fil d’Ariane">
        <a href="<?= h(url('tableau-de-bord')) ?>">Tableau de bord</a>
        <span aria-hidden="true">›</span>
        <strong aria-current="page">Rôles et permissions</strong>
      </nav>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <a class="retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a>

      <div class="titre">
        <h1>Rôles et permissions</h1>
        <p class="sous-titre">Définir ce que chaque rôle peut consulter et modifier</p>
      </div>

      <?= flash_afficher() ?>
      <?php if ($erreurBdd): ?><div class="message erreur" role="alert">Tables ROLE_APP / PERMISSION introuvables : exécutez <code>sql/admin.sql</code>.</div><?php endif; ?>

      <div class="barre">
        <div class="groupe">
          <input class="champ champ-recherche" id="rech" type="search" placeholder="Rechercher une permission…" aria-label="Rechercher une permission">
          <label class="champ champ-select">
            <select id="cat" aria-label="Catégorie">
              <option value="">Catégorie : Toutes</option>
              <?php foreach ($categories as $c): ?><option value="<?= h($c) ?>"><?= h($c) ?></option><?php endforeach; ?>
            </select>
          </label>
        </div>

        <button class="btn-contour btn-creer" type="button" id="ouvrir-role">Créer un rôle</button>

        <div class="groupe">
          <a class="btn-contour btn-annuler" href="<?= h(url('roles')) ?>">Annuler</a>
          <button class="btn-plein" type="submit" form="matrice">Enregistrer</button>
        </div>
      </div>

      <form id="matrice" method="post" action="">
        <?= csrf_champ() ?><input type="hidden" name="action" value="enregistrer">
        <div class="tableau">
          <table>
            <thead>
              <tr>
                <th scope="col">Permission</th>
                <?php foreach ($roles as $cle => $lib): ?>
                  <th scope="col"><?= h($lib) ?><?php if (!in_array($cle, $systeme, true)): ?>
                    <button class="btn-contour" type="submit" form="suppr-<?= h($cle) ?>" title="Supprimer ce rôle" aria-label="Supprimer le rôle <?= h($lib) ?>" onclick="return confirm('Supprimer ce rôle ?')">✕</button>
                  <?php endif; ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($permissions as $p): ?>
              <tr data-cat="<?= h($p['categorie']) ?>" data-txt="<?= h(mb_strtolower($p['libelle'])) ?>">
                <th scope="row"><?= h($p['libelle']) ?></th>
                <?php foreach ($roles as $cle => $lib):
                    $estAdmin = strtolower($cle) === strtolower(ROLE_ADMIN);
                    $ok = $estAdmin ? isset($accordees[$p['code_permission']][$cle]) : isset($accordees[$p['code_permission']][$cle]); ?>
                  <td class="<?= $ok ? 'oui' : 'non' ?>">
                    <input type="checkbox" name="perm[<?= h($p['code_permission']) ?>][]" value="<?= h($cle) ?>"
                           aria-label="<?= h($lib . ' : ' . $p['libelle']) ?>"<?= $ok ? ' checked' : '' ?><?= $estAdmin ? ' disabled title="Le rôle administrateur n’est pas modifiable"' : '' ?>>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </form>

      <?php foreach ($roles as $cle => $lib): if (in_array($cle, $systeme, true)) { continue; } ?>
        <form id="suppr-<?= h($cle) ?>" method="post" action="">
          <?= csrf_champ() ?><input type="hidden" name="action" value="supprimer_role"><input type="hidden" name="cle_role" value="<?= h($cle) ?>">
        </form>
      <?php endforeach; ?>

      <p class="legende">Cases cochées = autorisé &nbsp;·&nbsp; Le rôle Administrateur dispose de ses permissions en permanence.</p>

      <dialog id="dlg-role">
        <form class="dlg-form" method="post" action="">
          <?= csrf_champ() ?><input type="hidden" name="action" value="creer_role">
          <h2>Créer un rôle</h2>
          <label>Nom du rôle <input class="champ" type="text" name="libelle" required maxlength="60"></label>
          <div class="dlg-boutons">
            <button class="bouton bouton-contour" type="button" id="fermer-role">Annuler</button>
            <button class="bouton bouton-plein" type="submit">Créer</button>
          </div>
        </form>
      </dialog>

<?php ob_start(); ?>
  <script>
    const lignes = [...document.querySelectorAll('tbody tr[data-cat]')];
    function filtrer() {
      const t = document.getElementById('rech').value.trim().toLowerCase();
      const c = document.getElementById('cat').value;
      lignes.forEach(l => { l.hidden = !((!t || l.dataset.txt.includes(t)) && (!c || l.dataset.cat === c)); });
    }
    document.getElementById('rech').addEventListener('input', filtrer);
    document.getElementById('cat').addEventListener('change', filtrer);
    document.querySelectorAll('#matrice input[type=checkbox]:not(:disabled)').forEach(i =>
      i.addEventListener('change', () => { i.closest('td').className = i.checked ? 'oui' : 'non'; }));
    document.getElementById('ouvrir-role').addEventListener('click', () => document.getElementById('dlg-role').showModal());
    document.getElementById('fermer-role').addEventListener('click', () => document.getElementById('dlg-role').close());
  </script>
<?php $scripts = ob_get_clean(); ?>
