      <p class="fil">Tableau de bord / <strong>Interfaces externes</strong></p>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <div class="entete">
        <div>
          <h1>Interfaces externes</h1>
          <p class="sous-titre">Connecter l’application aux services et fournisseurs externes</p>
        </div>
        <a class="bouton-retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a>
      </div>

      <?= flash_afficher() ?>
      <?php if ($erreurBdd): ?><div class="message erreur" role="alert">Table SERVICE_EXTERNE introuvable : exécutez <code>sql/admin.sql</code>.</div><?php endif; ?>

      <section class="duo">
        <article class="bloc">
          <h2>Services connectés</h2>
          <div class="liste">
          <?php foreach ($services as $k => $s): $pastille = $s['pastille']; $texte = $s['statut']; ?>
            <div class="entree service<?= $k === $code ? ' selectionne' : '' ?>">
              <div>
                <p class="entree-titre"><?= h($s['nom_service']) ?></p>
                <p class="entree-note"><?= h((string) $s['description']) ?></p>
                <p class="statut"><span class="pastille <?= $pastille ?>"></span><?= h($texte) ?></p>
              </div>
              <a class="bouton bouton-auto" href="<?= h(url('interfaces', ['service' => $k])) ?>">Configurer</a>
            </div>
          <?php endforeach; ?>
          </div>
        </article>

        <?php if ($cur !== null): ?>
        <article class="bloc">
          <h2><?= h($cur['nom_service']) ?></h2>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?><input type="hidden" name="service" value="<?= h($code) ?>">
            <?php foreach (ServiceExterne::CHAMPS[$code] as $def):
                [$nom, $lib, $type] = $def; $val = (string) ($cur['cfg'][$nom] ?? ''); ?>
              <?php if ($type === 'check'): ?>
                <label class="case"><input type="checkbox" name="<?= h($nom) ?>" value="1"<?= $val === '1' ? ' checked' : '' ?>> <?= h($lib) ?></label>
              <?php elseif ($type === 'select'): ?>
                <label><?= h($lib) ?>
                  <select name="<?= h($nom) ?>"><?php foreach ($def[3] as $k => $o): ?><option value="<?= h($k) ?>"<?= $val === $k ? ' selected' : '' ?>><?= h($o) ?></option><?php endforeach; ?></select>
                </label>
              <?php elseif ($type === 'secret'): ?>
                <label><?= h($lib) ?>
                  <input type="password" name="<?= h($nom) ?>" autocomplete="new-password" placeholder="<?= $cur['secret_chiffre'] ? '•••••••• (inchangé si vide)' : '' ?>">
                </label>
              <?php else: ?>
                <label><?= h($lib) ?> <input type="<?= $type === 'number' ? 'number' : ($type === 'url' ? 'url' : 'text') ?>" name="<?= h($nom) ?>" maxlength="255" value="<?= h($val) ?>"></label>
              <?php endif; ?>
            <?php endforeach; ?>
            <p class="entree-note">Le test utilise la configuration <strong>enregistrée</strong> : enregistrez d’abord vos modifications.</p>
            <?php if ($cur['dernier_test']): ?>
              <p class="entree-note">Dernier test : <?= h(date('d/m/Y à H:i', strtotime((string) $cur['dernier_test']))) ?> — <?= (int) $cur['test_ok'] === 1 ? 'réussi' : 'échoué' ?></p>
            <?php endif; ?>
            <div class="ligne">
              <button class="bouton primaire" type="submit" name="action" value="enregistrer">Enregistrer</button>
              <button class="bouton" type="submit" name="action" value="tester" formnovalidate>Tester la connexion</button>
            </div>
          </form>
        </article>
        <?php endif; ?>
      </section>
    
