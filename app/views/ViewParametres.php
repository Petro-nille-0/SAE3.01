      <p class="fil">Tableau de bord / <strong>Paramètres</strong></p>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <div class="entete">
        <div>
          <h1>Paramètres</h1>
          <p class="sous-titre">Application, règles d’inscription, rétribution et libellés</p>
        </div>
        <div class="entete-actions"><a class="bouton-retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a></div>
      </div>

      <?= flash_afficher() ?>

      <section class="duo">
        <article class="bloc">
          <h2>Application</h2>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?><input type="hidden" name="action" value="general">
            <label>Nom de l’application <input type="text" name="nom" maxlength="40" required value="<?= h(Parametre::get('app.nom')) ?>"></label>
            <div class="ligne">
              <label>Langue par défaut
                <select name="langue">
                  <?php foreach (LANGUES_APP as $k => $lib): ?><option value="<?= $k ?>"<?= Parametre::get('app.langue_defaut') === $k ? ' selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
                </select>
              </label>
              <label>Thème par défaut
                <select name="theme">
                  <option value="mode-clair"<?= Parametre::get('app.theme_defaut') === 'mode-clair' ? ' selected' : '' ?>>Clair</option>
                  <option value="mode-sombre"<?= Parametre::get('app.theme_defaut') === 'mode-sombre' ? ' selected' : '' ?>>Sombre</option>
                </select>
              </label>
            </div>
            <fieldset>
              <legend>Langues disponibles</legend>
              <div class="ligne">
                <?php foreach (LANGUES_APP as $k => $lib): ?>
                  <label class="case"><input type="checkbox" name="langues[]" value="<?= $k ?>"<?= in_array($k, $langues, true) ? ' checked' : '' ?>> <?= h($lib) ?></label>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <button class="bouton primaire" type="submit">Enregistrer</button>
          </form>
        </article>

        <article class="bloc">
          <h2>Règles d’inscription</h2>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?><input type="hidden" name="action" value="inscription">
            <div class="ligne">
              <label>Inscriptions simultanées max. <input type="number" name="max_actives" min="1" max="50" required value="<?= h(Parametre::get('inscr.max_actives')) ?>"></label>
              <label>Âge minimum <input type="number" name="age_min" min="0" max="99" required value="<?= h(Parametre::get('inscr.age_min')) ?>"></label>
            </div>
            <label>Délai d’annulation avant la séance (heures) <input type="number" name="delai_annulation" min="0" max="720" required value="<?= h(Parametre::get('inscr.delai_annulation_h')) ?>"></label>
            <fieldset>
              <legend>Par défaut</legend>
              <label class="case"><input type="checkbox" name="validation" value="1"<?= Parametre::bool('inscr.validation_defaut') ? ' checked' : '' ?>> Inscription soumise à validation par le responsable</label>
              <label class="case"><input type="checkbox" name="consentement" value="1"<?= Parametre::bool('inscr.consentement_obligatoire') ? ' checked' : '' ?>> Consentement obligatoire pour s’inscrire</label>
            </fieldset>
            <button class="bouton primaire" type="submit">Enregistrer</button>
          </form>
        </article>
      </section>

      <section class="duo">
        <article class="bloc">
          <h2>Types et modalités de rétribution</h2>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?><input type="hidden" name="action" value="retribution">
            <fieldset>
              <legend>Types de rétribution proposés</legend>
              <?php foreach (TYPES_RETRIBUTION as $k => $lib): ?>
                <label class="case"><input type="checkbox" name="types[]" value="<?= h($k) ?>"<?= in_array($k, $typesRetrib, true) ? ' checked' : '' ?>> <?= h($lib) ?></label>
              <?php endforeach; ?>
            </fieldset>
            <label>Délai d’envoi après la participation (jours) <input type="number" name="delai_envoi" min="0" max="365" required value="<?= h(Parametre::get('retrib.delai_envoi_j')) ?>"></label>
            <label class="case"><input type="checkbox" name="validation_manuelle" value="1"<?= Parametre::bool('retrib.validation_manuelle') ? ' checked' : '' ?>> L’enseignant-chercheur valide chaque attribution</label>
            <button class="bouton primaire" type="submit">Enregistrer</button>
          </form>
        </article>

        <article class="bloc">
          <h2>Ajouter un libellé</h2>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?><input type="hidden" name="action" value="libelle_ajout">
            <label>Clé <input type="text" name="cle" placeholder="ex. experience.archiver" required pattern="[a-z0-9_.\-]{3,100}"></label>
            <label>Libellé par défaut <input type="text" name="defaut" maxlength="255" required></label>
            <button class="bouton primaire" type="submit">Ajouter</button>
          </form>
        </article>
      </section>

      <section class="bloc pleine">
        <h2>Libellés de l’interface</h2>
        <div class="tableau-wrap">
          <table class="tableau">
            <thead><tr><th>Clé</th><th>Libellé par défaut</th><th>Libellé personnalisé</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$libelles): ?><tr><td colspan="4">Aucun libellé.</td></tr><?php endif; ?>
            <?php foreach ($libelles as $l): ?>
              <tr>
                <td><?= h($l['cle']) ?></td>
                <td><?= h($l['defaut']) ?></td>
                <td>
                  <form method="post" action="" id="f-<?= h($l['cle']) ?>">
                    <?= csrf_champ() ?><input type="hidden" name="action" value="libelle"><input type="hidden" name="cle" value="<?= h($l['cle']) ?>">
                    <input type="text" name="personnalise" maxlength="255" value="<?= h((string) $l['personnalise']) ?>" aria-label="Libellé personnalisé pour <?= h($l['cle']) ?>">
                  </form>
                </td>
                <td class="actions">
                  <button class="bouton bouton-auto" type="submit" form="f-<?= h($l['cle']) ?>">Enregistrer</button>
                  <form method="post" action="" style="display:inline">
                    <?= csrf_champ() ?><input type="hidden" name="action" value="libelle_reset"><input type="hidden" name="cle" value="<?= h($l['cle']) ?>">
                    <button class="bouton bouton-auto" type="submit"<?= $l['personnalise'] === null ? ' disabled' : '' ?>>Réinitialiser</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    
