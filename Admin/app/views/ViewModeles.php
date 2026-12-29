      <p class="fil">Tableau de bord / <strong>Modèles d’expériences</strong></p>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <div class="entete">
        <div>
          <h1>Modèles d’expériences</h1>
          <p class="sous-titre">Modèles globaux proposés aux enseignants-chercheurs</p>
        </div>
        <a class="bouton-retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a>
      </div>

      <?= flash_afficher() ?>
      <?php if ($erreurBdd): ?><div class="message erreur" role="alert">Table ou colonne introuvable : exécutez <code>sql/admin.sql</code>.</div><?php endif; ?>

      <section class="duo duo-large">
        <article class="bloc">
          <form class="barre" method="get" action="">
            <input type="hidden" name="page" value="modeles">
            <input type="search" name="q" value="<?= h($q) ?>" placeholder="Rechercher un modèle…" aria-label="Rechercher un modèle">
            <select name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()">
              <option value="">Statut : Tous</option>
              <?php foreach (ModeleExperimentation::STATUTS as $k => $lib): ?><option value="<?= $k ?>"<?= $fStatut === $k ? ' selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
            </select>
            <a class="bouton bouton-auto primaire" href="<?= h(url('modeles', ['nouveau' => 1])) ?>">Créer un modèle</a>
          </form>
          <div class="tableau-wrap">
            <table class="tableau">
              <thead><tr><th>Modèle</th><th>Durée</th><th>Sessions</th><th>Utilisations</th><th>Statut</th><th>Actions</th></tr></thead>
              <tbody>
              <?php if (!$modeles): ?><tr><td colspan="6">Aucun modèle.</td></tr><?php endif; ?>
              <?php foreach ($modeles as $m):
                  $pastille = ['publie' => '', 'brouillon' => 'a-traiter', 'archive' => 'off'][$m['statut_modele']] ?? 'off';
                  $arch = $m['statut_modele'] === 'archive';
              ?>
              <tr<?= $sel && $sel['id_modele'] === $m['id_modele'] ? ' class="selectionne"' : '' ?>>
                <td><strong><?= h($m['nom_modele']) ?></strong><br><span class="entree-note"><?= h((string) $m['description_modele']) ?></span></td>
                <td><?= ModeleExperimentation::minutes($m['duree_session_defaut']) ?> min</td>
                <td><?= (int) $m['nb_session_defaut'] ?></td>
                <td><?= (int) $m['nb_utilisations'] ?></td>
                <td><span class="statut"><span class="pastille <?= $pastille ?>"></span><?= h(ModeleExperimentation::STATUTS[$m['statut_modele']] ?? $m['statut_modele']) ?></span></td>
                <td class="actions">
                  <a class="bouton bouton-auto" href="<?= h(url_courante(['id' => $m['id_modele'], 'nouveau' => null])) ?>">Modifier</a>
                  <form method="post" action=""><?= csrf_champ() ?><input type="hidden" name="action" value="dupliquer"><input type="hidden" name="id" value="<?= h($m['id_modele']) ?>"><button class="bouton bouton-auto" type="submit">Dupliquer</button></form>
                  <form method="post" action=""><?= csrf_champ() ?><input type="hidden" name="action" value="<?= $arch ? 'restaurer' : 'archiver' ?>"><input type="hidden" name="id" value="<?= h($m['id_modele']) ?>"><button class="bouton bouton-auto" type="submit"><?= $arch ? 'Restaurer' : 'Archiver' ?></button></form>
                  <form method="post" action="" onsubmit="return confirm('Supprimer définitivement ce modèle ?')"><?= csrf_champ() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= h($m['id_modele']) ?>"><button class="bouton bouton-auto" type="submit"<?= (int) $m['nb_utilisations'] > 0 ? ' disabled title="Utilisé par des expérimentations"' : '' ?>>Supprimer</button></form>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="entree-note">Un modèle utilisé par au moins une expérimentation ne peut pas être supprimé : archivez-le à la place.</p>
          <div class="pagination">
            <span class="entree-note"><?= $total > 0 ? (($page - 1) * ModeleExperimentation::PAR_PAGE + 1) . '–' . min($page * ModeleExperimentation::PAR_PAGE, $total) . ' sur ' . $total . ' modèle' . ($total > 1 ? 's' : '') : 'Aucun modèle' ?></span>
            <nav aria-label="Pagination">
              <?php if ($page > 1): ?><a class="bouton bouton-auto" href="<?= h(url_courante(['p' => $page - 1])) ?>">Précédent</a><?php endif; ?>
              <?php for ($i = max(1, $page - 2); $i <= min($nbPages, $page + 2); $i++): ?>
                <a class="bouton bouton-auto" href="<?= h(url_courante(['p' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
              <?php endfor; ?>
              <?php if ($page < $nbPages): ?><a class="bouton bouton-auto" href="<?= h(url_courante(['p' => $page + 1])) ?>">Suivant</a><?php endif; ?>
            </nav>
          </div>
        </article>

        <article class="bloc">
          <h2><?= $f['id_modele'] !== '' ? h($f['nom_modele']) : 'Nouveau modèle' ?></h2>
          <p class="entree-note"><?= $f['id_modele'] !== '' ? 'Modèle ' . h($f['id_modele']) . ' · ' . (int) $f['nb_utilisations'] . ' utilisation' . ((int) $f['nb_utilisations'] > 1 ? 's' : '') : 'Renseignez les valeurs par défaut proposées aux chercheurs' ?></p>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="id" value="<?= h($f['id_modele']) ?>">
            <label>Nom du modèle <input type="text" name="nom" maxlength="50" required value="<?= h($f['nom_modele']) ?>"></label>
            <label>Description <input type="text" name="description" maxlength="50" value="<?= h((string) $f['description_modele']) ?>"></label>
            <div class="ligne">
              <label>Sessions par défaut <input type="number" name="sessions" value="<?= (int) $f['nb_session_defaut'] ?>" min="1" max="100" required></label>
              <label>Durée d’une session (min) <input type="number" name="duree" value="<?= ModeleExperimentation::minutes($f['duree_session_defaut']) ?>" min="5" max="600" required></label>
            </div>
            <label>Statut
              <select name="statut"><?php foreach (ModeleExperimentation::STATUTS as $k => $lib): ?><option value="<?= $k ?>"<?= $f['statut_modele'] === $k ? ' selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?></select>
            </label>
            <button class="bouton primaire" type="submit"><?= $f['id_modele'] !== '' ? 'Enregistrer le modèle' : 'Créer le modèle' ?></button>
          </form>
        </article>
      </section>
    
