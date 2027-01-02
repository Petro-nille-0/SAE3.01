      <p class="fil">Tableau de bord / <strong>Notifications</strong></p>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <div class="entete">
        <div>
          <h1>Notifications</h1>
          <p class="sous-titre">Messages reçus et messages envoyés aux utilisateurs</p>
        </div>
        <div class="entete-actions"><a class="bouton-retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a></div>
      </div>

      <?= flash_afficher() ?>
      <?php if ($erreurBdd): ?>
        <div class="message erreur" role="alert">La table notification est introuvable ou incomplète. Exécutez <code>SQL/migration_notifications.sql</code> sur la base.</div>
      <?php endif; ?>

      <section class="bloc pleine">
        <h2>Envoyer un message</h2>
        <form class="form-notif" method="post" action="">
          <?= csrf_champ() ?><input type="hidden" name="action" value="envoyer">
          <label>Destinataires
            <select class="champ" name="portee" required>
              <option value="tous">Tous les utilisateurs</option>
              <optgroup label="Un rôle">
                <?php foreach (ROLES_LIBELLES as $cle => $lib): ?>
                  <option value="role:<?= h($cle) ?>"><?= h($lib) ?>s</option>
                <?php endforeach; ?>
              </optgroup>
              <optgroup label="Un utilisateur">
                <?php foreach ($utilisateurs as $u): if ((string) $u['id_utilisateur'] === $idAdmin) { continue; } ?>
                  <option value="user:<?= h($u['id_utilisateur']) ?>"><?= h(acteur_affiche($u['prenom_utilisateur'], $u['nom_utilisateur'], $u['id_utilisateur'])) ?> (<?= h(libelle_role($u['role_utilisateur'])) ?>)</option>
                <?php endforeach; ?>
              </optgroup>
            </select>
          </label>
          <label>Titre
            <input class="champ" type="text" name="titre" maxlength="150" required>
          </label>
          <label>Message
            <textarea class="champ" name="message" rows="4" maxlength="500" required></textarea>
          </label>
          <div><button class="bouton bouton-auto" type="submit">Envoyer</button></div>
        </form>
      </section>

      <section class="bloc pleine">
        <div class="entete-section">
          <h2>Messages reçus (<?= $nonLues ?> non lu<?= $nonLues > 1 ? 's' : '' ?>)</h2>
          <?php if ($nonLues > 0): ?>
            <form method="post" action="">
              <?= csrf_champ() ?><input type="hidden" name="action" value="tout_lire">
              <button class="bouton bouton-auto" type="submit">Tout marquer comme lu</button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (!$recues): ?><p>Aucun message pour le moment.</p><?php endif; ?>
        <?php foreach ($recues as $n):
            $de = Notification::EMETTEURS[$n['emetteur']] ?? (string) $n['emetteur'];
            $auteur = trim((string) $n['exp_prenom'] . ' ' . (string) $n['exp_nom']);
        ?>
          <article class="notif<?= $n['lue'] ? '' : ' non-lue' ?>">
            <h3>[<?= h($de) ?>] <?= h($n['titre']) ?></h3>
            <p><?= h($n['message']) ?></p>
            <p class="meta"><?= $auteur !== '' ? 'De ' . h($auteur) . ' · ' : '' ?>Reçu le <?= date('d/m/Y à H:i', strtotime((string) $n['date_creation'])) ?></p>
            <div class="actions-notif">
              <?php if ($n['lien']): ?><a class="bouton bouton-auto" href="<?= h($n['lien']) ?>">Ouvrir</a><?php endif; ?>
              <?php if (!$n['lue']): ?>
                <form method="post" action="">
                  <?= csrf_champ() ?><input type="hidden" name="action" value="lire"><input type="hidden" name="id" value="<?= (int) $n['id_notification'] ?>">
                  <button class="bouton bouton-auto" type="submit">Marquer comme lu</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </section>

      <section class="bloc pleine">
        <h2>Messages envoyés</h2>
        <div class="tableau-wrap">
          <table class="tableau">
            <thead><tr><th>Date</th><th>Titre</th><th>Message</th><th>Destinataires</th><th>Lus</th></tr></thead>
            <tbody>
            <?php if (!$envoyees): ?>
              <tr><td colspan="5">Aucun message envoyé.</td></tr>
            <?php endif; ?>
            <?php foreach ($envoyees as $e): ?>
              <tr>
                <td><?= date('d/m/Y H:i', strtotime((string) $e['date_creation'])) ?></td>
                <td><?= h($e['titre']) ?></td>
                <td><?= h($e['message']) ?></td>
                <td><?= (int) $e['nb'] ?></td>
                <td><?= (int) $e['lues'] ?> / <?= (int) $e['nb'] ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
