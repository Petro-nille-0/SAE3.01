      <p class="fil">Tableau de bord / <strong>Journaux d’activité</strong></p>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <div class="entete">
        <div>
          <h1>Journaux d’activité</h1>
          <p class="sous-titre">Traçabilité des connexions et des actions des utilisateurs</p>
        </div>
        <div class="entete-actions"><a class="bouton-retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a></div>
      </div>

      <?php if ($erreurTable): ?>
        <div class="message erreur" role="alert">La table JOURNAL est introuvable. Exécutez <code>sql/admin.sql</code> sur la base.</div>
      <?php endif; ?>

      <section class="bloc pleine">
        <form class="barre" method="get" action="">
            <input type="hidden" name="page" value="journaux">
          <input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Rechercher un acteur, une IP, une action…" aria-label="Rechercher un acteur, une IP ou une action">
          <select name="acteur" aria-label="Acteur" onchange="this.form.submit()">
            <option value="">Acteur : Tous</option>
            <?php foreach ($acteurs as $a): ?>
              <option value="<?= h($a['id_utilisateur']) ?>"<?= $f['acteur'] === $a['id_utilisateur'] ? ' selected' : '' ?>><?= h(acteur_affiche($a['prenom_utilisateur'], $a['nom_utilisateur'], $a['id_utilisateur'])) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="evenement" aria-label="Événement" onchange="this.form.submit()">
            <option value="">Événement : Tous</option>
            <?php foreach (Journal::EVENEMENTS as $cle => $lib): ?>
              <option value="<?= h($cle) ?>"<?= $f['evenement'] === $cle ? ' selected' : '' ?>><?= h($lib) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="periode" aria-label="Période" onchange="this.form.submit()">
            <?php foreach (['24h' => '24 heures', '7j' => '7 jours', '30j' => '30 jours', 'tout' => 'Tout'] as $k => $lib): ?>
              <option value="<?= $k ?>"<?= $f['periode'] === $k ? ' selected' : '' ?>>Période : <?= h($lib) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="bouton bouton-auto" type="submit">Filtrer</button>
          <a class="bouton bouton-auto" href="<?= h(url('journaux-export', $exportParams)) ?>">Exporter (CSV)</a>
        </form>

        <div class="tableau-wrap">
          <table class="tableau">
            <thead><tr><th>Date</th><th>Acteur</th><th>Adresse IP</th><th>Début</th><th>Fin</th><th>Action</th><th>Résultat</th></tr></thead>
            <tbody>
            <?php if (!$lignes): ?>
              <tr><td colspan="7">Aucun événement pour ces critères.</td></tr>
            <?php endif; ?>
            <?php foreach ($lignes as $l):
                $d = strtotime((string) $l['date_debut']);
                $fin = $l['date_fin'] ? strtotime((string) $l['date_fin']) : null;
                $succes = $l['resultat'] === 'succes';
            ?>
              <tr>
                <td><?= date('d/m/Y', $d) ?></td>
                <td><?= h(acteur_affiche($l['prenom_utilisateur'], $l['nom_utilisateur'], $l['id_utilisateur'])) ?></td>
                <td><?= h($l['adresse_ip'] ?: '—') ?></td>
                <td><?= date('H:i', $d) ?></td>
                <td><?= $fin ? date('H:i', $fin) : '—' ?></td>
                <td><?= h($l['action_journal']) ?></td>
                <td><span class="statut"><span class="pastille <?= $succes ? 'succes' : 'echec' ?>"></span><?= $succes ? 'Succès' : 'Échec' ?></span></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <span class="entree-note"><?php if ($total > 0): ?>Affichage <?= ($page - 1) * Journal::PAR_PAGE + 1 ?>–<?= min($page * Journal::PAR_PAGE, $total) ?> sur <?= number_format($total, 0, ',', "\u{00A0}") ?> événements<?php else: ?>Aucun événement<?php endif; ?></span>
          <nav aria-label="Pagination">
            <?php if ($page > 1): ?><a class="bouton bouton-auto" href="<?= h(url_courante(['p' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <?php for ($i = max(1, $page - 2); $i <= min($nbPages, $page + 2); $i++): ?>
              <a class="bouton bouton-auto" href="<?= h(url_courante(['p' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $nbPages): ?><a class="bouton bouton-auto" href="<?= h(url_courante(['p' => $page + 1])) ?>">Suivant</a><?php endif; ?>
          </nav>
        </div>
      </section>
    
