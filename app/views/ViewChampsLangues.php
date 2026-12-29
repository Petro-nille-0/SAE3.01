<?php
// Champs « langues parlées » : une case + un niveau par langue.
// Variables : $toutes (langues), $choisies (id_langue => niveau), $desactive (bool, facultatif)
$desactive = $desactive ?? false;
?>
<fieldset class="langues"><legend>Langues parlées</legend>
<?php foreach ($toutes as $l): $id = (string) $l['id_langue']; $coche = array_key_exists($id, $choisies); ?>
  <div class="langue-ligne">
    <label class="case"><input type="checkbox" name="langue[<?= h($id) ?>]" value="1"<?= $coche ? ' checked' : '' ?><?= $desactive ? ' disabled' : '' ?>> <?= h((string) $l['libelle_langue']) ?></label>
    <select class="champ" name="niveau[<?= h($id) ?>]"<?= $desactive ? ' disabled' : '' ?> aria-label="Niveau en <?= h((string) $l['libelle_langue']) ?>">
      <option value="">Niveau</option>
      <?php foreach (Langue::NIVEAUX as $k => $lib): ?>
        <option value="<?= h($k) ?>"<?= (($choisies[$id] ?? null) === $k) ? ' selected' : '' ?>><?= h($lib) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
<?php endforeach; ?>
</fieldset>
